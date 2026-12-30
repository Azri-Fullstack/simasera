@extends('layouts.dashboard')

@section('title', 'SIMASERA - Dashboard Mahasiswa')
@section('page-title', 'Selamat Datang, ' . auth()->user()->name . '!')
@section('page-subtitle', 'Pantau jadwal dan status pengambilan seragam akademik Anda.')

@section('sidebar-menu')
  <a href="{{ route('mahasiswa.dashboard') }}" class="nav-item is-active">
    <span class="nav-icon">◫</span>
    <span>Dashboard</span>
  </a>
  <a href="#" class="nav-item"><span class="nav-icon">✎</span><span>Pengajuan & Ukuran</span></a>
  <a href="#" class="nav-item"><span class="nav-icon">◔</span><span>Riwayat & Status</span></a>
  <a href="#" class="nav-item"><span class="nav-icon">▣</span><span>Unduh Bukti QR</span></a>
  <a href="#" class="nav-item"><span class="nav-icon">?</span><span>Pusat Bantuan</span></a>
@endsection

@section('topbar-right')
  <div class="topbar-badge is-mhs">
    <span>{{ auth()->user()->is_active ? 'Aktif' : 'Nonaktif' }} • Mhs</span>
  </div>
@endsection

@section('content')
  {{-- Pengumuman Jadwal --}}
  <section class="alert-banner">
    <div class="alert-banner-title">{{ $announcement['title'] }}</div>
    <p class="alert-banner-desc">{{ $announcement['message'] }}</p>
  </section>

  {{-- 2 Kartu Status Pengajuan & Siap Diambil --}}
  <section class="status-grid-2">
    <article class="card">
      <span class="pill pill-warning">Menunggu Konfirmasi</span>
      <h2 class="status-card-title">Pengajuan Ukuran Seragam</h2>
      <p class="status-card-desc">
        Pastikan ukuran baju dan celana sudah sesuai dengan size chart.
      </p>
      <a href="#" class="btn-primary">Cek Pengajuan</a>
    </article>

    <article class="card">
      <span class="pill pill-emerald">Siap Diambil</span>
      <h2 class="status-card-title">Seragam PDL & Almamater</h2>
      <p class="status-card-desc">
        Tunjukkan tiket kode QR Anda kepada petugas saat pengambilan.
      </p>
      <a href="#" class="btn-primary">Lihat Kode QR</a>
    </article>
  </section>

  {{-- Jadwal Pengambilan Anda --}}
  <section class="card">
    <h2 class="section-title">Jadwal Pengambilan Anda</h2>

    <div class="schedule-grid-3">
      <div class="schedule-box">
        <div class="schedule-label">Tanggal Pengambilan</div>
        <div class="schedule-main">{{ $schedule['tanggal'] }}</div>
        <div class="schedule-sub">{{ $schedule['sesi'] }}</div>
      </div>

      <div class="schedule-box">
        <div class="schedule-label">Lokasi Pengambilan</div>
        <div class="schedule-main">{{ $schedule['lokasi'] }}</div>
        <div class="schedule-sub is-muted">{{ $schedule['loket'] }}</div>
      </div>

      <div class="schedule-box">
        <div class="schedule-label">Kelengkapan Paket</div>
        <div class="schedule-main">{{ $schedule['paket'] }}</div>
        <div class="schedule-sub is-green">{{ $schedule['rincian'] }}</div>
      </div>
    </div>
  </section>
@endsection