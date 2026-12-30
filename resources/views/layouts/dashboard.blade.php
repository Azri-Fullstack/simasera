<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'SIMASERA')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="{{ asset('css/dasboard.css') }}" />
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <div class="sidebar-brand">
        <div class="sidebar-brand-row">
          <img src="{{ asset('img/logo CWE.png') }}" alt="Logo CWE" class="sidebar-logo" />
          <span class="sidebar-title">SIMASERA</span>
        </div>
        <p class="sidebar-sub">Sistem Informasi Manajemen Seragam</p>
      </div>

      <nav class="sidebar-nav">
        @yield('sidebar-menu')
      </nav>

      <div class="sidebar-footer">
        <div class="user-box">
          <div class="avatar-circle">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
          </div>
          <div class="user-meta">
            <div class="user-name">{{ auth()->user()->name }}</div>
            <div class="user-sub">
              {{ auth()->user()->role === 'mahasiswa' ? 'NIM: ' . auth()->user()->username : auth()->user()->email }}
            </div>
          </div>
        </div>

        <form action="{{ route('logout') }}" method="POST">
          @csrf
          <button type="submit" class="btn-logout">Keluar</button>
        </form>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <div>
          <h1 class="page-title">@yield('page-title')</h1>
          <p class="page-subtitle">@yield('page-subtitle')</p>
        </div>
        @yield('topbar-right')
      </header>

      @yield('content')
    </main>
  </div>
</body>
</html>