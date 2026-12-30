<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SIMASERA - Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap"
      rel="stylesheet"
    />
   <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="{{ asset('script.js') }}" defer></script>
  </head>
  <body>
    <header class="brand">
       <img src="{{ asset('img/logo CWE.png') }}" alt="Logo Politeknik Citra Widya Edukasi" class="brand-logo">
      <div class="brand-text">
        <span class="brand-title">POLITEKNIK</span>
        <span class="brand-sub">CITRA WIDYA EDUKASI</span>
      </div>
    </header>

    <main class="hero">
      <h1 class="hero-title">SIMASERA</h1>
      <p class="hero-subtitle">Sistem Informasi Manajemen Seragam</p>
      <p class="hero-desc">
        Pengambilan seragam kini lebih mudah, cepat, dan terorganisir
      </p>
    </main>

    <section class="login-card">
      <div class="card-icon" aria-hidden="true">
        <svg
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <circle cx="12" cy="8" r="4" />
          <path d="M4 21c0-3.9 3.6-7 8-7s8 3.1 8 7" />
        </svg>
      </div>

      <h2 class="card-title">Selamat Datang</h2>
      <p class="card-subtitle">Masuk ke akun SIMASERA</p>

      <form class="login-form" action="{{ route('login.submit') }}" method="POST" novalidate>
        @csrf

        <div class="input-group">
          <label for="username">NIM / Username</label>
          <input
            id="username"
            name="username"
            type="text"
            value="{{ old('username') }}"
            placeholder="Masukkan NIM atau username"
            autocomplete="username"
            required
          />
        </div>

        <div class="input-group">
          <label for="password">Password</label>
          <input
            id="password"
            name="password"
            type="password"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          />
        </div>

        <label class="remember">
          <input type="checkbox" name="remember" value="1" @checked(old('remember')) />
          <span>Ingat saya</span>
        </label>

        <button class="btn-login" type="submit">Masuk</button>

        @if ($errors->any())
          <p class="form-message is-error" id="login-message" role="alert" aria-live="polite">
            {{ $errors->first() }}
          </p>
        @elseif (session('status'))
          <p class="form-message is-info" id="login-message" role="status" aria-live="polite">
            {{ session('status') }}
          </p>
        @else
          <p
            class="form-message"
            id="login-message"
            role="status"
            aria-live="polite"
            hidden
          ></p>
        @endif
      </form>

      <p class="card-footer">Gunakan NIM (Mahasiswa) atau Username (Petugas/Admin)</p>
    </section>

    <p class="credit">
      Dibuatkan untuk distribusi yang lebih mudah, cepat, dan tepat
    </p>
  </body>
</html>
