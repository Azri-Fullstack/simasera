@extends('layouts.dashboard')

@section('title', 'SIMASERA - Pengambilan Seragam')
@section('page-title', 'Pengambilan Seragam & Verifikasi QR')
@section('page-subtitle', 'Scan QR atau masukkan NIM mahasiswa untuk memvalidasi hak dan mencatat penyerahan seragam.')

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

  @if ($lookupError)
    <div class="alert-error">{{ $lookupError }}</div>
  @endif

  <div class="split-grid">
    {{-- Panel Kiri: Pencarian NIM / Token QR & Biodata Mahasiswa --}}
    <section class="card">
      <h2 class="section-title">Cari Mahasiswa / Scan Tiket QR</h2>
      <p class="section-sub">Masukkan NIM (mis. 202515001) atau pindai Token QR (SMSR-...)</p>

      <form action="{{ route('admin.pengambilan.index') }}" method="GET" class="filter-form" style="margin-top: 14px;">
        <input
          type="text"
          name="kode"
          class="input-control"
          style="flex: 1;"
          value="{{ $kode }}"
          placeholder="Masukkan NIM atau Token QR..."
          autofocus
          required
        />
        <button type="submit" class="btn-submit">Cari Tiket</button>
        @if ($kode !== '')
          <a href="{{ route('admin.pengambilan.index') }}" class="btn-secondary">Reset</a>
        @endif
      </form>

      @if ($mahasiswa)
        <div class="bio-list">
          <div>
            <div class="bio-label">NIM</div>
            <div class="bio-value">{{ $mahasiswa->nim }}</div>
          </div>
          <div>
            <div class="bio-label">Nama Mahasiswa</div>
            <div class="bio-value">{{ $mahasiswa->nama_mahasiswa }}</div>
          </div>
          <div>
            <div class="bio-label">Program Studi</div>
            <div class="bio-value">{{ $mahasiswa->nama_prodi }}</div>
          </div>
          <div>
            <div class="bio-label">Kelas / Angkatan</div>
            <div class="bio-value">{{ $mahasiswa->kelas }} ({{ $mahasiswa->angkatan }})</div>
          </div>
          <div>
            <div class="bio-label">Token QR</div>
            <div class="bio-value"><code>{{ $mahasiswa->token_qr ?? '-' }}</code></div>
          </div>
          <div>
            <div class="bio-label">Status QR</div>
            <div class="bio-value">
              @if ($mahasiswa->qr_aktif)
                <span class="pill pill-success">QR Valid & Aktif</span>
              @else
                <span class="pill pill-danger">QR Nonaktif</span>
              @endif
            </div>
          </div>
        </div>
      @else
        <div style="margin-top: 18px; padding: 20px; border: 1px dashed #cbd5e1; border-radius: 10px; color: #64748b; text-align: center; font-size: 13px;">
          Belum ada mahasiswa dipilih. Gunakan data NIM / Token QR dari menu <strong>Data Mahasiswa</strong> untuk verifikasi.
        </div>
      @endif
    </section>

    {{-- Panel Kanan: Checklist Hak Seragam & Konfirmasi --}}
    <section class="card">
      <h2 class="section-title">Detail Hak & Konfirmasi Penyerahan</h2>
      <p class="section-sub">Pilih seragam yang diserahkan hari ini. Stok berkurang otomatis setelah konfirmasi.</p>

      @if ($mahasiswa && $hakItems->isNotEmpty())
        <form action="{{ route('admin.pengambilan.confirm') }}" method="POST">
          @csrf
          <input type="hidden" name="nim" value="{{ $mahasiswa->nim }}" />

          <div class="pick-list">
            @foreach ($hakItems as $idx => $item)
              @php
                $selesai = (int) $item->sisa_hak <= 0;
                $stokKategori = $stokMap->get($item->kategori_id, collect());
              @endphp

              <div class="pick-row {{ $selesai ? 'is-done' : '' }}">
                <input type="hidden" name="items[{{ $idx }}][hak_id]" value="{{ $item->hak_id }}" />

                <div>
                  <input
                    type="checkbox"
                    name="items[{{ $idx }}][ambil]"
                    value="1"
                    @disabled($selesai)
                  />
                </div>

                <div>
                  <strong>{{ $item->nama_kategori }}</strong>
                  <div style="font-size: 12px; color: #64748b;">
                    Hak: {{ $item->jumlah_hak }} | Diambil: {{ $item->jumlah_diambil }} | Sisa: <strong>{{ $item->sisa_hak }}</strong>
                  </div>
                </div>

                <div>
                  @if ($item->ukuran_id)
                    <input type="hidden" name="items[{{ $idx }}][ukuran_id]" value="{{ $item->ukuran_id }}" />
                    <span class="pill pill-info">Ukuran {{ $item->kode_ukuran }}</span>
                  @else
                    <select name="items[{{ $idx }}][ukuran_id]" class="select-control" @disabled($selesai)>
                      <option value="">-- Pilih Ukuran --</option>
                      @foreach ($stokKategori as $st)
                        <option value="{{ $st->ukuran_id }}" @disabled($st->jumlah_stok <= 0)>
                          {{ $st->kode_ukuran }} (Stok: {{ $st->jumlah_stok }})
                        </option>
                      @endforeach
                    </select>
                  @endif
                </div>

                <div>
                  @if ($selesai)
                    <span class="pill pill-success">Sudah Diterima</span>
                  @else
                    <input
                      type="number"
                      name="items[{{ $idx }}][jumlah]"
                      min="1"
                      max="{{ $item->sisa_hak }}"
                      value="1"
                      class="input-control"
                      style="width: 72px;"
                    />
                  @endif
                </div>
              </div>
            @endforeach
          </div>

          <div class="field-group" style="margin-bottom: 14px;">
            <label for="catatan">Catatan Petugas (Opsional)</label>
            <input
              id="catatan"
              name="catatan"
              type="text"
              class="input-control"
              value="{{ old('catatan') }}"
              placeholder="Contoh: Diserahkan langsung di Loket 1"
            />
          </div>

          <button type="submit" class="btn-submit">Simpan & Konfirmasi Penyerahan</button>
        </form>
      @elseif ($mahasiswa)
        <div style="margin-top: 18px; color: #64748b; font-size: 13.5px;">
          Mahasiswa ini belum memiliki alokasi hak seragam di tabel <code>hak_seragam_mahasiswa</code>.
        </div>
      @else
        <div style="margin-top: 18px; padding: 28px; border: 1px dashed #cbd5e1; border-radius: 10px; color: #64748b; text-align: center; font-size: 13px;">
          Daftar seragam yang berhak diambil akan muncul di sini setelah tiket/NIM ditemukan.
        </div>
      @endif
    </section>
  </div>

  {{-- Riwayat Transaksi Pengambilan Terbaru --}}
  <section class="card">
    <div class="table-header">
      <div>
        <h2 class="section-title">Riwayat Transaksi Pengambilan Terbaru</h2>
        <p class="section-sub">Menampilkan 10 transaksi terakhir beserta opsi pembatalan (pengembalian stok)</p>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Mahasiswa</th>
            <th>Rincian Seragam</th>
            <th>Petugas</th>
            <th>Waktu Konfirmasi</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($recentTransactions as $trx)
            <tr>
              <td>#{{ $trx->transaksi_id }}</td>
              <td>
                <strong>{{ $trx->nama_mahasiswa }}</strong><br />
                <span style="font-size: 12px; color: #667085;">NIM: {{ $trx->nim }}</span>
              </td>
              <td>{{ $trx->rincian ?? '-' }}</td>
              <td>{{ $trx->nama_admin }}</td>
              <td>{{ $trx->waktu_konfirmasi ?? $trx->waktu_scan }}</td>
              <td>
                @if ($trx->status_transaksi === 'DIKONFIRMASI')
                  <span class="pill pill-success">Dikonfirmasi</span>
                @elseif ($trx->status_transaksi === 'DIBATALKAN')
                  <span class="pill pill-danger">Dibatalkan</span>
                @else
                  <span class="pill pill-warning">Draft</span>
                @endif
              </td>
              <td>
                @if ($trx->status_transaksi === 'DIKONFIRMASI')
                  <form
                    action="{{ route('admin.pengambilan.cancel', $trx->transaksi_id) }}"
                    method="POST"
                    onsubmit="return confirm('Batalkan transaksi #{{ $trx->transaksi_id }} dan kembalikan stok?')"
                  >
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-sm">Batalkan</button>
                  </form>
                @else
                  <span style="color: #94a3b8; font-size: 12px;">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align: center; color: #667085; padding: 24px;">
                Belum ada transaksi pengambilan seragam.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection