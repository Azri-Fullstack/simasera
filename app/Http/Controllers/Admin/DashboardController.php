<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan Dashboard Admin langsung dari database MySQL SIMASERA.
     */
    public function index(): View
    {
        $totalMahasiswa = (int) DB::table('mahasiswa')->count();
        $totalStok = (int) DB::table('stok_seragam')->sum('jumlah_stok');

        // Hitung mahasiswa yang seluruh hak seragamnya sudah selesai diambil (dari SQL VIEW)
        $sudahMengambil = (int) DB::table('v_status_hak_mahasiswa')
            ->select('nim')
            ->groupBy('nim')
            ->havingRaw('SUM(jumlah_hak) > 0 AND SUM(sisa_hak) = 0')
            ->get()
            ->count();

        $belumMengambil = max($totalMahasiswa - $sudahMengambil, 0);
        $persentaseSelesai = $totalMahasiswa > 0
            ? (int) round(($sudahMengambil / $totalMahasiswa) * 100)
            : 0;

        $stats = [
            'total_mahasiswa' => $totalMahasiswa,
            'sudah_mengambil' => $sudahMengambil,
            'belum_mengambil' => $belumMengambil,
            'total_stok' => $totalStok,
            'persentase_selesai' => $persentaseSelesai,
        ];

        // Grafik distribusi pengambilan per bulan (tahun berjalan)
        $bulanMap = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $perBulan = DB::table('transaksi_pengambilan as t')
            ->join('detail_transaksi_pengambilan as d', 'd.transaksi_id', '=', 't.transaksi_id')
            ->where('t.status_transaksi', 'DIKONFIRMASI')
            ->whereYear('t.waktu_konfirmasi', now()->year)
            ->selectRaw('MONTH(t.waktu_konfirmasi) as bulan, SUM(d.jumlah_diambil) as total')
            ->groupByRaw('MONTH(t.waktu_konfirmasi)')
            ->pluck('total', 'bulan');

        $monthlyDistribution = [];
        foreach ($bulanMap as $num => $label) {
            $monthlyDistribution[] = [
                'bulan' => $label,
                'jumlah' => (int) ($perBulan[$num] ?? 0),
            ];
        }

        // Aktivitas pengambilan terbaru
        $recentActivities = DB::table('transaksi_pengambilan as t')
            ->join('mahasiswa as m', 'm.nim', '=', 't.nim')
            ->leftJoin('detail_transaksi_pengambilan as d', 'd.transaksi_id', '=', 't.transaksi_id')
            ->leftJoin('stok_seragam as s', 's.stok_id', '=', 'd.stok_id')
            ->leftJoin('kategori_seragam as k', 'k.kategori_id', '=', 's.kategori_id')
            ->orderByDesc('t.waktu_scan')
            ->limit(6)
            ->get([
                't.nim',
                'm.nama_mahasiswa',
                'k.nama_kategori',
                't.status_transaksi',
                't.waktu_konfirmasi',
            ])
            ->map(function ($row) {
                $sudahAmbil = $row->status_transaksi === 'DIKONFIRMASI';

                return [
                    'nim' => $row->nim,
                    'nama' => $row->nama_mahasiswa,
                    'seragam' => $row->nama_kategori ?? '-',
                    'tanggal' => $row->waktu_konfirmasi
                        ? Carbon::parse($row->waktu_konfirmasi)->format('d M Y')
                        : '—',
                    'sudah_ambil' => $sudahAmbil,
                    'status_label' => match ($row->status_transaksi) {
                        'DIKONFIRMASI' => 'Sudah Ambil',
                        'DIBATALKAN' => 'Dibatalkan',
                        default => 'Belum Ambil',
                    },
                ];
            })
            ->all();

        return view('admin.dashboard', compact('stats', 'monthlyDistribution', 'recentActivities'));
    }
}