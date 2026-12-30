<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DataSeragamController extends Controller
{
    /**
     * Menampilkan daftar jenis seragam (kategori_seragam) beserta total stok & aturan hak angkatan.
     */
    public function index(): View
    {
        $seragams = DB::table('kategori_seragam as k')
            ->leftJoin('stok_seragam as s', 's.kategori_id', '=', 'k.kategori_id')
            ->select(
                'k.kategori_id',
                'k.nama_kategori',
                'k.deskripsi',
                'k.is_aktif',
                DB::raw('COALESCE(SUM(s.jumlah_stok), 0) as total_stok'),
                DB::raw('COUNT(s.stok_id) as jumlah_ukuran')
            )
            ->groupBy('k.kategori_id', 'k.nama_kategori', 'k.deskripsi', 'k.is_aktif')
            ->orderBy('k.kategori_id')
            ->get();

        $angkatans = DB::table('angkatan')->orderByDesc('tahun')->get();

        $aturans = DB::table('aturan_hak_seragam as a')
            ->join('angkatan as ang', 'ang.angkatan_id', '=', 'a.angkatan_id')
            ->join('kategori_seragam as k', 'k.kategori_id', '=', 'a.kategori_id')
            ->select('a.aturan_id', 'ang.tahun', 'k.nama_kategori', 'a.jumlah_hak')
            ->orderByDesc('ang.tahun')
            ->orderBy('k.nama_kategori')
            ->get();

        return view('admin.seragam.index', compact('seragams', 'angkatans', 'aturans'));
    }

    /**
     * Menyimpan jenis seragam baru dan otomatis membuat baris stok ukuran S-XXL.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', 'unique:kategori_seragam,nama_kategori'],
            'deskripsi' => ['nullable', 'string'],
            'batas_minimum' => ['nullable', 'integer', 'min:0'],
        ], [
            'nama_kategori.required' => 'Nama seragam wajib diisi.',
            'nama_kategori.unique' => 'Nama seragam sudah ada.',
        ]);

        $batasMin = (int) ($validated['batas_minimum'] ?? 20);

        DB::transaction(function () use ($validated, $batasMin): void {
            $kategoriId = DB::table('kategori_seragam')->insertGetId([
                'nama_kategori' => trim($validated['nama_kategori']),
                'deskripsi' => $validated['deskripsi'],
                'is_aktif' => true,
            ]);

            $ukuranIds = DB::table('ukuran_seragam')->pluck('ukuran_id');
            foreach ($ukuranIds as $ukuranId) {
                DB::table('stok_seragam')->insert([
                    'kategori_id' => $kategoriId,
                    'ukuran_id' => $ukuranId,
                    'jumlah_stok' => 0,
                    'batas_minimum' => $batasMin,
                ]);
            }
        });

        return redirect()
            ->route('admin.seragam.index')
            ->with('status', 'Jenis seragam baru berhasil ditambahkan dan slot ukurannya dibuat di Stok Seragam.');
    }

    /**
     * Mengaktifkan / menonaktifkan jenis seragam tanpa menghapus relasi stok.
     */
    public function toggleStatus(int $id): RedirectResponse
    {
        $kategori = DB::table('kategori_seragam')->where('kategori_id', $id)->first();
        if (! $kategori) {
            abort(404);
        }

        DB::table('kategori_seragam')
            ->where('kategori_id', $id)
            ->update(['is_aktif' => ! $kategori->is_aktif]);

        return redirect()
            ->route('admin.seragam.index')
            ->with('status', 'Status jenis seragam berhasil diperbarui.');
    }

    /**
     * Menyimpan / memperbarui aturan hak seragam per angkatan.
     */
    public function saveAturan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'angkatan_id' => ['required', 'integer', 'exists:angkatan,angkatan_id'],
            'kategori_id' => ['required', 'integer', 'exists:kategori_seragam,kategori_id'],
            'jumlah_hak' => ['required', 'integer', 'min:0'],
        ]);

        DB::table('aturan_hak_seragam')->updateOrInsert(
            [
                'angkatan_id' => $validated['angkatan_id'],
                'kategori_id' => $validated['kategori_id'],
            ],
            [
                'jumlah_hak' => (int) $validated['jumlah_hak'],
            ]
        );

        return redirect()
            ->route('admin.seragam.index')
            ->with('status', 'Aturan hak seragam per angkatan berhasil disimpan.');
    }
        /**
     * Memperbarui nama dan deskripsi jenis seragam.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', "unique:kategori_seragam,nama_kategori,{$id},kategori_id"],
            'deskripsi' => ['nullable', 'string'],
        ], [
            'nama_kategori.required' => 'Nama seragam wajib diisi.',
            'nama_kategori.unique' => 'Nama seragam sudah digunakan.',
        ]);

        DB::table('kategori_seragam')
            ->where('kategori_id', $id)
            ->update([
                'nama_kategori' => trim($validated['nama_kategori']),
                'deskripsi' => $validated['deskripsi'],
            ]);

        return redirect()
            ->route('admin.seragam.index')
            ->with('status', 'Data jenis seragam berhasil diperbarui.');
    }
}