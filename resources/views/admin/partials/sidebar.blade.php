<a
  href="{{ route('admin.dashboard') }}"
  class="nav-item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
>
  <span class="nav-icon">◫</span>
  <span>Dashboard</span>
</a>
<a
  href="{{ route('admin.mahasiswa.index') }}"
  class="nav-item {{ request()->routeIs('admin.mahasiswa.*') ? 'is-active' : '' }}"
>
  <span class="nav-icon">♙</span>
  <span>Data Mahasiswa</span>
</a>
<a
  href="{{ route('admin.seragam.index') }}"
  class="nav-item {{ request()->routeIs('admin.seragam.*') ? 'is-active' : '' }}"
>
  <span class="nav-icon">♧</span>
  <span>Data Seragam</span>
</a>
<a
  href="{{ route('admin.stok.index') }}"
  class="nav-item {{ request()->routeIs('admin.stok.*') ? 'is-active' : '' }}"
>
  <span class="nav-icon">▦</span>
  <span>Stok Seragam</span>
</a>
<a
  href="{{ route('admin.pengambilan.index') }}"
  class="nav-item {{ request()->routeIs('admin.pengambilan.*') ? 'is-active' : '' }}"
>
  <span class="nav-icon">✓</span>
  <span>Pengambilan Seragam</span>
</a>
<a href="#" class="nav-item"><span class="nav-icon">▤</span><span>Laporan</span></a>
<a href="#" class="nav-item"><span class="nav-icon">⚙</span><span>Pengaturan</span></a>