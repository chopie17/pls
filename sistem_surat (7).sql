-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 30, 2026 at 07:20 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sistem_surat`
--

-- --------------------------------------------------------

--
-- Table structure for table `approvals`
--

CREATE TABLE `approvals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `surat_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `approvals`
--

INSERT INTO `approvals` (`id`, `surat_id`, `user_id`, `role`, `status`, `catatan`, `created_at`, `updated_at`) VALUES
(60, 87, 10, 'wakepsek', 'approved', NULL, '2026-04-29 14:09:37', '2026-04-29 14:12:18'),
(61, 87, 3, 'kepsek', 'approved', NULL, '2026-04-29 14:12:18', '2026-04-29 14:14:58'),
(62, 88, 11, 'wakepsek', 'approved', NULL, '2026-04-29 15:12:16', '2026-04-29 15:14:26'),
(63, 88, 3, 'kepsek', 'approved', NULL, '2026-04-29 15:14:26', '2026-04-29 15:14:50'),
(64, 89, 9, 'wakepsek', 'approved', NULL, '2026-04-29 15:20:03', '2026-04-29 15:22:12'),
(65, 89, 3, 'kepsek', 'approved', NULL, '2026-04-29 15:22:12', '2026-04-29 15:23:09'),
(66, 90, 10, 'wakepsek', 'approved', NULL, '2026-04-29 15:36:08', '2026-04-29 15:37:04'),
(67, 90, 3, 'kepsek', 'approved', NULL, '2026-04-29 15:37:04', '2026-04-29 15:37:17');

-- --------------------------------------------------------

--
-- Table structure for table `bidangs`
--

CREATE TABLE `bidangs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bidangs`
--

INSERT INTO `bidangs` (`id`, `nama`, `created_at`, `updated_at`) VALUES
(1, 'Kurikulum', NULL, NULL),
(2, 'Kesiswaan', NULL, NULL),
(3, 'Sarpras', NULL, NULL),
(4, 'Humas', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kategoris`
--

