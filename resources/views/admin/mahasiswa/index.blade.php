@extends('layouts.dashboard')

@section('title', 'SIMASERA - Data Mahasiswa')
@section('page-title', 'Data Mahasiswa')
@section('page-subtitle', 'Kelola data mahasiswa terdaftar yang berhak menerima seragam kampus.')

@section('sidebar-menu')
  @include('admin.partials.sidebar')
@endsection

@section('topbar-right')
  <div class="topbar-badge is-admin">
    <span>{{ strtoupper(auth()->user()->role) }}</span>
  </div>
@endsection

@section('content')
  @if (session('status'))
    <div class="alert-success">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="alert-error">{{ $errors->first() }}</div>
  @endif

  {{-- 3 Kartu Statistik Mahasiswa (sesuai Figma 02_Data_Mahasiswa) --}}
  <section class="stats-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Total Mahasiswa</span>
        <span class="stat-dot dot-blue">●</span>
      </div>
      <div class="stat-value">{{ number_format($summary['total_mahasiswa'], 0, ',', '.') }}</div>
      <p class="stat-note">Data terdaftar</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Sudah Pilih Ukuran</span>
        <span class="stat-dot dot-green">●</span>
      </div>
      <div class="stat-value">{{ number_format($summary['sudah_isi_ukuran'], 0, ',', '.') }}</div>
      <p class="stat-note">Siap diproses</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Belum Pilih Ukuran</span>
        <span class="stat-dot dot-red">●</span>
      </div>
      <div class="stat-value">{{ number_format($summary['belum_isi_ukuran'], 0, ',', '.') }}</div>
      <p class="stat-note">Perlu pengajuan ukuran</p>
    </article>
  </section>

  {{-- Form Tambah Mahasiswa --}}
  <section class="card" style="margin-bottom: 22px;">
    <h2 class="section-title">+ Tambah Data Mahasiswa</h2>
    <p class="section-sub">Otomatis membuat token QR dan alokasi hak seragam sesuai angkatan.</p>

    <form action="{{ route('admin.mahasiswa.store') }}" method="POST" class="form-grid-inline">
      @csrf
      <div class="field-group">
        <label for="nim">NIM</label>
        <input id="nim" name="nim" type="text" class="input-control" value="{{ old('nim') }}" placeholder="202515001" required />
      </div>

      <div class="field-group">
        <label for="nama_mahasiswa">Nama Mahasiswa</label>
        <input id="nama_mahasiswa" name="nama_mahasiswa" type="text" class="input-control" value="{{ old('nama_mahasiswa') }}" placeholder="Nama lengkap" required />
      </div>

      <div class="field-group">
        <label for="prodi_id">Program Studi</label>
        <select id="prodi_id" name="prodi_id" class="select-control" required>
          @foreach ($prodis as $prodi)
            <option value="{{ $prodi->prodi_id }}" @selected(old('prodi_id') == $prodi->prodi_id)>
              {{ $prodi->nama_prodi }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="field-group">
        <label for="kelas">Kelas</label>
        <input id="kelas" name="kelas" type="text" class="input-control" value="{{ old('kelas') }}" placeholder="TRPL-1A" required />
      </div>

      <div class="field-group">
        <label for="angkatan_id">Angkatan</label>
        <select id="angkatan_id" name="angkatan_id" class="select-control" required>
          @foreach ($angkatans as $ang)
            <option value="{{ $ang->angkatan_id }}" @selected(old('angkatan_id') == $ang->angkatan_id)>
              {{ $ang->tahun }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="field-group">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" class="input-control" value="{{ old('email') }}" placeholder="nim@mhs.cwe.ac.id" required />
      </div>

      <div class="field-group">
        <label for="password">Password Awal (Opsional)</label>
        <input id="password" name="password" type="password" class="input-control" placeholder="Default = NIM" />
      </div>

      <div class="field-group">
        <button type="submit" class="btn-submit">Simpan Mahasiswa</button>
      </div>
    </form>
  </section>

  {{-- Tabel Daftar Mahasiswa --}}
  <section class="card">
    <div class="toolbar-row">
      <div>
        <h2 class="section-title">Daftar Mahasiswa</h2>
        <p class="section-sub">Cari dan pantau status pengambilan seragam mahasiswa</p>
      </div>

      <form action="{{ route('admin.mahasiswa.index') }}" method="GET" class="filter-form">
        <input type="text" name="q" class="input-control" value="{{ $search }}" placeholder="Cari NIM atau nama..." />

        <select name="prodi_id" class="select-control">
          <option value="">Semua Prodi</option>
          @foreach ($prodis as $prodi)
            <option value="{{ $prodi->prodi_id }}" @selected((string) $prodiFilter === (string) $prodi->prodi_id)>
              {{ $prodi->nama_prodi }}
            </option>
          @endforeach
        </select>

        <select name="angkatan_id" class="select-control">
          <option value="">Semua Angkatan</option>
          @foreach ($angkatans as $ang)
            <option value="{{ $ang->angkatan_id }}" @selected((string) $angkatanFilter === (string) $ang->angkatan_id)>
              {{ $ang->tahun }}
            </option>
          @endforeach
        </select>

        <button type="submit" class="btn-submit">Filter</button>
        @if ($search !== '' || $prodiFilter !== '' || $angkatanFilter !== '')
          <a href="{{ route('admin.mahasiswa.index') }}" class="btn-secondary">Reset</a>
        @endif
      </form>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>NIM</th>
            <th>Nama Mahasiswa</th>
            <th>Program Studi</th>
            <th>Kelas / Angkatan</th>
            <th>Ukuran</th>
            <th>Token QR</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($mahasiswas as $mhs)
            <tr>
              <td>{{ $mhs->nim }}</td>
              <td>
                <strong>{{ $mhs->nama_mahasiswa }}</strong><br />
                <span style="font-size: 12px; color: #667085;">{{ $mhs->email }}</span>
              </td>
              <td>{{ $mhs->nama_prodi }}</td>
              <td>{{ $mhs->kelas }} ({{ $mhs->angkatan }})</td>
              <td>{{ $mhs->ukuran_ringkas }}</td>
              <td><code>{{ $mhs->token_qr ?? '-' }}</code></td>
              <td><span class="pill {{ $mhs->status_pill }}">{{ $mhs->status_label }}</span></td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align: center; color: #667085; padding: 24px;">
                Belum ada data mahasiswa di database. Silakan tambahkan lewat form di atas.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection