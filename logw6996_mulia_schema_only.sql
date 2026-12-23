-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 22, 2026 at 11:21 PM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `logw6996_mulia`
--

-- --------------------------------------------------------

--
-- Table structure for table `absen_log`
--

CREATE TABLE `absen_log` (
  `id` int NOT NULL,
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `periode` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `absen_masuk` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `terlambat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `absen_keluar` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `pulang_cepat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lembur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `keterangan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lembur_libur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `foto_masuk` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `foto_keluar` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lokasi_masuk` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lokasi_keluar` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal_terlambat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal_cepat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal_lembur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `absen_rekap`
--

CREATE TABLE `absen_rekap` (
  `id` int NOT NULL,
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `periode` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `hadir` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `sakit` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `izin` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `cuti` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `mangkir` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal_pulang_cepat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal_overtime` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `overday` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `libur_nasional` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `jumlah_target` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal_terlambat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `total_on_day` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `total_off_day` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `dihitung_pada` datetime DEFAULT NULL,
  `dihitung_oleh` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `divisi`
--

CREATE TABLE `divisi` (
  `id` int NOT NULL,
  `nama_divisi` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `waktu_masuk` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `waktu_keluar` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `waktu_kerja` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `lat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lon` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `radius` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `uang_target` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `toleransi` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `uang_telat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `keterangan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `potongan_cepat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `toleransi_cepat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `mulai_jam_lembur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal_lembur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `hari_kerja` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `gaji_master`
--

CREATE TABLE `gaji_master` (
  `id` int NOT NULL,
  `id_karyawan` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `gapok` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `umakan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `pot_alpha` int DEFAULT '0',
  `bpjsks` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `bpjskt` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lainnya` text COLLATE utf8mb4_general_ci NOT NULL,
  `hari_kerja` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `gaji_rekap`
--

CREATE TABLE `gaji_rekap` (
  `id` int NOT NULL,
  `periode` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `bruto` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `target` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `offday` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `onday` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `overtime` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `overday` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `uang_makan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `libur_nasional` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `sub_penerimaan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `pot_telat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `pot_alpha` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `pot_cepat_pulang` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `pot_pinjaman` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `sisa_pinjaman` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `sub_potongan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `take_home` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `bonus_kehadiran` int NOT NULL,
  `bonus_tahunan` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `heysoyam`
--

CREATE TABLE `heysoyam` (
  `id` int NOT NULL,
  `apsname` varchar(100) NOT NULL,
  `versi` varchar(100) NOT NULL,
  `licensed` varchar(100) NOT NULL,
  `api_whatsapp` varchar(100) NOT NULL,
  `webhook_whatsapp` varchar(255) NOT NULL DEFAULT '',
  `api_google` varchar(100) NOT NULL,
  `telp_pemilik` varchar(100) NOT NULL,
  `website` varchar(100) NOT NULL,
  `rekening_pemilik` text NOT NULL,
  `stempel` int NOT NULL,
  `peraturan` text NOT NULL,
  `pusat_bantuan` text NOT NULL,
  `maks_onday` int NOT NULL DEFAULT '4',
  `maks_potong_pinjaman` int NOT NULL DEFAULT '0',
  `radius_bawaan` int NOT NULL DEFAULT '250',
  `wa_url` varchar(255) NOT NULL DEFAULT '',
  `wa_key` varchar(255) NOT NULL DEFAULT '',
  `wa_device` varchar(32) NOT NULL DEFAULT '',
  `wa_pimpinan` varchar(255) NOT NULL DEFAULT '',
  `wa_hook_secret` varchar(128) NOT NULL DEFAULT '',
  `wa_link_secret` varchar(128) NOT NULL DEFAULT '',
  `smtp_host` varchar(150) NOT NULL DEFAULT '',
  `smtp_port` varchar(6) NOT NULL DEFAULT '465',
  `smtp_aman` varchar(6) NOT NULL DEFAULT 'ssl',
  `smtp_user` varchar(150) NOT NULL DEFAULT '',
  `smtp_pass` varchar(255) NOT NULL DEFAULT '',
  `smtp_dari` varchar(150) NOT NULL DEFAULT '',
  `smtp_nama` varchar(100) NOT NULL DEFAULT '',
  `google_aktif` tinyint(1) NOT NULL DEFAULT '0',
  `google_client_id` varchar(255) NOT NULL DEFAULT '',
  `google_client_secret` varchar(255) NOT NULL DEFAULT '',
  `font_family` varchar(24) NOT NULL DEFAULT 'system',
  `font_scale` smallint UNSIGNED NOT NULL DEFAULT '100',
  `notif_sound` varchar(16) NOT NULL DEFAULT 'chime'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `jejak`
--

CREATE TABLE `jejak` (
  `id` bigint NOT NULL,
  `waktu` datetime NOT NULL,
  `pelaku` varchar(50) NOT NULL,
  `peran` varchar(20) NOT NULL DEFAULT '',
  `aksi` varchar(50) NOT NULL,
  `sasaran` varchar(100) NOT NULL DEFAULT '',
  `rincian` text,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(180) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
--

Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.40.0'),
(183, '2026-12-21 13:50:38', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.40.0'),
(184, '2026-12-21 13:50:45', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.40.0'),
(185, '2026-12-21 13:56:19', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.40.0'),
(186, '2026-12-21 13:56:21', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.40.0'),
(187, '2026-12-21 13:58:50', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.40.0'),
(188, '2026-12-21 13:58:51', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.40.0'),
(189, '2026-12-21 14:13:28', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(190, '2026-12-21 14:21:02', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(191, '2026-12-21 14:21:02', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(192, '2026-12-21 14:21:12', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(193, '2026-12-21 14:21:13', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(194, '2026-12-21 14:21:13', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(195, '2026-12-21 14:21:13', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(196, '2026-12-21 14:21:13', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(197, '2026-12-21 14:21:13', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(198, '2026-12-21 14:21:13', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(199, '2026-12-21 14:21:14', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(200, '2026-12-21 14:21:25', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(201, '2026-12-21 14:21:25', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(202, '2026-12-21 14:21:25', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(203, '2026-12-21 14:21:26', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(204, '2026-12-21 14:21:26', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(205, '2026-12-21 14:23:31', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(206, '2026-12-21 14:24:11', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(207, '2026-12-21 14:24:26', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(208, '2026-12-21 14:26:33', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(209, '2026-12-21 14:26:34', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7940'),
(210, '2026-12-21 14:54:07', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(211, '2026-12-21 14:54:11', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(212, '2026-12-21 14:54:16', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(213, '2026-12-21 14:57:14', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(214, '2026-12-21 14:57:19', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(215, '2026-12-21 15:41:12', 'tamara', 'Karyawan', 'profil_ubah', '46916542', 'nama=Tamara Blenz email=widyalestari.thungsi@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(216, '2026-12-21 16:54:49', 'tamara', 'Karyawan', 'cuti_ajukan', '46916542', 'Izin 1 hari 2026-12-21 s/d 2026-12-21 — izin tadi', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(217, '2026-12-21 16:56:45', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(218, '2026-12-21 16:56:47', 'sistem', 'Sistem', 'logout', '', 'level=', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(219, '2026-12-21 16:56:52', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(220, '2026-12-21 16:57:07', 'superadmin', 'Admin', 'cuti_setujui', '46916542', 'Izin 2026-12-21 s/d 2026-12-21 Diterima', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(221, '2026-12-21 16:57:24', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(222, '2026-12-21 16:57:28', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(223, '2026-12-21 17:35:58', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(224, '2026-12-21 17:35:59', 'sistem', 'Sistem', 'logout', '', 'level=', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(225, '2026-12-21 17:36:04', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(226, '2026-12-21 17:37:15', 'superadmin', 'Admin', 'absen_ubah', '46916542', '', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(227, '2026-12-21 17:37:57', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(228, '2026-12-21 17:38:03', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(229, '2026-12-22 00:10:01', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(230, '2026-12-22 00:43:55', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(231, '2026-12-22 00:50:03', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(232, '2026-12-22 00:55:59', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(233, '2026-12-22 00:59:27', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(234, '2026-12-22 00:59:31', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(235, '2026-12-22 02:01:04', 'superadmin', 'Admin', 'profil_ubah', 'superadmin', 'nama=superadmin email=cs.cyberwebindonesia@gmail.com', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(236, '2026-12-22 02:35:21', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(237, '2026-12-22 02:35:22', 'sistem', 'Sistem', 'logout', '', 'level=', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(238, '2026-12-22 02:35:37', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(239, '2026-12-22 02:58:52', 'superadmin', 'Admin', 'user_ubah', 'Mannix', 'level=Admin', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(240, '2026-12-22 03:04:09', 'superadmin', 'Admin', 'user_status', 'tamara', 'nonaktif', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(241, '2026-12-22 03:04:13', 'superadmin', 'Admin', 'user_status', 'tamara', 'aktif', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(242, '2026-12-22 04:00:08', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(243, '2026-12-22 04:19:19', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(244, '2026-12-22 04:21:10', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(245, '2026-12-22 04:21:22', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(246, '2026-12-22 04:23:02', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(247, '2026-12-22 04:23:06', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(248, '2026-12-22 04:33:47', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(249, '2026-12-22 04:35:50', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(250, '2026-12-22 04:40:02', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(251, '2026-12-22 04:51:07', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(252, '2026-12-22 04:51:09', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(253, '2026-12-22 04:54:35', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(254, '2026-12-22 04:54:43', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36'),
(255, '2026-12-22 04:55:06', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(256, '2026-12-22 04:55:16', 'tamara', 'Karyawan', 'login', 'tamara', 'level=Karyawan via=sandi ingat=1', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(257, '2026-12-22 14:37:22', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(258, '2026-12-22 14:37:44', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36'),
(259, '2026-12-22 14:44:52', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(260, '2026-12-22 14:44:55', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(261, '2026-12-22 14:48:09', 'superadmin', 'Admin', 'logout', 'superadmin', 'level=Admin', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1'),
(262, '2026-12-22 17:03:29', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(263, '2026-12-22 17:04:30', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36'),
(264, '2026-12-23 07:19:24', 'tamara', '', 'login', 'tamara', 'level=Karyawan', '::1', ''),
(265, '2026-12-23 07:19:42', 'tamara', 'Karyawan', 'logout', 'tamara', 'level=Karyawan', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(266, '2026-12-23 07:19:47', 'superadmin', 'Admin', 'login', 'superadmin', 'level=Admin via=sandi ingat=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `karyawan`
--

CREATE TABLE `karyawan` (
  `id` int NOT NULL,
  `nama` varchar(250) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal` date NOT NULL,
  `ektp` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `kelamin` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `alamat` varchar(250) COLLATE utf8mb4_general_ci NOT NULL,
  `divisi` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `nip` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `foto` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `telp` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `rekening` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `bank` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal_gabung` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `lembur`
--

CREATE TABLE `lembur` (
  `id` int NOT NULL,
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `periode` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `jenis` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lembur_masuk` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `lembur_keluar` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `total_lembur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `keterangan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `libur`
--

CREATE TABLE `libur` (
  `id` int NOT NULL,
  `tanggal` varchar(100) NOT NULL,
  `bulan` varchar(100) NOT NULL,
  `keterangan` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `notif_dibaca`
--

CREATE TABLE `notif_dibaca` (
  `id` int UNSIGNED NOT NULL,
  `id_karyawan` varchar(32) NOT NULL,
  `notif_id` varchar(64) NOT NULL,
  `dibaca_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `onday_temp`
--

CREATE TABLE `onday_temp` (
  `id` int NOT NULL,
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `periode` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `modif` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `permohonan_cuti`
--

CREATE TABLE `permohonan_cuti` (
  `id` int NOT NULL,
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_pengajuan` enum('Cuti','Izin','Sakit') COLLATE utf8mb4_general_ci DEFAULT 'Cuti',
  `tahun` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `tanggal` date NOT NULL,
  `keperluan` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `keterangan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `pinjaman`
--

CREATE TABLE `pinjaman` (
  `id` int UNSIGNED NOT NULL,
  `id_karyawan` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `nominal` int NOT NULL DEFAULT '0',
  `tanggal_mulai` date DEFAULT NULL,
  `cicilan_bulanan` int NOT NULL DEFAULT '0',
  `mode_potong` enum('Otomatis','Tunda','Manual') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Otomatis',
  `status` enum('Aktif','Lunas','Batal') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Aktif',
  `catatan` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `dibuat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dibuat_oleh` varchar(64) COLLATE utf8mb4_general_ci NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `pinjaman_ajuan`
--

CREATE TABLE `pinjaman_ajuan` (
  `id` int UNSIGNED NOT NULL,
  `id_karyawan` varchar(32) NOT NULL,
  `nominal` int NOT NULL,
  `judul` varchar(150) NOT NULL DEFAULT '',
  `cicilan_usul` int NOT NULL DEFAULT '0',
  `keterangan` varchar(200) NOT NULL DEFAULT '',
  `status` enum('Pending','Disetujui','Ditolak') NOT NULL DEFAULT 'Pending',
  `diproses` datetime DEFAULT NULL,
  `diproses_oleh` varchar(64) NOT NULL DEFAULT '',
  `dibuat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `pinjaman_karyawan`
--

CREATE TABLE `pinjaman_karyawan` (
  `id` int NOT NULL,
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal` int NOT NULL,
  `sisa` int NOT NULL DEFAULT '0',
  `tanggal_mulai` date DEFAULT NULL,
  `mode_cicilan` enum('Manual','Otomatis') COLLATE utf8mb4_general_ci DEFAULT 'Manual',
  `cicilan_bulanan` int DEFAULT '0',
  `status` enum('Aktif','Lunas') COLLATE utf8mb4_general_ci DEFAULT 'Aktif',
  `keterangan` varchar(150) COLLATE utf8mb4_general_ci NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `pinjaman_trx`
--

CREATE TABLE `pinjaman_trx` (
  `id` int NOT NULL,
  `id_pinjaman` int UNSIGNED NOT NULL DEFAULT '0',
  `id_karyawan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `periode` varchar(7) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jenis` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nominal` int NOT NULL,
  `keterangan` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `cicilan_ke` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `reset_sandi`
--

CREATE TABLE `reset_sandi` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `dibuat` datetime NOT NULL,
  `kedaluwarsa` datetime NOT NULL,
  `dipakai` datetime DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_general_ci NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `target`
--

CREATE TABLE `target` (
  `id` int NOT NULL,
  `nip` varchar(100) NOT NULL,
  `bulan` varchar(100) NOT NULL,
  `tanggal` varchar(100) NOT NULL,
  `status` varchar(100) NOT NULL,
  `nominal` varchar(100) NOT NULL,
  `bukti` varchar(100) NOT NULL,
  `aprove` varchar(100) NOT NULL,
  `modif` varchar(100) NOT NULL,
  `keterangan` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int NOT NULL,
  `username` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `sandi_diubah` datetime DEFAULT NULL,
  `masuk_terakhir` datetime DEFAULT NULL,
  `nama` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `foto` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `level` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `divisi` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `blokir` varchar(5) COLLATE utf8mb4_general_ci NOT NULL,
  `otorisasi` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `modif` varchar(30) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `wa_ajuan_kirim`
--

CREATE TABLE `wa_ajuan_kirim` (
  `id` int UNSIGNED NOT NULL,
  `jenis` char(1) COLLATE utf8mb4_general_ci NOT NULL,
  `ajuan_id` int NOT NULL,
  `tujuan` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `waktu` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

-- --------------------------------------------------------

--
-- Table structure for table `wa_log`
--

CREATE TABLE `wa_log` (
  `id` int UNSIGNED NOT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tujuan` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `ringkas` varchar(120) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `berhasil` tinyint(1) NOT NULL DEFAULT '0',
  `keterangan` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absen_log`
--
ALTER TABLE `absen_log`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_absen_hari` (`id_karyawan`,`tanggal`),
  ADD KEY `idx_absen_periode` (`id_karyawan`,`periode`),
  ADD KEY `idx_absen_tanggal` (`tanggal`),
  ADD KEY `idx_absen_ket` (`keterangan`,`periode`);

--
-- Indexes for table `absen_rekap`
--
ALTER TABLE `absen_rekap`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_rekap` (`id_karyawan`,`periode`);

--
-- Indexes for table `divisi`
--
ALTER TABLE `divisi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_divisi` (`nama_divisi`);

--
-- Indexes for table `gaji_master`
--
ALTER TABLE `gaji_master`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_master` (`id_karyawan`);

--
-- Indexes for table `gaji_rekap`
--
ALTER TABLE `gaji_rekap`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_gaji` (`id_karyawan`,`periode`);

--
-- Indexes for table `heysoyam`
--
ALTER TABLE `heysoyam`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jejak`
--
ALTER TABLE `jejak`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_jejak` (`waktu`,`pelaku`);

--
-- Indexes for table `karyawan`
--
ALTER TABLE `karyawan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_nip` (`nip`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_divisi` (`divisi`);

--
-- Indexes for table `lembur`
--
ALTER TABLE `lembur`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lembur` (`id_karyawan`,`periode`);

--
-- Indexes for table `libur`
--
ALTER TABLE `libur`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_libur` (`bulan`,`tanggal`);

--
-- Indexes for table `notif_dibaca`
--
ALTER TABLE `notif_dibaca`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_karyawan_notif` (`id_karyawan`,`notif_id`),
  ADD KEY `idx_karyawan` (`id_karyawan`);

--
-- Indexes for table `onday_temp`
--
ALTER TABLE `onday_temp`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permohonan_cuti`
--
ALTER TABLE `permohonan_cuti`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_karyawan` (`id_karyawan`),
  ADD KEY `tanggal` (`tanggal`),
  ADD KEY `tgl_mulai` (`tgl_mulai`,`tgl_selesai`);

--
-- Indexes for table `pinjaman`
--
ALTER TABLE `pinjaman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nip_status` (`id_karyawan`,`status`),
  ADD KEY `idx_mulai` (`tanggal_mulai`);

--
-- Indexes for table `pinjaman_ajuan`
--
ALTER TABLE `pinjaman_ajuan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nip_status` (`id_karyawan`,`status`);

--
-- Indexes for table `pinjaman_karyawan`
--
ALTER TABLE `pinjaman_karyawan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pinjaman` (`id_karyawan`,`status`);

--
-- Indexes for table `pinjaman_trx`
--
ALTER TABLE `pinjaman_trx`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_trx` (`id_karyawan`,`periode`),
  ADD KEY `idx_pinjaman` (`id_pinjaman`);

--
-- Indexes for table `reset_sandi`
--
ALTER TABLE `reset_sandi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_token` (`token_hash`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `target`
--
ALTER TABLE `target`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_target` (`nip`,`bulan`,`status`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_username` (`username`),
  ADD KEY `idx_level` (`level`,`blokir`);

--
-- Indexes for table `wa_ajuan_kirim`
--
ALTER TABLE `wa_ajuan_kirim`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tujuan` (`tujuan`,`waktu`);

--
-- Indexes for table `wa_log`
--
ALTER TABLE `wa_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_waktu` (`waktu`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absen_log`
--
ALTER TABLE `absen_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13525;

--
-- AUTO_INCREMENT for table `absen_rekap`
--
ALTER TABLE `absen_rekap`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=518;

--
-- AUTO_INCREMENT for table `divisi`
--
ALTER TABLE `divisi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `gaji_master`
--
ALTER TABLE `gaji_master`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `gaji_rekap`
--
ALTER TABLE `gaji_rekap`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=603;

--
-- AUTO_INCREMENT for table `heysoyam`
--
ALTER TABLE `heysoyam`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `jejak`
--
ALTER TABLE `jejak`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=267;

--
-- AUTO_INCREMENT for table `karyawan`
--
ALTER TABLE `karyawan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `lembur`
--
ALTER TABLE `lembur`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `libur`
--
ALTER TABLE `libur`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `notif_dibaca`
--
ALTER TABLE `notif_dibaca`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `onday_temp`
--
ALTER TABLE `onday_temp`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=338;

--
-- AUTO_INCREMENT for table `permohonan_cuti`
--
ALTER TABLE `permohonan_cuti`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `pinjaman`
--
ALTER TABLE `pinjaman`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pinjaman_ajuan`
--
ALTER TABLE `pinjaman_ajuan`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pinjaman_karyawan`
--
ALTER TABLE `pinjaman_karyawan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `pinjaman_trx`
--
ALTER TABLE `pinjaman_trx`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=164;

--
-- AUTO_INCREMENT for table `reset_sandi`
--
ALTER TABLE `reset_sandi`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `target`
--
ALTER TABLE `target`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1094;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `wa_ajuan_kirim`
--
ALTER TABLE `wa_ajuan_kirim`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `wa_log`
--
ALTER TABLE `wa_log`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
