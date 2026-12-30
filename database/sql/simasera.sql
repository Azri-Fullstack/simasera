-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 30 Des 2026 pada 17.12
-- Versi server: 10.11.19-MariaDB
-- Versi PHP: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `simasera`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `nama_admin` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `angkatan`
--

CREATE TABLE `angkatan` (
  `angkatan_id` int(11) NOT NULL,
  `tahun` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `angkatan`
--

INSERT INTO `angkatan` (`angkatan_id`, `tahun`) VALUES
(1, 2023),
(2, 2024),
(3, 2025),
(4, 2026);

-- --------------------------------------------------------

--
-- Struktur dari tabel `aturan_hak_seragam`
--

CREATE TABLE `aturan_hak_seragam` (
  `aturan_id` int(11) NOT NULL,
  `angkatan_id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `jumlah_hak` int(11) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_transaksi_pengambilan`
--

CREATE TABLE `detail_transaksi_pengambilan` (
  `detail_id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `hak_id` int(11) NOT NULL,
  `stok_id` int(11) NOT NULL,
  `jumlah_diambil` int(11) NOT NULL
) ;

--
-- Trigger `detail_transaksi_pengambilan`
--
DELIMITER $$
CREATE TRIGGER `trg_cek_kesesuaian_detail_pengambilan` BEFORE INSERT ON `detail_transaksi_pengambilan` FOR EACH ROW BEGIN
    DECLARE v_hak_kat INT;
    DECLARE v_hak_ukr INT;
    DECLARE v_stok_kat INT;
    DECLARE v_stok_ukr INT;

    SELECT kategori_id, ukuran_id
      INTO v_hak_kat, v_hak_ukr
      FROM hak_seragam_mahasiswa
     WHERE hak_id = NEW.hak_id;

    SELECT kategori_id, ukuran_id
      INTO v_stok_kat, v_stok_ukr
      FROM stok_seragam
     WHERE stok_id = NEW.stok_id;

    IF v_hak_kat <> v_stok_kat THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Kategori seragam pada stok tidak sesuai dengan hak mahasiswa.';
    END IF;

    IF v_hak_ukr IS NOT NULL AND v_hak_ukr <> v_stok_ukr THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ukuran seragam pada stok tidak sesuai dengan pilihan mahasiswa.';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hak_seragam_mahasiswa`
--

CREATE TABLE `hak_seragam_mahasiswa` (
  `hak_id` int(11) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `ukuran_id` int(11) DEFAULT NULL,
  `jumlah_hak` int(11) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal_angkatan`
--

CREATE TABLE `jadwal_angkatan` (
  `jadwal_id` int(11) NOT NULL,
  `angkatan_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal_pengambilan`
--

CREATE TABLE `jadwal_pengambilan` (
  `jadwal_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `judul_pengumuman` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `lokasi_pengambilan` varchar(150) NOT NULL,
  `status_jadwal` enum('DRAFT','AKTIF','SELESAI','DIBATALKAN') NOT NULL DEFAULT 'DRAFT'
) ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_seragam`
--

CREATE TABLE `kategori_seragam` (
  `kategori_id` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kategori_seragam`
--

INSERT INTO `kategori_seragam` (`kategori_id`, `nama_kategori`, `deskripsi`, `is_aktif`) VALUES
(1, 'Jas Almamater', 'Jas almamater resmi Politeknik CWE', 1),
(2, 'Kemeja PDH', 'Pakaian Dinas Harian mahasiswa', 1),
(3, 'Seragam PDL Lapangan', 'Pakaian Dinas Lapangan praktik kebun/pabrik', 1),
(4, 'Baju Olahraga', 'Seragam kegiatan olahraga kampus', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan_distribusi`
--

CREATE TABLE `laporan_distribusi` (
  `laporan_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `jadwal_id` int(11) DEFAULT NULL,
  `judul_laporan` varchar(150) NOT NULL,
  `periode_mulai` date NOT NULL,
  `periode_selesai` date NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `nim` varchar(20) NOT NULL,
  `nama_mahasiswa` varchar(100) NOT NULL,
  `prodi_id` int(11) NOT NULL,
  `kelas` varchar(20) NOT NULL,
  `angkatan_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_12_13_000001_add_username_and_role_to_users_table', 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `mutasi_stok`
--

CREATE TABLE `mutasi_stok` (
  `mutasi_id` int(11) NOT NULL,
  `stok_id` int(11) NOT NULL,
  `detail_id` int(11) DEFAULT NULL,
  `admin_id` int(11) NOT NULL,
  `jenis_mutasi` enum('MASUK','KELUAR','KOREKSI') NOT NULL,
  `jumlah_perubahan` int(11) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_studi`
--

CREATE TABLE `program_studi` (
  `prodi_id` int(11) NOT NULL,
  `nama_prodi` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `program_studi`
--

INSERT INTO `program_studi` (`prodi_id`, `nama_prodi`) VALUES
(2, 'Budidaya Perkebunan Kelapa Sawit'),
(4, 'Manajemen Agribisnis'),
(3, 'Teknologi Pengolahan Hasil Perkebunan'),
(1, 'Teknologi Rekayasa Perangkat Lunak');

-- --------------------------------------------------------

--
-- Struktur dari tabel `qr_code_mahasiswa`
--

CREATE TABLE `qr_code_mahasiswa` (
  `qr_id` int(11) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `token_qr` varchar(64) NOT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('3i3aiX7NoBotiFklVh74OUtsA1ks91uOetrH10Zk', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJkSWFEb2lPUGRhNTNRRmhaamJVMTNwdExoTmFJdjU0eHlTaWY0ZDE0IiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9fQ==', 1797313702),
('kIpWdg6babfvYNTINaTrSESLRHl3QRJW6MhaKPWM', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJ4T2dxbTFUZGZvcTYybENLN2h1RHJyUTB2VVVWNEdKNkpqSU9WRWhYIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hZG1pblwvZGFzaGJvYXJkIiwicm91dGUiOiJhZG1pbi5kYXNoYm9hcmQifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiI5NDNjODQ5NTYzODQzNzczODAxZDI4M2Y0MmJlYmUwMTRlOTNmZjJiYzg5ODRmMGRhZTBlZTUxNWU2Y2VhZTVmIn0=', 1797489227),
('oamgxKvxC44VpVzJmsal2IynVNuXycCpIo1dxaEh', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJxcGI0STVrYXMwa0tEUHNhVXVPUHN1Qll3bUpXU1o1UUhldk1MR2lFIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hZG1pblwvZGFzaGJvYXJkIiwicm91dGUiOiJhZG1pbi5kYXNoYm9hcmQifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiI5NDNjODQ5NTYzODQzNzczODAxZDI4M2Y0MmJlYmUwMTRlOTNmZjJiYzg5ODRmMGRhZTBlZTUxNWU2Y2VhZTVmIn0=', 1797401033),
('p0aCESa26H0rYGJIALz06W0swETrNTwebYieHJMg', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJhSVJEbUl3NDhjOUM2eHhXakpVQ1o1bW5tMFZiMWZsVU04TGNjZDdPIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hZG1pblwvZGFzaGJvYXJkIiwicm91dGUiOiJhZG1pbi5kYXNoYm9hcmQifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiI5NDNjODQ5NTYzODQzNzczODAxZDI4M2Y0MmJlYmUwMTRlOTNmZjJiYzg5ODRmMGRhZTBlZTUxNWU2Y2VhZTVmIn0=', 1797158747),
('QxruAFj3kxaSFkAFibUFLbtlpRQbE7NrSppznszH', 1, '127.0.0.1', 'Symfony', 'eyJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwiX3Rva2VuIjoieUJGRGpiQWxOVWlMTkdteHVTYUhWV05PRTB2NEc5UXRJd1NoajVCZSIsInBhc3N3b3JkX2hhc2hfd2ViIjoiOTQzYzg0OTU2Mzg0Mzc3MzgwMWQyODNmNDJiZWJlMDE0ZTkzZmYyYmM4OTg0ZjBkYWUwZWU1MTVlNmNlYWU1ZiIsIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwOlwvXC9sb2NhbGhvc3RcL2FkbWluXC9kYXRhLXNlcmFnYW0iLCJyb3V0ZSI6ImFkbWluLnNlcmFnYW0uaW5kZXgifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1798644075),
('u7fEWr4q2vZPHnwVo3ULKKOEAx7iDTPILW263ngO', 1, '127.0.0.1', 'Symfony', 'eyJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwiX3Rva2VuIjoiQVhEYU5JQ1IwRnhXR0hYeVh1cFp4UzczdTFwYzNONXVVZjlzQ21ZSCIsInBhc3N3b3JkX2hhc2hfd2ViIjoiOTQzYzg0OTU2Mzg0Mzc3MzgwMWQyODNmNDJiZWJlMDE0ZTkzZmYyYmM4OTg0ZjBkYWUwZWU1MTVlNmNlYWU1ZiIsIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwOlwvXC9sb2NhbGhvc3RcL2FkbWluXC9kYXNoYm9hcmQiLCJyb3V0ZSI6ImFkbWluLmRhc2hib2FyZCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1798642896),
('Vw1iiHNjTOawQ9sdha2Q0mHqAF51ReF4t1JPdW5i', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJmNElDQmRCdXcxU0d2dWZvaFRSN3RVamRZRVY3RlVoRFhFZjV1ZUxzIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hZG1pblwvZGF0YS1zZXJhZ2FtIiwicm91dGUiOiJhZG1pbi5zZXJhZ2FtLmluZGV4In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiOTQzYzg0OTU2Mzg0Mzc3MzgwMWQyODNmNDJiZWJlMDE0ZTkzZmYyYmM4OTg0ZjBkYWUwZWU1MTVlNmNlYWU1ZiJ9', 1798644955),
('ZwWZdUalo2h9N7Wx9uNV4YqCQk4nuw2N9i7D3Zti', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiI3VnBsQUVWc1RRd1BjVGFURlloYzRHVGQ0OG5IdGdvbzZEa21XWDEzIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9sb2dpbiIsInJvdXRlIjpudWxsfSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1795880352);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stok_seragam`
--

CREATE TABLE `stok_seragam` (
  `stok_id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `ukuran_id` int(11) NOT NULL,
  `jumlah_stok` int(11) NOT NULL DEFAULT 0,
  `batas_minimum` int(11) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data untuk tabel `stok_seragam`
--

INSERT INTO `stok_seragam` (`stok_id`, `kategori_id`, `ukuran_id`, `jumlah_stok`, `batas_minimum`, `updated_at`) VALUES
(1, 4, 3, 100, 20, '2026-12-17 12:36:45'),
(2, 1, 3, 100, 20, '2026-12-17 12:36:45'),
(3, 2, 3, 100, 20, '2026-12-17 12:36:45'),
(4, 3, 3, 100, 20, '2026-12-17 12:36:45'),
(5, 4, 2, 100, 20, '2026-12-17 12:36:45'),
(6, 1, 2, 100, 20, '2026-12-17 12:36:45'),
(7, 2, 2, 100, 20, '2026-12-17 12:36:45'),
(8, 3, 2, 100, 20, '2026-12-17 12:36:45'),
(9, 4, 1, 100, 20, '2026-12-17 12:36:45'),
(10, 1, 1, 100, 20, '2026-12-17 12:36:45'),
(11, 2, 1, 100, 20, '2026-12-17 12:36:45'),
(12, 3, 1, 100, 20, '2026-12-17 12:36:45'),
(13, 4, 4, 100, 20, '2026-12-17 12:36:45'),
(14, 1, 4, 100, 20, '2026-12-17 12:36:45'),
(15, 2, 4, 100, 20, '2026-12-17 12:36:45'),
(16, 3, 4, 100, 20, '2026-12-17 12:36:45'),
(17, 4, 5, 100, 20, '2026-12-17 12:36:45'),
(18, 1, 5, 100, 20, '2026-12-17 12:36:45'),
(19, 2, 5, 100, 20, '2026-12-17 12:36:45'),
(20, 3, 5, 100, 20, '2026-12-17 12:36:45');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi_pengambilan`
--

CREATE TABLE `transaksi_pengambilan` (
  `transaksi_id` int(11) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `jadwal_id` int(11) DEFAULT NULL,
  `status_transaksi` enum('DRAFT','DIKONFIRMASI','DIBATALKAN') NOT NULL DEFAULT 'DRAFT',
  `waktu_scan` datetime NOT NULL DEFAULT current_timestamp(),
  `waktu_konfirmasi` datetime DEFAULT NULL,
  `catatan` text DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `ukuran_seragam`
--

CREATE TABLE `ukuran_seragam` (
  `ukuran_id` int(11) NOT NULL,
  `kode_ukuran` varchar(5) NOT NULL,
  `urutan` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ukuran_seragam`
--

INSERT INTO `ukuran_seragam` (`ukuran_id`, `kode_ukuran`, `urutan`) VALUES
(1, 'S', 1),
(2, 'M', 2),
(3, 'L', 3),
(4, 'XL', 4),
(5, 'XXL', 5);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `email_verified_at`, `password`, `role`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Administrator SIMASERA', 'admin', 'admin@simasera.test', NULL, '$2y$12$4YNPmCRZvrr9zXijg/0RoequfokPiZbR9SbDLADlNml.nC0Jc5G7O', 'admin', 1, NULL, '2026-12-13 03:37:17', '2026-12-13 03:37:17'),
(2, 'Petugas Distribusi', 'petugas', 'petugas@simasera.test', NULL, '$2y$12$Ltpr9w1eMYF.ItHpjyJXv.AuPO5o0UZDQFGme.zAVquw2AMYRl1iO', 'petugas', 1, NULL, '2026-12-13 03:37:17', '2026-12-13 03:37:17'),
(3, 'Ahmad Azri Al Ikhsan', '202515001', '202515001@student.cwe.ac.id', NULL, '$2y$12$Em3hJk2SbHKEakIjH2161OLwhiaGRor8cmtuPHLV1Nbnwe1lKz5dS', 'mahasiswa', 1, NULL, '2026-12-13 03:37:17', '2026-12-13 03:37:17');

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `v_status_hak_mahasiswa`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `v_status_hak_mahasiswa` (
`hak_id` int(11)
,`nim` varchar(20)
,`nama_mahasiswa` varchar(100)
,`kategori_id` int(11)
,`nama_kategori` varchar(50)
,`ukuran_id` int(11)
,`kode_ukuran` varchar(5)
,`jumlah_hak` int(11)
,`jumlah_diambil` decimal(32,0)
,`sisa_hak` decimal(33,0)
,`status_penerimaan` varchar(14)
);

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `v_status_stok_seragam`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `v_status_stok_seragam` (
`stok_id` int(11)
,`kategori_id` int(11)
,`nama_kategori` varchar(50)
,`ukuran_id` int(11)
,`kode_ukuran` varchar(5)
,`urutan` int(11)
,`jumlah_stok` int(11)
,`batas_minimum` int(11)
,`status_stok` varchar(7)
,`updated_at` datetime
);

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `angkatan`
--
ALTER TABLE `angkatan`
  ADD PRIMARY KEY (`angkatan_id`),
  ADD UNIQUE KEY `tahun` (`tahun`);

--
-- Indeks untuk tabel `aturan_hak_seragam`
--
ALTER TABLE `aturan_hak_seragam`
  ADD PRIMARY KEY (`aturan_id`),
  ADD UNIQUE KEY `uk_aturan_angkatan_kategori` (`angkatan_id`,`kategori_id`),
  ADD KEY `fk_aturan_kategori` (`kategori_id`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `detail_transaksi_pengambilan`
--
ALTER TABLE `detail_transaksi_pengambilan`
  ADD PRIMARY KEY (`detail_id`),
  ADD UNIQUE KEY `uk_detail_transaksi_hak` (`transaksi_id`,`hak_id`),
  ADD KEY `fk_detail_hak` (`hak_id`),
  ADD KEY `fk_detail_stok` (`stok_id`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indeks untuk tabel `hak_seragam_mahasiswa`
--
ALTER TABLE `hak_seragam_mahasiswa`
  ADD PRIMARY KEY (`hak_id`),
  ADD UNIQUE KEY `uk_hak_nim_kategori` (`nim`,`kategori_id`),
  ADD KEY `fk_hak_kategori` (`kategori_id`),
  ADD KEY `fk_hak_ukuran` (`ukuran_id`);

--
-- Indeks untuk tabel `jadwal_angkatan`
--
ALTER TABLE `jadwal_angkatan`
  ADD PRIMARY KEY (`jadwal_id`,`angkatan_id`),
  ADD KEY `fk_ja_angkatan` (`angkatan_id`);

--
-- Indeks untuk tabel `jadwal_pengambilan`
--
ALTER TABLE `jadwal_pengambilan`
  ADD PRIMARY KEY (`jadwal_id`),
  ADD KEY `fk_jadwal_admin` (`admin_id`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kategori_seragam`
--
ALTER TABLE `kategori_seragam`
  ADD PRIMARY KEY (`kategori_id`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indeks untuk tabel `laporan_distribusi`
--
ALTER TABLE `laporan_distribusi`
  ADD PRIMARY KEY (`laporan_id`),
  ADD KEY `fk_laporan_admin` (`admin_id`),
  ADD KEY `fk_laporan_jadwal` (`jadwal_id`);

--
-- Indeks untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`nim`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_mahasiswa_prodi` (`prodi_id`),
  ADD KEY `fk_mahasiswa_angkatan` (`angkatan_id`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  ADD PRIMARY KEY (`mutasi_id`),
  ADD KEY `fk_mutasi_stok` (`stok_id`),
  ADD KEY `fk_mutasi_detail` (`detail_id`),
  ADD KEY `fk_mutasi_admin` (`admin_id`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `program_studi`
--
ALTER TABLE `program_studi`
  ADD PRIMARY KEY (`prodi_id`),
  ADD UNIQUE KEY `nama_prodi` (`nama_prodi`);

--
-- Indeks untuk tabel `qr_code_mahasiswa`
--
ALTER TABLE `qr_code_mahasiswa`
  ADD PRIMARY KEY (`qr_id`),
  ADD UNIQUE KEY `nim` (`nim`),
  ADD UNIQUE KEY `token_qr` (`token_qr`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `stok_seragam`
--
ALTER TABLE `stok_seragam`
  ADD PRIMARY KEY (`stok_id`),
  ADD UNIQUE KEY `uk_stok_kategori_ukuran` (`kategori_id`,`ukuran_id`),
  ADD KEY `fk_stok_ukuran` (`ukuran_id`);

--
-- Indeks untuk tabel `transaksi_pengambilan`
--
ALTER TABLE `transaksi_pengambilan`
  ADD PRIMARY KEY (`transaksi_id`),
  ADD KEY `fk_trx_mahasiswa` (`nim`),
  ADD KEY `fk_trx_admin` (`admin_id`),
  ADD KEY `fk_trx_jadwal` (`jadwal_id`);

--
-- Indeks untuk tabel `ukuran_seragam`
--
ALTER TABLE `ukuran_seragam`
  ADD PRIMARY KEY (`ukuran_id`),
  ADD UNIQUE KEY `kode_ukuran` (`kode_ukuran`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_username_unique` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `angkatan`
--
ALTER TABLE `angkatan`
  MODIFY `angkatan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `aturan_hak_seragam`
--
ALTER TABLE `aturan_hak_seragam`
  MODIFY `aturan_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `detail_transaksi_pengambilan`
--
ALTER TABLE `detail_transaksi_pengambilan`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hak_seragam_mahasiswa`
--
ALTER TABLE `hak_seragam_mahasiswa`
  MODIFY `hak_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jadwal_pengambilan`
--
ALTER TABLE `jadwal_pengambilan`
  MODIFY `jadwal_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kategori_seragam`
--
ALTER TABLE `kategori_seragam`
  MODIFY `kategori_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `laporan_distribusi`
--
ALTER TABLE `laporan_distribusi`
  MODIFY `laporan_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  MODIFY `mutasi_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_studi`
--
ALTER TABLE `program_studi`
  MODIFY `prodi_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `qr_code_mahasiswa`
--
ALTER TABLE `qr_code_mahasiswa`
  MODIFY `qr_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stok_seragam`
--
ALTER TABLE `stok_seragam`
  MODIFY `stok_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `transaksi_pengambilan`
--
ALTER TABLE `transaksi_pengambilan`
  MODIFY `transaksi_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `ukuran_seragam`
--
ALTER TABLE `ukuran_seragam`
  MODIFY `ukuran_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- --------------------------------------------------------

--
-- Struktur untuk view `v_status_hak_mahasiswa`
--
DROP TABLE IF EXISTS `v_status_hak_mahasiswa`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_status_hak_mahasiswa`  AS SELECT `h`.`hak_id` AS `hak_id`, `h`.`nim` AS `nim`, `m`.`nama_mahasiswa` AS `nama_mahasiswa`, `h`.`kategori_id` AS `kategori_id`, `k`.`nama_kategori` AS `nama_kategori`, `h`.`ukuran_id` AS `ukuran_id`, `u`.`kode_ukuran` AS `kode_ukuran`, `h`.`jumlah_hak` AS `jumlah_hak`, coalesce(sum(case when `t`.`status_transaksi` = 'DIKONFIRMASI' then `d`.`jumlah_diambil` else 0 end),0) AS `jumlah_diambil`, `h`.`jumlah_hak`- coalesce(sum(case when `t`.`status_transaksi` = 'DIKONFIRMASI' then `d`.`jumlah_diambil` else 0 end),0) AS `sisa_hak`, CASE WHEN coalesce(sum(case when `t`.`status_transaksi` = 'DIKONFIRMASI' then `d`.`jumlah_diambil` else 0 end),0) = 0 THEN 'BELUM' WHEN coalesce(sum(case when `t`.`status_transaksi` = 'DIKONFIRMASI' then `d`.`jumlah_diambil` else 0 end),0) < `h`.`jumlah_hak` THEN 'SEBAGIAN' ELSE 'SUDAH DITERIMA' END AS `status_penerimaan` FROM (((((`hak_seragam_mahasiswa` `h` join `mahasiswa` `m` on(`m`.`nim` = `h`.`nim`)) join `kategori_seragam` `k` on(`k`.`kategori_id` = `h`.`kategori_id`)) left join `ukuran_seragam` `u` on(`u`.`ukuran_id` = `h`.`ukuran_id`)) left join `detail_transaksi_pengambilan` `d` on(`d`.`hak_id` = `h`.`hak_id`)) left join `transaksi_pengambilan` `t` on(`t`.`transaksi_id` = `d`.`transaksi_id`)) GROUP BY `h`.`hak_id`, `h`.`nim`, `m`.`nama_mahasiswa`, `h`.`kategori_id`, `k`.`nama_kategori`, `h`.`ukuran_id`, `u`.`kode_ukuran`, `h`.`jumlah_hak` ;

-- --------------------------------------------------------

--
-- Struktur untuk view `v_status_stok_seragam`
--
DROP TABLE IF EXISTS `v_status_stok_seragam`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_status_stok_seragam`  AS SELECT `s`.`stok_id` AS `stok_id`, `k`.`kategori_id` AS `kategori_id`, `k`.`nama_kategori` AS `nama_kategori`, `u`.`ukuran_id` AS `ukuran_id`, `u`.`kode_ukuran` AS `kode_ukuran`, `u`.`urutan` AS `urutan`, `s`.`jumlah_stok` AS `jumlah_stok`, `s`.`batas_minimum` AS `batas_minimum`, CASE WHEN `s`.`jumlah_stok` = 0 THEN 'HABIS' WHEN `s`.`jumlah_stok` <= `s`.`batas_minimum` THEN 'MENIPIS' ELSE 'AMAN' END AS `status_stok`, `s`.`updated_at` AS `updated_at` FROM ((`stok_seragam` `s` join `kategori_seragam` `k` on(`k`.`kategori_id` = `s`.`kategori_id`)) join `ukuran_seragam` `u` on(`u`.`ukuran_id` = `s`.`ukuran_id`)) ;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `aturan_hak_seragam`
--
ALTER TABLE `aturan_hak_seragam`
  ADD CONSTRAINT `fk_aturan_angkatan` FOREIGN KEY (`angkatan_id`) REFERENCES `angkatan` (`angkatan_id`),
  ADD CONSTRAINT `fk_aturan_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_seragam` (`kategori_id`);

--
-- Ketidakleluasaan untuk tabel `detail_transaksi_pengambilan`
--
ALTER TABLE `detail_transaksi_pengambilan`
  ADD CONSTRAINT `fk_detail_hak` FOREIGN KEY (`hak_id`) REFERENCES `hak_seragam_mahasiswa` (`hak_id`),
  ADD CONSTRAINT `fk_detail_stok` FOREIGN KEY (`stok_id`) REFERENCES `stok_seragam` (`stok_id`),
  ADD CONSTRAINT `fk_detail_trx` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi_pengambilan` (`transaksi_id`);

--
-- Ketidakleluasaan untuk tabel `hak_seragam_mahasiswa`
--
ALTER TABLE `hak_seragam_mahasiswa`
  ADD CONSTRAINT `fk_hak_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_seragam` (`kategori_id`),
  ADD CONSTRAINT `fk_hak_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`),
  ADD CONSTRAINT `fk_hak_ukuran` FOREIGN KEY (`ukuran_id`) REFERENCES `ukuran_seragam` (`ukuran_id`);

--
-- Ketidakleluasaan untuk tabel `jadwal_angkatan`
--
ALTER TABLE `jadwal_angkatan`
  ADD CONSTRAINT `fk_ja_angkatan` FOREIGN KEY (`angkatan_id`) REFERENCES `angkatan` (`angkatan_id`),
  ADD CONSTRAINT `fk_ja_jadwal` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal_pengambilan` (`jadwal_id`);

--
-- Ketidakleluasaan untuk tabel `jadwal_pengambilan`
--
ALTER TABLE `jadwal_pengambilan`
  ADD CONSTRAINT `fk_jadwal_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`);

--
-- Ketidakleluasaan untuk tabel `laporan_distribusi`
--
ALTER TABLE `laporan_distribusi`
  ADD CONSTRAINT `fk_laporan_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`),
  ADD CONSTRAINT `fk_laporan_jadwal` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal_pengambilan` (`jadwal_id`);

--
-- Ketidakleluasaan untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD CONSTRAINT `fk_mahasiswa_angkatan` FOREIGN KEY (`angkatan_id`) REFERENCES `angkatan` (`angkatan_id`),
  ADD CONSTRAINT `fk_mahasiswa_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `program_studi` (`prodi_id`);

--
-- Ketidakleluasaan untuk tabel `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  ADD CONSTRAINT `fk_mutasi_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`),
  ADD CONSTRAINT `fk_mutasi_detail` FOREIGN KEY (`detail_id`) REFERENCES `detail_transaksi_pengambilan` (`detail_id`),
  ADD CONSTRAINT `fk_mutasi_stok` FOREIGN KEY (`stok_id`) REFERENCES `stok_seragam` (`stok_id`);

--
-- Ketidakleluasaan untuk tabel `qr_code_mahasiswa`
--
ALTER TABLE `qr_code_mahasiswa`
  ADD CONSTRAINT `fk_qr_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`);

--
-- Ketidakleluasaan untuk tabel `stok_seragam`
--
ALTER TABLE `stok_seragam`
  ADD CONSTRAINT `fk_stok_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_seragam` (`kategori_id`),
  ADD CONSTRAINT `fk_stok_ukuran` FOREIGN KEY (`ukuran_id`) REFERENCES `ukuran_seragam` (`ukuran_id`);

--
-- Ketidakleluasaan untuk tabel `transaksi_pengambilan`
--
ALTER TABLE `transaksi_pengambilan`
  ADD CONSTRAINT `fk_trx_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`),
  ADD CONSTRAINT `fk_trx_jadwal` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal_pengambilan` (`jadwal_id`),
  ADD CONSTRAINT `fk_trx_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
