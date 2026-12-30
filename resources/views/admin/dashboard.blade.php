@extends('layouts.dashboard')

@section('title', 'SIMASERA - Dashboard Admin')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Selamat datang kembali, ' . auth()->user()->name . '. Berikut ringkasan distribusi seragam.')

@section('sidebar-menu')
 @include('admin.partials.sidebar')
@endsection

@section('topbar-right')
  <div class="topbar-badge is-admin">
    <span>{{ strtoupper(auth()->user()->role) }}</span>
  </div>
@endsection

@section('content')
  @php
    $maxJumlah = max(array_column($monthlyDistribution, 'jumlah')) ?: 1;
    $percent = $stats['persentase_selesai'];
  @endphp

  {{-- 4 Kartu Statistik --}}
  <section class="stats-grid">
    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Total Mahasiswa</span>
        <span class="stat-dot dot-blue">●</span>
      </div>
      <div class="stat-value">{{ number_format($stats['total_mahasiswa'], 0, ',', '.') }}</div>
      <p class="stat-note">+8% dari bulan lalu</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Sudah Mengambil</span>
        <span class="stat-dot dot-green">●</span>
      </div>
      <div class="stat-value">{{ number_format($stats['sudah_mengambil'], 0, ',', '.') }}</div>
      <p class="stat-note">{{ number_format(($stats['sudah_mengambil'] / max($stats['total_mahasiswa'], 1)) * 100, 1, ',', '.') }}% dari total mahasiswa</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Belum Mengambil</span>
        <span class="stat-dot dot-red">●</span>
      </div>
      <div class="stat-value">{{ number_format($stats['belum_mengambil'], 0, ',', '.') }}</div>
      <p class="stat-note">Perlu ditindaklanjuti</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Total Stok Seragam</span>
        <span class="stat-dot dot-purple">●</span>
      </div>
      <div class="stat-value">{{ number_format($stats['total_stok'], 0, ',', '.') }}</div>
      <p class="stat-note">Seluruh ukuran</p>
    </article>
  </section>

  {{-- Grafik Distribusi & Status Pengambilan --}}
  <section class="middle-grid">
    <article class="card">
      <h2 class="section-title">Distribusi Pengambilan Seragam</h2>
      <p class="section-sub">Jumlah pengambilan per bulan</p>

      <div class="bar-chart">
        @foreach ($monthlyDistribution as $item)
          @php $height = round(($item['jumlah'] / $maxJumlah) * 145); @endphp
          <div class="bar-col" title="{{ $item['bulan'] }}: {{ $item['jumlah'] }} unit">
            <div class="bar-fill" style="height: {{ $height }}px"></div>
            <span class="bar-label">{{ $item['bulan'] }}</span>
          </div>
        @endforeach
      </div>
    </article>

    <article class="card">
      <h2 class="section-title">Status Pengambilan</h2>
      <p class="section-sub">Persentase seragam yang telah diambil</p>

      <div
        class="progress-ring-box"
        style="background: conic-gradient(#187744 {{ $percent }}%, #e5e7eb 0);"
      >
        <div class="progress-ring-inner">
          <span class="progress-percent">{{ $percent }}%</span>
          <span class="progress-caption">Selesai</span>
        </div>
      </div>

      <div class="legend-list">
        <div class="legend-row">
          <span class="legend-left">
            <span class="legend-dot" style="background: #187744;"></span>
            Sudah mengambil
          </span>
          <strong>{{ number_format($stats['sudah_mengambil'], 0, ',', '.') }} mahasiswa</strong>
        </div>
        <div class="legend-row">
          <span class="legend-left">
            <span class="legend-dot" style="background: #e5e7eb;"></span>
            Belum mengambil
          </span>
          <strong>{{ number_format($stats['belum_mengambil'], 0, ',', '.') }} mahasiswa</strong>
        </div>
      </div>
    </article>
  </section>

  {{-- Tabel Aktivitas Terbaru --}}
  <section class="card">
    <div class="table-header">
      <div>
        <h2 class="section-title">Aktivitas Pengambilan Terbaru</h2>
      </div>
      <a href="#" class="link-more">Lihat Semua</a>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>NIM</th>
            <th>Nama Mahasiswa</th>
            <th>Jenis Seragam</th>
            <th>Tanggal</th>
            <th>Status</th>
          </tr>
        </thead>
                <tbody>
          @forelse ($recentActivities as $row)
            <tr>
              <td>{{ $row['nim'] }}</td>
              <td><strong>{{ $row['nama'] }}</strong></td>
              <td>{{ $row['seragam'] }}</td>
              <td>{{ $row['tanggal'] }}</td>
              <td>
                @if ($row['sudah_ambil'])
                  <span class="pill pill-success">{{ $row['status_label'] }}</span>
                @else
                  <span class="pill pill-warning">{{ $row['status_label'] }}</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" style="text-align: center; color: #667085; padding: 24px;">
                Belum ada aktivitas pengambilan seragam di database.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection