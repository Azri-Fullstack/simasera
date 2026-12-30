<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PengambilanController extends Controller
{
    /**
     * Halaman Verifikasi QR / NIM dan Form Penyerahan Seragam.
     */
    public function index(Request $request): View
    {
        $kode = trim((string) $request->query('kode', ''));
        $mahasiswa = null;
        $hakItems = collect();
        $lookupError = null;

        if ($kode !== '') {
            $mahasiswa = DB::table('mahasiswa as m')
                ->join('program_studi as p', 'p.prodi_id', '=', 'm.prodi_id')
                ->join('angkatan as a', 'a.angkatan_id', '=', 'm.angkatan_id')
                ->leftJoin('qr_code_mahasiswa as q', 'q.nim', '=', 'm.nim')
                ->where(function ($q) use ($kode) {
                    $q->where('m.nim', $kode)
                        ->orWhere(function ($qr) use ($kode) {
                            $qr->where('q.token_qr', $kode)->where('q.is_aktif', true);
                        });
                })
                ->select(
                    'm.nim',
                    'm.nama_mahasiswa',
                    'm.kelas',
                    'm.email',
                    'p.nama_prodi',
                    'a.tahun as angkatan',
                    'q.token_qr',
                    'q.is_aktif as qr_aktif'
                )
                ->first();

            if (! $mahasiswa) {
                $lookupError = "Mahasiswa dengan NIM atau Token QR \"{$kode}\" tidak ditemukan (atau QR tidak aktif).";
            } else {
                $hakItems = DB::table('v_status_hak_mahasiswa')
                    ->where('nim', $mahasiswa->nim)
                    ->orderBy('nama_kategori')
                    ->get();
            }
        }

        // Ambil stok semua ukuran agar admin bisa melihat stok saat memilih ukuran
        $stokMap = DB::table('v_status_stok_seragam')
            ->orderBy('urutan')
            ->get()
            ->groupBy('kategori_id');

        $ukurans = DB::table('ukuran_seragam')->orderBy('urutan')->get();

        // Riwayat transaksi terbaru
        $recentTransactions = DB::table('transaksi_pengambilan as t')
            ->join('mahasiswa as m', 'm.nim', '=', 't.nim')
            ->join('admin as adm', 'adm.admin_id', '=', 't.admin_id')
            ->leftJoin('detail_transaksi_pengambilan as d', 'd.transaksi_id', '=', 't.transaksi_id')
            ->leftJoin('stok_seragam as s', 's.stok_id', '=', 'd.stok_id')
            ->leftJoin('kategori_seragam as k', 'k.kategori_id', '=', 's.kategori_id')
            ->leftJoin('ukuran_seragam as u', 'u.ukuran_id', '=', 's.ukuran_id')
            ->select(
                't.transaksi_id',
                't.nim',
                'm.nama_mahasiswa',
                'adm.nama_admin',
                't.status_transaksi',
                't.waktu_scan',
                't.waktu_konfirmasi',
                't.catatan',
                DB::raw("GROUP_CONCAT(CONCAT(k.nama_kategori, ' (', u.kode_ukuran, ' x', d.jumlah_diambil, ')') SEPARATOR ', ') as rincian")
            )
            ->groupBy(
                't.transaksi_id',
                't.nim',
                'm.nama_mahasiswa',
                'adm.nama_admin',
                't.status_transaksi',
                't.waktu_scan',
                't.waktu_konfirmasi',
                't.catatan'
            )
            ->orderByDesc('t.transaksi_id')
            ->limit(10)
            ->get();

        return view('admin.pengambilan.index', compact(
            'kode',
            'mahasiswa',
            'hakItems',
            'stokMap',
            'ukurans',
            'lookupError',
            'recentTransactions'
        ));
    }

    /**
     * Memproses konfirmasi penyerahan seragam dalam satu DB Transaction + SELECT FOR UPDATE.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'exists:mahasiswa,nim'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.hak_id' => ['required', 'integer', 'exists:hak_seragam_mahasiswa,hak_id'],
            'items.*.ambil' => ['nullable', 'boolean'],
            'items.*.ukuran_id' => ['nullable', 'integer', 'exists:ukuran_seragam,ukuran_id'],
            'items.*.jumlah' => ['nullable', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => 'Tidak ada item seragam yang dipilih.',
        ]);

        $selectedItems = collect($validated['items'])
            ->filter(fn ($item) => ! empty($item['ambil']));

        if ($selectedItems->isEmpty()) {
            return back()
                ->withErrors(['items' => 'Centang minimal satu jenis seragam yang akan diserahkan.'])
                ->withInput();
        }

        $user = $request->user();
        $nim = $validated['nim'];

        DB::transaction(function () use ($selectedItems, $validated, $user, $nim): void {
            $adminId = $this->resolveAdminId($user);

            $transaksiId = DB::table('transaksi_pengambilan')->insertGetId([
                'nim' => $nim,
                'admin_id' => $adminId,
                'jadwal_id' => null,
                'status_transaksi' => 'DIKONFIRMASI',
                'waktu_scan' => now(),
                'waktu_konfirmasi' => now(),
                'catatan' => $validated['catatan'] ?? null,
            ]);

            foreach ($selectedItems as $row) {
                $hakId = (int) $row['hak_id'];
                $qty = max((int) ($row['jumlah'] ?? 1), 1);

                // 1. Kunci baris hak mahasiswa (SELECT ... FOR UPDATE)
                $hak = DB::table('hak_seragam_mahasiswa')
                    ->where('hak_id', $hakId)
                    ->where('nim', $nim)
                    ->lockForUpdate()
                    ->first();

                if (! $hak) {
                    throw ValidationException::withMessages([
                        'items' => 'Data hak seragam mahasiswa tidak valid.',
                    ]);
                }

                // Tentukan ukuran: pakai ukuran pilihan mahasiswa, atau pilihan admin jika masih kosong
                $ukuranId = $hak->ukuran_id ?: (isset($row['ukuran_id']) ? (int) $row['ukuran_id'] : null);
                if (! $ukuranId) {
                    throw ValidationException::withMessages([
                        'items' => 'Ukuran seragam wajib dipilih sebelum konfirmasi.',
                    ]);
                }

                if (! $hak->ukuran_id) {
                    DB::table('hak_seragam_mahasiswa')
                        ->where('hak_id', $hakId)
                        ->update(['ukuran_id' => $ukuranId]);
                }

                // 2. Hitung sisa hak dari transaksi DIKONFIRMASI (sesuai aturan ERD)
                $sudahDiambil = (int) DB::table('detail_transaksi_pengambilan as d')
                    ->join('transaksi_pengambilan as t', 't.transaksi_id', '=', 'd.transaksi_id')
                    ->where('d.hak_id', $hakId)
                    ->where('t.status_transaksi', 'DIKONFIRMASI')
                    ->sum('d.jumlah_diambil');

                $sisaHak = (int) $hak->jumlah_hak - $sudahDiambil;
                if ($qty > $sisaHak) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah diambil melebihi sisa hak seragam (sisa hak: {$sisaHak}).",
                    ]);
                }

                // 3. Kunci baris stok seragam (SELECT ... FOR UPDATE)
                $stok = DB::table('stok_seragam')
                    ->where('kategori_id', $hak->kategori_id)
                    ->where('ukuran_id', $ukuranId)
                    ->lockForUpdate()
                    ->first();

                if (! $stok || (int) $stok->jumlah_stok < $qty) {
                    $tersedia = $stok ? (int) $stok->jumlah_stok : 0;
                    throw ValidationException::withMessages([
                        'items' => "Stok seragam untuk ukuran tersebut tidak mencukupi (tersedia: {$tersedia}).",
                    ]);
                }

                // 4. Insert detail (trigger trg_cek_kesesuaian_detail_pengambilan ikut memvalidasi)
                $detailId = DB::table('detail_transaksi_pengambilan')->insertGetId([
                    'transaksi_id' => $transaksiId,
                    'hak_id' => $hakId,
                    'stok_id' => $stok->stok_id,
                    'jumlah_diambil' => $qty,
                ]);

                // 5. Kurangi stok & catat mutasi KELUAR
                DB::table('stok_seragam')
                    ->where('stok_id', $stok->stok_id)
                    ->decrement('jumlah_stok', $qty);

                DB::table('mutasi_stok')->insert([
                    'stok_id' => $stok->stok_id,
                    'detail_id' => $detailId,
                    'admin_id' => $adminId,
                    'jenis_mutasi' => 'KELUAR',
                    'jumlah_perubahan' => -$qty,
                    'keterangan' => "Pengambilan seragam oleh NIM {$nim} (Transaksi #{$transaksiId})",
                ]);
            }
        });

        return redirect()
            ->route('admin.pengambilan.index', ['kode' => $nim])
            ->with('status', "Penyerahan seragam untuk NIM {$nim} berhasil dikonfirmasi & stok otomatis berkurang.");
    }

    /**
     * Membatalkan transaksi DIKONFIRMASI dengan mutasi pembalik (MASUK) memakai detail_id yang sama.
     */
    public function cancel(Request $request, int $transaksiId): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($transaksiId, $user): void {
            $adminId = $this->resolveAdminId($user);

            $transaksi = DB::table('transaksi_pengambilan')
                ->where('transaksi_id', $transaksiId)
                ->lockForUpdate()
                ->first();

            if (! $transaksi || $transaksi->status_transaksi !== 'DIKONFIRMASI') {
                throw ValidationException::withMessages([
                    'transaksi' => 'Hanya transaksi berstatus DIKONFIRMASI yang dapat dibatalkan.',
                ]);
            }

            $details = DB::table('detail_transaksi_pengambilan')
                ->where('transaksi_id', $transaksiId)
                ->get();

            foreach ($details as $detail) {
                DB::table('stok_seragam')
                    ->where('stok_id', $detail->stok_id)
                    ->lockForUpdate()
                    ->increment('jumlah_stok', (int) $detail->jumlah_diambil);

                DB::table('mutasi_stok')->insert([
                    'stok_id' => $detail->stok_id,
                    'detail_id' => $detail->detail_id,
                    'admin_id' => $adminId,
                    'jenis_mutasi' => 'MASUK',
                    'jumlah_perubahan' => (int) $detail->jumlah_diambil,
                    'keterangan' => "Pembatalan transaksi #{$transaksiId} (NIM {$transaksi->nim})",
                ]);
            }

            DB::table('transaksi_pengambilan')
                ->where('transaksi_id', $transaksiId)
                ->update(['status_transaksi' => 'DIBATALKAN']);
        });

        return redirect()
            ->route('admin.pengambilan.index')
            ->with('status', "Transaksi #{$transaksiId} dibatalkan dan stok seragam berhasil dikembalikan.");
    }

    private function resolveAdminId($user): int
    {
        $adminId = DB::table('admin')->where('email', $user->email)->value('admin_id');
        if (! $adminId) {
            $adminId = DB::table('admin')->value('admin_id');
        }
        if (! $adminId) {
            $adminId = DB::table('admin')->insertGetId([
                'nama_admin' => $user->name,
                'email' => $user->email,
                'password_hash' => $user->password,
                'is_aktif' => true,
            ]);
        }

        return (int) $adminId;
    }
}