CREATE TABLE `kategoris` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategoris`
--

INSERT INTO `kategoris` (`id`, `nama`, `created_at`, `updated_at`) VALUES
(1, 'Surat Pengumuman', '2026-04-12 19:01:54', '2026-04-12 19:01:54'),
(2, 'Surat Undangan', '2026-04-12 19:01:54', '2026-04-12 19:01:54'),
(3, 'Surat Informasi', '2026-04-12 19:01:54', '2026-04-12 19:01:54'),
(5, 'Surat Mutasi', '2026-04-12 19:01:54', '2026-04-12 19:01:54');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000001_create_cache_table', 1),
(2, '0001_01_01_000002_create_jobs_table', 1),
(3, '2026_04_13_071439_create_personal_access_tokens_table', 1);

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(53, 'App\\Models\\User', 2, 'auth_token', '82ab43e27c152f3b7d5d5563528c56cc80bad351dee86d14f4b53e8d7442d2f4', '[\"*\"]', '2026-04-25 00:30:34', NULL, '2026-04-24 09:37:56', '2026-04-25 00:30:34'),
(65, 'App\\Models\\User', 4, 'auth_token', '661500bfc60eb0b6d4fcaf70f458a2cbbda9b275fa0d2a79fb30fb616844a25b', '[\"*\"]', '2026-04-24 23:22:37', NULL, '2026-04-24 19:11:22', '2026-04-24 23:22:37'),
(94, 'App\\Models\\User', 9, 'auth_token', 'd6007129d54cf17107b0efeaefbe6dd57f64f4238c6a4897a87ffbe05c2e588e', '[\"*\"]', '2026-04-29 15:36:28', NULL, '2026-04-29 15:21:25', '2026-04-29 15:36:28'),
(95, 'App\\Models\\User', 10, 'auth_token', 'bded0c1af1925b0ee88a29f07de1725ef275e32623e4ea61914835000d824aeb', '[\"*\"]', '2026-04-29 15:53:26', NULL, '2026-04-29 15:36:48', '2026-04-29 15:53:26'),
(96, 'App\\Models\\User', 11, 'auth_token', '316635e5bb230d14a7770e5407d42d1a0322b1c95a8407dcc41f0bcdb39f506f', '[\"*\"]', '2026-04-29 21:57:27', NULL, '2026-04-29 19:19:25', '2026-04-29 21:57:27'),
(97, 'App\\Models\\User', 3, 'auth_token', '93e8b95db1558da48507bb84f01c399de5058e9c40b884e8a4140af3359b2d86', '[\"*\"]', '2026-04-29 22:12:14', NULL, '2026-04-29 20:19:07', '2026-04-29 22:12:14'),
(98, 'App\\Models\\User', 12, 'auth_token', '2cd9608bbfc5de0126a851192c5f1c7250d0e70feeccfb3afb174cc53208eee4', '[\"*\"]', '2026-04-29 22:12:10', NULL, '2026-04-29 21:13:28', '2026-04-29 22:12:10'),
(99, 'App\\Models\\User', 5, 'auth_token', '7b4cfee3327807ee6794c5b7e2623abe2786fa2db76fbd2ed51d7b6aacb0db06', '[\"*\"]', '2026-04-29 22:00:03', NULL, '2026-04-29 21:59:12', '2026-04-29 22:00:03'),
(100, 'App\\Models\\User', 8, 'auth_token', '387ebde2e506992499a3da10f937aa9926087fc4fa047e3244ee099c6ec0b3b5', '[\"*\"]', '2026-04-29 22:14:53', NULL, '2026-04-29 22:00:22', '2026-04-29 22:14:53');

-- --------------------------------------------------------

--
-- Table structure for table `surats`
--

CREATE TABLE `surats` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nomor_surat` varchar(255) NOT NULL,
  `perihal` varchar(255) NOT NULL,
  `isi_informasi` text DEFAULT NULL,
  `judul_pengumuman` varchar(255) DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `nama_pegawai` varchar(255) DEFAULT NULL,
  `nip_pegawai` varchar(50) DEFAULT NULL,
  `mapel_lama` varchar(255) DEFAULT NULL,
  `mapel_baru` varchar(255) DEFAULT NULL,
  `sekolah_tujuan` varchar(255) DEFAULT NULL,
  `alamat_sekolah_tujuan` text DEFAULT NULL,
  `nomor_sk` varchar(100) DEFAULT NULL,
  `tmt` date DEFAULT NULL,
  `jenis` varchar(255) NOT NULL DEFAULT 'masuk',
  `status` enum('menunggu','disetujui','ditolak','disetujui_wakepsek','menunggu_kepsek') DEFAULT 'menunggu',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `tanggal_dibuat` date NOT NULL,
  `kategori_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tujuan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `bidang_id` bigint(20) UNSIGNED DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL,
  `nama_acara` varchar(255) DEFAULT NULL,
  `hari` varchar(255) DEFAULT NULL,
  `waktu` varchar(255) DEFAULT NULL,
  `tanggal_acara` date DEFAULT NULL,
  `agenda` text DEFAULT NULL,
  `penerima` varchar(255) DEFAULT NULL,
  `penyelenggara` varchar(255) DEFAULT NULL,
  `tempat` varchar(255) DEFAULT NULL,
  `penandatangan` varchar(255) DEFAULT NULL,
  `jenis_ttd` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `surats`
--

INSERT INTO `surats` (`id`, `nomor_surat`, `perihal`, `isi_informasi`, `judul_pengumuman`, `tanggal_mulai`, `tanggal_selesai`, `nama_pegawai`, `nip_pegawai`, `mapel_lama`, `mapel_baru`, `sekolah_tujuan`, `alamat_sekolah_tujuan`, `nomor_sk`, `tmt`, `jenis`, `status`, `created_by`, `tanggal_dibuat`, `kategori_id`, `tujuan_id`, `bidang_id`, `file`, `nama_acara`, `hari`, `waktu`, `tanggal_acara`, `agenda`, `penerima`, `penyelenggara`, `tempat`, `penandatangan`, `jenis_ttd`, `created_at`, `updated_at`, `read_at`) VALUES
(87, '001', 'Maulid Nabi SMKN 71', 'Untuk memperinagti maulid nabi pasd ahawfbwa saya faijnekf afo fkjanfna fjba jf jbaj fj jnab fjbajs fhbsajf hubaf', NULL, '2026-04-30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'keluar', 'disetujui', 12, '2026-04-30', 3, 4, 2, NULL, NULL, NULL, NULL, '2026-04-30', NULL, NULL, 'rafi', 'Lapangan SMKN 71 jakarta', 'Chomisari', 'basah', '2026-04-29 14:09:37', '2026-04-29 14:14:58', NULL),
(88, '002', 'surat undangan untuk sarpras', NULL, NULL, '2026-04-30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'keluar', 'disetujui', 12, '2026-04-30', 2, 2, 3, NULL, 'undangan untuk sarpras', 'kamis', NULL, '2026-04-30', 'pada dafask dkjna sahyuad suka saokdnknab dnk  ihadan dkj andbjajdb kja dbjn jhabjkakjbnfonajhfbjabsbasnn skjsakbkd', 'bu umi', 'rafi rahmad', 'lsp', 'Ir. Umi Haniyah, S.T. - Wakil Kepala Sekolah||-', 'basah', '2026-04-29 15:12:16', '2026-04-29 15:14:50', NULL),
(89, '003', 'syurat mutasi', NULL, NULL, '2026-04-30', NULL, 'bu umi', '199999999', 'bahasa indonesua', 'bahasa indonesia', 'smkn 48', 'jalan kebon kosongh', '0099997777', '2026-05-01', 'keluar', 'disetujui', 12, '2026-04-30', 5, 2, 1, NULL, NULL, NULL, NULL, '2026-04-30', NULL, NULL, NULL, NULL, 'Dr. Jenny vera, M.Pd - Wakbid kurikulum||1233333', 'basah', '2026-04-29 15:20:03', '2026-04-29 15:23:09', NULL),
(90, '004', 'surat undangan', NULL, NULL, '2026-04-30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'keluar', 'disetujui', 12, '2026-04-30', 2, 2, 3, NULL, 'surat undagna untuk sarpraws', 'kamis', NULL, '2026-04-30', 'dankdnoandod oiahdoihoi hsdihoiah diojoahsdioaodoisj dsao djpoajdiojoiajdoiha ioiaj odihoihdiu hahdoiah oidh ahdoihdoihoiaoida', 'chosunsak dkjsnd', 'asdhahsd', 'aksndosld', 'Chomisari - Waka Bidang Sarpras||12991929', 'basah', '2026-04-29 15:36:08', '2026-04-29 15:37:17', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `surat_reads`
--

CREATE TABLE `surat_reads` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `surat_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `surat_reads`
--

