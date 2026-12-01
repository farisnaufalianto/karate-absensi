-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 05:56 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `karate_absensi`
--
CREATE DATABASE IF NOT EXISTS `karate_absensi` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `karate_absensi`;

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_latihan`
--

DROP TABLE IF EXISTS `jadwal_latihan`;
CREATE TABLE `jadwal_latihan` (
  `id_jadwal` int(11) NOT NULL,
  `nama_latihan` varchar(100) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `lokasi` varchar(100) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `radius_m` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jadwal_latihan`
--

INSERT INTO `jadwal_latihan` (`id_jadwal`, `nama_latihan`, `tanggal`, `jam_mulai`, `jam_selesai`, `lokasi`, `latitude`, `longitude`, `radius_m`) VALUES
(1, 'Latihan kumite', '2026-10-30', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(2, 'Latihan teknik dasar', '2026-11-02', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(3, 'Latihan kata', '2026-11-04', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(4, 'Latihan kumite', '2026-11-06', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(5, 'Latihan teknik dasar', '2026-11-09', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(6, 'Latihan kata', '2026-11-11', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(7, 'Latihan kumite', '2026-11-13', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(8, 'Latihan teknik dasar', '2026-11-10', '16:00:00', '18:00:00', 'Dojo Utama', NULL, NULL, NULL),
(9, 'Latihan Kihon Dasar', '2026-11-30', '16:00:00', '18:00:00', 'Dojo Taekwondo', NULL, NULL, NULL),
(10, 'Latihan Kata Heian', '2026-12-02', '16:00:00', '18:00:00', 'Dojo Taekwondo', NULL, NULL, NULL),
(11, 'Latihan Kumite', '2026-12-04', '16:00:00', '18:00:00', 'Dojo Taekwondo', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kehadiran`
--

DROP TABLE IF EXISTS `kehadiran`;
CREATE TABLE `kehadiran` (
  `id_kehadiran` int(11) NOT NULL,
  `id_jadwal` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `waktu_absen` datetime NOT NULL,
  `metode` enum('QR','Manual') NOT NULL,
  `status` enum('Hadir','Izin','Tidak Hadir') NOT NULL,
  `alasan_izin` text DEFAULT NULL,
  `lat_peserta` decimal(10,7) DEFAULT NULL,
  `lng_peserta` decimal(10,7) DEFAULT NULL,
  `jarak_m` int(11) DEFAULT NULL,
  `status_lokasi` enum('Sesuai','Di luar area') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kehadiran`
--

INSERT INTO `kehadiran` (`id_kehadiran`, `id_jadwal`, `id_pengguna`, `waktu_absen`, `metode`, `status`, `alasan_izin`, `lat_peserta`, `lng_peserta`, `jarak_m`, `status_lokasi`) VALUES
(1, 4, 1, '2026-11-06 16:02:00', 'Manual', 'Hadir', NULL, NULL, NULL, NULL, NULL),
(2, 3, 1, '2026-11-04 10:15:00', 'Manual', 'Izin', 'Ada keperluan keluarga', NULL, NULL, NULL, NULL),
(3, 2, 1, '2026-11-02 16:01:00', 'Manual', 'Hadir', NULL, NULL, NULL, NULL, NULL),
(4, 1, 1, '2026-10-30 18:00:00', 'Manual', 'Tidak Hadir', NULL, NULL, NULL, NULL, NULL),
(6, 7, 1, '2026-11-09 12:54:28', 'Manual', 'Hadir', NULL, NULL, NULL, NULL, NULL),
(8, 6, 3, '2026-11-10 11:04:46', 'Manual', 'Hadir', NULL, NULL, NULL, NULL, NULL),
(9, 6, 2, '2026-11-10 11:04:53', 'Manual', 'Izin', 'izin lagi ada urusan', NULL, NULL, NULL, NULL),
(10, 8, 1, '2026-11-10 13:43:43', 'Manual', 'Izin', 'sakit', NULL, NULL, NULL, NULL),
(11, 9, 2, '2026-11-30 14:55:05', 'Manual', 'Izin', 'sakit', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

DROP TABLE IF EXISTS `pengguna`;
CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin','pelatih','peserta') NOT NULL DEFAULT 'peserta',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `username`, `email`, `password_hash`, `nama`, `role`, `status_aktif`) VALUES
(1, 'faris', 'faris123@gmail.com', '$2y$10$y1.rWQTfgdsemo1DMqgbL.C8Imch0de8JA43XfdGQNZO.orufWs1a', 'Faris', 'peserta', 1),
(2, 'anangsaputra@gmail.com', 'anangsaputra@gmail.com', '$2y$10$y1.rWQTfgdsemo1DMqgbL.C8Imch0de8JA43XfdGQNZO.orufWs1a', 'Anang Saputra', 'peserta', 1),
(3, 'emailrizky@gmail.com', 'emailrizky@gmail.com', '$2y$10$y1.rWQTfgdsemo1DMqgbL.C8Imch0de8JA43XfdGQNZO.orufWs1a', 'M. Rizky Ramdani', 'peserta', 1),
(11, 'admin', 'admin@karatedojo.id', '$2y$10$Pnfj4Cs/Q4k01gI2EwltTez/bQ36hkaK6S6diUuRuRKvhmx534HsG', 'Admin', 'admin', 1);

-- --------------------------------------------------------

--
-- Table structure for table `permintaan_reset`
--

DROP TABLE IF EXISTS `permintaan_reset`;
CREATE TABLE `permintaan_reset` (
  `id_permintaan` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `waktu` datetime NOT NULL,
  `status` enum('Menunggu','Selesai') NOT NULL DEFAULT 'Menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `jadwal_latihan`
--
ALTER TABLE `jadwal_latihan`
  ADD PRIMARY KEY (`id_jadwal`);

--
-- Indexes for table `kehadiran`
--
ALTER TABLE `kehadiran`
  ADD PRIMARY KEY (`id_kehadiran`),
  ADD UNIQUE KEY `satu_absen` (`id_jadwal`,`id_pengguna`),
  ADD KEY `id_pengguna` (`id_pengguna`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `permintaan_reset`
--
ALTER TABLE `permintaan_reset`
  ADD PRIMARY KEY (`id_permintaan`),
  ADD KEY `id_pengguna` (`id_pengguna`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `jadwal_latihan`
--
ALTER TABLE `jadwal_latihan`
  MODIFY `id_jadwal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `kehadiran`
--
ALTER TABLE `kehadiran`
  MODIFY `id_kehadiran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `permintaan_reset`
--
ALTER TABLE `permintaan_reset`
  MODIFY `id_permintaan` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `kehadiran`
--
ALTER TABLE `kehadiran`
  ADD CONSTRAINT `kehadiran_ibfk_1` FOREIGN KEY (`id_jadwal`) REFERENCES `jadwal_latihan` (`id_jadwal`),
  ADD CONSTRAINT `kehadiran_ibfk_2` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `permintaan_reset`
--
ALTER TABLE `permintaan_reset`
  ADD CONSTRAINT `permintaan_reset_ibfk_1` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
