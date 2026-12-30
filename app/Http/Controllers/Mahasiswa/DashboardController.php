<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Portal Mahasiswa.
     */
    public function index(): View
    {
        // TODO: Ganti data di bawah dengan query pengajuan & jadwal milik auth()->user() dari MySQL.
        $announcement = [
            'title' => 'Pengumuman Jadwal Pengambilan Seragam',
            'message' => 'Pengambilan seragam PDH & Praktik dibuka tanggal 10 - 15 November di Gudang Logistik.',
        ];

        $schedule = [
            'tanggal' => '12 November 2026',
            'sesi' => 'Sesi Pagi (08.30 - 11.30 WIB)',
            'lokasi' => 'Gedung Logistik Lt. 1',
            'loket' => 'Loket Mahasiswa Reguler',
            'paket' => '3 Item Seragam',
            'rincian' => 'PDH, PDL Lapangan, Almamater',
        ];

        return view('mahasiswa.dashboard', compact('announcement', 'schedule'));
    }
}