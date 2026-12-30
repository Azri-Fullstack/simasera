@extends('layouts.dashboard')

@section('title', 'SIMASERA - Stok Seragam')
@section('page-title', 'Data Seragam & Stok')
@section('page-subtitle', 'Pantau persediaan seragam berdasarkan jenis dan ukuran.')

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

  {{-- 4 Kartu Ringkasan Stok --}}
  <section class="stats-grid">
    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Total Jenis Seragam</span>
        <span class="stat-dot dot-blue">●</span>
      </div>
      <div class="stat-value">{{ $summary['total_jenis'] }}</div>
      <p class="stat-note">Jenis aktif</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Total Stok</span>
        <span class="stat-dot dot-purple">●</span>
      </div>
      <div class="stat-value">{{ number_format($summary['total_stok'], 0, ',', '.') }}</div>
      <p class="stat-note">Semua ukuran</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Stok Menipis / Habis</span>
        <span class="stat-dot dot-red">●</span>
      </div>
      <div class="stat-value">{{ $summary['stok_menipis'] }}</div>
      <p class="stat-note">Perlu restok</p>
    </article>

    <article class="card">
      <div class="stat-head">
        <span class="stat-label">Seragam Terdistribusi</span>
        <span class="stat-dot dot-green">●</span>
      </div>
      <div class="stat-value">{{ number_format($summary['terdistribusi'], 0, ',', '.') }}</div>
      <p class="stat-note">Unit telah diserahkan</p>
    </article>
  </section>

  {{-- Form Tambah / Koreksi Stok --}}
  <section class="card" style="margin-bottom: 22px;">
    <h2 class="section-title">Update / Restok Seragam</h2>
    <p class="section-sub">Setiap perubahan stok otomatis tercatat pada tabel mutasi stok.</p>

    <form action="{{ route('admin.stok.update') }}" method="POST" class="form-grid-inline">
      @csrf

      <div class="field-group">
        <label for="kategori_id">Jenis Seragam</label>
        <select id="kategori_id" name="kategori_id" class="select-control" required>
          @foreach ($kategoris as $kat)
            <option value="{{ $kat->kategori_id }}" @selected(old('kategori_id') == $kat->kategori_id)>
              {{ $kat->nama_kategori }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="field-group">
        <label for="ukuran_id">Ukuran</label>
        <select id="ukuran_id" name="ukuran_id" class="select-control" required>
          @foreach ($ukurans as $ukr)
            <option value="{{ $ukr->ukuran_id }}" @selected(old('ukuran_id') == $ukr->ukuran_id)>
              {{ $ukr->kode_ukuran }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="field-group">
        <label for="jenis_mutasi">Jenis Aksi</label>
        <select id="jenis_mutasi" name="jenis_mutasi" class="select-control" required>
          <option value="MASUK" @selected(old('jenis_mutasi') === 'MASUK')>Tambah Stok (+)</option>
          <option value="KOREKSI" @selected(old('jenis_mutasi') === 'KOREKSI')>Atur Ulang Stok (=)</option>
        </select>
      </div>

      <div class="field-group">
        <label for="jumlah">Jumlah Unit</label>
        <input
          id="jumlah"
          name="jumlah"
          type="number"
          min="0"
          class="input-control"
          value="{{ old('jumlah', 10) }}"
          required
        />
      </div>

      <div class="field-group">
        <label for="batas_minimum">Batas Minimum (Opsional)</label>
        <input
          id="batas_minimum"
          name="batas_minimum"
          type="number"
          min="0"
          class="input-control"
          value="{{ old('batas_minimum') }}"
          placeholder="Tetap"
        />
      </div>

      <div class="field-group">
        <label for="keterangan">Keterangan</label>
        <input
          id="keterangan"
          name="keterangan"
          type="text"
          class="input-control"
          value="{{ old('keterangan') }}"
          placeholder="Contoh: Restok gelombang 1"
        />
      </div>

      <div class="field-group">
        <button type="submit" class="btn-submit">Simpan Stok</button>
      </div>
    </form>
  </section>

  {{-- Tabel Daftar Stok Seragam --}}
  <section class="card">
    <div class="toolbar-row">
      <div>
        <h2 class="section-title">Daftar Stok Seragam</h2>
      </div>

      <form action="{{ route('admin.stok.index') }}" method="GET" class="filter-form">
        <input
          type="text"
          name="q"
          class="input-control"
          value="{{ $search }}"
          placeholder="Cari jenis atau ukuran..."
        />
        <select name="status" class="select-control">
          <option value="">Semua Status</option>
          <option value="AMAN" @selected($statusFilter === 'AMAN')>Aman</option>
          <option value="MENIPIS" @selected($statusFilter === 'MENIPIS')>Menipis</option>
          <option value="HABIS" @selected($statusFilter === 'HABIS')>Habis</option>
        </select>
        <button type="submit" class="btn-submit">Filter</button>
        @if ($search !== '' || $statusFilter !== '')
          <a href="{{ route('admin.stok.index') }}" class="btn-secondary">Reset</a>
        @endif
      </form>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Jenis Seragam</th>
            <th>Ukuran</th>
            <th>Stok Tersedia</th>
            <th>Stok Minimum</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($stocks as $item)
            <tr>
              <td>SR-{{ str_pad((string) $item->stok_id, 3, '0', STR_PAD_LEFT) }}</td>
              <td><strong>{{ $item->nama_kategori }}</strong></td>
              <td>{{ $item->kode_ukuran }}</td>
              <td>{{ number_format($item->jumlah_stok, 0, ',', '.') }}</td>
              <td>{{ number_format($item->batas_minimum, 0, ',', '.') }}</td>
              <td>
                @if ($item->status_stok === 'AMAN')
                  <span class="pill pill-success">Aman</span>
                @elseif ($item->status_stok === 'MENIPIS')
                  <span class="pill pill-warning">Menipis</span>
                @else
                  <span class="pill pill-danger">Habis</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align: center; color: #667085; padding: 24px;">
                Data stok tidak ditemukan.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <p class="tips-note">
      Tips: stok berkurang otomatis setelah transaksi pengambilan dikonfirmasi.
    </p>
  </section>
@endsection