INSERT INTO `surat_reads` (`id`, `surat_id`, `user_id`, `read_at`) VALUES
(1, 80, 8, '2026-04-24 18:20:11'),
(2, 78, 8, '2026-04-24 18:28:05'),
(3, 80, 5, '2026-04-24 18:28:23'),
(4, 82, 8, '2026-04-24 19:00:25'),
(5, 71, 8, '2026-04-24 23:23:21'),
(6, 85, 8, '2026-04-24 23:24:03');

-- --------------------------------------------------------

--
-- Table structure for table `tujuans`
--

CREATE TABLE `tujuans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tujuans`
--

INSERT INTO `tujuans` (`id`, `nama`, `created_at`, `updated_at`) VALUES
(1, 'Kepsek', NULL, NULL),
(2, 'Wakepsek', NULL, NULL),
(3, 'Siswa', NULL, NULL),
(4, 'Ortu', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `no_telp` varchar(20) DEFAULT NULL,
  `agama` enum('Islam','Kristen','Katolik','Hindu','Buddha','Konghucu') DEFAULT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kepsek','wakepsek','user','ortu') NOT NULL DEFAULT 'user',
  `date_of_birth` date DEFAULT NULL,
  `bidang_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ttd_path` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `nip`, `jenis_kelamin`, `no_telp`, `agama`, `jabatan`, `foto`, `alamat`, `email_verified_at`, `password`, `role`, `date_of_birth`, `bidang_id`, `ttd_path`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Test User', 'test@example.com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-12 19:01:54', '$2y$12$7QjbyAo2qvFOSK0L62ahlOIwWzDIcBO1zMjGMiDMcSGjnIBSickgi', 'user', NULL, NULL, NULL, 'WDSNKEzbx5', '2026-04-12 19:01:54', '2026-04-12 19:01:54'),
(2, 'adminTU', 'admin@mail.com', '12345678903', 'Perempuan', '081234567892', 'Islam', 'Kepala Tata Usaha', 'foto-users/FzeyzRuTavDvim7CyPo4Fonc5wGfYWpqYOggVv0W.png', NULL, NULL, '$2y$12$S1ZL6Oy8Wfv0w8QMsXVgM.gJbVXJR0fx/GtoW0SQkp18..Ib7V7tu', 'admin', '2026-04-09', NULL, NULL, NULL, NULL, '2026-04-24 15:54:30'),
(3, 'Dr Lambas Pakpahan', 'kepsek@mail.com', '12345678901', 'Laki-laki', '081234567890', 'Islam', 'Kepala Sekolah', 'foto-users/pF30hKqSHxV7i8dfSFfTz4kORVv6dYgLWvG5dDqh.png', NULL, NULL, '$2y$12$n/nlYp3GzV5/ZtS.4wAakuboi1pQQw4y1P.uzOemgfxw0mRdr0bWu', 'kepsek', NULL, NULL, NULL, NULL, NULL, '2026-04-24 15:24:56'),
(5, 'siswa', 'siswa@mail.com', NULL, NULL, NULL, NULL, NULL, 'foto-users/VIVKNtzJgIIQEaWz5YkDGpxqTfaA2eFRYwXOkaxW.png', NULL, NULL, '$2y$12$eJe7uAMcE1Rzzrj1Nrv0ieM9pQemjojnbUWkxmOlGeNr7z8/VAMkK', 'user', NULL, NULL, NULL, NULL, NULL, '2026-04-24 18:33:38'),
(8, 'Siti Aminah', 'ortu_siti@mail.com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$lLW1y/Hg78MjEMNsFCa.2O0gGKfyCqMOpoDqudXhGHOMEvhG4BXuy', 'ortu', NULL, NULL, NULL, NULL, NULL, '2026-04-24 15:56:50'),
(9, 'Dr. Jenny vera, M.Pd', 'wakepsek_kurikulum@mail.com', '1233333', 'Perempuan', '0896857', 'Islam', 'Wakbid kurikulum', 'foto-users/QFVHQujnfBd4TbJhRZmF4sPFNA8D5RXnUCcmwKZ5.jpg', 'bla bla bla', NULL, '$2y$12$iAUBrxtl3s.B1cltBjfXn.654S/tOuXy4yEo2HVOrrEwt6DP19QYS', 'wakepsek', NULL, 1, NULL, NULL, '2026-04-24 16:33:47', '2026-04-26 05:47:03'),
(10, 'Chomisari', 'wakepsek_sarpras@mail.com', '12991929', 'Perempuan', '08822823', 'Islam', 'Waka Bidang Sarpras', NULL, 'Jalan pasar minggu', NULL, '$2y$12$E/J9TCI7IarO0xlWn6mEQuyLyovewPsI359ubV/Wg3egV45X9BRF2', 'wakepsek', NULL, 3, NULL, NULL, '2026-04-24 16:33:48', '2026-04-24 16:33:48'),
(11, 'Ir. Umi Haniyah, S.T.', 'wakepsek_kesiswaan@mail.com', '1233333', 'Perempuan', '089289193', NULL, 'Waka Bidang Kesiswaan', NULL, 'JL kali buaran', NULL, '$2y$12$K3gZ./2Zr84kUuFZvWb01OJQLgjR49hDvWTc9rGuZxAHlylDxr/na', 'wakepsek', NULL, 2, NULL, NULL, '2026-04-24 16:33:49', '2026-04-24 16:33:49'),
(12, 'Drs. Bambang Sutrisno, M.M.', 'admin1@mail.com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$.GgRKzE0/3FkzH.u7dIQpe3FIMkj4BWgylsItM2DOib5KzGqNNhVe', 'admin', NULL, NULL, NULL, NULL, '2026-04-24 16:33:53', '2026-04-24 16:33:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `approvals`
--
ALTER TABLE `approvals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_approval_surat` (`surat_id`),
  ADD KEY `fk_approval_user` (`user_id`);

--
-- Indexes for table `bidangs`
--
ALTER TABLE `bidangs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kategoris`
--
ALTER TABLE `kategoris`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `surats`
--
ALTER TABLE `surats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `surats_kategori_id_foreign` (`kategori_id`),
  ADD KEY `surats_tujuan_id_foreign` (`tujuan_id`),
  ADD KEY `fk_surats_user` (`created_by`),
  ADD KEY `fk_surats_bidang` (`bidang_id`);

--
-- Indexes for table `surat_reads`
--
ALTER TABLE `surat_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_read` (`surat_id`,`user_id`),
  ADD KEY `surat_reads_surat_id_foreign` (`surat_id`),
  ADD KEY `surat_reads_user_id_foreign` (`user_id`);

--
-- Indexes for table `tujuans`
--
ALTER TABLE `tujuans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `fk_users_bidang` (`bidang_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `approvals`
--
ALTER TABLE `approvals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `bidangs`
--
ALTER TABLE `bidangs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `kategoris`
--
ALTER TABLE `kategoris`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `surats`
--
ALTER TABLE `surats`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `surat_reads`
--
ALTER TABLE `surat_reads`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tujuans`
--
ALTER TABLE `tujuans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `approvals`
--
ALTER TABLE `approvals`
  ADD CONSTRAINT `fk_approval_surat` FOREIGN KEY (`surat_id`) REFERENCES `surats` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_approval_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `surats`
--
ALTER TABLE `surats`
  ADD CONSTRAINT `fk_surats_bidang` FOREIGN KEY (`bidang_id`) REFERENCES `bidangs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_surats_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `surats_kategori_id_foreign` FOREIGN KEY (`kategori_id`) REFERENCES `kategoris` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `surats_tujuan_id_foreign` FOREIGN KEY (`tujuan_id`) REFERENCES `tujuans` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_bidang` FOREIGN KEY (`bidang_id`) REFERENCES `bidangs` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
