# SIMASERA (Sistem Informasi Manajemen Seragam)

Politeknik Kelapa Sawit Citra Widya Edukasi — Kelompok 1

## Syarat Aplikasi di Laptop Anggota

- PHP **minimal 8.3** (gunakan XAMPP terbaru / Laragon)
- Composer & GitHub Desktop
- MySQL / MariaDB (XAMPP)

## Cara Menjalankan Proyek Pertama Kali (Setelah Clone)

1. Buka terminal di dalam folder `simasera`, lalu jalankan:
    ```powershell
    composer install
    copy .env.example .env
    php artisan key:generate
    ```
2. Buka file `.env`, ubah bagian database menjadi:
    ```env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=simasera
    DB_USERNAME=root
    DB_PASSWORD=
    ```
3. Nyalakan MySQL di XAMPP, buat database `simasera` di `http://localhost/phpmyadmin`, lalu **Import** file `database/sql/simasera.sql`.
4. Jalankan server:
    ```powershell
    php artisan serve
    ```
    Buka `http://127.0.0.1:8000`.

## Peta Folder Kerja (Wajib Dipatuhi Agar Tidak Bentrok)

Jangan mengubah folder lain (`vendor`, `config`, `bootstrap`, `storage`, `routes/web.php`)!
Cukup bekerja di area tugas masing-masing:

- **Tim Bagian Mahasiswa:**
    - Controller: `app/Http/Controllers/Mahasiswa/`
    - Tampilan Blade: `resources/views/mahasiswa/`
    - Route URL: `routes/mahasiswa.php`
    - CSS tambahan (jika perlu): `public/css/mahasiswa.css`
- **Tim Bagian Admin:**
    - Controller: `app/Http/Controllers/Admin/`
    - Tampilan Blade: `resources/views/admin/`
    - Route & CSS Admin: dikoordinasikan dengan ketua tim.

## Aturan GitHub

1. **Dilarang push langsung ke branch `main`.**
2. Setiap mengerjakan fitur baru, buat branch masing-masing (contoh: `fitur-pengajuan-mhs`).
3. Sebelum mulai ngoding, selalu klik **Fetch / Pull** dari `main`.
4. Setelah selesai, **Commit → Push → Create Pull Request** ke `main`.
