<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DataMahasiswaController extends Controller
{
    /**
     * Menampilkan daftar mahasiswa beserta prodi, angkatan, ukuran, dan status pengambilan.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $prodiFilter = $request->query('prodi_id', '');
        $angkatanFilter = $request->query('angkatan_id', '');

        $totalMahasiswa = (int) DB::table('mahasiswa')->count();
        $lengkap = (int) DB::table('hak_seragam_mahasiswa')
            ->whereNotNull('ukuran_id')
            ->distinct('nim')
            ->count('nim');

        $summary = [
            'total_mahasiswa' => $totalMahasiswa,
            'sudah_isi_ukuran' => $lengkap,
            'belum_isi_ukuran' => max($totalMahasiswa - $lengkap, 0),
        ];

        $query = DB::table('mahasiswa as m')
            ->join('program_studi as p', 'p.prodi_id', '=', 'm.prodi_id')
            ->join('angkatan as a', 'a.angkatan_id', '=', 'm.angkatan_id')
            ->leftJoin('qr_code_mahasiswa as q', 'q.nim', '=', 'm.nim')
            ->select(
                'm.nim',
                'm.nama_mahasiswa',
                'm.kelas',
                'm.email',
                'p.prodi_id',
                'p.nama_prodi',
                'a.angkatan_id',
                'a.tahun as angkatan',
                'q.token_qr'
            )
            ->orderBy('m.nim');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('m.nim', 'like', "%{$search}%")
                    ->orWhere('m.nama_mahasiswa', 'like', "%{$search}%");
            });
        }

        if ($prodiFilter !== '') {
            $query->where('m.prodi_id', (int) $prodiFilter);
        }

        if ($angkatanFilter !== '') {
            $query->where('m.angkatan_id', (int) $angkatanFilter);
        }

        $mahasiswas = $query->get();

        // Ambil ringkasan status pengambilan & ukuran dari SQL VIEW v_status_hak_mahasiswa
        $hakPerNim = DB::table('v_status_hak_mahasiswa')
            ->get()
            ->groupBy('nim');

        $mahasiswas = $mahasiswas->map(function ($mhs) use ($hakPerNim) {
            $items = $hakPerNim->get($mhs->nim, collect());
            $totalHak = (int) $items->sum('jumlah_hak');
            $totalSisa = (int) $items->sum('sisa_hak');
            $totalDiambil = (int) $items->sum('jumlah_diambil');

            $ukuranList = $items->pluck('kode_ukuran')->filter()->unique()->implode(', ');

            if ($totalHak === 0) {
                $status = 'Belum Ada Hak';
                $pill = 'pill-info';
            } elseif ($totalSisa === 0) {
                $status = 'Sudah Ambil';
                $pill = 'pill-success';
            } elseif ($totalDiambil > 0) {
                $status = 'Sebagian';
                $pill = 'pill-warning';
            } else {
                $status = 'Belum Ambil';
                $pill = 'pill-warning';
            }

            $mhs->ukuran_ringkas = $ukuranList !== '' ? $ukuranList : 'Belum pilih';
            $mhs->status_label = $status;
            $mhs->status_pill = $pill;

            return $mhs;
        });

        $prodis = DB::table('program_studi')->orderBy('nama_prodi')->get();
        $angkatans = DB::table('angkatan')->orderByDesc('tahun')->get();

        return view('admin.mahasiswa.index', compact(
            'mahasiswas',
            'summary',
            'prodis',
            'angkatans',
            'search',
            'prodiFilter',
            'angkatanFilter'
        ));
    }

    /**
     * Menambahkan mahasiswa baru + auto-generate QR Code + alokasi hak seragam awal.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:20', 'unique:mahasiswa,nim'],
            'nama_mahasiswa' => ['required', 'string', 'max:100'],
            'prodi_id' => ['required', 'integer', 'exists:program_studi,prodi_id'],
            'kelas' => ['required', 'string', 'max:20'],
            'angkatan_id' => ['required', 'integer', 'exists:angkatan,angkatan_id'],
            'email' => ['required', 'email', 'max:100', 'unique:mahasiswa,email'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'email.unique' => 'Email mahasiswa sudah terdaftar.',
        ]);

        $nim = trim($validated['nim']);
        $rawPassword = $validated['password'] ?: $nim; // jika kosong, password awal = NIM

        DB::transaction(function () use ($validated, $nim, $rawPassword): void {
            // 1. Simpan data mahasiswa
            DB::table('mahasiswa')->insert([
                'nim' => $nim,
                'nama_mahasiswa' => trim($validated['nama_mahasiswa']),
                'prodi_id' => (int) $validated['prodi_id'],
                'kelas' => trim($validated['kelas']),
                'angkatan_id' => (int) $validated['angkatan_id'],
                'email' => trim($validated['email']),
                'password_hash' => Hash::make($rawPassword),
            ]);

            // 2. Buat token QR unik untuk mahasiswa
            DB::table('qr_code_mahasiswa')->insert([
                'nim' => $nim,
                'token_qr' => 'SMSR-' . strtoupper(Str::random(12)),
                'is_aktif' => true,
            ]);

            // 3. Alokasi hak seragam berdasarkan aturan angkatan (atau default 1 jika aturan belum diatur)
            $aturans = DB::table('aturan_hak_seragam')
                ->where('angkatan_id', (int) $validated['angkatan_id'])
                ->whereNotNull('jumlah_hak')
                ->where('jumlah_hak', '>', 0)
                ->get();

            if ($aturans->isNotEmpty()) {
                foreach ($aturans as $at) {
                    DB::table('hak_seragam_mahasiswa')->insert([
                        'nim' => $nim,
                        'kategori_id' => $at->kategori_id,
                        'ukuran_id' => null,
                        'jumlah_hak' => (int) $at->jumlah_hak,
                    ]);
                }
            } else {
                $kategoriIds = DB::table('kategori_seragam')
                    ->where('is_aktif', true)
                    ->pluck('kategori_id');

                foreach ($kategoriIds as $katId) {
                    DB::table('hak_seragam_mahasiswa')->insert([
                        'nim' => $nim,
                        'kategori_id' => $katId,
                        'ukuran_id' => null,
                        'jumlah_hak' => 1,
                    ]);
                }
            }
        });

        return redirect()
            ->route('admin.mahasiswa.index')
            ->with('status', "Mahasiswa {$validated['nama_mahasiswa']} ({$nim}) berhasil ditambahkan beserta QR & hak seragamnya.");
    }
}