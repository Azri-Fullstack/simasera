@extends('layouts.dashboard')

@section('title', 'SIMASERA - Data Seragam')
@section('page-title', 'Data Seragam')
@section('page-subtitle', 'Katalog jenis seragam kampus dan aturan hak per angkatan.')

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

  {{-- Form Tambah Jenis Seragam --}}
  <section class="card" style="margin-bottom: 22px;">
    <h2 class="section-title">+ Tambah Jenis Seragam</h2>
    <p class="section-sub">Jenis seragam baru otomatis dibuatkan slot ukuran (S–XXL) pada menu Stok Seragam.</p>

    <form action="{{ route('admin.seragam.store') }}" method="POST" class="form-grid-inline">
      @csrf
      <div class="field-group">
        <label for="nama_kategori">Nama Seragam</label>
        <input
          id="nama_kategori"
          name="nama_kategori"
          type="text"
          class="input-control"
          value="{{ old('nama_kategori') }}"
          placeholder="Contoh: Baju Batik Kampus"
          required
        />
      </div>

      <div class="field-group">
        <label for="deskripsi">Deskripsi / Kelengkapan</label>
        <input
          id="deskripsi"
          name="deskripsi"
          type="text"
          class="input-control"
          value="{{ old('deskripsi') }}"
          placeholder="Contoh: Kemeja batik resmi + pin"
        />
      </div>

      <div class="field-group">
        <label for="batas_minimum">Batas Minimum Stok Awal</label>
        <input
          id="batas_minimum"
          name="batas_minimum"
          type="number"
          min="0"
          class="input-control"
          value="{{ old('batas_minimum', 20) }}"
        />
      </div>

      <div class="field-group">
        <button type="submit" class="btn-submit">Simpan Seragam</button>
      </div>
    </form>
  </section>

  {{-- Tabel Katalog Seragam --}}
  <section class="card" style="margin-bottom: 22px;">
    <div class="table-header">
      <div>
        <h2 class="section-title">Katalog Data Seragam</h2>
        <p class="section-sub">Daftar jenis seragam yang tersedia dalam sistem SIMASERA</p>
      </div>
      <a href="{{ route('admin.stok.index') }}" class="link-more">Kelola Stok per Ukuran →</a>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Seragam</th>
            <th>Deskripsi / Kelengkapan</th>
            <th>Total Stok</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($seragams as $item)
                        <tr>
              <td>SRG-{{ str_pad((string) $item->kategori_id, 3, '0', STR_PAD_LEFT) }}</td>
              <td colspan="2">
                <form action="{{ route('admin.seragam.update', $item->kategori_id) }}" method="POST" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                  @csrf
                  @method('PUT')
                  <input
                    type="text"
                    name="nama_kategori"
                    value="{{ $item->nama_kategori }}"
                    class="input-control"
                    style="min-width: 170px;"
                    required
                  />
                  <input
                    type="text"
                    name="deskripsi"
                    value="{{ $item->deskripsi }}"
                    class="input-control"
                    style="flex:1; min-width: 180px;"
                    placeholder="Deskripsi..."
                  />
                  <button type="submit" class="btn-sm">Simpan</button>
                </form>
              </td>
              <td>{{ number_format($item->total_stok, 0, ',', '.') }} unit ({{ $item->jumlah_ukuran }} ukuran)</td>
              <td>
                @if ($item->is_aktif)
                  <span class="pill pill-success">Aktif</span>
                @else
                  <span class="pill pill-danger">Nonaktif</span>
                @endif
              </td>
              <td>
                <div class="action-group">
                  <a href="{{ route('admin.stok.index', ['q' => $item->nama_kategori]) }}" class="btn-sm">
                    Cek Stok
                  </a>
                  <form action="{{ route('admin.seragam.toggle', $item->kategori_id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-sm">
                      {{ $item->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align: center; color: #667085; padding: 24px;">
                Belum ada data seragam.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  {{-- Aturan Hak Seragam per Angkatan --}}
  <section class="card">
    <h2 class="section-title">Aturan Hak Seragam per Angkatan</h2>
    <p class="section-sub">Menentukan jumlah hak seragam otomatis saat data mahasiswa baru ditambahkan.</p>

    <form action="{{ route('admin.seragam.aturan') }}" method="POST" class="form-grid-inline" style="margin-bottom: 18px;">
      @csrf
      <div class="field-group">
        <label for="angkatan_id">Angkatan</label>
        <select id="angkatan_id" name="angkatan_id" class="select-control" required>
          @foreach ($angkatans as $ang)
            <option value="{{ $ang->angkatan_id }}">{{ $ang->tahun }}</option>
          @endforeach
        </select>
      </div>

      <div class="field-group">
        <label for="aturan_kategori_id">Jenis Seragam</label>
        <select id="aturan_kategori_id" name="kategori_id" class="select-control" required>
          @foreach ($seragams->where('is_aktif', 1) as $item)
            <option value="{{ $item->kategori_id }}">{{ $item->nama_kategori }}</option>
          @endforeach
        </select>
      </div>

      <div class="field-group">
        <label for="jumlah_hak">Jumlah Hak (Unit)</label>
        <input id="jumlah_hak" name="jumlah_hak" type="number" min="0" value="1" class="input-control" required />
      </div>

      <div class="field-group">
        <button type="submit" class="btn-submit">Simpan Aturan</button>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Angkatan</th>
            <th>Jenis Seragam</th>
            <th>Jumlah Hak</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($aturans as $at)
            <tr>
              <td><strong>{{ $at->tahun }}</strong></td>
              <td>{{ $at->nama_kategori }}</td>
              <td>{{ $at->jumlah_hak === null ? 'Belum ditentukan' : $at->jumlah_hak . ' unit' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="3" style="text-align: center; color: #667085; padding: 18px;">
                Belum ada aturan khusus (jika kosong, mahasiswa baru otomatis diberi hak 1 unit per seragam aktif).
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection