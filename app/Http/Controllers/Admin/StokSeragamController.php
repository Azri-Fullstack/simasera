<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StokSeragamController extends Controller
{
    /**
     * Menampilkan daftar stok seragam per ukuran dari VIEW v_status_stok_seragam.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');

        $allStocks = DB::table('v_status_stok_seragam')->get();

        $summary = [
            'total_jenis' => (int) DB::table('kategori_seragam')->where('is_aktif', true)->count(),
            'total_stok' => (int) $allStocks->sum('jumlah_stok'),
            'stok_menipis' => (int) $allStocks->whereIn('status_stok', ['MENIPIS', 'HABIS'])->count(),
            'terdistribusi' => (int) DB::table('detail_transaksi_pengambilan as d')
                ->join('transaksi_pengambilan as t', 't.transaksi_id', '=', 'd.transaksi_id')
                ->where('t.status_transaksi', 'DIKONFIRMASI')
                ->sum('d.jumlah_diambil'),
        ];

        $query = DB::table('v_status_stok_seragam')
            ->orderBy('nama_kategori')
            ->orderBy('urutan');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_kategori', 'like', "%{$search}%")
                    ->orWhere('kode_ukuran', 'like', "%{$search}%");
            });
        }

        if (in_array($statusFilter, ['AMAN', 'MENIPIS', 'HABIS'], true)) {
            $query->where('status_stok', $statusFilter);
        }

        $stocks = $query->get();

        $kategoris = DB::table('kategori_seragam')
            ->where('is_aktif', true)
            ->orderBy('nama_kategori')
            ->get();

        $ukurans = DB::table('ukuran_seragam')
            ->orderBy('urutan')
            ->get();

        return view('admin.stok.index', compact(
            'stocks',
            'summary',
            'kategoris',
            'ukurans',
            'search',
            'statusFilter'
        ));
    }

    /**
     * Memperbarui stok (MASUK / KOREKSI) dalam DB transaction dan mencatat riwayat ke mutasi_stok.
     */
    public function updateStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_id' => ['required', 'integer', 'exists:kategori_seragam,kategori_id'],
            'ukuran_id' => ['required', 'integer', 'exists:ukuran_seragam,ukuran_id'],
            'jenis_mutasi' => ['required', 'in:MASUK,KOREKSI'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'batas_minimum' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah.required' => 'Jumlah stok wajib diisi.',
            'jumlah.min' => 'Jumlah tidak boleh negatif.',
        ]);

        if ($validated['jenis_mutasi'] === 'MASUK' && (int) $validated['jumlah'] < 1) {
            return back()->withErrors(['jumlah' => 'Penambahan stok (MASUK) minimal 1 unit.'])->withInput();
        }

        $user = $request->user();

        DB::transaction(function () use ($validated, $user): void {
            // Pastikan terdapat baris admin di tabel `admin` untuk memenuhi Foreign Key mutasi_stok.admin_id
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

            // Kunci baris stok agar aman jika ada update bersamaan (SELECT ... FOR UPDATE)
            $stok = DB::table('stok_seragam')
                ->where('kategori_id', $validated['kategori_id'])
                ->where('ukuran_id', $validated['ukuran_id'])
                ->lockForUpdate()
                ->first();

            $stokLama = $stok ? (int) $stok->jumlah_stok : 0;
            $batasMinimum = $validated['batas_minimum'] !== null
                ? (int) $validated['batas_minimum']
                : ($stok ? (int) $stok->batas_minimum : 20);

            $stokBaru = $validated['jenis_mutasi'] === 'MASUK'
                ? $stokLama + (int) $validated['jumlah']
                : (int) $validated['jumlah'];

            $selisih = $stokBaru - $stokLama;

            if ($stok) {
                DB::table('stok_seragam')
                    ->where('stok_id', $stok->stok_id)
                    ->update([
                        'jumlah_stok' => $stokBaru,
                        'batas_minimum' => $batasMinimum,
                    ]);
                $stokId = $stok->stok_id;
            } else {
                $stokId = DB::table('stok_seragam')->insertGetId([
                    'kategori_id' => $validated['kategori_id'],
                    'ukuran_id' => $validated['ukuran_id'],
                    'jumlah_stok' => $stokBaru,
                    'batas_minimum' => $batasMinimum,
                ]);
            }

            // Sesuai CHECK constraint ERD: jumlah_perubahan <> 0
            if ($selisih !== 0) {
                DB::table('mutasi_stok')->insert([
                    'stok_id' => $stokId,
                    'detail_id' => null,
                    'admin_id' => $adminId,
                    'jenis_mutasi' => $validated['jenis_mutasi'],
                    'jumlah_perubahan' => $selisih,
                    'keterangan' => $validated['keterangan'] ?: ($validated['jenis_mutasi'] === 'MASUK'
                        ? 'Penambahan stok oleh admin'
                        : 'Koreksi stok oleh admin'),
                ]);
            }
        });

        return redirect()
            ->route('admin.stok.index')
            ->with('status', 'Stok seragam berhasil diperbarui dan dicatat ke mutasi stok.');
    }
}