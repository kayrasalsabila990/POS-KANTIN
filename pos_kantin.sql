-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 01, 2026 at 06:52 AM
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
-- Database: `pos_kantin`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int NOT NULL,
  `id_kategori` int DEFAULT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `stok` int NOT NULL DEFAULT '0',
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `nama_barang`, `harga`, `stok`, `gambar`) VALUES
(1, 1, 'Nasi Goreng', '12000.00', 7, NULL),
(2, 1, 'Roti Cokelat', '5000.00', 6, NULL),
(3, 2, 'Es Teh', '3000.00', 14, NULL),
(4, 2, 'Air Mineral', '4000.00', 9, NULL),
(5, 3, 'Keripik', '2000.00', 9, NULL),
(6, 2, 'Chiki', '3000.00', 71, NULL),
(7, 2, 'Es krim', '5000.00', 35, NULL),
(8, 1, 'Burger', '6000.00', 8, NULL),
(9, 1, 'Donat keju', '4000.00', 22, NULL),
(10, 2, 'kopi', '5000.00', 27, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `id_barang` int NOT NULL,
  `jumlah` int NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_barang`, `jumlah`, `harga_satuan`) VALUES
(1, 1, 4, 3, '4000.00'),
(2, 1, 6, 3, '3000.00'),
(3, 1, 3, 3, '3000.00'),
(4, 1, 5, 3, '2000.00'),
(5, 1, 1, 4, '12000.00'),
(6, 1, 2, 3, '5000.00'),
(7, 2, 4, 1, '4000.00'),
(8, 2, 6, 1, '3000.00'),
(9, 2, 5, 1, '2000.00'),
(10, 3, 4, 3, '4000.00'),
(11, 3, 6, 4, '3000.00'),
(12, 3, 3, 4, '3000.00'),
(13, 3, 5, 5, '2000.00'),
(14, 3, 1, 2, '12000.00'),
(15, 3, 2, 1, '5000.00'),
(16, 4, 4, 5, '4000.00'),
(17, 4, 6, 3, '3000.00'),
(18, 4, 7, 2, '5000.00'),
(19, 4, 3, 1, '3000.00'),
(20, 5, 4, 2, '4000.00'),
(21, 5, 8, 1, '6000.00'),
(22, 5, 6, 4, '3000.00'),
(23, 5, 3, 2, '3000.00'),
(24, 5, 1, 1, '12000.00'),
(25, 6, 7, 4, '5000.00'),
(26, 7, 4, 2, '4000.00'),
(27, 7, 7, 2, '5000.00'),
(28, 8, 7, 3, '5000.00'),
(29, 8, 5, 2, '2000.00'),
(30, 8, 1, 3, '12000.00'),
(31, 8, 2, 2, '5000.00'),
(32, 9, 7, 2, '5000.00'),
(33, 9, 3, 2, '3000.00'),
(34, 9, 1, 3, '12000.00'),
(35, 10, 8, 1, '6000.00'),
(36, 10, 6, 5, '3000.00'),
(37, 10, 9, 2, '4000.00'),
(38, 10, 3, 4, '3000.00'),
(39, 10, 10, 3, '5000.00'),
(40, 10, 2, 3, '5000.00');

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Makanan'),
(2, 'Minuman'),
(3, 'Snack');

-- --------------------------------------------------------

--
-- Table structure for table `log_stok`
--

CREATE TABLE `log_stok` (
  `id_log` int NOT NULL,
  `id_barang` int NOT NULL,
  `perubahan` int NOT NULL,
  `keterangan` varchar(100) DEFAULT NULL,
  `tanggal` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `metode_pembayaran` enum('Tunai','Qris') NOT NULL,
  `juamlah_bayar` decimal(12,2) NOT NULL,
  `tanggal_bayar` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `tanggal` datetime DEFAULT CURRENT_TIMESTAMP,
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `metode_pembayaran` varchar(20) NOT NULL DEFAULT 'Cash'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_user`, `tanggal`, `total`, `metode_pembayaran`) VALUES
(1, 1, '2026-11-03 16:12:27', '99000.00', 'Cash'),
(2, 3, '2026-11-03 16:47:52', '9000.00', 'Cash'),
(3, 3, '2026-11-03 16:52:31', '75000.00', 'Cash'),
(4, 5, '2026-11-03 21:15:03', '42000.00', 'Cash'),
(5, 5, '2026-11-03 22:04:41', '44000.00', 'Cash'),
(6, 6, '2026-11-29 18:12:05', '20000.00', 'Cash'),
(7, 6, '2026-11-29 18:39:47', '18000.00', 'QRIS'),
(8, 6, '2026-11-29 19:07:15', '65000.00', 'QRIS'),
(9, 6, '2026-11-29 20:22:33', '52000.00', 'QRIS'),
(10, 1, '2026-12-01 13:39:07', '71000.00', 'QRIS');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama_user` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Owner','Kasir') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_user`, `username`, `password`, `role`) VALUES
(1, 'Owner Kantin', 'Owner', '$2y$10$xPYzmBiZ7Exw3U1j3bQuYu7VFACPG.UyenBi5oYrlN.qEcJFgHE7K', 'Owner'),
(3, 'khaira salsabila', 'kaira', '$2y$10$ThaIZ3qbaTYxFUzXMOd4DOwldxUzzObcAzJ7qUd1GwsOSKk/GF7eG', 'Kasir'),
(5, 'Raditya Rai', 'Radit Kasir', '$2y$10$DlOwtI7ywa7e2zXg2V236.ycJmAC/UQFyXKAyCTpFx6zLJ4jifth6', 'Kasir'),
(6, 'engkay', 'kasir engkay', '$2y$10$VCTQdbEMG0KjcabIGW8BJesXsQTDa1QV8EBxR610O1mxx2hgnePbW', 'Kasir'),
(7, 'nana', 'kasir nana', '$2y$10$tzel0YHyzOTFyfUaqSOBMejVnbF2AFNQHICm1BVTraRc/FfVv20N6', 'Kasir');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `log_stok`
--
ALTER TABLE `log_stok`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_transaksi` (`id_transaksi`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `log_stok`
--
ALTER TABLE `log_stok`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `barang_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`),
  ADD CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Constraints for table `log_stok`
--
ALTER TABLE `log_stok`
  ADD CONSTRAINT `log_stok_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`);

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
