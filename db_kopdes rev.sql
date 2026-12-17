-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 05:19 AM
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
-- Database: `db_kopdes`
--

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

CREATE TABLE `anggota` (
  `ID_Anggota` varchar(10) NOT NULL,
  `Nama_Anggota` varchar(100) NOT NULL,
  `Alamat` varchar(200) NOT NULL,
  `Dusun` varchar(50) NOT NULL,
  `RW` varchar(5) NOT NULL,
  `No_HP` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `anggota`
--

INSERT INTO `anggota` (`ID_Anggota`, `Nama_Anggota`, `Alamat`, `Dusun`, `RW`, `No_HP`) VALUES
('A001', 'Arifin', 'Jl. Mawar No. 5', 'Dusun Gubeng', '01', '081234567801'),
('A002', 'Reihan', 'Jl. Melati No. 12', 'Dusun Surabaya', '02', '081234567802');

-- --------------------------------------------------------

--
-- Table structure for table `angsuran`
--

CREATE TABLE `angsuran` (
  `No_Pinjaman` varchar(10) NOT NULL,
  `Angsuran_Ke` int(11) NOT NULL CHECK (`Angsuran_Ke` > 0),
  `Tgl_Bayar` date NOT NULL,
  `Jumlah_Bayar` decimal(15,2) NOT NULL CHECK (`Jumlah_Bayar` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `angsuran`
--

INSERT INTO `angsuran` (`No_Pinjaman`, `Angsuran_Ke`, `Tgl_Bayar`, `Jumlah_Bayar`) VALUES
('P001', 1, '2026-02-10', 1000000.00),
('P001', 2, '2026-03-10', 1000000.00),
('P002', 1, '2026-02-15', 1000000.00),
('P002', 2, '2026-03-15', 1000000.00),
('P003', 1, '2026-03-01', 1000000.00);

-- --------------------------------------------------------

--
-- Table structure for table `barang_sembako`
--

CREATE TABLE `barang_sembako` (
  `Kode_Barang` varchar(10) NOT NULL,
  `Nama_Barang` varchar(100) NOT NULL,
  `Satuan` varchar(30) NOT NULL,
  `Harga_Satuan` decimal(12,2) NOT NULL CHECK (`Harga_Satuan` >= 0),
  `Stok` int(11) NOT NULL DEFAULT 0 CHECK (`Stok` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang_sembako`
--

INSERT INTO `barang_sembako` (`Kode_Barang`, `Nama_Barang`, `Satuan`, `Harga_Satuan`, `Stok`) VALUES
('B01', 'Beras 5 Kg', 'Karung', 65000.00, 50),
('B02', 'Minyak Goreng 1 L', 'Botol', 18000.00, 40),
('B03', 'Gula Pasir 1 Kg', 'Bungkus', 17000.00, 60);

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi_sembako`
--

CREATE TABLE `detail_transaksi_sembako` (
  `No_Transaksi` varchar(10) NOT NULL,
  `Kode_Barang` varchar(10) NOT NULL,
  `Jumlah_Beli` int(11) NOT NULL CHECK (`Jumlah_Beli` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_transaksi_sembako`
--

INSERT INTO `detail_transaksi_sembako` (`No_Transaksi`, `Kode_Barang`, `Jumlah_Beli`) VALUES
('T001', 'B01', 2),
('T001', 'B02', 3),
('T002', 'B01', 1),
('T002', 'B03', 4),
('T003', 'B03', 2);

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi_simpanan`
--

CREATE TABLE `detail_transaksi_simpanan` (
  `No_Setoran` varchar(10) NOT NULL,
  `Kode_Jenis` varchar(10) NOT NULL,
  `Jumlah_Setor` decimal(12,2) NOT NULL CHECK (`Jumlah_Setor` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_transaksi_simpanan`
--

INSERT INTO `detail_transaksi_simpanan` (`No_Setoran`, `Kode_Jenis`, `Jumlah_Setor`) VALUES
('S001', 'JS01', 100000.00),
('S001', 'JS02', 50000.00),
('S002', 'JS01', 100000.00),
('S002', 'JS02', 50000.00),
('S002', 'JS03', 200000.00),
('S003', 'JS02', 50000.00);

-- --------------------------------------------------------

--
-- Table structure for table `jenis_simpanan`
--

CREATE TABLE `jenis_simpanan` (
  `Kode_Jenis` varchar(10) NOT NULL,
  `Nama_Jenis` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jenis_simpanan`
--

INSERT INTO `jenis_simpanan` (`Kode_Jenis`, `Nama_Jenis`) VALUES
('JS01', 'Simpanan Pokok'),
('JS02', 'Simpanan Wajib'),
('JS03', 'Simpanan Sukarela');

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_pinjaman`
--

CREATE TABLE `pengajuan_pinjaman` (
  `No_Pinjaman` varchar(10) NOT NULL,
  `Tgl_Pengajuan` date NOT NULL,
  `ID_Anggota` varchar(10) NOT NULL,
  `ID_Pengurus` varchar(10) NOT NULL,
  `Jumlah_Pinjaman` decimal(15,2) NOT NULL CHECK (`Jumlah_Pinjaman` > 0),
  `Tenor_Bulan` int(11) NOT NULL CHECK (`Tenor_Bulan` > 0),
  `Bunga_Persen` decimal(5,2) NOT NULL CHECK (`Bunga_Persen` >= 0),
  `Status_Pinjaman` varchar(20) NOT NULL DEFAULT 'Pending',
  `Tgl_Keputusan` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengajuan_pinjaman`
--

INSERT INTO `pengajuan_pinjaman` (`No_Pinjaman`, `Tgl_Pengajuan`, `ID_Anggota`, `ID_Pengurus`, `Jumlah_Pinjaman`, `Tenor_Bulan`, `Bunga_Persen`, `Status_Pinjaman`, `Tgl_Keputusan`) VALUES
('P001', '2026-01-10', 'A001', 'G01', 5000000.00, 5, 1.50, 'Aktif', '2026-01-12'),
('P002', '2026-01-15', 'A002', 'G02', 3000000.00, 3, 1.50, 'Aktif', '2026-01-16'),
('P003', '2026-02-01', 'A001', 'G01', 2000000.00, 2, 1.50, 'Aktif', '2026-02-02');

-- --------------------------------------------------------

--
-- Table structure for table `pengurus`
--

CREATE TABLE `pengurus` (
  `ID_Pengurus` varchar(10) NOT NULL,
  `Nama_Pengurus` varchar(100) NOT NULL,
  `Jabatan` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengurus`
--

INSERT INTO `pengurus` (`ID_Pengurus`, `Nama_Pengurus`, `Jabatan`) VALUES
('G01', 'Evan', 'Ketua'),
('G02', 'Fatih', 'Bendahara');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_sembako`
--

CREATE TABLE `transaksi_sembako` (
  `No_Transaksi` varchar(10) NOT NULL,
  `Tgl_Transaksi` date NOT NULL,
  `ID_Anggota` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaksi_sembako`
--

INSERT INTO `transaksi_sembako` (`No_Transaksi`, `Tgl_Transaksi`, `ID_Anggota`) VALUES
('T001', '2026-02-10', 'A001'),
('T002', '2026-02-11', 'A002'),
('T003', '2026-02-12', 'A001');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_simpanan`
--

CREATE TABLE `transaksi_simpanan` (
  `No_Setoran` varchar(10) NOT NULL,
  `Tgl_Setor` date NOT NULL,
  `ID_Anggota` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaksi_simpanan`
--

INSERT INTO `transaksi_simpanan` (`No_Setoran`, `Tgl_Setor`, `ID_Anggota`) VALUES
('S001', '2026-01-05', 'A001'),
('S002', '2026-01-06', 'A002'),
('S003', '2026-02-05', 'A001');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_bukti_setoran`
-- (See below for the actual view)
--
CREATE TABLE `v_bukti_setoran` (
`No_Setoran` varchar(10)
,`Tgl_Setor` date
,`ID_Anggota` varchar(10)
,`Nama_Anggota` varchar(100)
,`Dusun` varchar(50)
,`RW` varchar(5)
,`Kode_Jenis` varchar(10)
,`Nama_Jenis` varchar(50)
,`Jumlah_Setor` decimal(12,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_kartu_pinjaman`
-- (See below for the actual view)
--
CREATE TABLE `v_kartu_pinjaman` (
`No_Pinjaman` varchar(10)
,`Tgl_Pengajuan` date
,`ID_Anggota` varchar(10)
,`Nama_Anggota` varchar(100)
,`Alamat` varchar(200)
,`Dusun` varchar(50)
,`RW` varchar(5)
,`No_HP` varchar(15)
,`Jumlah_Pinjaman` decimal(15,2)
,`Tenor_Bulan` int(11)
,`Bunga_Persen` decimal(5,2)
,`Status_Pinjaman` varchar(20)
,`ID_Pengurus` varchar(10)
,`Nama_Pengurus` varchar(100)
,`Jabatan` varchar(50)
,`Tgl_Keputusan` date
,`Angsuran_Ke` int(11)
,`Tgl_Bayar` date
,`Jumlah_Bayar` decimal(15,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_struk_belanja`
-- (See below for the actual view)
--
CREATE TABLE `v_struk_belanja` (
`No_Transaksi` varchar(10)
,`Tgl_Transaksi` date
,`ID_Anggota` varchar(10)
,`Nama_Anggota` varchar(100)
,`Dusun` varchar(50)
,`RW` varchar(5)
,`Kode_Barang` varchar(10)
,`Nama_Barang` varchar(100)
,`Satuan` varchar(30)
,`Harga_Satuan` decimal(12,2)
,`Jumlah_Beli` int(11)
,`Subtotal` decimal(22,2)
);

-- --------------------------------------------------------

--
-- Structure for view `v_bukti_setoran`
--
DROP TABLE IF EXISTS `v_bukti_setoran`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_bukti_setoran`  AS SELECT `ts`.`No_Setoran` AS `No_Setoran`, `ts`.`Tgl_Setor` AS `Tgl_Setor`, `a`.`ID_Anggota` AS `ID_Anggota`, `a`.`Nama_Anggota` AS `Nama_Anggota`, `a`.`Dusun` AS `Dusun`, `a`.`RW` AS `RW`, `js`.`Kode_Jenis` AS `Kode_Jenis`, `js`.`Nama_Jenis` AS `Nama_Jenis`, `dts`.`Jumlah_Setor` AS `Jumlah_Setor` FROM (((`transaksi_simpanan` `ts` join `anggota` `a` on(`ts`.`ID_Anggota` = `a`.`ID_Anggota`)) join `detail_transaksi_simpanan` `dts` on(`ts`.`No_Setoran` = `dts`.`No_Setoran`)) join `jenis_simpanan` `js` on(`dts`.`Kode_Jenis` = `js`.`Kode_Jenis`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_kartu_pinjaman`
--
DROP TABLE IF EXISTS `v_kartu_pinjaman`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_kartu_pinjaman`  AS SELECT `pp`.`No_Pinjaman` AS `No_Pinjaman`, `pp`.`Tgl_Pengajuan` AS `Tgl_Pengajuan`, `a`.`ID_Anggota` AS `ID_Anggota`, `a`.`Nama_Anggota` AS `Nama_Anggota`, `a`.`Alamat` AS `Alamat`, `a`.`Dusun` AS `Dusun`, `a`.`RW` AS `RW`, `a`.`No_HP` AS `No_HP`, `pp`.`Jumlah_Pinjaman` AS `Jumlah_Pinjaman`, `pp`.`Tenor_Bulan` AS `Tenor_Bulan`, `pp`.`Bunga_Persen` AS `Bunga_Persen`, `pp`.`Status_Pinjaman` AS `Status_Pinjaman`, `p`.`ID_Pengurus` AS `ID_Pengurus`, `p`.`Nama_Pengurus` AS `Nama_Pengurus`, `p`.`Jabatan` AS `Jabatan`, `pp`.`Tgl_Keputusan` AS `Tgl_Keputusan`, `ang`.`Angsuran_Ke` AS `Angsuran_Ke`, `ang`.`Tgl_Bayar` AS `Tgl_Bayar`, `ang`.`Jumlah_Bayar` AS `Jumlah_Bayar` FROM (((`pengajuan_pinjaman` `pp` join `anggota` `a` on(`pp`.`ID_Anggota` = `a`.`ID_Anggota`)) join `pengurus` `p` on(`pp`.`ID_Pengurus` = `p`.`ID_Pengurus`)) left join `angsuran` `ang` on(`pp`.`No_Pinjaman` = `ang`.`No_Pinjaman`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_struk_belanja`
--
DROP TABLE IF EXISTS `v_struk_belanja`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_struk_belanja`  AS SELECT `tsem`.`No_Transaksi` AS `No_Transaksi`, `tsem`.`Tgl_Transaksi` AS `Tgl_Transaksi`, `a`.`ID_Anggota` AS `ID_Anggota`, `a`.`Nama_Anggota` AS `Nama_Anggota`, `a`.`Dusun` AS `Dusun`, `a`.`RW` AS `RW`, `b`.`Kode_Barang` AS `Kode_Barang`, `b`.`Nama_Barang` AS `Nama_Barang`, `b`.`Satuan` AS `Satuan`, `b`.`Harga_Satuan` AS `Harga_Satuan`, `dsem`.`Jumlah_Beli` AS `Jumlah_Beli`, `b`.`Harga_Satuan`* `dsem`.`Jumlah_Beli` AS `Subtotal` FROM (((`transaksi_sembako` `tsem` join `anggota` `a` on(`tsem`.`ID_Anggota` = `a`.`ID_Anggota`)) join `detail_transaksi_sembako` `dsem` on(`tsem`.`No_Transaksi` = `dsem`.`No_Transaksi`)) join `barang_sembako` `b` on(`dsem`.`Kode_Barang` = `b`.`Kode_Barang`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`ID_Anggota`);

--
-- Indexes for table `angsuran`
--
ALTER TABLE `angsuran`
  ADD PRIMARY KEY (`No_Pinjaman`,`Angsuran_Ke`);

--
-- Indexes for table `barang_sembako`
--
ALTER TABLE `barang_sembako`
  ADD PRIMARY KEY (`Kode_Barang`);

--
-- Indexes for table `detail_transaksi_sembako`
--
ALTER TABLE `detail_transaksi_sembako`
  ADD PRIMARY KEY (`No_Transaksi`,`Kode_Barang`),
  ADD KEY `fk_detsembako_barang` (`Kode_Barang`);

--
-- Indexes for table `detail_transaksi_simpanan`
--
ALTER TABLE `detail_transaksi_simpanan`
  ADD PRIMARY KEY (`No_Setoran`,`Kode_Jenis`),
  ADD KEY `fk_detsimp_jenis` (`Kode_Jenis`);

--
-- Indexes for table `jenis_simpanan`
--
ALTER TABLE `jenis_simpanan`
  ADD PRIMARY KEY (`Kode_Jenis`);

--
-- Indexes for table `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  ADD PRIMARY KEY (`No_Pinjaman`),
  ADD KEY `fk_pinjaman_anggota` (`ID_Anggota`),
  ADD KEY `fk_pinjaman_pengurus` (`ID_Pengurus`);

--
-- Indexes for table `pengurus`
--
ALTER TABLE `pengurus`
  ADD PRIMARY KEY (`ID_Pengurus`);

--
-- Indexes for table `transaksi_sembako`
--
ALTER TABLE `transaksi_sembako`
  ADD PRIMARY KEY (`No_Transaksi`),
  ADD KEY `fk_sembako_anggota` (`ID_Anggota`);

--
-- Indexes for table `transaksi_simpanan`
--
ALTER TABLE `transaksi_simpanan`
  ADD PRIMARY KEY (`No_Setoran`),
  ADD KEY `fk_simpanan_anggota` (`ID_Anggota`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `angsuran`
--
ALTER TABLE `angsuran`
  ADD CONSTRAINT `fk_angsuran_pinjaman` FOREIGN KEY (`No_Pinjaman`) REFERENCES `pengajuan_pinjaman` (`No_Pinjaman`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `detail_transaksi_sembako`
--
ALTER TABLE `detail_transaksi_sembako`
  ADD CONSTRAINT `fk_detsembako_barang` FOREIGN KEY (`Kode_Barang`) REFERENCES `barang_sembako` (`Kode_Barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detsembako_transaksi` FOREIGN KEY (`No_Transaksi`) REFERENCES `transaksi_sembako` (`No_Transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `detail_transaksi_simpanan`
--
ALTER TABLE `detail_transaksi_simpanan`
  ADD CONSTRAINT `fk_detsimp_jenis` FOREIGN KEY (`Kode_Jenis`) REFERENCES `jenis_simpanan` (`Kode_Jenis`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detsimp_setoran` FOREIGN KEY (`No_Setoran`) REFERENCES `transaksi_simpanan` (`No_Setoran`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  ADD CONSTRAINT `fk_pinjaman_anggota` FOREIGN KEY (`ID_Anggota`) REFERENCES `anggota` (`ID_Anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pinjaman_pengurus` FOREIGN KEY (`ID_Pengurus`) REFERENCES `pengurus` (`ID_Pengurus`) ON UPDATE CASCADE;

--
-- Constraints for table `transaksi_sembako`
--
ALTER TABLE `transaksi_sembako`
  ADD CONSTRAINT `fk_sembako_anggota` FOREIGN KEY (`ID_Anggota`) REFERENCES `anggota` (`ID_Anggota`) ON UPDATE CASCADE;

--
-- Constraints for table `transaksi_simpanan`
--
ALTER TABLE `transaksi_simpanan`
  ADD CONSTRAINT `fk_simpanan_anggota` FOREIGN KEY (`ID_Anggota`) REFERENCES `anggota` (`ID_Anggota`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
