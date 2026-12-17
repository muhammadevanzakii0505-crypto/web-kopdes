<?php
declare(strict_types=1);

/**
 * ============================================================================
 * SISTEM INFORMASI KOPERASI DESA MERAH PUTIH (VERSI SATU FILE LENGKAP)
 * Menggabungkan seluruh kode aplikasi PHP 8.2 (PDO), tampilan Bootstrap 5 &
 * Chart.js, serta skema + data awal + migrasi database MariaDB dalam 1 file.
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// 1. KONFIGURASI & SESI
// ----------------------------------------------------------------------------
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'db_kopdes';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NAME = 'Kopdes Merah Putih';
const BUNGA_PINJAMAN_DEFAULT = 1.50;
const ITEMS_PER_PAGE = 10;

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ----------------------------------------------------------------------------
// 2. SKEMA DATABASE & MIGRASI TERSEMAT (AUTO-SETUP SAAT PERTAMA DIJALANKAN)
// ----------------------------------------------------------------------------
function embeddedDatabaseSql(): string
{
    return <<<'SQL'
CREATE TABLE IF NOT EXISTS `anggota` (
  `ID_Anggota` varchar(10) NOT NULL,
  `Nama_Anggota` varchar(100) NOT NULL,
  `Alamat` varchar(200) NOT NULL,
  `Dusun` varchar(50) NOT NULL,
  `RW` varchar(5) NOT NULL,
  `No_HP` varchar(15) NOT NULL,
  PRIMARY KEY (`ID_Anggota`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `anggota` (`ID_Anggota`, `Nama_Anggota`, `Alamat`, `Dusun`, `RW`, `No_HP`) VALUES
('A001', 'Arifin', 'Jl. Mawar No. 5', 'Dusun Gubeng', '01', '081234567801'),
('A002', 'Reihan', 'Jl. Melati No. 12', 'Dusun Surabaya', '02', '081234567802');

CREATE TABLE IF NOT EXISTS `pengurus` (
  `ID_Pengurus` varchar(10) NOT NULL,
  `Nama_Pengurus` varchar(100) NOT NULL,
  `Jabatan` varchar(50) NOT NULL,
  PRIMARY KEY (`ID_Pengurus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `pengurus` (`ID_Pengurus`, `Nama_Pengurus`, `Jabatan`) VALUES
('G01', 'Evan', 'Ketua'),
('G02', 'Fatih', 'Bendahara');

CREATE TABLE IF NOT EXISTS `jenis_simpanan` (
  `Kode_Jenis` varchar(10) NOT NULL,
  `Nama_Jenis` varchar(50) NOT NULL,
  PRIMARY KEY (`Kode_Jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `jenis_simpanan` (`Kode_Jenis`, `Nama_Jenis`) VALUES
('JS01', 'Simpanan Pokok'),
('JS02', 'Simpanan Wajib'),
('JS03', 'Simpanan Sukarela');

CREATE TABLE IF NOT EXISTS `barang_sembako` (
  `Kode_Barang` varchar(10) NOT NULL,
  `Nama_Barang` varchar(100) NOT NULL,
  `Satuan` varchar(30) NOT NULL,
  `Harga_Satuan` decimal(12,2) NOT NULL CHECK (`Harga_Satuan` >= 0),
  `Stok` int(11) NOT NULL DEFAULT 0 CHECK (`Stok` >= 0),
  PRIMARY KEY (`Kode_Barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `barang_sembako` (`Kode_Barang`, `Nama_Barang`, `Satuan`, `Harga_Satuan`, `Stok`) VALUES
('B01', 'Beras 5 Kg', 'Karung', 65000.00, 50),
('B02', 'Minyak Goreng 1 L', 'Botol', 18000.00, 40),
('B03', 'Gula Pasir 1 Kg', 'Bungkus', 17000.00, 60);

CREATE TABLE IF NOT EXISTS `transaksi_simpanan` (
  `No_Setoran` varchar(10) NOT NULL,
  `Tgl_Setor` date NOT NULL,
  `ID_Anggota` varchar(10) NOT NULL,
  PRIMARY KEY (`No_Setoran`),
  KEY `fk_simpanan_anggota` (`ID_Anggota`),
  CONSTRAINT `fk_simpanan_anggota` FOREIGN KEY (`ID_Anggota`) REFERENCES `anggota` (`ID_Anggota`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `transaksi_simpanan` (`No_Setoran`, `Tgl_Setor`, `ID_Anggota`) VALUES
('S001', '2026-01-05', 'A001'),
('S002', '2026-01-06', 'A002'),
('S003', '2026-02-05', 'A001');

CREATE TABLE IF NOT EXISTS `detail_transaksi_simpanan` (
  `No_Setoran` varchar(10) NOT NULL,
  `Kode_Jenis` varchar(10) NOT NULL,
  `Jumlah_Setor` decimal(12,2) NOT NULL CHECK (`Jumlah_Setor` > 0),
  PRIMARY KEY (`No_Setoran`,`Kode_Jenis`),
  KEY `fk_detsimp_jenis` (`Kode_Jenis`),
  CONSTRAINT `fk_detsimp_jenis` FOREIGN KEY (`Kode_Jenis`) REFERENCES `jenis_simpanan` (`Kode_Jenis`) ON UPDATE CASCADE,
  CONSTRAINT `fk_detsimp_setoran` FOREIGN KEY (`No_Setoran`) REFERENCES `transaksi_simpanan` (`No_Setoran`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `detail_transaksi_simpanan` (`No_Setoran`, `Kode_Jenis`, `Jumlah_Setor`) VALUES
('S001', 'JS01', 100000.00),
('S001', 'JS02', 50000.00),
('S002', 'JS01', 100000.00),
('S002', 'JS02', 50000.00),
('S002', 'JS03', 200000.00),
('S003', 'JS02', 50000.00);

CREATE TABLE IF NOT EXISTS `pengajuan_pinjaman` (
  `No_Pinjaman` varchar(10) NOT NULL,
  `Tgl_Pengajuan` date NOT NULL,
  `ID_Anggota` varchar(10) NOT NULL,
  `ID_Pengurus` varchar(10) DEFAULT NULL,
  `Jumlah_Pinjaman` decimal(15,2) NOT NULL CHECK (`Jumlah_Pinjaman` > 0),
  `Tenor_Bulan` int(11) NOT NULL CHECK (`Tenor_Bulan` > 0),
  `Bunga_Persen` decimal(5,2) NOT NULL CHECK (`Bunga_Persen` >= 0),
  `Status_Pinjaman` varchar(20) NOT NULL DEFAULT 'Pending',
  `Tgl_Keputusan` date DEFAULT NULL,
  PRIMARY KEY (`No_Pinjaman`),
  KEY `fk_pinjaman_anggota` (`ID_Anggota`),
  KEY `fk_pinjaman_pengurus` (`ID_Pengurus`),
  CONSTRAINT `fk_pinjaman_anggota` FOREIGN KEY (`ID_Anggota`) REFERENCES `anggota` (`ID_Anggota`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pinjaman_pengurus` FOREIGN KEY (`ID_Pengurus`) REFERENCES `pengurus` (`ID_Pengurus`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `pengajuan_pinjaman` (`No_Pinjaman`, `Tgl_Pengajuan`, `ID_Anggota`, `ID_Pengurus`, `Jumlah_Pinjaman`, `Tenor_Bulan`, `Bunga_Persen`, `Status_Pinjaman`, `Tgl_Keputusan`) VALUES
('P001', '2026-01-10', 'A001', 'G01', 5000000.00, 5, 1.50, 'Aktif', '2026-01-12'),
('P002', '2026-01-15', 'A002', 'G02', 3000000.00, 3, 1.50, 'Aktif', '2026-01-16'),
('P003', '2026-02-01', 'A001', 'G01', 2000000.00, 2, 1.50, 'Aktif', '2026-02-02');

CREATE TABLE IF NOT EXISTS `angsuran` (
  `No_Pinjaman` varchar(10) NOT NULL,
  `Angsuran_Ke` int(11) NOT NULL CHECK (`Angsuran_Ke` > 0),
  `Tgl_Bayar` date NOT NULL,
  `Jumlah_Bayar` decimal(15,2) NOT NULL CHECK (`Jumlah_Bayar` > 0),
  `Pokok_Dibayar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `Bunga_Dibayar` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`No_Pinjaman`,`Angsuran_Ke`),
  CONSTRAINT `fk_angsuran_pinjaman` FOREIGN KEY (`No_Pinjaman`) REFERENCES `pengajuan_pinjaman` (`No_Pinjaman`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `angsuran` (`No_Pinjaman`, `Angsuran_Ke`, `Tgl_Bayar`, `Jumlah_Bayar`, `Pokok_Dibayar`, `Bunga_Dibayar`) VALUES
('P001', 1, '2026-02-10', 1000000.00, 1000000.00, 0.00),
('P001', 2, '2026-03-10', 1000000.00, 1000000.00, 0.00),
('P002', 1, '2026-02-15', 1000000.00, 1000000.00, 0.00),
('P002', 2, '2026-03-15', 1000000.00, 1000000.00, 0.00),
('P003', 1, '2026-03-01', 1000000.00, 1000000.00, 0.00);

CREATE TABLE IF NOT EXISTS `transaksi_sembako` (
  `No_Transaksi` varchar(10) NOT NULL,
  `Tgl_Transaksi` date NOT NULL,
  `ID_Anggota` varchar(10) NOT NULL,
  PRIMARY KEY (`No_Transaksi`),
  KEY `fk_sembako_anggota` (`ID_Anggota`),
  CONSTRAINT `fk_sembako_anggota` FOREIGN KEY (`ID_Anggota`) REFERENCES `anggota` (`ID_Anggota`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `transaksi_sembako` (`No_Transaksi`, `Tgl_Transaksi`, `ID_Anggota`) VALUES
('T001', '2026-02-10', 'A001'),
('T002', '2026-02-11', 'A002'),
('T003', '2026-02-12', 'A001');

CREATE TABLE IF NOT EXISTS `detail_transaksi_sembako` (
  `No_Transaksi` varchar(10) NOT NULL,
  `Kode_Barang` varchar(10) NOT NULL,
  `Harga_Saat_Beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `Jumlah_Beli` int(11) NOT NULL CHECK (`Jumlah_Beli` > 0),
  PRIMARY KEY (`No_Transaksi`,`Kode_Barang`),
  KEY `fk_detsembako_barang` (`Kode_Barang`),
  CONSTRAINT `fk_detsembako_barang` FOREIGN KEY (`Kode_Barang`) REFERENCES `barang_sembako` (`Kode_Barang`) ON UPDATE CASCADE,
  CONSTRAINT `fk_detsembako_transaksi` FOREIGN KEY (`No_Transaksi`) REFERENCES `transaksi_sembako` (`No_Transaksi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `detail_transaksi_sembako` (`No_Transaksi`, `Kode_Barang`, `Harga_Saat_Beli`, `Jumlah_Beli`) VALUES
('T001', 'B01', 65000.00, 2),
('T001', 'B02', 18000.00, 3),
('T002', 'B01', 65000.00, 1),
('T002', 'B03', 17000.00, 4),
('T003', 'B03', 17000.00, 2);

CREATE TABLE IF NOT EXISTS `users` (
  `id_login` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('pengurus','anggota') NOT NULL,
  `ID_Anggota` varchar(10) DEFAULT NULL,
  `ID_Pengurus` varchar(10) DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_login`),
  KEY `fk_users_anggota` (`ID_Anggota`),
  KEY `fk_users_pengurus` (`ID_Pengurus`),
  CONSTRAINT `fk_users_anggota` FOREIGN KEY (`ID_Anggota`) REFERENCES `anggota` (`ID_Anggota`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_users_pengurus` FOREIGN KEY (`ID_Pengurus`) REFERENCES `pengurus` (`ID_Pengurus`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `users` (`id_login`, `password_hash`, `role`, `ID_Anggota`, `ID_Pengurus`) VALUES
('G01', '$2y$10$vCNZ05GMC.yyUzF1rUfC1eGRQrmat0FSjxHE0V0CLmXFun/Ztu3rG', 'pengurus', NULL, 'G01'),
('G02', '$2y$10$vCNZ05GMC.yyUzF1rUfC1eGRQrmat0FSjxHE0V0CLmXFun/Ztu3rG', 'pengurus', NULL, 'G02'),
('A001', '$2y$10$m2uP7n5MjhM92mfGqtG5EudChBVo9O5UILioF3oLodY7c24DZwq1m', 'anggota', 'A001', NULL),
('A002', '$2y$10$m2uP7n5MjhM92mfGqtG5EudChBVo9O5UILioF3oLodY7c24DZwq1m', 'anggota', 'A002', NULL);

ALTER TABLE `detail_transaksi_sembako`
  ADD COLUMN IF NOT EXISTS `Harga_Saat_Beli` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `Kode_Barang`;

UPDATE `detail_transaksi_sembako` `d`
JOIN `barang_sembako` `b` ON `d`.`Kode_Barang` = `b`.`Kode_Barang`
SET `d`.`Harga_Saat_Beli` = `b`.`Harga_Satuan`
WHERE `d`.`Harga_Saat_Beli` = 0.00;

ALTER TABLE `angsuran`
  ADD COLUMN IF NOT EXISTS `Pokok_Dibayar` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `Jumlah_Bayar`,
  ADD COLUMN IF NOT EXISTS `Bunga_Dibayar` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `Pokok_Dibayar`;

UPDATE `angsuran`
SET `Pokok_Dibayar` = `Jumlah_Bayar`,
    `Bunga_Dibayar` = 0.00
WHERE `Pokok_Dibayar` = 0.00 AND `Bunga_Dibayar` = 0.00;

ALTER TABLE `pengajuan_pinjaman`
  MODIFY COLUMN `ID_Pengurus` varchar(10) DEFAULT NULL;

CREATE OR REPLACE VIEW `v_bukti_setoran` AS
SELECT
  `ts`.`No_Setoran` AS `No_Setoran`,
  `ts`.`Tgl_Setor` AS `Tgl_Setor`,
  `a`.`ID_Anggota` AS `ID_Anggota`,
  `a`.`Nama_Anggota` AS `Nama_Anggota`,
  `a`.`Dusun` AS `Dusun`,
  `a`.`RW` AS `RW`,
  `js`.`Kode_Jenis` AS `Kode_Jenis`,
  `js`.`Nama_Jenis` AS `Nama_Jenis`,
  `dts`.`Jumlah_Setor` AS `Jumlah_Setor`
FROM `transaksi_simpanan` `ts`
JOIN `anggota` `a` ON `ts`.`ID_Anggota` = `a`.`ID_Anggota`
JOIN `detail_transaksi_simpanan` `dts` ON `ts`.`No_Setoran` = `dts`.`No_Setoran`
JOIN `jenis_simpanan` `js` ON `dts`.`Kode_Jenis` = `js`.`Kode_Jenis`;

CREATE OR REPLACE VIEW `v_kartu_pinjaman` AS
SELECT
  `pp`.`No_Pinjaman` AS `No_Pinjaman`,
  `pp`.`Tgl_Pengajuan` AS `Tgl_Pengajuan`,
  `a`.`ID_Anggota` AS `ID_Anggota`,
  `a`.`Nama_Anggota` AS `Nama_Anggota`,
  `a`.`Alamat` AS `Alamat`,
  `a`.`Dusun` AS `Dusun`,
  `a`.`RW` AS `RW`,
  `a`.`No_HP` AS `No_HP`,
  `pp`.`Jumlah_Pinjaman` AS `Jumlah_Pinjaman`,
  `pp`.`Tenor_Bulan` AS `Tenor_Bulan`,
  `pp`.`Bunga_Persen` AS `Bunga_Persen`,
  `pp`.`Status_Pinjaman` AS `Status_Pinjaman`,
  `p`.`ID_Pengurus` AS `ID_Pengurus`,
  `p`.`Nama_Pengurus` AS `Nama_Pengurus`,
  `p`.`Jabatan` AS `Jabatan`,
  `pp`.`Tgl_Keputusan` AS `Tgl_Keputusan`,
  `ang`.`Angsuran_Ke` AS `Angsuran_Ke`,
  `ang`.`Tgl_Bayar` AS `Tgl_Bayar`,
  `ang`.`Jumlah_Bayar` AS `Jumlah_Bayar`,
  `ang`.`Pokok_Dibayar` AS `Pokok_Dibayar`,
  `ang`.`Bunga_Dibayar` AS `Bunga_Dibayar`
FROM `pengajuan_pinjaman` `pp`
JOIN `anggota` `a` ON `pp`.`ID_Anggota` = `a`.`ID_Anggota`
LEFT JOIN `pengurus` `p` ON `pp`.`ID_Pengurus` = `p`.`ID_Pengurus`
LEFT JOIN `angsuran` `ang` ON `pp`.`No_Pinjaman` = `ang`.`No_Pinjaman`;

CREATE OR REPLACE VIEW `v_struk_belanja` AS
SELECT
  `tsem`.`No_Transaksi` AS `No_Transaksi`,
  `tsem`.`Tgl_Transaksi` AS `Tgl_Transaksi`,
  `a`.`ID_Anggota` AS `ID_Anggota`,
  `a`.`Nama_Anggota` AS `Nama_Anggota`,
  `a`.`Dusun` AS `Dusun`,
  `a`.`RW` AS `RW`,
  `b`.`Kode_Barang` AS `Kode_Barang`,
  `b`.`Nama_Barang` AS `Nama_Barang`,
  `b`.`Satuan` AS `Satuan`,
  `dsem`.`Harga_Saat_Beli` AS `Harga_Satuan`,
  `dsem`.`Jumlah_Beli` AS `Jumlah_Beli`,
  (`dsem`.`Harga_Saat_Beli` * `dsem`.`Jumlah_Beli`) AS `Subtotal`
FROM `transaksi_sembako` `tsem`
JOIN `anggota` `a` ON `tsem`.`ID_Anggota` = `a`.`ID_Anggota`
JOIN `detail_transaksi_sembako` `dsem` ON `tsem`.`No_Transaksi` = `dsem`.`No_Transaksi`
JOIN `barang_sembako` `b` ON `dsem`.`Kode_Barang` = `b`.`Kode_Barang`;
SQL;
}

function ensureDatabaseReady(PDO $pdo): void
{
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('users', 'anggota', 'pengurus')"
    );
    $tablesReady = (int)$stmt->fetchColumn() === 3;

    $colHargaReady = (int)$pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detail_transaksi_sembako' AND COLUMN_NAME = 'Harga_Saat_Beli'"
    )->fetchColumn() === 1;

    $colPokokReady = (int)$pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'angsuran' AND COLUMN_NAME = 'Pokok_Dibayar'"
    )->fetchColumn() === 1;

    if ($tablesReady && $colHargaReady && $colPokokReady) {
        return;
    }

    $normalizedSql = str_replace("\r\n", "\n", embeddedDatabaseSql());
    $statements = array_filter(array_map('trim', explode(";\n", $normalizedSql)));
    foreach ($statements as $sql) {
        if ($sql !== '') {
            $pdo->exec($sql);
        }
    }
}

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            $options
        );
    } catch (PDOException $e) {
        // Jika database belum ada, buat otomatis lalu sambungkan
        try {
            $rootPdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                $options
            );
            $rootPdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                $options
            );
        } catch (PDOException $inner) {
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MariaDB XAMPP berjalan.');
        }
    }

    ensureDatabaseReady($pdo);
    return $pdo;
}

// ----------------------------------------------------------------------------
// 3. HELPER & AUTENTIKASI
// ----------------------------------------------------------------------------
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function selfUrl(array $params = []): string
{
    $script = basename($_SERVER['SCRIPT_NAME'] ?? 'kopdes-merah-putih.php');
    if (empty($params)) {
        return $script;
    }
    return $script . '?' . http_build_query($params);
}

function halUrl(string $hal, array $extra = []): string
{
    return selfUrl(array_merge(['hal' => $hal], $extra));
}

function redirectHal(string $hal, array $extra = []): never
{
    header('Location: ' . halUrl($hal, $extra));
    exit;
}

function formatRupiah(float|int|string|null $angka): string
{
    $nilai = (float)($angka ?? 0);
    $negatif = $nilai < 0;
    $hasil = 'Rp' . number_format(abs($nilai), 0, ',', '.');
    return $negatif ? '-' . $hasil : $hasil;
}

function formatTanggal(?string $tanggal): string
{
    if ($tanggal === null || trim($tanggal) === '' || $tanggal === '0000-00-00') {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return e($tanggal);
    }
    return (int)date('j', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(string $fallbackHal = 'beranda'): void
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        setFlash('danger', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan ulangi.');
        redirectHal($fallbackHal);
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function renderFlash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = match ($flash['type']) {
        'success' => 'success',
        'warning' => 'warning',
        'danger', 'error' => 'danger',
        default => 'info',
    };
    return '<div class="alert alert-' . $type . ' alert-dismissible fade show shadow-sm border-0" role="alert">'
        . e($flash['message'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>'
        . '</div>';
}

function generateNextId(PDO $pdo, string $table, string $column, string $prefix, int $padLength = 3): string
{
    $prefixLen = strlen($prefix) + 1;
    $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING(`{$column}`, {$prefixLen}) AS UNSIGNED)), 0)
            FROM `{$table}`
            WHERE `{$column}` LIKE :pattern";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':pattern' => $prefix . '%']);
    $next = ((int)$stmt->fetchColumn()) + 1;
    return $prefix . str_pad((string)$next, $padLength, '0', STR_PAD_LEFT);
}

function hitungCicilan(float $pokok, int $tenor, float $bungaPersen = BUNGA_PINJAMAN_DEFAULT): array
{
    if ($pokok <= 0 || $tenor <= 0) {
        return ['pokok_bulanan' => 0.0, 'bunga_bulanan' => 0.0, 'cicilan_bulanan' => 0.0, 'total_bayar' => 0.0];
    }
    $pokokBulanan = round($pokok / $tenor, 2);
    $bungaBulanan = round($pokok * ($bungaPersen / 100), 2);
    $cicilanBulanan = round($pokokBulanan + $bungaBulanan, 2);
    return [
        'pokok_bulanan' => $pokokBulanan,
        'bunga_bulanan' => $bungaBulanan,
        'cicilan_bulanan' => $cicilanBulanan,
        'total_bayar' => round($cicilanBulanan * $tenor, 2),
    ];
}

function statusBadge(string $status): string
{
    $cls = match ($status) {
        'Aktif' => 'badge-status-aktif',
        'Lunas' => 'badge-status-lunas',
        'Pending' => 'badge-status-pending',
        'Ditolak' => 'badge-status-ditolak',
        default => 'bg-secondary text-white',
    };
    return '<span class="badge rounded-pill px-3 py-2 ' . $cls . '">' . e($status) . '</span>';
}

function renderPagination(string $hal, int $currentPage, int $totalPages, array $queryParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $build = fn(int $p): string => halUrl($hal, array_merge($queryParams, ['page' => $p]));
    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
    $html .= '<li class="page-item' . ($currentPage <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($build(max(1, $currentPage - 1))) . '">&laquo;</a></li>';
    for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++) {
        $html .= '<li class="page-item' . ($i === $currentPage ? ' active' : '') . '"><a class="page-link" href="' . e($build($i)) . '">' . $i . '</a></li>';
    }
    $html .= '<li class="page-item' . ($currentPage >= $totalPages ? ' disabled' : '') . '"><a class="page-link" href="' . e($build(min($totalPages, $currentPage + 1))) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['id_login']);
}

function requireLogin(): array
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan masuk terlebih dahulu.');
        redirectHal('login');
    }
    return $_SESSION['user'];
}

function requirePengurus(): array
{
    $user = requireLogin();
    if (($user['role'] ?? '') !== 'pengurus' || empty($user['id_pengurus'])) {
        setFlash('danger', 'Akses ditolak. Halaman ini khusus pengurus koperasi.');
        redirectHal('anggota_dashboard');
    }
    return $user;
}

function requireAnggota(): array
{
    $user = requireLogin();
    if (($user['role'] ?? '') !== 'anggota' || empty($user['id_anggota'])) {
        setFlash('danger', 'Akses ditolak. Halaman ini khusus anggota koperasi.');
        redirectHal('pengurus_dashboard');
    }
    return $user;
}

// ----------------------------------------------------------------------------
// 4. TEMPLATE TATA LETAK (CSS, JS, NAVBAR, SIDEBAR)
// ----------------------------------------------------------------------------
function renderBrandSvg(int $size = 32, bool $light = false): string
{
    $bg = $light ? '#FFFFFF' : '#C8102E';
    $fg = $light ? '#C8102E' : '#FFFFFF';
    $gold = '#D4A017';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
        . '<rect width="36" height="36" rx="9" fill="' . $bg . '"/>'
        . '<path d="M9 18.5L18 10L27 18.5" stroke="' . $fg . '" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="M12 17V26H24V17" stroke="' . $fg . '" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<circle cx="18" cy="21" r="2.2" fill="' . $gold . '"/>'
        . '</svg>';
}

function renderHtmlHead(string $title, bool $withChartJs = false): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> - <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <?php if ($withChartJs): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <?php endif; ?>
  <style>
    :root {
      --kopdes-red: #C8102E;
      --kopdes-red-hover: #9E0C24;
      --kopdes-white: #FFFFFF;
      --kopdes-bg: #F7F7F8;
      --kopdes-text: #1F2937;
      --kopdes-muted: #6B7280;
      --kopdes-border: #E5E7EB;
      --kopdes-gold: #D4A017;
      --kopdes-success: #15803D;
      --kopdes-warning: #B45309;
      --kopdes-danger: #B91C1C;
      --sidebar-width: 240px;
    }
    * { box-sizing: border-box; }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      font-size: 15px; line-height: 1.6; color: var(--kopdes-text); background-color: var(--kopdes-bg); margin: 0;
    }
    h1, .page-title { font-size: 28px; font-weight: 700; line-height: 1.3; color: var(--kopdes-text); }
    h2, h3, .section-title { font-size: 20px; font-weight: 700; line-height: 1.35; color: var(--kopdes-text); }
    .kopdes-card {
      background-color: var(--kopdes-white); border-radius: 12px;
      box-shadow: 0 2px 10px rgba(17, 24, 39, 0.05); border: 1px solid rgba(229, 231, 235, 0.7); padding: 20px;
    }
    .btn-kopdes {
      min-height: 40px; border-radius: 8px; font-weight: 600; font-size: 14px; padding: 0 18px;
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      transition: all 0.15s ease-in-out; text-decoration: none; cursor: pointer;
    }
    .btn-kopdes-sm {
      min-height: 34px; border-radius: 8px; font-weight: 600; font-size: 13px; padding: 0 12px;
      display: inline-flex; align-items: center; justify-content: center; gap: 4px; text-decoration: none; cursor: pointer;
    }
    .btn-kopdes-primary { background-color: var(--kopdes-red); border: 1px solid var(--kopdes-red); color: var(--kopdes-white); }
    .btn-kopdes-primary:hover, .btn-kopdes-primary:focus { background-color: var(--kopdes-red-hover); border-color: var(--kopdes-red-hover); color: var(--kopdes-white); }
    .btn-kopdes-secondary { background-color: var(--kopdes-white); border: 1px solid var(--kopdes-red); color: var(--kopdes-red); }
    .btn-kopdes-secondary:hover, .btn-kopdes-secondary:focus { background-color: #FFF1F3; border-color: var(--kopdes-red-hover); color: var(--kopdes-red-hover); }
    .btn-kopdes-approve { background-color: var(--kopdes-success); border: 1px solid var(--kopdes-success); color: var(--kopdes-white); }
    .btn-kopdes-approve:hover, .btn-kopdes-approve:focus { background-color: #166534; border-color: #166534; color: var(--kopdes-white); }
    .btn-kopdes-danger { background-color: var(--kopdes-danger); border: 1px solid var(--kopdes-danger); color: var(--kopdes-white); }
    .btn-kopdes-danger:hover, .btn-kopdes-danger:focus { background-color: #991B1B; border-color: #991B1B; color: var(--kopdes-white); }
    .btn-kopdes-hero-white { background-color: var(--kopdes-white); border: 1px solid var(--kopdes-white); color: var(--kopdes-red); }
    .btn-kopdes-hero-white:hover { background-color: #F3F4F6; color: var(--kopdes-red-hover); }
    .btn-kopdes-hero-outline { background-color: transparent; border: 1.5px solid var(--kopdes-white); color: var(--kopdes-white); }
    .btn-kopdes-hero-outline:hover { background-color: rgba(255, 255, 255, 0.14); color: var(--kopdes-white); }
    .badge-status-aktif { background-color: #DCFCE7; color: var(--kopdes-success); font-weight: 600; }
    .badge-status-lunas { background-color: #D1FAE5; color: #065F46; font-weight: 600; }
    .badge-status-pending { background-color: #FEF3C7; color: var(--kopdes-warning); font-weight: 600; }
    .badge-status-ditolak { background-color: #FEE2E2; color: var(--kopdes-danger); font-weight: 600; }
    .kopdes-navbar { background-color: var(--kopdes-white); border-bottom: 1px solid var(--kopdes-border); box-shadow: 0 1px 6px rgba(17, 24, 39, 0.04); }
    .kopdes-brand { display: inline-flex; align-items: center; gap: 10px; font-weight: 800; font-size: 18px; color: var(--kopdes-red); text-decoration: none; }
    .kopdes-brand:hover { color: var(--kopdes-red-hover); }
    .kopdes-navbar .nav-link { color: var(--kopdes-text); font-weight: 600; font-size: 15px; padding: 8px 14px; border-radius: 8px; }
    .kopdes-navbar .nav-link:hover, .kopdes-navbar .nav-link.active { color: var(--kopdes-red); background-color: #FFF1F3; }
    .kopdes-hero { background: linear-gradient(135deg, var(--kopdes-red) 0%, #9E0C24 100%); color: var(--kopdes-white); padding: 72px 0; }
    .kopdes-hero h1 { color: var(--kopdes-white); font-size: 36px; font-weight: 800; margin-bottom: 16px; }
    .kopdes-hero-accent {
      display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 255, 255, 0.14);
      border: 1px solid rgba(255, 255, 255, 0.25); color: var(--kopdes-white); font-size: 13px; font-weight: 600;
      padding: 6px 14px; border-radius: 999px; margin-bottom: 18px;
    }
    .kopdes-gold-bar { width: 56px; height: 4px; background-color: var(--kopdes-gold); border-radius: 2px; }
    .icon-box-red { width: 48px; height: 48px; border-radius: 10px; background-color: #FFF1F3; color: var(--kopdes-red); display: inline-flex; align-items: center; justify-content: center; font-size: 22px; }
    .icon-box-gold { width: 48px; height: 48px; border-radius: 10px; background-color: #FEF9C3; color: var(--kopdes-warning); display: inline-flex; align-items: center; justify-content: center; font-size: 22px; }
    .pengurus-shell { min-height: 100vh; display: flex; }
    .pengurus-sidebar {
      width: var(--sidebar-width); background-color: var(--kopdes-red); color: var(--kopdes-white);
      flex-shrink: 0; display: flex; flex-direction: column; position: fixed; top: 0; left: 0; bottom: 0; z-index: 1030;
    }
    .pengurus-sidebar .sidebar-brand {
      padding: 20px 18px; border-bottom: 1px solid rgba(255, 255, 255, 0.16);
      display: flex; align-items: center; gap: 10px; color: var(--kopdes-white); text-decoration: none; font-weight: 800; font-size: 16px;
    }
    .pengurus-sidebar .sidebar-nav { padding: 14px 12px; flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 4px; }
    .pengurus-sidebar .sidebar-link {
      display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 8px;
      color: rgba(255, 255, 255, 0.9); text-decoration: none; font-weight: 500; font-size: 14px; transition: background-color 0.15s ease;
    }
    .pengurus-sidebar .sidebar-link:hover { background-color: rgba(255, 255, 255, 0.14); color: var(--kopdes-white); }
    .pengurus-sidebar .sidebar-link.active { background-color: var(--kopdes-white); color: var(--kopdes-red); font-weight: 700; }
    .pengurus-sidebar .sidebar-footer { padding: 12px; border-top: 1px solid rgba(255, 255, 255, 0.16); }
    .pengurus-main { flex: 1; margin-left: var(--sidebar-width); min-width: 0; display: flex; flex-direction: column; }
    .pengurus-topbar {
      background-color: var(--kopdes-white); border-bottom: 1px solid var(--kopdes-border); padding: 14px 24px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; position: sticky; top: 0; z-index: 1020;
    }
    .pengurus-content { padding: 24px; flex: 1; }
    .offcanvas-kopdes { background-color: var(--kopdes-red); color: var(--kopdes-white); width: 260px !important; }
    .offcanvas-kopdes .sidebar-link { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 8px; color: rgba(255, 255, 255, 0.92); text-decoration: none; font-weight: 500; }
    .offcanvas-kopdes .sidebar-link.active { background-color: var(--kopdes-white); color: var(--kopdes-red); font-weight: 700; }
    .kpi-label { font-size: 13px; font-weight: 600; color: var(--kopdes-muted); margin-bottom: 6px; }
    .kpi-value { font-size: 24px; font-weight: 800; color: var(--kopdes-text); line-height: 1.2; }
    .table-kopdes { margin-bottom: 0; font-size: 14px; }
    .table-kopdes thead th {
      background-color: #F9FAFB; color: #374151; font-weight: 700; font-size: 13px;
      border-bottom: 2px solid var(--kopdes-border); white-space: nowrap; padding: 12px 14px;
    }
    .table-kopdes tbody td { padding: 12px 14px; vertical-align: middle; border-bottom: 1px solid #F3F4F6; }
    .pagination .page-link { color: var(--kopdes-red); border-radius: 6px; margin: 0 2px; }
    .pagination .page-item.active .page-link { background-color: var(--kopdes-red); border-color: var(--kopdes-red); color: var(--kopdes-white); }
    @media (max-width: 767.98px) {
      .pengurus-sidebar { display: none; }
      .pengurus-main { margin-left: 0; }
      .pengurus-topbar { padding: 12px 16px; }
      .pengurus-content { padding: 16px; }
      .kopdes-hero { padding: 48px 0; }
      .kopdes-hero h1 { font-size: 28px; }
      h1, .page-title { font-size: 22px; }
    }
    @media print {
      body { background-color: #FFFFFF !important; font-size: 13px; }
      .no-print { display: none !important; }
      .print-sheet { box-shadow: none !important; border: 1px solid #D1D5DB !important; margin: 0 !important; padding: 16px !important; }
    }
  </style>
</head>
<body>
    <?php
}

function renderHtmlFoot(string $extraScripts = ''): void
{
    ?>
<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-labelledby="confirmActionTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow" style="border-radius: 12px;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-danger" id="confirmActionTitle">Konfirmasi Tindakan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" id="confirmActionForm" action="">
        <?= csrfField() ?>
        <div id="confirmActionExtraFields"></div>
        <div class="modal-body py-3">
          <p class="mb-0 text-secondary" id="confirmActionMessage">Apakah Anda yakin?</p>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn-kopdes btn-kopdes-danger" id="confirmActionSubmit">Ya, Hapus</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function formatRupiahJS(angka) {
  var nilai = Math.round(Number(angka) || 0);
  return 'Rp' + nilai.toLocaleString('id-ID');
}

document.addEventListener('DOMContentLoaded', function () {
  var confirmModalEl = document.getElementById('confirmActionModal');
  if (confirmModalEl && typeof bootstrap !== 'undefined') {
    var confirmModal = new bootstrap.Modal(confirmModalEl);
    var confirmTitle = document.getElementById('confirmActionTitle');
    var confirmMessage = document.getElementById('confirmActionMessage');
    var confirmForm = document.getElementById('confirmActionForm');
    var confirmSubmitBtn = document.getElementById('confirmActionSubmit');
    var confirmExtraFields = document.getElementById('confirmActionExtraFields');

    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('[data-confirm-action]');
      if (!trigger) return;
      e.preventDefault();

      confirmTitle.textContent = trigger.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
      confirmMessage.textContent = trigger.getAttribute('data-confirm-message') || 'Apakah Anda yakin?';
      confirmSubmitBtn.textContent = trigger.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan';
      confirmForm.setAttribute('action', trigger.getAttribute('data-action-url') || window.location.href);

      confirmExtraFields.innerHTML = '';
      try {
        var payload = JSON.parse(trigger.getAttribute('data-payload') || '{}');
        Object.keys(payload).forEach(function (key) {
          var input = document.createElement('input');
          input.type = 'hidden';
          input.name = key;
          input.value = payload[key];
          confirmExtraFields.appendChild(input);
        });
      } catch (err) {}

      confirmModal.show();
    });
  }
});
</script>
<?= $extraScripts ?>
</body>
</html>
    <?php
}

function pengurusMenuItems(): array
{
    return [
        ['key' => 'pengurus_dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'href' => halUrl('pengurus_dashboard')],
        ['key' => 'pengurus_anggota', 'label' => 'Anggota', 'icon' => 'bi-people', 'href' => halUrl('pengurus_anggota')],
        ['key' => 'pengurus_simpanan', 'label' => 'Simpanan', 'icon' => 'bi-piggy-bank', 'href' => halUrl('pengurus_simpanan')],
        ['key' => 'pengurus_pinjaman', 'label' => 'Pinjaman', 'icon' => 'bi-cash-stack', 'href' => halUrl('pengurus_pinjaman')],
        ['key' => 'pengurus_angsuran', 'label' => 'Angsuran', 'icon' => 'bi-calendar2-check', 'href' => halUrl('pengurus_angsuran')],
        ['key' => 'pengurus_sembako', 'label' => 'Sembako', 'icon' => 'bi-box-seam', 'href' => halUrl('pengurus_sembako')],
        ['key' => 'pengurus_transaksi', 'label' => 'Transaksi', 'icon' => 'bi-cart3', 'href' => halUrl('pengurus_transaksi')],
        ['key' => 'pengurus_laporan', 'label' => 'Laporan', 'icon' => 'bi-file-earmark-bar-graph', 'href' => halUrl('pengurus_laporan')],
    ];
}

function renderPengurusLayoutStart(string $title, string $activeMenu, array $user, bool $withChartJs = false): void
{
    renderHtmlHead($title, $withChartJs);
    $menus = pengurusMenuItems();
    ?>
<div class="pengurus-shell">
  <aside class="pengurus-sidebar no-print">
    <a href="<?= e(halUrl('pengurus_dashboard')) ?>" class="sidebar-brand">
      <?= renderBrandSvg(32, true) ?>
      <span><?= e(APP_NAME) ?></span>
    </a>
    <nav class="sidebar-nav" aria-label="Menu Pengurus">
      <?php foreach ($menus as $item): ?>
        <a href="<?= e($item['href']) ?>" class="sidebar-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>">
          <i class="bi <?= e($item['icon']) ?>"></i>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <a href="<?= e(halUrl('logout')) ?>" class="sidebar-link">
        <i class="bi bi-box-arrow-left"></i>
        <span>Keluar</span>
      </a>
    </div>
  </aside>

  <div class="offcanvas offcanvas-start offcanvas-kopdes no-print" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header border-bottom border-light border-opacity-25">
      <div class="d-flex align-items-center gap-2 fw-bold text-white" id="mobileSidebarLabel">
        <?= renderBrandSvg(28, true) ?>
        <span><?= e(APP_NAME) ?></span>
      </div>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-1">
      <?php foreach ($menus as $item): ?>
        <a href="<?= e($item['href']) ?>" class="sidebar-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>">
          <i class="bi <?= e($item['icon']) ?>"></i>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
      <hr class="border-light border-opacity-25 my-2">
      <a href="<?= e(halUrl('logout')) ?>" class="sidebar-link">
        <i class="bi bi-box-arrow-left"></i>
        <span>Keluar</span>
      </a>
    </div>
  </div>

  <div class="pengurus-main">
    <header class="pengurus-topbar no-print">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-danger d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <h1 class="page-title mb-0"><?= e($title) ?></h1>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="text-end">
          <div class="fw-bold" style="font-size: 14px;"><?= e($user['nama'] ?? 'Pengurus') ?></div>
          <div class="text-muted" style="font-size: 12px;"><?= e($user['jabatan'] ?? 'Pengurus') ?> (<?= e($user['id_pengurus'] ?? '') ?>)</div>
        </div>
        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 38px; height: 38px; background-color: var(--kopdes-red);">
          <?= e(mb_strtoupper(mb_substr((string)($user['nama'] ?? 'P'), 0, 1))) ?>
        </div>
      </div>
    </header>
    <main class="pengurus-content">
      <?= renderFlash() ?>
    <?php
}

function renderPengurusLayoutEnd(string $extraScripts = ''): void
{
    ?>
    </main>
  </div>
</div>
    <?php
    renderHtmlFoot($extraScripts);
}

function renderAnggotaLayoutStart(string $title, string $activeMenu, array $user): void
{
    renderHtmlHead($title, false);
    $menus = [
        ['key' => 'anggota_dashboard', 'label' => 'Ringkasan', 'href' => halUrl('anggota_dashboard')],
        ['key' => 'anggota_simpanan', 'label' => 'Simpanan Saya', 'href' => halUrl('anggota_simpanan')],
        ['key' => 'anggota_pinjaman', 'label' => 'Pinjaman Saya', 'href' => halUrl('anggota_pinjaman')],
        ['key' => 'anggota_belanja', 'label' => 'Belanja Saya', 'href' => halUrl('anggota_belanja')],
    ];
    ?>
<nav class="navbar navbar-expand-md kopdes-navbar sticky-top no-print">
  <div class="container">
    <a class="kopdes-brand" href="<?= e(halUrl('anggota_dashboard')) ?>">
      <?= renderBrandSvg(30) ?>
      <span><?= e(APP_NAME) ?></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#anggotaNavbar" aria-controls="anggotaNavbar" aria-expanded="false" aria-label="Buka navigasi">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="anggotaNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-md-0 ms-md-4 gap-1">
        <?php foreach ($menus as $item): ?>
          <li class="nav-item">
            <a class="nav-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
              <?= e($item['label']) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <span class="small text-muted d-none d-lg-inline">
          <strong class="text-dark"><?= e($user['nama'] ?? 'Anggota') ?></strong> (<?= e($user['id_anggota'] ?? '') ?>)
        </span>
        <a href="<?= e(halUrl('logout')) ?>" class="btn-kopdes btn-kopdes-secondary">
          <i class="bi bi-box-arrow-left"></i> Keluar
        </a>
      </div>
    </div>
  </div>
</nav>
<main class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h1 class="page-title mb-1"><?= e($title) ?></h1>
      <p class="text-muted mb-0 small">Portal Anggota <?= e(APP_NAME) ?> &middot; ID <?= e($user['id_anggota'] ?? '') ?></p>
    </div>
  </div>
  <?= renderFlash() ?>
    <?php
}

function renderAnggotaLayoutEnd(string $extraScripts = ''): void
{
    ?>
</main>
    <?php
    renderHtmlFoot($extraScripts);
}

// ----------------------------------------------------------------------------
// 5. ROUTER HALAMAN UTAMA
// ----------------------------------------------------------------------------
$pdo = getDB();
$hal = trim((string)($_GET['hal'] ?? 'beranda'));

// === LOGOUT ===
if ($hal === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
    setFlash('success', 'Anda telah keluar dari sistem.');
    redirectHal('login');
}

// === BERANDA PUBLIK ===
if ($hal === 'beranda') {
    $sembakoList = $pdo->query("SELECT Kode_Barang, Nama_Barang, Satuan, Harga_Satuan, Stok FROM barang_sembako ORDER BY Nama_Barang ASC")->fetchAll();
    $user = currentUser();
    renderHtmlHead('Beranda');
    ?>
<nav class="navbar navbar-expand-md kopdes-navbar sticky-top">
  <div class="container">
    <a class="kopdes-brand" href="#beranda">
      <?= renderBrandSvg(32) ?>
      <span><?= e(APP_NAME) ?></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Buka menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="publicNav">
      <ul class="navbar-nav mx-auto mb-2 mb-md-0 gap-1">
        <li class="nav-item"><a class="nav-link active" href="#beranda">Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="#layanan">Layanan</a></li>
        <li class="nav-item"><a class="nav-link" href="#sembako">Sembako</a></li>
        <li class="nav-item"><a class="nav-link" href="#kontak">Kontak</a></li>
      </ul>
      <div class="d-flex">
        <?php if ($user): ?>
          <a href="<?= e(halUrl($user['role'] === 'pengurus' ? 'pengurus_dashboard' : 'anggota_dashboard')) ?>" class="btn-kopdes btn-kopdes-primary">
            <i class="bi bi-grid-1x2"></i> Ke Portal
          </a>
        <?php else: ?>
          <a href="<?= e(halUrl('login')) ?>" class="btn-kopdes btn-kopdes-primary">
            <i class="bi bi-box-arrow-in-right"></i> Masuk
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<section id="beranda" class="kopdes-hero">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <div class="kopdes-hero-accent">
          <i class="bi bi-shield-check"></i>
          <span>Koperasi Desa Mandiri &amp; Transparan</span>
        </div>
        <h1>Koperasi Desa, Kuat Bersama</h1>
        <p class="lead mb-4" style="font-size: 17px; color: rgba(255,255,255,0.92); max-width: 620px;">
          Wadah ekonomi gotong royong warga desa untuk mengelola simpanan, pembiayaan usaha produktif, serta pemenuhan kebutuhan pokok secara adil dan tercatat rapi.
        </p>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?= e(halUrl('login')) ?>" class="btn-kopdes btn-kopdes-hero-white">
            <i class="bi bi-person-badge"></i> Masuk Anggota
          </a>
          <a href="#sembako" class="btn-kopdes btn-kopdes-hero-outline">
            <i class="bi bi-basket2"></i> Lihat Sembako
          </a>
        </div>
      </div>
      <div class="col-lg-4 d-none d-lg-block">
        <div class="kopdes-card text-dark" style="background: rgba(255,255,255,0.97);">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="icon-box-red"><i class="bi bi-bank2"></i></div>
            <div>
              <div class="fw-bold">Layanan Terpadu Desa</div>
              <div class="small text-muted">Transparan &amp; Mudah Diakses</div>
            </div>
          </div>
          <ul class="list-unstyled mb-0 small d-grid gap-2">
            <li class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success"></i><span>Simpanan Pokok, Wajib, dan Sukarela</span></li>
            <li class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success"></i><span>Pinjaman bunga ringan 1,5% flat/bulan</span></li>
            <li class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success"></i><span>Warung sembako harga terjangkau</span></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="layanan" class="py-5">
  <div class="container">
    <div class="mb-4">
      <div class="kopdes-gold-bar mb-2"></div>
      <h2 class="section-title mb-1">Layanan Utama Koperasi</h2>
      <p class="text-muted mb-0">Tiga pilar layanan untuk mendukung kesejahteraan ekonomi warga desa.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="kopdes-card h-100">
          <div class="icon-box-red mb-3"><i class="bi bi-piggy-bank"></i></div>
          <h3 class="section-title mb-2">Simpanan</h3>
          <p class="text-muted mb-0">Pengelolaan Simpanan Pokok, Simpanan Wajib, dan Simpanan Sukarela dengan bukti setoran resmi yang tercatat transparan.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="kopdes-card h-100">
          <div class="icon-box-gold mb-3"><i class="bi bi-cash-coin"></i></div>
          <h3 class="section-title mb-2">Pinjaman</h3>
          <p class="text-muted mb-0">Fasilitas pembiayaan modal usaha dan kebutuhan anggota dengan bunga flat 1,5% per bulan serta kartu angsuran yang jelas.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="kopdes-card h-100">
          <div class="icon-box-red mb-3"><i class="bi bi-shop"></i></div>
          <h3 class="section-title mb-2">Sembako</h3>
          <p class="text-muted mb-0">Penyediaan bahan kebutuhan pokok harian bagi anggota koperasi dengan stok terpantau dan harga bersahabat.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="sembako" class="py-5 bg-white border-top border-bottom">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <div class="kopdes-gold-bar mb-2"></div>
        <h2 class="section-title mb-1">Katalog Sembako Koperasi</h2>
        <p class="text-muted mb-0">Informasi daftar barang, satuan, harga, dan ketersediaan stok terkini.</p>
      </div>
      <a href="<?= e(halUrl('login')) ?>" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-bag-check"></i> Masuk untuk Belanja</a>
    </div>
    <div class="row g-4">
      <?php if (empty($sembakoList)): ?>
        <div class="col-12"><div class="kopdes-card text-center text-muted py-4">Belum ada barang sembako tersedia.</div></div>
      <?php else: ?>
        <?php foreach ($sembakoList as $item): $stok = (int)$item['Stok']; ?>
          <div class="col-12 col-sm-6 col-lg-4">
            <div class="kopdes-card h-100 d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                  <span class="badge bg-light text-dark border"><?= e($item['Satuan']) ?></span>
                  <?php if ($stok <= 0): ?>
                    <span class="badge badge-status-ditolak rounded-pill px-3 py-1">Stok Habis</span>
                  <?php elseif ($stok < 10): ?>
                    <span class="badge badge-status-pending rounded-pill px-3 py-1">Stok Menipis: <?= $stok ?></span>
                  <?php else: ?>
                    <span class="badge badge-status-aktif rounded-pill px-3 py-1">Stok: <?= $stok ?></span>
                  <?php endif; ?>
                </div>
                <h3 class="section-title mb-1" style="font-size: 18px;"><?= e($item['Nama_Barang']) ?></h3>
                <p class="text-muted small mb-3">Satuan: <?= e($item['Satuan']) ?></p>
              </div>
              <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                <span class="text-muted small">Harga Satuan</span>
                <span class="fw-bold fs-5" style="color: var(--kopdes-red);"><?= e(formatRupiah($item['Harga_Satuan'])) ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<footer id="kontak" class="py-5" style="background-color: #1F2937; color: #E5E7EB;">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-5">
        <div class="d-flex align-items-center gap-2 mb-3">
          <?= renderBrandSvg(30, true) ?>
          <span class="fw-bold fs-5 text-white"><?= e(APP_NAME) ?></span>
        </div>
        <p class="small mb-0" style="color: #9CA3AF;">Sistem informasi pengelolaan simpanan, pinjaman, dan unit usaha sembako milik warga desa. Platform ini bukan situs resmi instansi pemerintah.</p>
      </div>
      <div class="col-md-4">
        <h6 class="text-white fw-bold mb-3">Alamat &amp; Kontak</h6>
        <ul class="list-unstyled small d-grid gap-2 mb-0" style="color: #D1D5DB;">
          <li><i class="bi bi-geo-alt me-2 text-warning"></i>Jl. Balai Desa No. 1, Dusun Tengah (Contoh Alamat)</li>
          <li><i class="bi bi-telephone me-2 text-warning"></i>(031) 555-0199 / 0812-0000-1122</li>
          <li><i class="bi bi-envelope me-2 text-warning"></i>layanan@kopdes-merahputih.example</li>
        </ul>
      </div>
      <div class="col-md-3">
        <h6 class="text-white fw-bold mb-3">Jam Layanan</h6>
        <ul class="list-unstyled small d-grid gap-2 mb-0" style="color: #D1D5DB;">
          <li>Senin &ndash; Jumat: 08.00 &ndash; 15.00 WIB</li>
          <li>Sabtu: 08.00 &ndash; 12.00 WIB</li>
          <li>Minggu &amp; Hari Libur: Tutup</li>
        </ul>
      </div>
    </div>
    <hr class="my-4" style="border-color: rgba(255,255,255,0.12);">
    <div class="d-flex flex-wrap justify-content-between align-items-center small" style="color: #9CA3AF;">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Seluruh hak cipta dilindungi.</span>
      <span>Versi Satu File Terintegrasi (PHP + SQL)</span>
    </div>
  </div>
</footer>
    <?php
    renderHtmlFoot();
    exit;
}

// === LOGIN ===
if ($hal === 'login') {
    if (isLoggedIn()) {
        $u = currentUser();
        redirectHal($u['role'] === 'pengurus' ? 'pengurus_dashboard' : 'anggota_dashboard');
    }

    $error = '';
    $idInput = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('login');
        $idInput = trim((string)($_POST['id_login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($idInput === '' || $password === '') {
            $error = 'ID atau kata sandi salah';
        } else {
            $stmt = $pdo->prepare(
                "SELECT u.id_login, u.password_hash, u.role, u.ID_Anggota, u.ID_Pengurus,
                        a.Nama_Anggota, p.Nama_Pengurus, p.Jabatan
                 FROM users u
                 LEFT JOIN anggota a ON u.ID_Anggota = a.ID_Anggota
                 LEFT JOIN pengurus p ON u.ID_Pengurus = p.ID_Pengurus
                 WHERE u.id_login = :id_login LIMIT 1"
            );
            $stmt->execute([':id_login' => $idInput]);
            $row = $stmt->fetch();

            if ($row && password_verify($password, $row['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id_login' => $row['id_login'],
                    'role' => $row['role'],
                    'id_anggota' => $row['ID_Anggota'],
                    'id_pengurus' => $row['ID_Pengurus'],
                    'nama' => $row['role'] === 'pengurus' ? $row['Nama_Pengurus'] : $row['Nama_Anggota'],
                    'jabatan' => $row['Jabatan'] ?? null,
                ];
                redirectHal($row['role'] === 'pengurus' ? 'pengurus_dashboard' : 'anggota_dashboard');
            } else {
                $error = 'ID atau kata sandi salah';
            }
        }
    }

    renderHtmlHead('Masuk');
    ?>
<div class="min-vh-100 d-flex flex-column justify-content-center align-items-center p-3">
  <div class="w-100" style="max-width: 420px;">
    <div class="text-center mb-4">
      <a href="<?= e(halUrl('beranda')) ?>" class="kopdes-brand justify-content-center mb-2">
        <?= renderBrandSvg(38) ?>
        <span class="fs-4"><?= e(APP_NAME) ?></span>
      </a>
      <p class="text-muted small mb-0">Masuk ke Portal Pengurus atau Portal Anggota</p>
    </div>
    <div class="kopdes-card">
      <h1 class="section-title mb-3 text-center">Masuk Akun</h1>
      <?= renderFlash() ?>
      <?php if ($error !== ''): ?>
        <div class="alert alert-danger border-0 py-2 px-3 small" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= e($error) ?>
        </div>
      <?php endif; ?>
      <form method="POST" action="<?= e(halUrl('login')) ?>" autocomplete="off">
        <?= csrfField() ?>
        <div class="mb-3">
          <label for="id_login" class="form-label fw-semibold">ID Pengguna</label>
          <input type="text" class="form-control" id="id_login" name="id_login" value="<?= e($idInput) ?>" placeholder="Contoh: G01 atau A001" required autofocus style="min-height: 42px; border-radius: 8px;">
        </div>
        <div class="mb-4">
          <label for="password" class="form-label fw-semibold">Kata Sandi</label>
          <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required style="min-height: 42px; border-radius: 8px;">
        </div>
        <button type="submit" class="btn-kopdes btn-kopdes-primary w-100">
          <i class="bi bi-box-arrow-in-right"></i> Masuk
        </button>
      </form>
      <div class="mt-4 pt-3 border-top">
        <div class="small text-muted mb-2 fw-semibold">Akun Demo untuk Pengujian:</div>
        <div class="small bg-light p-2 rounded-3 border">
          <div><strong>Pengurus:</strong> ID <code>G01</code> &middot; Sandi <code>pengurus123</code></div>
          <div><strong>Anggota:</strong> ID <code>A001</code> &middot; Sandi <code>anggota123</code></div>
        </div>
      </div>
    </div>
    <div class="text-center mt-3">
      <a href="<?= e(halUrl('beranda')) ?>" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left"></i> Kembali ke Beranda</a>
    </div>
  </div>
</div>
    <?php
    renderHtmlFoot();
    exit;
}

// === PENGURUS: DASHBOARD ===
if ($hal === 'pengurus_dashboard') {
    $user = requirePengurus();
    $totalAnggota = (int)$pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
    $totalSimpanan = (float)$pdo->query("SELECT COALESCE(SUM(Jumlah_Setor), 0) FROM detail_transaksi_simpanan")->fetchColumn();
    $totalPinjamanAktifLunas = (float)$pdo->query("SELECT COALESCE(SUM(Jumlah_Pinjaman), 0) FROM pengajuan_pinjaman WHERE Status_Pinjaman IN ('Aktif', 'Lunas')")->fetchColumn();
    $totalPokokDibayar = (float)$pdo->query("SELECT COALESCE(SUM(a.Pokok_Dibayar), 0) FROM angsuran a JOIN pengajuan_pinjaman p ON a.No_Pinjaman = p.No_Pinjaman WHERE p.Status_Pinjaman IN ('Aktif', 'Lunas')")->fetchColumn();
    $sisaPokokPinjaman = max(0.0, $totalPinjamanAktifLunas - $totalPokokDibayar);
    $totalPenjualanSembako = (float)$pdo->query("SELECT COALESCE(SUM(Subtotal), 0) FROM v_struk_belanja")->fetchColumn();

    $simpananPerJenis = $pdo->query("SELECT js.Nama_Jenis, COALESCE(SUM(dts.Jumlah_Setor), 0) AS Total FROM jenis_simpanan js LEFT JOIN detail_transaksi_simpanan dts ON js.Kode_Jenis = dts.Kode_Jenis GROUP BY js.Kode_Jenis, js.Nama_Jenis ORDER BY js.Kode_Jenis ASC")->fetchAll();
    $penjualanPerBarang = $pdo->query("SELECT b.Nama_Barang, COALESCE(SUM(v.Subtotal), 0) AS Total_Rp FROM barang_sembako b LEFT JOIN v_struk_belanja v ON b.Kode_Barang = v.Kode_Barang GROUP BY b.Kode_Barang, b.Nama_Barang ORDER BY Total_Rp DESC, b.Nama_Barang ASC")->fetchAll();
    $pendingLoans = $pdo->query("SELECT pp.No_Pinjaman, pp.Tgl_Pengajuan, pp.Jumlah_Pinjaman, pp.Tenor_Bulan, a.ID_Anggota, a.Nama_Anggota FROM pengajuan_pinjaman pp JOIN anggota a ON pp.ID_Anggota = a.ID_Anggota WHERE pp.Status_Pinjaman = 'Pending' ORDER BY pp.Tgl_Pengajuan ASC")->fetchAll();
    $lowStockItems = $pdo->query("SELECT Kode_Barang, Nama_Barang, Satuan, Harga_Satuan, Stok FROM barang_sembako WHERE Stok < 10 ORDER BY Stok ASC, Nama_Barang ASC")->fetchAll();

    renderPengurusLayoutStart('Dashboard', 'pengurus_dashboard', $user, true);
    ?>
<div class="row g-3 mb-4">
  <div class="col-12 col-md-6 col-xl-3"><div class="kopdes-card h-100"><div class="d-flex justify-content-between align-items-start"><div><div class="kpi-label">Total Anggota</div><div class="kpi-value"><?= number_format($totalAnggota, 0, ',', '.') ?></div></div><div class="icon-box-red"><i class="bi bi-people"></i></div></div><div class="small text-muted mt-2">Anggota terdaftar aktif</div></div></div>
  <div class="col-12 col-md-6 col-xl-3"><div class="kopdes-card h-100"><div class="d-flex justify-content-between align-items-start"><div><div class="kpi-label">Total Simpanan</div><div class="kpi-value"><?= e(formatRupiah($totalSimpanan)) ?></div></div><div class="icon-box-gold"><i class="bi bi-piggy-bank"></i></div></div><div class="small text-muted mt-2">Pokok, wajib, dan sukarela</div></div></div>
  <div class="col-12 col-md-6 col-xl-3"><div class="kopdes-card h-100"><div class="d-flex justify-content-between align-items-start"><div><div class="kpi-label">Sisa Pokok Pinjaman</div><div class="kpi-value"><?= e(formatRupiah($sisaPokokPinjaman)) ?></div></div><div class="icon-box-red"><i class="bi bi-cash-stack"></i></div></div><div class="small text-muted mt-2">Dari total disalurkan <?= e(formatRupiah($totalPinjamanAktifLunas)) ?></div></div></div>
  <div class="col-12 col-md-6 col-xl-3"><div class="kopdes-card h-100"><div class="d-flex justify-content-between align-items-start"><div><div class="kpi-label">Penjualan Sembako</div><div class="kpi-value"><?= e(formatRupiah($totalPenjualanSembako)) ?></div></div><div class="icon-box-gold"><i class="bi bi-cart-check"></i></div></div><div class="small text-muted mt-2">Akumulasi omzet sembako</div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-lg-5"><div class="kopdes-card h-100"><h2 class="section-title mb-1">Simpanan per Jenis</h2><p class="small text-muted mb-3">Komposisi dana simpanan anggota</p><div style="height: 270px;"><canvas id="chartSimpanan"></canvas></div></div></div>
  <div class="col-12 col-lg-7"><div class="kopdes-card h-100"><h2 class="section-title mb-1">Penjualan per Barang</h2><p class="small text-muted mb-3">Total penjualan sembako dalam Rupiah</p><div style="height: 270px;"><canvas id="chartPenjualan"></canvas></div></div></div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-7">
    <div class="kopdes-card h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h2 class="section-title mb-0">Pengajuan Pinjaman "Pending"</h2><p class="small text-muted mb-0">Menunggu persetujuan pengurus</p></div>
        <a href="<?= e(halUrl('pengurus_pinjaman')) ?>" class="btn-kopdes-sm btn-kopdes-secondary">Lihat Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-kopdes">
          <thead><tr><th>No. Pinjaman</th><th>Anggota</th><th>Tanggal</th><th>Jumlah</th><th>Tenor</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php if (empty($pendingLoans)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengajuan berstatus Pending.</td></tr>
            <?php else: foreach ($pendingLoans as $loan): ?>
              <tr>
                <td class="fw-semibold"><?= e($loan['No_Pinjaman']) ?></td>
                <td><?= e($loan['Nama_Anggota']) ?> <span class="text-muted small">(<?= e($loan['ID_Anggota']) ?>)</span></td>
                <td><?= e(formatTanggal($loan['Tgl_Pengajuan'])) ?></td>
                <td class="fw-semibold"><?= e(formatRupiah($loan['Jumlah_Pinjaman'])) ?></td>
                <td><?= (int)$loan['Tenor_Bulan'] ?> bln</td>
                <td>
                  <div class="d-flex gap-1">
                    <form method="POST" action="<?= e(halUrl('pengurus_pinjaman')) ?>" class="d-inline">
                      <?= csrfField() ?><input type="hidden" name="aksi" value="setujui"><input type="hidden" name="no_pinjaman" value="<?= e($loan['No_Pinjaman']) ?>">
                      <button type="submit" class="btn-kopdes-sm btn-kopdes-approve">Setujui</button>
                    </form>
                    <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_pinjaman')) ?>" data-confirm-title="Tolak Pengajuan Pinjaman" data-confirm-message="Tolak pengajuan <?= e($loan['No_Pinjaman']) ?>?" data-confirm-btn="Ya, Tolak" data-payload='<?= e(json_encode(['aksi' => 'tolak', 'no_pinjaman' => $loan['No_Pinjaman']])) ?>'>Tolak</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-5">
    <div class="kopdes-card h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h2 class="section-title mb-0">Stok di Bawah 10</h2><p class="small text-muted mb-0">Barang sembako yang perlu ditambah</p></div>
        <a href="<?= e(halUrl('pengurus_sembako')) ?>" class="btn-kopdes-sm btn-kopdes-secondary">Kelola Sembako</a>
      </div>
      <div class="table-responsive">
        <table class="table table-kopdes">
          <thead><tr><th>Kode</th><th>Nama Barang</th><th>Harga</th><th>Stok</th></tr></thead>
          <tbody>
            <?php if (empty($lowStockItems)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4"><i class="bi bi-check-circle text-success me-1"></i> Semua stok barang berada di atas batas aman (&ge; 10).</td></tr>
            <?php else: foreach ($lowStockItems as $item): ?>
              <tr>
                <td class="fw-semibold"><?= e($item['Kode_Barang']) ?></td>
                <td><?= e($item['Nama_Barang']) ?></td>
                <td><?= e(formatRupiah($item['Harga_Satuan'])) ?></td>
                <td><span class="badge rounded-pill px-2 py-1 <?= (int)$item['Stok'] <= 0 ? 'badge-status-ditolak' : 'badge-status-pending' ?>"><?= (int)$item['Stok'] ?></span></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
    <?php
    $labelsSimpanan = json_encode(array_column($simpananPerJenis, 'Nama_Jenis'));
    $dataSimpanan = json_encode(array_map('floatval', array_column($simpananPerJenis, 'Total')));
    $labelsBarang = json_encode(array_column($penjualanPerBarang, 'Nama_Barang'));
    $dataBarang = json_encode(array_map('floatval', array_column($penjualanPerBarang, 'Total_Rp')));
    renderPengurusLayoutEnd(<<<HTML
<script>
new Chart(document.getElementById('chartSimpanan'), {
  type: 'doughnut',
  data: { labels: {$labelsSimpanan}, datasets: [{ data: {$dataSimpanan}, backgroundColor: ['#C8102E', '#D4A017', '#15803D'], borderWidth: 2, borderColor: '#FFFFFF' }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function(c){ return c.label + ': ' + formatRupiahJS(c.raw); } } } } }
});
new Chart(document.getElementById('chartPenjualan'), {
  type: 'bar',
  data: { labels: {$labelsBarang}, datasets: [{ label: 'Penjualan (Rp)', data: {$dataBarang}, backgroundColor: '#C8102E', borderRadius: 6, maxBarThickness: 48 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function(c){ return 'Penjualan: ' + formatRupiahJS(c.raw); } } } }, scales: { y: { beginAtZero: true, ticks: { callback: function(v){ return formatRupiahJS(v); } } } } }
});
</script>
HTML);
    exit;
}

// === PENGURUS: ANGGOTA ===
if ($hal === 'pengurus_anggota') {
    $user = requirePengurus();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('pengurus_anggota');
        $aksi = (string)($_POST['aksi'] ?? '');
        if ($aksi === 'tambah') {
            $nama = trim((string)($_POST['nama_anggota'] ?? ''));
            $alamat = trim((string)($_POST['alamat'] ?? ''));
            $dusun = trim((string)($_POST['dusun'] ?? ''));
            $rw = trim((string)($_POST['rw'] ?? ''));
            $noHp = trim((string)($_POST['no_hp'] ?? ''));
            $sandi = (string)($_POST['kata_sandi'] ?? '');
            if ($sandi === '') $sandi = 'anggota123';
            if ($nama === '' || $alamat === '' || $dusun === '' || $rw === '' || $noHp === '') {
                setFlash('danger', 'Semua kolom data anggota wajib diisi.');
                redirectHal('pengurus_anggota');
            }
            try {
                $pdo->beginTransaction();
                $idBaru = generateNextId($pdo, 'anggota', 'ID_Anggota', 'A', 3);
                $pdo->prepare("INSERT INTO anggota (ID_Anggota, Nama_Anggota, Alamat, Dusun, RW, No_HP) VALUES (:id, :nama, :alamat, :dusun, :rw, :hp)")
                    ->execute([':id' => $idBaru, ':nama' => $nama, ':alamat' => $alamat, ':dusun' => $dusun, ':rw' => $rw, ':hp' => $noHp]);
                $pdo->prepare("INSERT INTO users (id_login, password_hash, role, ID_Anggota, ID_Pengurus) VALUES (:login, :hash, 'anggota', :id, NULL)")
                    ->execute([':login' => $idBaru, ':hash' => password_hash($sandi, PASSWORD_DEFAULT), ':id' => $idBaru]);
                $pdo->commit();
                setFlash('success', "Anggota baru {$nama} berhasil ditambahkan dengan ID {$idBaru} (sandi awal: {$sandi}).");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', 'Gagal menambahkan anggota baru.');
            }
            redirectHal('pengurus_anggota');
        }
        if ($aksi === 'ubah') {
            $id = trim((string)($_POST['id_anggota'] ?? ''));
            $nama = trim((string)($_POST['nama_anggota'] ?? ''));
            $alamat = trim((string)($_POST['alamat'] ?? ''));
            $dusun = trim((string)($_POST['dusun'] ?? ''));
            $rw = trim((string)($_POST['rw'] ?? ''));
            $noHp = trim((string)($_POST['no_hp'] ?? ''));
            if ($id !== '' && $nama !== '' && $alamat !== '' && $dusun !== '' && $rw !== '' && $noHp !== '') {
                $pdo->prepare("UPDATE anggota SET Nama_Anggota=:n, Alamat=:a, Dusun=:d, RW=:r, No_HP=:h WHERE ID_Anggota=:id")
                    ->execute([':id' => $id, ':n' => $nama, ':a' => $alamat, ':d' => $dusun, ':r' => $rw, ':h' => $noHp]);
                setFlash('success', "Data anggota {$id} berhasil diperbarui.");
            }
            redirectHal('pengurus_anggota');
        }
        if ($aksi === 'hapus') {
            $id = trim((string)($_POST['id_anggota'] ?? ''));
            if ($id !== '') {
                try {
                    $pdo->prepare("DELETE FROM anggota WHERE ID_Anggota = :id")->execute([':id' => $id]);
                    setFlash('success', "Anggota {$id} berhasil dihapus.");
                } catch (PDOException $e) {
                    setFlash('danger', "Anggota {$id} tidak dapat dihapus karena masih memiliki riwayat transaksi.");
                }
            }
            redirectHal('pengurus_anggota');
        }
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = "WHERE a.ID_Anggota LIKE :q1 OR a.Nama_Anggota LIKE :q2 OR a.Dusun LIKE :q3 OR a.No_HP LIKE :q4";
        $like = '%' . $q . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
    }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM anggota a {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare(
        "SELECT a.*,
                COALESCE((SELECT SUM(dts.Jumlah_Setor) FROM transaksi_simpanan ts JOIN detail_transaksi_simpanan dts ON ts.No_Setoran = dts.No_Setoran WHERE ts.ID_Anggota = a.ID_Anggota), 0) AS Total_Simpanan,
                COALESCE((SELECT COUNT(*) FROM pengajuan_pinjaman pp WHERE pp.ID_Anggota = a.ID_Anggota AND pp.Status_Pinjaman = 'Aktif'), 0) AS Pinjaman_Aktif
         FROM anggota a {$where} ORDER BY a.ID_Anggota ASC LIMIT {$limit} OFFSET {$offset}"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderPengurusLayoutStart('Data Anggota', 'pengurus_anggota', $user);
    ?>
<div class="kopdes-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
      <input type="hidden" name="hal" value="pengurus_anggota">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari ID, nama, dusun, atau No HP..." style="border-radius: 8px; min-height: 40px;">
      <button type="submit" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-search"></i> Cari</button>
      <?php if ($q !== ''): ?><a href="<?= e(halUrl('pengurus_anggota')) ?>" class="btn-kopdes btn-kopdes-secondary">Reset</a><?php endif; ?>
    </form>
    <button type="button" class="btn-kopdes btn-kopdes-primary" data-bs-toggle="modal" data-bs-target="#modalTambahAnggota">+ Tambah Anggota</button>
  </div>
  <div class="table-responsive">
    <table class="table table-kopdes">
      <thead><tr><th>ID</th><th>Nama Anggota</th><th>Alamat</th><th>Dusun / RW</th><th>No. HP</th><th>Total Simpanan</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data anggota.</td></tr>
        <?php else: foreach ($rows as $row): ?>
          <tr>
            <td class="fw-bold"><?= e($row['ID_Anggota']) ?></td>
            <td><?= e($row['Nama_Anggota']) ?></td>
            <td><?= e($row['Alamat']) ?></td>
            <td><?= e($row['Dusun']) ?> (RW <?= e($row['RW']) ?>)</td>
            <td><?= e($row['No_HP']) ?></td>
            <td class="fw-semibold"><?= e(formatRupiah($row['Total_Simpanan'])) ?></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-detail-anggota" data-bs-toggle="modal" data-bs-target="#modalDetailAnggota" data-item='<?= e(json_encode($row)) ?>'>Detail</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-ubah-anggota" data-bs-toggle="modal" data-bs-target="#modalUbahAnggota" data-item='<?= e(json_encode($row)) ?>'>Ubah</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_anggota')) ?>" data-confirm-title="Hapus Anggota" data-confirm-message="Hapus anggota <?= e($row['Nama_Anggota']) ?> (<?= e($row['ID_Anggota']) ?>)?" data-confirm-btn="Ya, Hapus" data-payload='<?= e(json_encode(['aksi' => 'hapus', 'id_anggota' => $row['ID_Anggota']])) ?>'>Hapus</button>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="small text-muted">Menampilkan <?= count($rows) ?> dari <?= $totalRows ?> anggota</div>
    <?= renderPagination('pengurus_anggota', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?>
  </div>
</div>

<div class="modal fade" id="modalTambahAnggota" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_anggota')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="tambah">
      <div class="modal-header"><h5 class="modal-title fw-bold">+ Tambah Anggota</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div class="alert alert-light border small mb-0">ID Anggota dibuat otomatis berurutan (misal: <strong>A003</strong>).</div>
        <div><label class="form-label fw-semibold">Nama Lengkap</label><input type="text" name="nama_anggota" class="form-control" required maxlength="100"></div>
        <div><label class="form-label fw-semibold">Alamat</label><input type="text" name="alamat" class="form-control" required maxlength="200"></div>
        <div class="row g-2"><div class="col-8"><label class="form-label fw-semibold">Dusun</label><input type="text" name="dusun" class="form-control" required maxlength="50"></div><div class="col-4"><label class="form-label fw-semibold">RW</label><input type="text" name="rw" class="form-control" required maxlength="5"></div></div>
        <div class="row g-2"><div class="col-6"><label class="form-label fw-semibold">No. HP</label><input type="text" name="no_hp" class="form-control" required maxlength="15"></div><div class="col-6"><label class="form-label fw-semibold">Kata Sandi Awal</label><input type="text" name="kata_sandi" class="form-control" placeholder="Default: anggota123"></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalUbahAnggota" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_anggota')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id_anggota" id="edit_id_anggota">
      <div class="modal-header"><h5 class="modal-title fw-bold">Ubah Anggota</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">ID Anggota</label><input type="text" id="edit_id_anggota_view" class="form-control bg-light" readonly></div>
        <div><label class="form-label fw-semibold">Nama Lengkap</label><input type="text" name="nama_anggota" id="edit_nama_anggota" class="form-control" required></div>
        <div><label class="form-label fw-semibold">Alamat</label><input type="text" name="alamat" id="edit_alamat" class="form-control" required></div>
        <div class="row g-2"><div class="col-8"><label class="form-label fw-semibold">Dusun</label><input type="text" name="dusun" id="edit_dusun" class="form-control" required></div><div class="col-4"><label class="form-label fw-semibold">RW</label><input type="text" name="rw" id="edit_rw" class="form-control" required></div></div>
        <div><label class="form-label fw-semibold">No. HP</label><input type="text" name="no_hp" id="edit_no_hp" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan Perubahan</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalDetailAnggota" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <div class="modal-header"><h5 class="modal-title fw-bold">Detail Anggota</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><dl class="row mb-0"><dt class="col-5 text-muted">ID Anggota</dt><dd class="col-7 fw-bold" id="det_id"></dd><dt class="col-5 text-muted">Nama</dt><dd class="col-7" id="det_nama"></dd><dt class="col-5 text-muted">Alamat</dt><dd class="col-7" id="det_alamat"></dd><dt class="col-5 text-muted">Dusun / RW</dt><dd class="col-7" id="det_dusun"></dd><dt class="col-5 text-muted">No. HP</dt><dd class="col-7" id="det_hp"></dd><dt class="col-5 text-muted">Total Simpanan</dt><dd class="col-7 fw-bold text-success" id="det_simpanan"></dd><dt class="col-5 text-muted">Pinjaman Aktif</dt><dd class="col-7" id="det_pinjaman"></dd></dl></div>
    <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Tutup</button></div>
  </div></div>
</div>
    <?php
    renderPengurusLayoutEnd(<<<'HTML'
<script>
document.querySelectorAll('.btn-ubah-anggota').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('edit_id_anggota').value=d.ID_Anggota;document.getElementById('edit_id_anggota_view').value=d.ID_Anggota;document.getElementById('edit_nama_anggota').value=d.Nama_Anggota;document.getElementById('edit_alamat').value=d.Alamat;document.getElementById('edit_dusun').value=d.Dusun;document.getElementById('edit_rw').value=d.RW;document.getElementById('edit_no_hp').value=d.No_HP;});});
document.querySelectorAll('.btn-detail-anggota').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('det_id').textContent=d.ID_Anggota;document.getElementById('det_nama').textContent=d.Nama_Anggota;document.getElementById('det_alamat').textContent=d.Alamat;document.getElementById('det_dusun').textContent=d.Dusun+' / RW '+d.RW;document.getElementById('det_hp').textContent=d.No_HP;document.getElementById('det_simpanan').textContent=formatRupiahJS(d.Total_Simpanan);document.getElementById('det_pinjaman').textContent=d.Pinjaman_Aktif+' pinjaman aktif';});});
</script>
HTML);
    exit;
}

// === PENGURUS: SIMPANAN ===
if ($hal === 'pengurus_simpanan') {
    $user = requirePengurus();
    $jenisList = $pdo->query("SELECT Kode_Jenis, Nama_Jenis FROM jenis_simpanan ORDER BY Kode_Jenis ASC")->fetchAll();
    $anggotaList = $pdo->query("SELECT ID_Anggota, Nama_Anggota FROM anggota ORDER BY ID_Anggota ASC")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('pengurus_simpanan');
        $aksi = (string)($_POST['aksi'] ?? '');
        if ($aksi === 'tambah') {
            $idAnggota = trim((string)($_POST['id_anggota'] ?? ''));
            $tglSetor = trim((string)($_POST['tgl_setor'] ?? date('Y-m-d')));
            $nominals = $_POST['nominal'] ?? [];
            $items = [];
            foreach ($jenisList as $j) {
                $v = (float)($nominals[$j['Kode_Jenis']] ?? 0);
                if ($v < 0) { setFlash('danger', 'Nominal tidak boleh negatif.'); redirectHal('pengurus_simpanan'); }
                if ($v > 0) $items[$j['Kode_Jenis']] = $v;
            }
            if ($idAnggota === '' || $tglSetor === '' || empty($items)) {
                setFlash('danger', 'Pilih anggota dan isi minimal satu jenis simpanan > 0.');
                redirectHal('pengurus_simpanan');
            }
            try {
                $pdo->beginTransaction();
                $noSetoran = generateNextId($pdo, 'transaksi_simpanan', 'No_Setoran', 'S', 3);
                $pdo->prepare("INSERT INTO transaksi_simpanan (No_Setoran, Tgl_Setor, ID_Anggota) VALUES (:no, :tgl, :id)")
                    ->execute([':no' => $noSetoran, ':tgl' => $tglSetor, ':id' => $idAnggota]);
                $stmtDet = $pdo->prepare("INSERT INTO detail_transaksi_simpanan (No_Setoran, Kode_Jenis, Jumlah_Setor) VALUES (:no, :kode, :jml)");
                foreach ($items as $k => $jml) {
                    $stmtDet->execute([':no' => $noSetoran, ':kode' => $k, ':jml' => $jml]);
                }
                $pdo->commit();
                setFlash('success', "Setoran {$noSetoran} berhasil dicatat.");
                redirectHal('cetak_setoran', ['no' => $noSetoran]);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', 'Gagal mencatat setoran.');
                redirectHal('pengurus_simpanan');
            }
        }
        if ($aksi === 'ubah') {
            $no = trim((string)($_POST['no_setoran'] ?? ''));
            $idAnggota = trim((string)($_POST['id_anggota'] ?? ''));
            $tglSetor = trim((string)($_POST['tgl_setor'] ?? ''));
            $nominals = $_POST['nominal'] ?? [];
            $items = [];
            foreach ($jenisList as $j) {
                $v = (float)($nominals[$j['Kode_Jenis']] ?? 0);
                if ($v > 0) $items[$j['Kode_Jenis']] = $v;
            }
            if ($no !== '' && $idAnggota !== '' && $tglSetor !== '' && !empty($items)) {
                try {
                    $pdo->beginTransaction();
                    $pdo->prepare("UPDATE transaksi_simpanan SET Tgl_Setor=:tgl, ID_Anggota=:id WHERE No_Setoran=:no")->execute([':tgl' => $tglSetor, ':id' => $idAnggota, ':no' => $no]);
                    $pdo->prepare("DELETE FROM detail_transaksi_simpanan WHERE No_Setoran=:no")->execute([':no' => $no]);
                    $stmtDet = $pdo->prepare("INSERT INTO detail_transaksi_simpanan (No_Setoran, Kode_Jenis, Jumlah_Setor) VALUES (:no, :k, :j)");
                    foreach ($items as $k => $j) $stmtDet->execute([':no' => $no, ':k' => $k, ':j' => $j]);
                    $pdo->commit();
                    setFlash('success', "Setoran {$no} berhasil diperbarui.");
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    setFlash('danger', 'Gagal memperbarui setoran.');
                }
            }
            redirectHal('pengurus_simpanan');
        }
        if ($aksi === 'hapus') {
            $no = trim((string)($_POST['no_setoran'] ?? ''));
            if ($no !== '') {
                $pdo->prepare("DELETE FROM transaksi_simpanan WHERE No_Setoran = :no")->execute([':no' => $no]);
                setFlash('success', "Setoran {$no} berhasil dihapus.");
            }
            redirectHal('pengurus_simpanan');
        }
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = "WHERE ts.No_Setoran LIKE :q1 OR a.ID_Anggota LIKE :q2 OR a.Nama_Anggota LIKE :q3";
        $like = '%' . $q . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
    }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi_simpanan ts JOIN anggota a ON ts.ID_Anggota = a.ID_Anggota {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare(
        "SELECT ts.No_Setoran, ts.Tgl_Setor, ts.ID_Anggota, a.Nama_Anggota,
                COALESCE(SUM(CASE WHEN dts.Kode_Jenis='JS01' THEN dts.Jumlah_Setor ELSE 0 END), 0) AS Pokok,
                COALESCE(SUM(CASE WHEN dts.Kode_Jenis='JS02' THEN dts.Jumlah_Setor ELSE 0 END), 0) AS Wajib,
                COALESCE(SUM(CASE WHEN dts.Kode_Jenis='JS03' THEN dts.Jumlah_Setor ELSE 0 END), 0) AS Sukarela,
                COALESCE(SUM(dts.Jumlah_Setor), 0) AS Total_Setor
         FROM transaksi_simpanan ts
         JOIN anggota a ON ts.ID_Anggota = a.ID_Anggota
         LEFT JOIN detail_transaksi_simpanan dts ON ts.No_Setoran = dts.No_Setoran
         {$where}
         GROUP BY ts.No_Setoran, ts.Tgl_Setor, ts.ID_Anggota, a.Nama_Anggota
         ORDER BY ts.Tgl_Setor DESC, ts.No_Setoran DESC LIMIT {$limit} OFFSET {$offset}"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderPengurusLayoutStart('Data Simpanan', 'pengurus_simpanan', $user);
    ?>
<div class="kopdes-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
      <input type="hidden" name="hal" value="pengurus_simpanan">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari No. Setoran atau anggota..." style="border-radius: 8px; min-height: 40px;">
      <button type="submit" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-search"></i> Cari</button>
      <?php if ($q !== ''): ?><a href="<?= e(halUrl('pengurus_simpanan')) ?>" class="btn-kopdes btn-kopdes-secondary">Reset</a><?php endif; ?>
    </form>
    <button type="button" class="btn-kopdes btn-kopdes-primary" data-bs-toggle="modal" data-bs-target="#modalTambahSetoran">+ Catat Setoran</button>
  </div>
  <div class="table-responsive">
    <table class="table table-kopdes">
      <thead><tr><th>No. Setoran</th><th>Tanggal</th><th>Anggota</th><th>Pokok</th><th>Wajib</th><th>Sukarela</th><th>Total</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data setoran.</td></tr>
        <?php else: foreach ($rows as $row): ?>
          <tr>
            <td class="fw-bold"><?= e($row['No_Setoran']) ?></td>
            <td><?= e(formatTanggal($row['Tgl_Setor'])) ?></td>
            <td><?= e($row['Nama_Anggota']) ?> <span class="text-muted small">(<?= e($row['ID_Anggota']) ?>)</span></td>
            <td><?= e(formatRupiah($row['Pokok'])) ?></td>
            <td><?= e(formatRupiah($row['Wajib'])) ?></td>
            <td><?= e(formatRupiah($row['Sukarela'])) ?></td>
            <td class="fw-bold text-success"><?= e(formatRupiah($row['Total_Setor'])) ?></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <a href="<?= e(halUrl('cetak_setoran', ['no' => $row['No_Setoran']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary">Detail</a>
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-ubah-setoran" data-bs-toggle="modal" data-bs-target="#modalUbahSetoran" data-item='<?= e(json_encode($row)) ?>'>Ubah</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_simpanan')) ?>" data-confirm-title="Hapus Setoran" data-confirm-message="Hapus setoran <?= e($row['No_Setoran']) ?>?" data-confirm-btn="Ya, Hapus" data-payload='<?= e(json_encode(['aksi' => 'hapus', 'no_setoran' => $row['No_Setoran']])) ?>'>Hapus</button>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="small text-muted">Menampilkan <?= count($rows) ?> dari <?= $totalRows ?> setoran</div>
    <?= renderPagination('pengurus_simpanan', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?>
  </div>
</div>

<div class="modal fade" id="modalTambahSetoran" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_simpanan')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="tambah">
      <div class="modal-header"><h5 class="modal-title fw-bold">+ Catat Setoran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">Anggota</label><select name="id_anggota" class="form-select" required><option value="">-- Pilih Anggota --</option><?php foreach ($anggotaList as $ang): ?><option value="<?= e($ang['ID_Anggota']) ?>"><?= e($ang['ID_Anggota']) ?> - <?= e($ang['Nama_Anggota']) ?></option><?php endforeach; ?></select></div>
        <div><label class="form-label fw-semibold">Tanggal Setor</label><input type="date" name="tgl_setor" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <?php foreach ($jenisList as $j): ?>
          <div><label class="form-label fw-semibold"><?= e($j['Nama_Jenis']) ?> (Rp)</label><input type="number" name="nominal[<?= e($j['Kode_Jenis']) ?>]" class="form-control" min="0" step="1000" value="0"></div>
        <?php endforeach; ?>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalUbahSetoran" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_simpanan')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="no_setoran" id="edit_no_setoran">
      <div class="modal-header"><h5 class="modal-title fw-bold">Ubah Setoran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">No. Setoran</label><input type="text" id="edit_no_setoran_view" class="form-control bg-light" readonly></div>
        <div><label class="form-label fw-semibold">Anggota</label><select name="id_anggota" id="edit_setoran_anggota" class="form-select" required><?php foreach ($anggotaList as $ang): ?><option value="<?= e($ang['ID_Anggota']) ?>"><?= e($ang['ID_Anggota']) ?> - <?= e($ang['Nama_Anggota']) ?></option><?php endforeach; ?></select></div>
        <div><label class="form-label fw-semibold">Tanggal Setor</label><input type="date" name="tgl_setor" id="edit_setoran_tgl" class="form-control" required></div>
        <div><label class="form-label fw-semibold">Simpanan Pokok (Rp)</label><input type="number" name="nominal[JS01]" id="edit_js01" class="form-control" min="0" step="1000" required></div>
        <div><label class="form-label fw-semibold">Simpanan Wajib (Rp)</label><input type="number" name="nominal[JS02]" id="edit_js02" class="form-control" min="0" step="1000" required></div>
        <div><label class="form-label fw-semibold">Simpanan Sukarela (Rp)</label><input type="number" name="nominal[JS03]" id="edit_js03" class="form-control" min="0" step="1000" required></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan Perubahan</button></div>
    </form>
  </div></div>
</div>
    <?php
    renderPengurusLayoutEnd(<<<'HTML'
<script>
document.querySelectorAll('.btn-ubah-setoran').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('edit_no_setoran').value=d.No_Setoran;document.getElementById('edit_no_setoran_view').value=d.No_Setoran;document.getElementById('edit_setoran_anggota').value=d.ID_Anggota;document.getElementById('edit_setoran_tgl').value=d.Tgl_Setor;document.getElementById('edit_js01').value=Number(d.Pokok);document.getElementById('edit_js02').value=Number(d.Wajib);document.getElementById('edit_js03').value=Number(d.Sukarela);});});
</script>
HTML);
    exit;
}

// === PENGURUS: PINJAMAN ===
if ($hal === 'pengurus_pinjaman') {
    $user = requirePengurus();
    $anggotaList = $pdo->query("SELECT ID_Anggota, Nama_Anggota FROM anggota ORDER BY ID_Anggota ASC")->fetchAll();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('pengurus_pinjaman');
        $aksi = (string)($_POST['aksi'] ?? '');
        if ($aksi === 'ajukan') {
            $idAnggota = trim((string)($_POST['id_anggota'] ?? ''));
            $jumlah = (float)($_POST['jumlah_pinjaman'] ?? 0);
            $tenor = (int)($_POST['tenor_bulan'] ?? 0);
            $tgl = trim((string)($_POST['tgl_pengajuan'] ?? date('Y-m-d')));
            if ($idAnggota !== '' && $jumlah > 0 && $tenor > 0 && $tgl !== '') {
                $no = generateNextId($pdo, 'pengajuan_pinjaman', 'No_Pinjaman', 'P', 3);
                $pdo->prepare("INSERT INTO pengajuan_pinjaman (No_Pinjaman, Tgl_Pengajuan, ID_Anggota, ID_Pengurus, Jumlah_Pinjaman, Tenor_Bulan, Bunga_Persen, Status_Pinjaman, Tgl_Keputusan) VALUES (:no,:tgl,:id,NULL,:jml,:ten,:bunga,'Pending',NULL)")
                    ->execute([':no' => $no, ':tgl' => $tgl, ':id' => $idAnggota, ':jml' => $jumlah, ':ten' => $tenor, ':bunga' => BUNGA_PINJAMAN_DEFAULT]);
                setFlash('success', "Pengajuan pinjaman {$no} berhasil dibuat dengan status Pending.");
            }
            redirectHal('pengurus_pinjaman');
        }
        if ($aksi === 'setujui' || $aksi === 'tolak') {
            $no = trim((string)($_POST['no_pinjaman'] ?? ''));
            $status = $aksi === 'setujui' ? 'Aktif' : 'Ditolak';
            $stmt = $pdo->prepare("UPDATE pengajuan_pinjaman SET Status_Pinjaman=:s, Tgl_Keputusan=:t, ID_Pengurus=:p WHERE No_Pinjaman=:no AND Status_Pinjaman='Pending'");
            $stmt->execute([':s' => $status, ':t' => date('Y-m-d'), ':p' => $user['id_pengurus'], ':no' => $no]);
            setFlash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? "Pinjaman {$no} berhasil " . ($status === 'Aktif' ? 'disetujui (Aktif).' : 'ditolak.') : 'Pinjaman tidak berstatus Pending.');
            redirectHal('pengurus_pinjaman');
        }
        if ($aksi === 'ubah') {
            $no = trim((string)($_POST['no_pinjaman'] ?? ''));
            $jumlah = (float)($_POST['jumlah_pinjaman'] ?? 0);
            $tenor = (int)($_POST['tenor_bulan'] ?? 0);
            $tgl = trim((string)($_POST['tgl_pengajuan'] ?? ''));
            if ($no !== '' && $jumlah > 0 && $tenor > 0 && $tgl !== '') {
                $pdo->prepare("UPDATE pengajuan_pinjaman SET Tgl_Pengajuan=:t, Jumlah_Pinjaman=:j, Tenor_Bulan=:n WHERE No_Pinjaman=:no")
                    ->execute([':t' => $tgl, ':j' => $jumlah, ':n' => $tenor, ':no' => $no]);
                setFlash('success', "Pinjaman {$no} berhasil diperbarui.");
            }
            redirectHal('pengurus_pinjaman');
        }
        if ($aksi === 'hapus') {
            $no = trim((string)($_POST['no_pinjaman'] ?? ''));
            if ($no !== '') {
                $pdo->prepare("DELETE FROM pengajuan_pinjaman WHERE No_Pinjaman=:no")->execute([':no' => $no]);
                setFlash('success', "Pinjaman {$no} berhasil dihapus.");
            }
            redirectHal('pengurus_pinjaman');
        }
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = "WHERE pp.No_Pinjaman LIKE :q1 OR a.ID_Anggota LIKE :q2 OR a.Nama_Anggota LIKE :q3 OR pp.Status_Pinjaman LIKE :q4";
        $like = '%' . $q . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
    }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_pinjaman pp JOIN anggota a ON pp.ID_Anggota=a.ID_Anggota {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare(
        "SELECT pp.*, a.Nama_Anggota,
                COALESCE((SELECT SUM(ang.Pokok_Dibayar) FROM angsuran ang WHERE ang.No_Pinjaman = pp.No_Pinjaman), 0) AS Pokok_Terbayar
         FROM pengajuan_pinjaman pp JOIN anggota a ON pp.ID_Anggota = a.ID_Anggota {$where}
         ORDER BY FIELD(pp.Status_Pinjaman, 'Pending', 'Aktif', 'Lunas', 'Ditolak'), pp.Tgl_Pengajuan DESC LIMIT {$limit} OFFSET {$offset}"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderPengurusLayoutStart('Data Pinjaman', 'pengurus_pinjaman', $user);
    ?>
<div class="kopdes-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
      <input type="hidden" name="hal" value="pengurus_pinjaman">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari No. Pinjaman, anggota, status..." style="border-radius: 8px; min-height: 40px;">
      <button type="submit" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-search"></i> Cari</button>
      <?php if ($q !== ''): ?><a href="<?= e(halUrl('pengurus_pinjaman')) ?>" class="btn-kopdes btn-kopdes-secondary">Reset</a><?php endif; ?>
    </form>
    <button type="button" class="btn-kopdes btn-kopdes-primary" data-bs-toggle="modal" data-bs-target="#modalAjukanPinjaman">+ Ajukan Pinjaman</button>
  </div>
  <div class="table-responsive">
    <table class="table table-kopdes">
      <thead><tr><th>No. Pinjaman</th><th>Anggota</th><th>Tanggal</th><th>Jumlah Pokok</th><th>Tenor &amp; Bunga</th><th>Sisa Pokok</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data pinjaman.</td></tr>
        <?php else: foreach ($rows as $row): $sisa = $row['Status_Pinjaman'] === 'Ditolak' ? 0.0 : max(0.0, (float)$row['Jumlah_Pinjaman'] - (float)$row['Pokok_Terbayar']); ?>
          <tr>
            <td class="fw-bold"><?= e($row['No_Pinjaman']) ?></td>
            <td><?= e($row['Nama_Anggota']) ?> <span class="text-muted small">(<?= e($row['ID_Anggota']) ?>)</span></td>
            <td><?= e(formatTanggal($row['Tgl_Pengajuan'])) ?></td>
            <td class="fw-semibold"><?= e(formatRupiah($row['Jumlah_Pinjaman'])) ?></td>
            <td><?= (int)$row['Tenor_Bulan'] ?> bln &middot; <?= number_format((float)$row['Bunga_Persen'], 1, ',', '.') ?>%</td>
            <td><?= e(formatRupiah($sisa)) ?></td>
            <td><?= statusBadge($row['Status_Pinjaman']) ?></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <?php if ($row['Status_Pinjaman'] === 'Pending'): ?>
                  <form method="POST" action="<?= e(halUrl('pengurus_pinjaman')) ?>" class="d-inline"><?= csrfField() ?><input type="hidden" name="aksi" value="setujui"><input type="hidden" name="no_pinjaman" value="<?= e($row['No_Pinjaman']) ?>"><button type="submit" class="btn-kopdes-sm btn-kopdes-approve">Setujui</button></form>
                  <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_pinjaman')) ?>" data-confirm-title="Tolak Pinjaman" data-confirm-message="Tolak pengajuan <?= e($row['No_Pinjaman']) ?>?" data-confirm-btn="Ya, Tolak" data-payload='<?= e(json_encode(['aksi' => 'tolak', 'no_pinjaman' => $row['No_Pinjaman']])) ?>'>Tolak</button>
                <?php endif; ?>
                <a href="<?= e(halUrl('cetak_pinjaman', ['no' => $row['No_Pinjaman']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary">Detail</a>
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-ubah-pinjaman" data-bs-toggle="modal" data-bs-target="#modalUbahPinjaman" data-item='<?= e(json_encode($row)) ?>'>Ubah</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_pinjaman')) ?>" data-confirm-title="Hapus Pinjaman" data-confirm-message="Hapus pinjaman <?= e($row['No_Pinjaman']) ?>?" data-confirm-btn="Ya, Hapus" data-payload='<?= e(json_encode(['aksi' => 'hapus', 'no_pinjaman' => $row['No_Pinjaman']])) ?>'>Hapus</button>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="small text-muted">Menampilkan <?= count($rows) ?> dari <?= $totalRows ?> pinjaman</div>
    <?= renderPagination('pengurus_pinjaman', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?>
  </div>
</div>

<div class="modal fade" id="modalAjukanPinjaman" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_pinjaman')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="ajukan">
      <div class="modal-header"><h5 class="modal-title fw-bold">+ Ajukan Pinjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">Anggota</label><select name="id_anggota" class="form-select" required><option value="">-- Pilih Anggota --</option><?php foreach ($anggotaList as $ang): ?><option value="<?= e($ang['ID_Anggota']) ?>"><?= e($ang['ID_Anggota']) ?> - <?= e($ang['Nama_Anggota']) ?></option><?php endforeach; ?></select></div>
        <div><label class="form-label fw-semibold">Tanggal Pengajuan</label><input type="date" name="tgl_pengajuan" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="row g-2"><div class="col-7"><label class="form-label fw-semibold">Jumlah Pinjaman (Rp)</label><input type="number" name="jumlah_pinjaman" id="p_jml" class="form-control" min="100000" step="50000" value="3000000" required></div><div class="col-5"><label class="form-label fw-semibold">Tenor (Bulan)</label><input type="number" name="tenor_bulan" id="p_ten" class="form-control" min="1" max="60" value="3" required></div></div>
        <div class="bg-light border rounded-3 p-3 small"><div class="fw-bold mb-2">Simulasi Cicilan (Bunga Flat 1,5% / Bulan)</div><div class="d-flex justify-content-between"><span>Pokok / bln:</span><strong id="sim_pokok">-</strong></div><div class="d-flex justify-content-between"><span>Bunga / bln:</span><strong id="sim_bunga">-</strong></div><hr class="my-2"><div class="d-flex justify-content-between fs-6"><span class="fw-bold">Cicilan / bln:</span><strong class="text-danger" id="sim_cicilan">-</strong></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Kirim</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalUbahPinjaman" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_pinjaman')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="no_pinjaman" id="edit_no_pinjaman">
      <div class="modal-header"><h5 class="modal-title fw-bold">Ubah Pinjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">No. Pinjaman</label><input type="text" id="edit_no_pinjaman_view" class="form-control bg-light" readonly></div>
        <div><label class="form-label fw-semibold">Tanggal Pengajuan</label><input type="date" name="tgl_pengajuan" id="edit_tgl_pengajuan" class="form-control" required></div>
        <div><label class="form-label fw-semibold">Jumlah Pinjaman (Rp)</label><input type="number" name="jumlah_pinjaman" id="edit_jumlah_pinjaman" class="form-control" min="1" required></div>
        <div><label class="form-label fw-semibold">Tenor (Bulan)</label><input type="number" name="tenor_bulan" id="edit_tenor_bulan" class="form-control" min="1" max="60" required></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan Perubahan</button></div>
    </form>
  </div></div>
</div>
    <?php
    renderPengurusLayoutEnd(<<<'HTML'
<script>
function simP(){var p=Number(document.getElementById('p_jml').value)||0,t=Number(document.getElementById('p_ten').value)||0;if(p>0&&t>0){var pb=p/t,bb=p*0.015;document.getElementById('sim_pokok').textContent=formatRupiahJS(pb);document.getElementById('sim_bunga').textContent=formatRupiahJS(bb);document.getElementById('sim_cicilan').textContent=formatRupiahJS(pb+bb);}}
document.getElementById('p_jml').addEventListener('input',simP);document.getElementById('p_ten').addEventListener('input',simP);simP();
document.querySelectorAll('.btn-ubah-pinjaman').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('edit_no_pinjaman').value=d.No_Pinjaman;document.getElementById('edit_no_pinjaman_view').value=d.No_Pinjaman;document.getElementById('edit_tgl_pengajuan').value=d.Tgl_Pengajuan;document.getElementById('edit_jumlah_pinjaman').value=Number(d.Jumlah_Pinjaman);document.getElementById('edit_tenor_bulan').value=Number(d.Tenor_Bulan);});});
</script>
HTML);
    exit;
}

// === PENGURUS: ANGSURAN ===
if ($hal === 'pengurus_angsuran') {
    $user = requirePengurus();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('pengurus_angsuran');
        $aksi = (string)($_POST['aksi'] ?? '');
        if ($aksi === 'bayar') {
            $no = trim((string)($_POST['no_pinjaman'] ?? ''));
            $tgl = trim((string)($_POST['tgl_bayar'] ?? date('Y-m-d')));
            try {
                $pdo->beginTransaction();
                $stmtLoan = $pdo->prepare("SELECT No_Pinjaman, Jumlah_Pinjaman, Tenor_Bulan, Bunga_Persen, Status_Pinjaman FROM pengajuan_pinjaman WHERE No_Pinjaman=:no FOR UPDATE");
                $stmtLoan->execute([':no' => $no]);
                $loan = $stmtLoan->fetch();
                if (!$loan || $loan['Status_Pinjaman'] !== 'Aktif') throw new RuntimeException('Pinjaman tidak aktif.');
                $stmtSum = $pdo->prepare("SELECT COALESCE(MAX(Angsuran_Ke),0) AS max_ke, COALESCE(SUM(Pokok_Dibayar),0) AS total_pokok FROM angsuran WHERE No_Pinjaman=:no");
                $stmtSum->execute([':no' => $no]);
                $agg = $stmtSum->fetch();
                $ke = ((int)$agg['max_ke']) + 1;
                $jmlPinj = (float)$loan['Jumlah_Pinjaman'];
                $tenor = (int)$loan['Tenor_Bulan'];
                $sisa = max(0.0, round($jmlPinj - (float)$agg['total_pokok'], 2));
                if ($sisa <= 0.0) throw new RuntimeException('Sisa pokok sudah lunas.');
                $pokokBln = round($jmlPinj / $tenor, 2);
                $pokokBayar = ($ke >= $tenor || $sisa <= ($pokokBln + 0.01)) ? $sisa : $pokokBln;
                $bungaBayar = round($jmlPinj * ((float)$loan['Bunga_Persen'] / 100), 2);
                $jmlBayar = round($pokokBayar + $bungaBayar, 2);
                $pdo->prepare("INSERT INTO angsuran (No_Pinjaman, Angsuran_Ke, Tgl_Bayar, Jumlah_Bayar, Pokok_Dibayar, Bunga_Dibayar) VALUES (:no,:ke,:tgl,:jb,:pb,:bb)")
                    ->execute([':no' => $no, ':ke' => $ke, ':tgl' => $tgl, ':jb' => $jmlBayar, ':pb' => $pokokBayar, ':bb' => $bungaBayar]);
                $msgLunas = '';
                if (round($sisa - $pokokBayar, 2) <= 0.01) {
                    $pdo->prepare("UPDATE pengajuan_pinjaman SET Status_Pinjaman='Lunas' WHERE No_Pinjaman=:no")->execute([':no' => $no]);
                    $msgLunas = ' Pinjaman telah LUNAS.';
                }
                $pdo->commit();
                setFlash('success', "Angsuran ke-{$ke} ({$no}) sebesar " . formatRupiah($jmlBayar) . " berhasil dibayar.{$msgLunas}");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', 'Gagal membayar angsuran: ' . $e->getMessage());
            }
            redirectHal('pengurus_angsuran');
        }
        if ($aksi === 'ubah') {
            $no = trim((string)($_POST['no_pinjaman'] ?? ''));
            $ke = (int)($_POST['angsuran_ke'] ?? 0);
            $tgl = trim((string)($_POST['tgl_bayar'] ?? ''));
            if ($no !== '' && $ke > 0 && $tgl !== '') {
                $pdo->prepare("UPDATE angsuran SET Tgl_Bayar=:tgl WHERE No_Pinjaman=:no AND Angsuran_Ke=:ke")->execute([':tgl' => $tgl, ':no' => $no, ':ke' => $ke]);
                setFlash('success', "Tanggal bayar angsuran ke-{$ke} diperbarui.");
            }
            redirectHal('pengurus_angsuran');
        }
        if ($aksi === 'hapus') {
            $no = trim((string)($_POST['no_pinjaman'] ?? ''));
            $ke = (int)($_POST['angsuran_ke'] ?? 0);
            if ($no !== '' && $ke > 0) {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM angsuran WHERE No_Pinjaman=:no AND Angsuran_Ke=:ke")->execute([':no' => $no, ':ke' => $ke]);
                $chk = $pdo->prepare("SELECT pp.Jumlah_Pinjaman, pp.Status_Pinjaman, COALESCE((SELECT SUM(Pokok_Dibayar) FROM angsuran WHERE No_Pinjaman=pp.No_Pinjaman),0) AS tp FROM pengajuan_pinjaman pp WHERE pp.No_Pinjaman=:no");
                $chk->execute([':no' => $no]);
                $lc = $chk->fetch();
                if ($lc && $lc['Status_Pinjaman'] === 'Lunas' && ((float)$lc['tp'] + 0.01) < (float)$lc['Jumlah_Pinjaman']) {
                    $pdo->prepare("UPDATE pengajuan_pinjaman SET Status_Pinjaman='Aktif' WHERE No_Pinjaman=:no")->execute([':no' => $no]);
                }
                $pdo->commit();
                setFlash('success', "Angsuran ke-{$ke} ({$no}) dihapus.");
            }
            redirectHal('pengurus_angsuran');
        }
    }

    $aktifLoansRaw = $pdo->query("SELECT pp.No_Pinjaman, a.Nama_Anggota, pp.Jumlah_Pinjaman, pp.Tenor_Bulan, pp.Bunga_Persen, COALESCE(MAX(ang.Angsuran_Ke),0) AS max_ke, COALESCE(SUM(ang.Pokok_Dibayar),0) AS total_pokok FROM pengajuan_pinjaman pp JOIN anggota a ON pp.ID_Anggota=a.ID_Anggota LEFT JOIN angsuran ang ON pp.No_Pinjaman=ang.No_Pinjaman WHERE pp.Status_Pinjaman='Aktif' GROUP BY pp.No_Pinjaman, a.Nama_Anggota, pp.Jumlah_Pinjaman, pp.Tenor_Bulan, pp.Bunga_Persen ORDER BY pp.No_Pinjaman ASC")->fetchAll();
    $aktifMap = [];
    foreach ($aktifLoansRaw as $l) {
        $nextKe = ((int)$l['max_ke']) + 1;
        $pokokPinj = (float)$l['Jumlah_Pinjaman'];
        $tenor = (int)$l['Tenor_Bulan'];
        $sisa = max(0.0, round($pokokPinj - (float)$l['total_pokok'], 2));
        $pokokBln = round($pokokPinj / $tenor, 2);
        $pb = ($nextKe >= $tenor || $sisa <= ($pokokBln + 0.01)) ? $sisa : $pokokBln;
        $bb = round($pokokPinj * ((float)$l['Bunga_Persen'] / 100), 2);
        $aktifMap[$l['No_Pinjaman']] = ['nama' => $l['Nama_Anggota'], 'angsuran_ke' => $nextKe, 'tenor' => $tenor, 'sisa_pokok' => $sisa, 'pokok_dibayar' => $pb, 'bunga_dibayar' => $bb, 'jumlah_bayar' => round($pb + $bb, 2)];
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = "WHERE ang.No_Pinjaman LIKE :q1 OR a.ID_Anggota LIKE :q2 OR a.Nama_Anggota LIKE :q3";
        $like = '%' . $q . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
    }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM angsuran ang JOIN pengajuan_pinjaman pp ON ang.No_Pinjaman=pp.No_Pinjaman JOIN anggota a ON pp.ID_Anggota=a.ID_Anggota {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;
    $stmt = $pdo->prepare("SELECT ang.*, pp.ID_Anggota, pp.Status_Pinjaman, a.Nama_Anggota FROM angsuran ang JOIN pengajuan_pinjaman pp ON ang.No_Pinjaman=pp.No_Pinjaman JOIN anggota a ON pp.ID_Anggota=a.ID_Anggota {$where} ORDER BY ang.Tgl_Bayar DESC, ang.No_Pinjaman DESC, ang.Angsuran_Ke DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderPengurusLayoutStart('Data Angsuran', 'pengurus_angsuran', $user);
    ?>
<div class="kopdes-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
      <input type="hidden" name="hal" value="pengurus_angsuran">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari No. Pinjaman atau anggota..." style="border-radius: 8px; min-height: 40px;">
      <button type="submit" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-search"></i> Cari</button>
      <?php if ($q !== ''): ?><a href="<?= e(halUrl('pengurus_angsuran')) ?>" class="btn-kopdes btn-kopdes-secondary">Reset</a><?php endif; ?>
    </form>
    <button type="button" class="btn-kopdes btn-kopdes-primary" data-bs-toggle="modal" data-bs-target="#modalBayarAngsuran">+ Bayar Angsuran</button>
  </div>
  <div class="table-responsive">
    <table class="table table-kopdes">
      <thead><tr><th>No. Pinjaman</th><th>Anggota</th><th>Ke-</th><th>Tgl Bayar</th><th>Pokok</th><th>Bunga</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data angsuran.</td></tr>
        <?php else: foreach ($rows as $row): ?>
          <tr>
            <td class="fw-bold"><?= e($row['No_Pinjaman']) ?></td>
            <td><?= e($row['Nama_Anggota']) ?> <span class="text-muted small">(<?= e($row['ID_Anggota']) ?>)</span></td>
            <td>Ke-<?= (int)$row['Angsuran_Ke'] ?></td>
            <td><?= e(formatTanggal($row['Tgl_Bayar'])) ?></td>
            <td><?= e(formatRupiah($row['Pokok_Dibayar'])) ?></td>
            <td><?= e(formatRupiah($row['Bunga_Dibayar'])) ?></td>
            <td class="fw-bold text-success"><?= e(formatRupiah($row['Jumlah_Bayar'])) ?></td>
            <td><?= statusBadge($row['Status_Pinjaman']) ?></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <a href="<?= e(halUrl('cetak_pinjaman', ['no' => $row['No_Pinjaman']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary">Detail</a>
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-ubah-ang" data-bs-toggle="modal" data-bs-target="#modalUbahAng" data-item='<?= e(json_encode($row)) ?>'>Ubah</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_angsuran')) ?>" data-confirm-title="Hapus Angsuran" data-confirm-message="Hapus angsuran ke-<?= (int)$row['Angsuran_Ke'] ?> (<?= e($row['No_Pinjaman']) ?>)?" data-confirm-btn="Ya, Hapus" data-payload='<?= e(json_encode(['aksi' => 'hapus', 'no_pinjaman' => $row['No_Pinjaman'], 'angsuran_ke' => (int)$row['Angsuran_Ke']])) ?>'>Hapus</button>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="small text-muted">Menampilkan <?= count($rows) ?> dari <?= $totalRows ?> angsuran</div>
    <?= renderPagination('pengurus_angsuran', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?>
  </div>
</div>

<div class="modal fade" id="modalBayarAngsuran" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_angsuran')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="bayar">
      <div class="modal-header"><h5 class="modal-title fw-bold">+ Bayar Angsuran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <?php if (empty($aktifMap)): ?>
          <div class="alert alert-warning border-0 mb-0">Tidak ada pinjaman Aktif.</div>
        <?php else: ?>
          <div><label class="form-label fw-semibold">Pinjaman Aktif</label><select name="no_pinjaman" id="bayar_no_pinjaman" class="form-select" required><option value="">-- Pilih Pinjaman --</option><?php foreach ($aktifMap as $no => $inf): ?><option value="<?= e($no) ?>"><?= e($no) ?> - <?= e($inf['nama']) ?> (Sisa: <?= e(formatRupiah($inf['sisa_pokok'])) ?>)</option><?php endforeach; ?></select></div>
          <div><label class="form-label fw-semibold">Tanggal Bayar</label><input type="date" name="tgl_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
          <div class="bg-light border rounded-3 p-3 small d-grid gap-1"><div class="d-flex justify-content-between"><span>Angsuran Ke-:</span><strong id="ang_ke">-</strong></div><div class="d-flex justify-content-between"><span>Pokok Dibayar:</span><strong id="ang_pokok">-</strong></div><div class="d-flex justify-content-between"><span>Bunga (1,5%):</span><strong id="ang_bunga">-</strong></div><hr class="my-1"><div class="d-flex justify-content-between fs-6"><span class="fw-bold">Total Bayar:</span><strong class="text-danger" id="ang_total">-</strong></div></div>
        <?php endif; ?>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><?php if (!empty($aktifMap)): ?><button type="submit" class="btn-kopdes btn-kopdes-primary">Bayar</button><?php endif; ?></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalUbahAng" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_angsuran')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="no_pinjaman" id="edit_ang_no"><input type="hidden" name="angsuran_ke" id="edit_ang_ke">
      <div class="modal-header"><h5 class="modal-title fw-bold">Ubah Tanggal Angsuran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3"><div><label class="form-label fw-semibold">Pinjaman</label><input type="text" id="edit_ang_lbl" class="form-control bg-light" readonly></div><div><label class="form-label fw-semibold">Tanggal Bayar</label><input type="date" name="tgl_bayar" id="edit_ang_tgl" class="form-control" required></div></div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan Perubahan</button></div>
    </form>
  </div></div>
</div>
    <?php
    $aktifJson = json_encode($aktifMap);
    renderPengurusLayoutEnd(<<<HTML
<script>
var aktifLoans={$aktifJson};var sel=document.getElementById('bayar_no_pinjaman');if(sel){sel.addEventListener('change',function(){var i=aktifLoans[this.value];document.getElementById('ang_ke').textContent=i?'Ke-'+i.angsuran_ke+' dari '+i.tenor:'-';document.getElementById('ang_pokok').textContent=i?formatRupiahJS(i.pokok_dibayar):'-';document.getElementById('ang_bunga').textContent=i?formatRupiahJS(i.bunga_dibayar):'-';document.getElementById('ang_total').textContent=i?formatRupiahJS(i.jumlah_bayar):'-';});}
document.querySelectorAll('.btn-ubah-ang').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('edit_ang_no').value=d.No_Pinjaman;document.getElementById('edit_ang_ke').value=d.Angsuran_Ke;document.getElementById('edit_ang_lbl').value=d.No_Pinjaman+' (Ke-'+d.Angsuran_Ke+')';document.getElementById('edit_ang_tgl').value=d.Tgl_Bayar;});});
</script>
HTML);
    exit;
}

// === PENGURUS: SEMBAKO ===
if ($hal === 'pengurus_sembako') {
    $user = requirePengurus();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('pengurus_sembako');
        $aksi = (string)($_POST['aksi'] ?? '');
        if ($aksi === 'tambah') {
            $nama = trim((string)($_POST['nama_barang'] ?? ''));
            $satuan = trim((string)($_POST['satuan'] ?? ''));
            $harga = (float)($_POST['harga_satuan'] ?? -1);
            $stok = (int)($_POST['stok'] ?? -1);
            if ($nama !== '' && $satuan !== '' && $harga >= 0 && $stok >= 0) {
                $kode = generateNextId($pdo, 'barang_sembako', 'Kode_Barang', 'B', 2);
                $pdo->prepare("INSERT INTO barang_sembako (Kode_Barang, Nama_Barang, Satuan, Harga_Satuan, Stok) VALUES (:k,:n,:s,:h,:st)")
                    ->execute([':k' => $kode, ':n' => $nama, ':s' => $satuan, ':h' => $harga, ':st' => $stok]);
                setFlash('success', "Barang {$nama} ({$kode}) ditambahkan.");
            }
            redirectHal('pengurus_sembako');
        }
        if ($aksi === 'ubah') {
            $kode = trim((string)($_POST['kode_barang'] ?? ''));
            $nama = trim((string)($_POST['nama_barang'] ?? ''));
            $satuan = trim((string)($_POST['satuan'] ?? ''));
            $harga = (float)($_POST['harga_satuan'] ?? -1);
            $stok = (int)($_POST['stok'] ?? -1);
            if ($kode !== '' && $nama !== '' && $satuan !== '' && $harga >= 0 && $stok >= 0) {
                $pdo->prepare("UPDATE barang_sembako SET Nama_Barang=:n, Satuan=:s, Harga_Satuan=:h, Stok=:st WHERE Kode_Barang=:k")
                    ->execute([':k' => $kode, ':n' => $nama, ':s' => $satuan, ':h' => $harga, ':st' => $stok]);
                setFlash('success', "Barang {$kode} diperbarui.");
            }
            redirectHal('pengurus_sembako');
        }
        if ($aksi === 'hapus') {
            $kode = trim((string)($_POST['kode_barang'] ?? ''));
            if ($kode !== '') {
                try {
                    $pdo->prepare("DELETE FROM barang_sembako WHERE Kode_Barang=:k")->execute([':k' => $kode]);
                    setFlash('success', "Barang {$kode} dihapus.");
                } catch (PDOException $e) {
                    setFlash('danger', "Barang {$kode} tidak dapat dihapus karena tercatat pada transaksi.");
                }
            }
            redirectHal('pengurus_sembako');
        }
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = "WHERE Kode_Barang LIKE :q1 OR Nama_Barang LIKE :q2 OR Satuan LIKE :q3";
        $like = '%' . $q . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
    }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM barang_sembako {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;
    $stmt = $pdo->prepare("SELECT b.*, COALESCE((SELECT SUM(d.Jumlah_Beli) FROM detail_transaksi_sembako d WHERE d.Kode_Barang=b.Kode_Barang),0) AS Total_Terjual FROM barang_sembako b {$where} ORDER BY b.Kode_Barang ASC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderPengurusLayoutStart('Stok Barang Sembako', 'pengurus_sembako', $user);
    ?>
<div class="kopdes-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
      <input type="hidden" name="hal" value="pengurus_sembako">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari kode, nama barang, satuan..." style="border-radius: 8px; min-height: 40px;">
      <button type="submit" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-search"></i> Cari</button>
      <?php if ($q !== ''): ?><a href="<?= e(halUrl('pengurus_sembako')) ?>" class="btn-kopdes btn-kopdes-secondary">Reset</a><?php endif; ?>
    </form>
    <button type="button" class="btn-kopdes btn-kopdes-primary" data-bs-toggle="modal" data-bs-target="#modalTambahBarang">+ Tambah Barang</button>
  </div>
  <div class="table-responsive">
    <table class="table table-kopdes">
      <thead><tr><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th>Harga Satuan</th><th>Stok</th><th>Terjual</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data barang.</td></tr>
        <?php else: foreach ($rows as $row): $st = (int)$row['Stok']; ?>
          <tr>
            <td class="fw-bold"><?= e($row['Kode_Barang']) ?></td>
            <td><?= e($row['Nama_Barang']) ?></td>
            <td><?= e($row['Satuan']) ?></td>
            <td class="fw-semibold"><?= e(formatRupiah($row['Harga_Satuan'])) ?></td>
            <td><span class="badge rounded-pill px-3 py-1 <?= $st <= 0 ? 'badge-status-ditolak' : ($st < 10 ? 'badge-status-pending' : 'badge-status-aktif') ?>"><?= $st ?></span></td>
            <td><?= (int)$row['Total_Terjual'] ?> <?= e($row['Satuan']) ?></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-detail-brg" data-bs-toggle="modal" data-bs-target="#modalDetailBarang" data-item='<?= e(json_encode($row)) ?>'>Detail</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-ubah-brg" data-bs-toggle="modal" data-bs-target="#modalUbahBarang" data-item='<?= e(json_encode($row)) ?>'>Ubah</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_sembako')) ?>" data-confirm-title="Hapus Barang" data-confirm-message="Hapus barang <?= e($row['Nama_Barang']) ?>?" data-confirm-btn="Ya, Hapus" data-payload='<?= e(json_encode(['aksi' => 'hapus', 'kode_barang' => $row['Kode_Barang']])) ?>'>Hapus</button>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="small text-muted">Menampilkan <?= count($rows) ?> dari <?= $totalRows ?> barang</div>
    <?= renderPagination('pengurus_sembako', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?>
  </div>
</div>

<div class="modal fade" id="modalTambahBarang" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_sembako')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="tambah">
      <div class="modal-header"><h5 class="modal-title fw-bold">+ Tambah Barang</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">Nama Barang</label><input type="text" name="nama_barang" class="form-control" required></div>
        <div><label class="form-label fw-semibold">Satuan</label><input type="text" name="satuan" class="form-control" required></div>
        <div class="row g-2"><div class="col-7"><label class="form-label fw-semibold">Harga Satuan (Rp)</label><input type="number" name="harga_satuan" class="form-control" min="0" step="500" required></div><div class="col-5"><label class="form-label fw-semibold">Stok Awal</label><input type="number" name="stok" class="form-control" min="0" required></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalUbahBarang" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_sembako')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="kode_barang" id="eb_k">
      <div class="modal-header"><h5 class="modal-title fw-bold">Ubah Barang</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">Kode</label><input type="text" id="eb_kv" class="form-control bg-light" readonly></div>
        <div><label class="form-label fw-semibold">Nama Barang</label><input type="text" name="nama_barang" id="eb_n" class="form-control" required></div>
        <div><label class="form-label fw-semibold">Satuan</label><input type="text" name="satuan" id="eb_s" class="form-control" required></div>
        <div class="row g-2"><div class="col-7"><label class="form-label fw-semibold">Harga (Rp)</label><input type="number" name="harga_satuan" id="eb_h" class="form-control" min="0" required></div><div class="col-5"><label class="form-label fw-semibold">Stok</label><input type="number" name="stok" id="eb_st" class="form-control" min="0" required></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalDetailBarang" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <div class="modal-header"><h5 class="modal-title fw-bold">Detail Barang</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><dl class="row mb-0"><dt class="col-5 text-muted">Kode</dt><dd class="col-7 fw-bold" id="db_k"></dd><dt class="col-5 text-muted">Nama</dt><dd class="col-7" id="db_n"></dd><dt class="col-5 text-muted">Satuan</dt><dd class="col-7" id="db_s"></dd><dt class="col-5 text-muted">Harga</dt><dd class="col-7 fw-bold text-danger" id="db_h"></dd><dt class="col-5 text-muted">Stok</dt><dd class="col-7" id="db_st"></dd><dt class="col-5 text-muted">Terjual</dt><dd class="col-7" id="db_t"></dd></dl></div>
    <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Tutup</button></div>
  </div></div>
</div>
    <?php
    renderPengurusLayoutEnd(<<<'HTML'
<script>
document.querySelectorAll('.btn-ubah-brg').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('eb_k').value=d.Kode_Barang;document.getElementById('eb_kv').value=d.Kode_Barang;document.getElementById('eb_n').value=d.Nama_Barang;document.getElementById('eb_s').value=d.Satuan;document.getElementById('eb_h').value=Number(d.Harga_Satuan);document.getElementById('eb_st').value=Number(d.Stok);});});
document.querySelectorAll('.btn-detail-brg').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('db_k').textContent=d.Kode_Barang;document.getElementById('db_n').textContent=d.Nama_Barang;document.getElementById('db_s').textContent=d.Satuan;document.getElementById('db_h').textContent=formatRupiahJS(d.Harga_Satuan);document.getElementById('db_st').textContent=d.Stok+' '+d.Satuan;document.getElementById('db_t').textContent=d.Total_Terjual+' '+d.Satuan;});});
</script>
HTML);
    exit;
}

// === PENGURUS: TRANSAKSI SEMBAKO ===
if ($hal === 'pengurus_transaksi') {
    $user = requirePengurus();
    $anggotaList = $pdo->query("SELECT ID_Anggota, Nama_Anggota FROM anggota ORDER BY ID_Anggota ASC")->fetchAll();
    $barangList = $pdo->query("SELECT Kode_Barang, Nama_Barang, Satuan, Harga_Satuan, Stok FROM barang_sembako ORDER BY Nama_Barang ASC")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('pengurus_transaksi');
        $aksi = (string)($_POST['aksi'] ?? '');
        if ($aksi === 'tambah') {
            $idAnggota = trim((string)($_POST['id_anggota'] ?? ''));
            $tgl = trim((string)($_POST['tgl_transaksi'] ?? date('Y-m-d')));
            $kodes = $_POST['kode_barang'] ?? [];
            $qtys = $_POST['jumlah_beli'] ?? [];
            $items = [];
            foreach ($kodes as $i => $k) {
                $k = trim((string)$k);
                $qVal = (int)($qtys[$i] ?? 0);
                if ($k !== '' && $qVal > 0) $items[$k] = ($items[$k] ?? 0) + $qVal;
            }
            if ($idAnggota === '' || $tgl === '' || empty($items)) {
                setFlash('danger', 'Pilih anggota dan minimal satu barang dengan jumlah > 0.');
                redirectHal('pengurus_transaksi');
            }
            try {
                $pdo->beginTransaction();
                $noTrx = generateNextId($pdo, 'transaksi_sembako', 'No_Transaksi', 'T', 3);
                $pdo->prepare("INSERT INTO transaksi_sembako (No_Transaksi, Tgl_Transaksi, ID_Anggota) VALUES (:no,:tgl,:id)")->execute([':no' => $noTrx, ':tgl' => $tgl, ':id' => $idAnggota]);
                $stmtLock = $pdo->prepare("SELECT Kode_Barang, Nama_Barang, Harga_Satuan, Stok FROM barang_sembako WHERE Kode_Barang=:k FOR UPDATE");
                $stmtDet = $pdo->prepare("INSERT INTO detail_transaksi_sembako (No_Transaksi, Kode_Barang, Harga_Saat_Beli, Jumlah_Beli) VALUES (:no,:k,:h,:q)");
                $stmtStok = $pdo->prepare("UPDATE barang_sembako SET Stok=Stok-:q WHERE Kode_Barang=:k");
                foreach ($items as $k => $qVal) {
                    $stmtLock->execute([':k' => $k]);
                    $brg = $stmtLock->fetch();
                    if (!$brg) throw new RuntimeException("Barang {$k} tidak ditemukan.");
                    if ((int)$brg['Stok'] < $qVal) throw new RuntimeException("Stok {$brg['Nama_Barang']} tidak mencukupi (tersedia {$brg['Stok']}, diminta {$qVal}).");
                    $stmtDet->execute([':no' => $noTrx, ':k' => $k, ':h' => $brg['Harga_Satuan'], ':q' => $qVal]);
                    $stmtStok->execute([':q' => $qVal, ':k' => $k]);
                }
                $pdo->commit();
                setFlash('success', "Transaksi {$noTrx} berhasil disimpan.");
                redirectHal('cetak_belanja', ['no' => $noTrx]);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('danger', 'Transaksi ditolak: ' . $e->getMessage());
                redirectHal('pengurus_transaksi');
            }
        }
        if ($aksi === 'ubah') {
            $no = trim((string)($_POST['no_transaksi'] ?? ''));
            $id = trim((string)($_POST['id_anggota'] ?? ''));
            $tgl = trim((string)($_POST['tgl_transaksi'] ?? ''));
            if ($no !== '' && $id !== '' && $tgl !== '') {
                $pdo->prepare("UPDATE transaksi_sembako SET Tgl_Transaksi=:t, ID_Anggota=:id WHERE No_Transaksi=:no")->execute([':t' => $tgl, ':id' => $id, ':no' => $no]);
                setFlash('success', "Transaksi {$no} diperbarui.");
            }
            redirectHal('pengurus_transaksi');
        }
        if ($aksi === 'hapus') {
            $no = trim((string)($_POST['no_transaksi'] ?? ''));
            if ($no !== '') {
                $pdo->beginTransaction();
                $dets = $pdo->prepare("SELECT Kode_Barang, Jumlah_Beli FROM detail_transaksi_sembako WHERE No_Transaksi=:no");
                $dets->execute([':no' => $no]);
                $res = $pdo->prepare("UPDATE barang_sembako SET Stok=Stok+:q WHERE Kode_Barang=:k");
                foreach ($dets->fetchAll() as $d) $res->execute([':q' => (int)$d['Jumlah_Beli'], ':k' => $d['Kode_Barang']]);
                $pdo->prepare("DELETE FROM transaksi_sembako WHERE No_Transaksi=:no")->execute([':no' => $no]);
                $pdo->commit();
                setFlash('success', "Transaksi {$no} dihapus dan stok dikembalikan.");
            }
            redirectHal('pengurus_transaksi');
        }
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = "WHERE tsem.No_Transaksi LIKE :q1 OR a.ID_Anggota LIKE :q2 OR a.Nama_Anggota LIKE :q3";
        $like = '%' . $q . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
    }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi_sembako tsem JOIN anggota a ON tsem.ID_Anggota=a.ID_Anggota {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare("SELECT tsem.No_Transaksi, tsem.Tgl_Transaksi, tsem.ID_Anggota, a.Nama_Anggota, COALESCE(SUM(dsem.Jumlah_Beli),0) AS Total_Item, COALESCE(SUM(dsem.Harga_Saat_Beli*dsem.Jumlah_Beli),0) AS Total_Bayar FROM transaksi_sembako tsem JOIN anggota a ON tsem.ID_Anggota=a.ID_Anggota LEFT JOIN detail_transaksi_sembako dsem ON tsem.No_Transaksi=dsem.No_Transaksi {$where} GROUP BY tsem.No_Transaksi, tsem.Tgl_Transaksi, tsem.ID_Anggota, a.Nama_Anggota ORDER BY tsem.Tgl_Transaksi DESC, tsem.No_Transaksi DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderPengurusLayoutStart('Transaksi Belanja Sembako', 'pengurus_transaksi', $user);
    ?>
<div class="kopdes-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
      <input type="hidden" name="hal" value="pengurus_transaksi">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari No. Transaksi atau anggota..." style="border-radius: 8px; min-height: 40px;">
      <button type="submit" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-search"></i> Cari</button>
      <?php if ($q !== ''): ?><a href="<?= e(halUrl('pengurus_transaksi')) ?>" class="btn-kopdes btn-kopdes-secondary">Reset</a><?php endif; ?>
    </form>
    <button type="button" class="btn-kopdes btn-kopdes-primary" data-bs-toggle="modal" data-bs-target="#modalTransaksiBaru">+ Transaksi Baru</button>
  </div>
  <div class="table-responsive">
    <table class="table table-kopdes">
      <thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Anggota</th><th>Jumlah Barang</th><th>Total Belanja</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi sembako.</td></tr>
        <?php else: foreach ($rows as $row): ?>
          <tr>
            <td class="fw-bold"><?= e($row['No_Transaksi']) ?></td>
            <td><?= e(formatTanggal($row['Tgl_Transaksi'])) ?></td>
            <td><?= e($row['Nama_Anggota']) ?> <span class="text-muted small">(<?= e($row['ID_Anggota']) ?>)</span></td>
            <td><?= (int)$row['Total_Item'] ?> pcs</td>
            <td class="fw-bold text-danger"><?= e(formatRupiah($row['Total_Bayar'])) ?></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <a href="<?= e(halUrl('cetak_belanja', ['no' => $row['No_Transaksi']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary">Detail</a>
                <button type="button" class="btn-kopdes-sm btn-kopdes-secondary btn-ubah-trx" data-bs-toggle="modal" data-bs-target="#modalUbahTrx" data-item='<?= e(json_encode($row)) ?>'>Ubah</button>
                <button type="button" class="btn-kopdes-sm btn-kopdes-danger" data-confirm-action data-action-url="<?= e(halUrl('pengurus_transaksi')) ?>" data-confirm-title="Hapus Transaksi" data-confirm-message="Hapus transaksi <?= e($row['No_Transaksi']) ?>? Stok akan dikembalikan." data-confirm-btn="Ya, Hapus" data-payload='<?= e(json_encode(['aksi' => 'hapus', 'no_transaksi' => $row['No_Transaksi']])) ?>'>Hapus</button>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="small text-muted">Menampilkan <?= count($rows) ?> dari <?= $totalRows ?> transaksi</div>
    <?= renderPagination('pengurus_transaksi', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?>
  </div>
</div>

<div class="modal fade" id="modalTransaksiBaru" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_transaksi')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="tambah">
      <div class="modal-header"><h5 class="modal-title fw-bold">+ Transaksi Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div class="row g-3">
          <div class="col-md-7"><label class="form-label fw-semibold">Anggota Pembeli</label><select name="id_anggota" class="form-select" required><option value="">-- Pilih Anggota --</option><?php foreach ($anggotaList as $ang): ?><option value="<?= e($ang['ID_Anggota']) ?>"><?= e($ang['ID_Anggota']) ?> - <?= e($ang['Nama_Anggota']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-5"><label class="form-label fw-semibold">Tanggal</label><input type="date" name="tgl_transaksi" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        </div>
        <div>
          <div class="d-flex justify-content-between align-items-center mb-2"><label class="form-label fw-semibold mb-0">Daftar Barang</label><button type="button" class="btn-kopdes-sm btn-kopdes-secondary" id="btnTambahBarisBarang">+ Tambah Barang</button></div>
          <div class="table-responsive"><table class="table table-bordered align-middle mb-0"><thead class="table-light"><tr><th>Barang</th><th style="width:110px">Jumlah</th><th style="width:150px">Subtotal</th><th style="width:55px"></th></tr></thead><tbody id="keranjangBody"></tbody></table></div>
        </div>
        <div class="d-flex justify-content-between align-items-center bg-light border rounded-3 p-3"><span class="fw-bold">Total Pembayaran:</span><span class="fs-4 fw-bold text-danger" id="trxGrandTotal">Rp0</span></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Bayar</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="modalUbahTrx" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius: 12px;">
    <form method="POST" action="<?= e(halUrl('pengurus_transaksi')) ?>"><?= csrfField() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="no_transaksi" id="et_no">
      <div class="modal-header"><h5 class="modal-title fw-bold">Ubah Transaksi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">No. Transaksi</label><input type="text" id="et_nov" class="form-control bg-light" readonly></div>
        <div><label class="form-label fw-semibold">Anggota</label><select name="id_anggota" id="et_id" class="form-select" required><?php foreach ($anggotaList as $ang): ?><option value="<?= e($ang['ID_Anggota']) ?>"><?= e($ang['ID_Anggota']) ?> - <?= e($ang['Nama_Anggota']) ?></option><?php endforeach; ?></select></div>
        <div><label class="form-label fw-semibold">Tanggal</label><input type="date" name="tgl_transaksi" id="et_tgl" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Simpan</button></div>
    </form>
  </div></div>
</div>
    <?php
    $brgJson = json_encode($barangList);
    renderPengurusLayoutEnd(<<<HTML
<script>
var daftarBarang={$brgJson},kb=document.getElementById('keranjangBody'),gt=document.getElementById('trxGrandTotal');
function hitungTrx(){var t=0;kb.querySelectorAll('tr').forEach(function(tr){var s=tr.querySelector('select'),q=Number(tr.querySelector('input').value)||0,o=s.options[s.selectedIndex],h=o?(Number(o.dataset.harga)||0):0,sub=h*q;tr.querySelector('.sub-cell').textContent=formatRupiahJS(sub);t+=sub;});gt.textContent=formatRupiahJS(t);}
function tambahBaris(){var tr=document.createElement('tr'),opt='<option value="" data-harga="0">-- Pilih Barang --</option>';daftarBarang.forEach(function(b){opt+='<option value="'+b.Kode_Barang+'" data-harga="'+b.Harga_Satuan+'"'+(Number(b.Stok)<=0?' disabled':'')+'>'+b.Nama_Barang+' ('+formatRupiahJS(b.Harga_Satuan)+' | Stok: '+b.Stok+')</option>';});tr.innerHTML='<td><select name="kode_barang[]" class="form-select form-select-sm" required>'+opt+'</select></td><td><input type="number" name="jumlah_beli[]" class="form-control form-control-sm" min="1" value="1" required></td><td class="fw-semibold sub-cell">Rp0</td><td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-row"><i class="bi bi-trash"></i></button></td>';kb.appendChild(tr);tr.querySelector('select').addEventListener('change',hitungTrx);tr.querySelector('input').addEventListener('input',hitungTrx);tr.querySelector('.btn-del-row').addEventListener('click',function(){if(kb.querySelectorAll('tr').length>1){tr.remove();hitungTrx();}});hitungTrx();}
document.getElementById('btnTambahBarisBarang').addEventListener('click',tambahBaris);tambahBaris();
document.querySelectorAll('.btn-ubah-trx').forEach(function(b){b.addEventListener('click',function(){var d=JSON.parse(this.dataset.item);document.getElementById('et_no').value=d.No_Transaksi;document.getElementById('et_nov').value=d.No_Transaksi;document.getElementById('et_id').value=d.ID_Anggota;document.getElementById('et_tgl').value=d.Tgl_Transaksi;});});
</script>
HTML);
    exit;
}

// === PENGURUS: LAPORAN ===
if ($hal === 'pengurus_laporan') {
    $user = requirePengurus();
    $tglAwal = trim((string)($_GET['tgl_awal'] ?? '2026-01-01'));
    $tglAkhir = trim((string)($_GET['tgl_akhir'] ?? date('Y-m-d')));

    $s1 = $pdo->prepare("SELECT ts.No_Setoran, ts.Tgl_Setor, a.ID_Anggota, a.Nama_Anggota, SUM(dts.Jumlah_Setor) AS Total FROM transaksi_simpanan ts JOIN anggota a ON ts.ID_Anggota=a.ID_Anggota JOIN detail_transaksi_simpanan dts ON ts.No_Setoran=dts.No_Setoran WHERE ts.Tgl_Setor BETWEEN :a AND :b GROUP BY ts.No_Setoran, ts.Tgl_Setor, a.ID_Anggota, a.Nama_Anggota ORDER BY ts.Tgl_Setor ASC");
    $s1->execute([':a' => $tglAwal, ':b' => $tglAkhir]);
    $lapSimp = $s1->fetchAll();

    $s2 = $pdo->prepare("SELECT pp.No_Pinjaman, pp.Tgl_Pengajuan, a.Nama_Anggota, pp.Jumlah_Pinjaman, pp.Tenor_Bulan, pp.Status_Pinjaman FROM pengajuan_pinjaman pp JOIN anggota a ON pp.ID_Anggota=a.ID_Anggota WHERE pp.Tgl_Pengajuan BETWEEN :a AND :b ORDER BY pp.Tgl_Pengajuan ASC");
    $s2->execute([':a' => $tglAwal, ':b' => $tglAkhir]);
    $lapPinj = $s2->fetchAll();

    $s3 = $pdo->prepare("SELECT ang.No_Pinjaman, ang.Angsuran_Ke, ang.Tgl_Bayar, a.Nama_Anggota, ang.Pokok_Dibayar, ang.Bunga_Dibayar, ang.Jumlah_Bayar FROM angsuran ang JOIN pengajuan_pinjaman pp ON ang.No_Pinjaman=pp.No_Pinjaman JOIN anggota a ON pp.ID_Anggota=a.ID_Anggota WHERE ang.Tgl_Bayar BETWEEN :a AND :b ORDER BY ang.Tgl_Bayar ASC");
    $s3->execute([':a' => $tglAwal, ':b' => $tglAkhir]);
    $lapAng = $s3->fetchAll();

    $s4 = $pdo->prepare("SELECT No_Transaksi, Tgl_Transaksi, ID_Anggota, Nama_Anggota, SUM(Jumlah_Beli) AS Total_Item, SUM(Subtotal) AS Total_Bayar FROM v_struk_belanja WHERE Tgl_Transaksi BETWEEN :a AND :b GROUP BY No_Transaksi, Tgl_Transaksi, ID_Anggota, Nama_Anggota ORDER BY Tgl_Transaksi ASC");
    $s4->execute([':a' => $tglAwal, ':b' => $tglAkhir]);
    $lapSemb = $s4->fetchAll();

    $totSimp = array_sum(array_column($lapSimp, 'Total'));
    $totPinj = array_sum(array_map(fn($r) => in_array($r['Status_Pinjaman'], ['Aktif', 'Lunas'], true) ? (float)$r['Jumlah_Pinjaman'] : 0.0, $lapPinj));
    $totAng = array_sum(array_column($lapAng, 'Jumlah_Bayar'));
    $totSemb = array_sum(array_column($lapSemb, 'Total_Bayar'));

    renderPengurusLayoutStart('Laporan Koperasi', 'pengurus_laporan', $user);
    ?>
<div class="kopdes-card mb-4 no-print">
  <form method="GET" action="<?= e(selfUrl()) ?>" class="row g-3 align-items-end">
    <input type="hidden" name="hal" value="pengurus_laporan">
    <div class="col-md-4"><label class="form-label fw-semibold">Tanggal Awal</label><input type="date" name="tgl_awal" value="<?= e($tglAwal) ?>" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label fw-semibold">Tanggal Akhir</label><input type="date" name="tgl_akhir" value="<?= e($tglAkhir) ?>" class="form-control" required></div>
    <div class="col-md-4 d-flex gap-2"><button type="submit" class="btn-kopdes btn-kopdes-primary">Tampilkan</button><button type="button" onclick="window.print()" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-printer"></i> Cetak</button></div>
  </form>
</div>
<div class="kopdes-card print-sheet">
  <div class="border-bottom pb-3 mb-4"><h2 class="section-title mb-1">Laporan Rekapitulasi <?= e(APP_NAME) ?></h2><div class="text-muted small">Periode: <?= e(formatTanggal($tglAwal)) ?> s.d. <?= e(formatTanggal($tglAkhir)) ?></div></div>
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="p-3 bg-light rounded-3 border"><div class="small text-muted">Total Simpanan</div><div class="fw-bold fs-5 text-success"><?= e(formatRupiah($totSimp)) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="p-3 bg-light rounded-3 border"><div class="small text-muted">Pinjaman Disalurkan</div><div class="fw-bold fs-5"><?= e(formatRupiah($totPinj)) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="p-3 bg-light rounded-3 border"><div class="small text-muted">Angsuran Masuk</div><div class="fw-bold fs-5 text-success"><?= e(formatRupiah($totAng)) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="p-3 bg-light rounded-3 border"><div class="small text-muted">Penjualan Sembako</div><div class="fw-bold fs-5 text-danger"><?= e(formatRupiah($totSemb)) ?></div></div></div>
  </div>
  <h3 class="section-title mb-2" style="font-size:17px">1. Simpanan</h3>
  <div class="table-responsive mb-4"><table class="table table-kopdes table-bordered"><thead><tr><th>No. Setoran</th><th>Tanggal</th><th>Anggota</th><th class="text-end">Total</th></tr></thead><tbody><?php foreach ($lapSimp as $r): ?><tr><td><?= e($r['No_Setoran']) ?></td><td><?= e(formatTanggal($r['Tgl_Setor'])) ?></td><td><?= e($r['Nama_Anggota']) ?></td><td class="text-end"><?= e(formatRupiah($r['Total'])) ?></td></tr><?php endforeach; if (!$lapSimp): ?><tr><td colspan="4" class="text-center text-muted">Kosong</td></tr><?php endif; ?></tbody></table></div>
  <h3 class="section-title mb-2" style="font-size:17px">2. Pinjaman</h3>
  <div class="table-responsive mb-4"><table class="table table-kopdes table-bordered"><thead><tr><th>No. Pinjaman</th><th>Tanggal</th><th>Anggota</th><th>Tenor</th><th>Status</th><th class="text-end">Jumlah</th></tr></thead><tbody><?php foreach ($lapPinj as $r): ?><tr><td><?= e($r['No_Pinjaman']) ?></td><td><?= e(formatTanggal($r['Tgl_Pengajuan'])) ?></td><td><?= e($r['Nama_Anggota']) ?></td><td><?= (int)$r['Tenor_Bulan'] ?> bln</td><td><?= e($r['Status_Pinjaman']) ?></td><td class="text-end"><?= e(formatRupiah($r['Jumlah_Pinjaman'])) ?></td></tr><?php endforeach; if (!$lapPinj): ?><tr><td colspan="6" class="text-center text-muted">Kosong</td></tr><?php endif; ?></tbody></table></div>
  <h3 class="section-title mb-2" style="font-size:17px">3. Penjualan Sembako</h3>
  <div class="table-responsive"><table class="table table-kopdes table-bordered"><thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Anggota</th><th>Item</th><th class="text-end">Total</th></tr></thead><tbody><?php foreach ($lapSemb as $r): ?><tr><td><?= e($r['No_Transaksi']) ?></td><td><?= e(formatTanggal($r['Tgl_Transaksi'])) ?></td><td><?= e($r['Nama_Anggota']) ?></td><td><?= (int)$r['Total_Item'] ?> pcs</td><td class="text-end"><?= e(formatRupiah($r['Total_Bayar'])) ?></td></tr><?php endforeach; if (!$lapSemb): ?><tr><td colspan="5" class="text-center text-muted">Kosong</td></tr><?php endif; ?></tbody></table></div>
</div>
    <?php
    renderPengurusLayoutEnd();
    exit;
}

// === ANGGOTA: DASHBOARD ===
if ($hal === 'anggota_dashboard') {
    $user = requireAnggota();
    $idAnggota = (string)$user['id_anggota'];
    $stmtProf = $pdo->prepare("SELECT * FROM anggota WHERE ID_Anggota=:id");
    $stmtProf->execute([':id' => $idAnggota]);
    $profil = $stmtProf->fetch();

    $stmtSimp = $pdo->prepare("SELECT js.Nama_Jenis, COALESCE(SUM(v.Jumlah_Setor),0) AS Total FROM jenis_simpanan js LEFT JOIN v_bukti_setoran v ON js.Kode_Jenis=v.Kode_Jenis AND v.ID_Anggota=:id GROUP BY js.Kode_Jenis, js.Nama_Jenis ORDER BY js.Kode_Jenis ASC");
    $stmtSimp->execute([':id' => $idAnggota]);
    $simpJenis = $stmtSimp->fetchAll();
    $totSimp = array_sum(array_column($simpJenis, 'Total'));

    $stmtPinj = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN Status_Pinjaman IN ('Aktif','Lunas') THEN Jumlah_Pinjaman ELSE 0 END),0) AS tot, COALESCE(SUM(CASE WHEN Status_Pinjaman='Aktif' THEN 1 ELSE 0 END),0) AS aktif, COALESCE(SUM(CASE WHEN Status_Pinjaman='Pending' THEN 1 ELSE 0 END),0) AS pend FROM pengajuan_pinjaman WHERE ID_Anggota=:id");
    $stmtPinj->execute([':id' => $idAnggota]);
    $pStat = $stmtPinj->fetch();

    $stmtBay = $pdo->prepare("SELECT COALESCE(SUM(a.Pokok_Dibayar),0) FROM angsuran a JOIN pengajuan_pinjaman pp ON a.No_Pinjaman=pp.No_Pinjaman WHERE pp.ID_Anggota=:id AND pp.Status_Pinjaman IN ('Aktif','Lunas')");
    $stmtBay->execute([':id' => $idAnggota]);
    $sisaPokok = max(0.0, (float)$pStat['tot'] - (float)$stmtBay->fetchColumn());

    $stmtBel = $pdo->prepare("SELECT COALESCE(SUM(Subtotal),0) FROM v_struk_belanja WHERE ID_Anggota=:id");
    $stmtBel->execute([':id' => $idAnggota]);
    $totBel = (float)$stmtBel->fetchColumn();

    $stmtRec = $pdo->prepare("SELECT No_Pinjaman, Tgl_Pengajuan, Jumlah_Pinjaman, Status_Pinjaman FROM pengajuan_pinjaman WHERE ID_Anggota=:id ORDER BY Tgl_Pengajuan DESC LIMIT 5");
    $stmtRec->execute([':id' => $idAnggota]);
    $recLoans = $stmtRec->fetchAll();

    renderAnggotaLayoutStart('Ringkasan', 'anggota_dashboard', $user);
    ?>
<div class="row g-3 mb-4">
  <div class="col-12 col-md-4"><div class="kopdes-card h-100"><div class="d-flex justify-content-between align-items-start"><div><div class="kpi-label">Simpanan Saya</div><div class="kpi-value text-success"><?= e(formatRupiah($totSimp)) ?></div></div><div class="icon-box-gold"><i class="bi bi-piggy-bank"></i></div></div><div class="mt-3 pt-2 border-top small text-muted d-grid gap-1"><?php foreach ($simpJenis as $sj): ?><div class="d-flex justify-content-between"><span><?= e($sj['Nama_Jenis']) ?></span><span class="fw-semibold text-dark"><?= e(formatRupiah($sj['Total'])) ?></span></div><?php endforeach; ?></div></div></div>
  <div class="col-12 col-md-4"><div class="kopdes-card h-100 d-flex flex-column justify-content-between"><div><div class="d-flex justify-content-between align-items-start"><div><div class="kpi-label">Sisa Pokok Pinjaman</div><div class="kpi-value"><?= e(formatRupiah($sisaPokok)) ?></div></div><div class="icon-box-red"><i class="bi bi-cash-stack"></i></div></div><div class="small text-muted mt-2">Aktif: <strong><?= (int)$pStat['aktif'] ?></strong> &middot; Pending: <strong><?= (int)$pStat['pend'] ?></strong></div></div><div class="mt-3"><a href="<?= e(halUrl('anggota_pinjaman', ['ajukan' => 1])) ?>" class="btn-kopdes btn-kopdes-primary w-100">+ Ajukan Pinjaman</a></div></div></div>
  <div class="col-12 col-md-4"><div class="kopdes-card h-100 d-flex flex-column justify-content-between"><div><div class="d-flex justify-content-between align-items-start"><div><div class="kpi-label">Total Belanja Sembako</div><div class="kpi-value" style="color:var(--kopdes-red)"><?= e(formatRupiah($totBel)) ?></div></div><div class="icon-box-gold"><i class="bi bi-basket"></i></div></div><div class="small text-muted mt-2">Akumulasi belanja sembako Anda.</div></div><div class="mt-3"><a href="<?= e(halUrl('anggota_belanja')) ?>" class="btn-kopdes btn-kopdes-secondary w-100">Lihat Belanja Saya</a></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-5"><div class="kopdes-card h-100"><h2 class="section-title mb-3">Profil Anggota</h2><?php if ($profil): ?><dl class="row mb-0 small"><dt class="col-4 text-muted">ID</dt><dd class="col-8 fw-bold"><?= e($profil['ID_Anggota']) ?></dd><dt class="col-4 text-muted">Nama</dt><dd class="col-8"><?= e($profil['Nama_Anggota']) ?></dd><dt class="col-4 text-muted">Alamat</dt><dd class="col-8"><?= e($profil['Alamat']) ?></dd><dt class="col-4 text-muted">Dusun / RW</dt><dd class="col-8"><?= e($profil['Dusun']) ?> (RW <?= e($profil['RW']) ?>)</dd><dt class="col-4 text-muted">No. HP</dt><dd class="col-8 mb-0"><?= e($profil['No_HP']) ?></dd></dl><?php endif; ?></div></div>
  <div class="col-lg-7"><div class="kopdes-card h-100"><h2 class="section-title mb-3">Pinjaman Terbaru</h2><div class="table-responsive"><table class="table table-kopdes"><thead><tr><th>No.</th><th>Tanggal</th><th>Jumlah</th><th>Status</th><th>Kartu</th></tr></thead><tbody><?php foreach ($recLoans as $l): ?><tr><td class="fw-bold"><?= e($l['No_Pinjaman']) ?></td><td><?= e(formatTanggal($l['Tgl_Pengajuan'])) ?></td><td><?= e(formatRupiah($l['Jumlah_Pinjaman'])) ?></td><td><?= statusBadge($l['Status_Pinjaman']) ?></td><td><a href="<?= e(halUrl('cetak_pinjaman', ['no' => $l['No_Pinjaman']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary">Kartu</a></td></tr><?php endforeach; if (!$recLoans): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada pinjaman.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
    <?php
    renderAnggotaLayoutEnd();
    exit;
}

// === ANGGOTA: SIMPANAN SAYA ===
if ($hal === 'anggota_simpanan') {
    $user = requireAnggota();
    $idAnggota = (string)$user['id_anggota'];
    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = "WHERE ts.ID_Anggota=:id";
    $params = [':id' => $idAnggota];
    if ($q !== '') { $where .= " AND ts.No_Setoran LIKE :q"; $params[':q'] = '%' . $q . '%'; }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi_simpanan ts {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare("SELECT ts.No_Setoran, ts.Tgl_Setor, COALESCE(SUM(CASE WHEN dts.Kode_Jenis='JS01' THEN dts.Jumlah_Setor ELSE 0 END),0) AS Pokok, COALESCE(SUM(CASE WHEN dts.Kode_Jenis='JS02' THEN dts.Jumlah_Setor ELSE 0 END),0) AS Wajib, COALESCE(SUM(CASE WHEN dts.Kode_Jenis='JS03' THEN dts.Jumlah_Setor ELSE 0 END),0) AS Sukarela, COALESCE(SUM(dts.Jumlah_Setor),0) AS Total_Setor FROM transaksi_simpanan ts LEFT JOIN detail_transaksi_simpanan dts ON ts.No_Setoran=dts.No_Setoran {$where} GROUP BY ts.No_Setoran, ts.Tgl_Setor ORDER BY ts.Tgl_Setor DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderAnggotaLayoutStart('Simpanan Saya', 'anggota_simpanan', $user);
    ?>
<div class="kopdes-card">
  <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 mb-4" style="max-width:380px"><input type="hidden" name="hal" value="anggota_simpanan"><input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari No. Setoran..."><button class="btn-kopdes btn-kopdes-secondary">Cari</button></form>
  <div class="table-responsive"><table class="table table-kopdes"><thead><tr><th>No. Setoran</th><th>Tanggal</th><th>Pokok</th><th>Wajib</th><th>Sukarela</th><th>Total</th><th>Bukti</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td class="fw-bold"><?= e($r['No_Setoran']) ?></td><td><?= e(formatTanggal($r['Tgl_Setor'])) ?></td><td><?= e(formatRupiah($r['Pokok'])) ?></td><td><?= e(formatRupiah($r['Wajib'])) ?></td><td><?= e(formatRupiah($r['Sukarela'])) ?></td><td class="fw-bold text-success"><?= e(formatRupiah($r['Total_Setor'])) ?></td><td><a href="<?= e(halUrl('cetak_setoran', ['no' => $r['No_Setoran']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary"><i class="bi bi-printer"></i> Bukti</a></td></tr><?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada simpanan.</td></tr><?php endif; ?></tbody></table></div>
  <div class="mt-3"><?= renderPagination('anggota_simpanan', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?></div>
</div>
    <?php
    renderAnggotaLayoutEnd();
    exit;
}

// === ANGGOTA: PINJAMAN SAYA ===
if ($hal === 'anggota_pinjaman') {
    $user = requireAnggota();
    $idAnggota = (string)$user['id_anggota'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf('anggota_pinjaman');
        $jumlah = (float)($_POST['jumlah_pinjaman'] ?? 0);
        $tenor = (int)($_POST['tenor_bulan'] ?? 0);
        if ($jumlah >= 100000 && $tenor >= 1 && $tenor <= 60) {
            $no = generateNextId($pdo, 'pengajuan_pinjaman', 'No_Pinjaman', 'P', 3);
            $pdo->prepare("INSERT INTO pengajuan_pinjaman (No_Pinjaman, Tgl_Pengajuan, ID_Anggota, ID_Pengurus, Jumlah_Pinjaman, Tenor_Bulan, Bunga_Persen, Status_Pinjaman, Tgl_Keputusan) VALUES (:no,:tgl,:id,NULL,:jml,:ten,:b,'Pending',NULL)")
                ->execute([':no' => $no, ':tgl' => date('Y-m-d'), ':id' => $idAnggota, ':jml' => $jumlah, ':ten' => $tenor, ':b' => BUNGA_PINJAMAN_DEFAULT]);
            setFlash('success', "Pengajuan pinjaman {$no} telah dikirim dengan status Pending.");
        } else {
            setFlash('danger', 'Minimal pinjaman Rp100.000 dan tenor 1-60 bulan.');
        }
        redirectHal('anggota_pinjaman');
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = "WHERE pp.ID_Anggota=:id";
    $params = [':id' => $idAnggota];
    if ($q !== '') { $where .= " AND (pp.No_Pinjaman LIKE :q1 OR pp.Status_Pinjaman LIKE :q2)"; $params[':q1'] = '%' . $q . '%'; $params[':q2'] = '%' . $q . '%'; }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_pinjaman pp {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare("SELECT pp.*, COALESCE((SELECT SUM(ang.Pokok_Dibayar) FROM angsuran ang WHERE ang.No_Pinjaman=pp.No_Pinjaman),0) AS Pokok_Terbayar FROM pengajuan_pinjaman pp {$where} ORDER BY FIELD(pp.Status_Pinjaman,'Pending','Aktif','Lunas','Ditolak'), pp.Tgl_Pengajuan DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderAnggotaLayoutStart('Pinjaman Saya', 'anggota_pinjaman', $user);
    ?>
<div class="kopdes-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2" style="max-width:380px"><input type="hidden" name="hal" value="anggota_pinjaman"><input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari No. Pinjaman / status..."><button class="btn-kopdes btn-kopdes-secondary">Cari</button></form>
    <button type="button" class="btn-kopdes btn-kopdes-primary" data-bs-toggle="modal" data-bs-target="#modalAjukanPinjAnggota">+ Ajukan Pinjaman</button>
  </div>
  <div class="table-responsive"><table class="table table-kopdes"><thead><tr><th>No. Pinjaman</th><th>Tanggal</th><th>Jumlah</th><th>Tenor</th><th>Sisa Pokok</th><th>Status</th><th>Kartu</th></tr></thead><tbody><?php foreach ($rows as $r): $s = $r['Status_Pinjaman'] === 'Ditolak' ? 0.0 : max(0.0, (float)$r['Jumlah_Pinjaman'] - (float)$r['Pokok_Terbayar']); ?><tr><td class="fw-bold"><?= e($r['No_Pinjaman']) ?></td><td><?= e(formatTanggal($r['Tgl_Pengajuan'])) ?></td><td class="fw-semibold"><?= e(formatRupiah($r['Jumlah_Pinjaman'])) ?></td><td><?= (int)$r['Tenor_Bulan'] ?> bln</td><td><?= e(formatRupiah($s)) ?></td><td><?= statusBadge($r['Status_Pinjaman']) ?></td><td><a href="<?= e(halUrl('cetak_pinjaman', ['no' => $r['No_Pinjaman']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary"><i class="bi bi-printer"></i> Kartu</a></td></tr><?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada pinjaman.</td></tr><?php endif; ?></tbody></table></div>
  <div class="mt-3"><?= renderPagination('anggota_pinjaman', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?></div>
</div>

<div class="modal fade" id="modalAjukanPinjAnggota" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius:12px">
    <form method="POST" action="<?= e(halUrl('anggota_pinjaman')) ?>"><?= csrfField() ?>
      <div class="modal-header"><h5 class="modal-title fw-bold">Ajukan Pinjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body d-grid gap-3">
        <div><label class="form-label fw-semibold">Jumlah Pinjaman (Rp)</label><input type="number" name="jumlah_pinjaman" id="ap_j" class="form-control" min="100000" step="50000" value="2000000" required></div>
        <div><label class="form-label fw-semibold">Tenor (Bulan)</label><input type="number" name="tenor_bulan" id="ap_t" class="form-control" min="1" max="60" value="4" required></div>
        <div class="bg-light border rounded-3 p-3 small"><div class="fw-bold mb-2">Simulasi Cicilan (1,5% flat/bln)</div><div class="d-flex justify-content-between"><span>Pokok / bln:</span><strong id="ap_p">-</strong></div><div class="d-flex justify-content-between"><span>Bunga / bln:</span><strong id="ap_b">-</strong></div><hr class="my-2"><div class="d-flex justify-content-between fs-6"><span class="fw-bold">Cicilan / bln:</span><strong class="text-danger" id="ap_c">-</strong></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn-kopdes btn-kopdes-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-kopdes btn-kopdes-primary">Kirim</button></div>
    </form>
  </div></div>
</div>
    <?php
    $autoOpen = !empty($_GET['ajukan']) ? 'true' : 'false';
    renderAnggotaLayoutEnd(<<<HTML
<script>
function simA(){var p=Number(document.getElementById('ap_j').value)||0,t=Number(document.getElementById('ap_t').value)||0;if(p>0&&t>0){var pb=p/t,bb=p*0.015;document.getElementById('ap_p').textContent=formatRupiahJS(pb);document.getElementById('ap_b').textContent=formatRupiahJS(bb);document.getElementById('ap_c').textContent=formatRupiahJS(pb+bb);}}
document.getElementById('ap_j').addEventListener('input',simA);document.getElementById('ap_t').addEventListener('input',simA);simA();
if({$autoOpen}) new bootstrap.Modal(document.getElementById('modalAjukanPinjAnggota')).show();
</script>
HTML);
    exit;
}

// === ANGGOTA: BELANJA SAYA ===
if ($hal === 'anggota_belanja') {
    $user = requireAnggota();
    $idAnggota = (string)$user['id_anggota'];
    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $where = "WHERE tsem.ID_Anggota=:id";
    $params = [':id' => $idAnggota];
    if ($q !== '') { $where .= " AND tsem.No_Transaksi LIKE :q"; $params[':q'] = '%' . $q . '%'; }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi_sembako tsem {$where}");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $pdo->prepare("SELECT tsem.No_Transaksi, tsem.Tgl_Transaksi, COALESCE(SUM(dsem.Jumlah_Beli),0) AS Total_Item, COALESCE(SUM(dsem.Harga_Saat_Beli*dsem.Jumlah_Beli),0) AS Total_Bayar FROM transaksi_sembako tsem LEFT JOIN detail_transaksi_sembako dsem ON tsem.No_Transaksi=dsem.No_Transaksi {$where} GROUP BY tsem.No_Transaksi, tsem.Tgl_Transaksi ORDER BY tsem.Tgl_Transaksi DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    renderAnggotaLayoutStart('Belanja Saya', 'anggota_belanja', $user);
    ?>
<div class="kopdes-card">
  <form method="GET" action="<?= e(selfUrl()) ?>" class="d-flex gap-2 mb-4" style="max-width:380px"><input type="hidden" name="hal" value="anggota_belanja"><input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari No. Transaksi..."><button class="btn-kopdes btn-kopdes-secondary">Cari</button></form>
  <div class="table-responsive"><table class="table table-kopdes"><thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Jumlah Item</th><th>Total Belanja</th><th>Struk</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td class="fw-bold"><?= e($r['No_Transaksi']) ?></td><td><?= e(formatTanggal($r['Tgl_Transaksi'])) ?></td><td><?= (int)$r['Total_Item'] ?> pcs</td><td class="fw-bold text-danger"><?= e(formatRupiah($r['Total_Bayar'])) ?></td><td><a href="<?= e(halUrl('cetak_belanja', ['no' => $r['No_Transaksi']])) ?>" class="btn-kopdes-sm btn-kopdes-secondary"><i class="bi bi-printer"></i> Struk</a></td></tr><?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada transaksi belanja.</td></tr><?php endif; ?></tbody></table></div>
  <div class="mt-3"><?= renderPagination('anggota_belanja', $page, $totalPages, $q !== '' ? ['q' => $q] : []) ?></div>
</div>
    <?php
    renderAnggotaLayoutEnd();
    exit;
}

// === CETAK: BUKTI SETORAN (v_bukti_setoran) ===
if ($hal === 'cetak_setoran') {
    $user = requireLogin();
    $no = trim((string)($_GET['no'] ?? ''));
    $backHal = $user['role'] === 'pengurus' ? 'pengurus_simpanan' : 'anggota_simpanan';
    $stmt = $pdo->prepare("SELECT * FROM v_bukti_setoran WHERE No_Setoran=:no ORDER BY Kode_Jenis ASC");
    $stmt->execute([':no' => $no]);
    $rows = $stmt->fetchAll();
    if (empty($rows)) { setFlash('danger', 'Bukti setoran tidak ditemukan.'); redirectHal($backHal); }
    $header = $rows[0];
    if ($user['role'] === 'anggota' && $header['ID_Anggota'] !== $user['id_anggota']) {
        setFlash('danger', 'Anda tidak memiliki akses ke bukti setoran anggota lain.');
        redirectHal('anggota_simpanan');
    }
    $total = array_sum(array_column($rows, 'Jumlah_Setor'));
    renderHtmlHead("Bukti Setoran {$no}");
    ?>
<div class="container py-4" style="max-width:720px">
  <div class="d-flex justify-content-between mb-3 no-print"><a href="<?= e(halUrl($backHal)) ?>" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-arrow-left"></i> Kembali</a><button onclick="window.print()" class="btn-kopdes btn-kopdes-primary"><i class="bi bi-printer"></i> Cetak</button></div>
  <div class="no-print"><?= renderFlash() ?></div>
  <div class="kopdes-card print-sheet">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-4"><div class="d-flex align-items-center gap-3"><?= renderBrandSvg(40) ?><div><div class="fw-bold fs-5" style="color:var(--kopdes-red)"><?= e(APP_NAME) ?></div><div class="small text-muted">Bukti Setoran Simpanan Anggota</div></div></div><div class="text-end"><div class="small text-muted">No. Setoran</div><div class="fw-bold fs-5"><?= e($header['No_Setoran']) ?></div></div></div>
    <div class="row mb-4 small"><div class="col-6"><div class="text-muted">Anggota</div><div class="fw-bold fs-6"><?= e($header['Nama_Anggota']) ?> (<?= e($header['ID_Anggota']) ?>)</div><div class="text-muted"><?= e($header['Dusun']) ?>, RW <?= e($header['RW']) ?></div></div><div class="col-6 text-end"><div class="text-muted">Tanggal Setor</div><div class="fw-bold"><?= e(formatTanggal($header['Tgl_Setor'])) ?></div></div></div>
    <table class="table table-bordered mb-0"><thead class="table-light"><tr><th>Kode</th><th>Jenis Simpanan</th><th class="text-end">Jumlah</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['Kode_Jenis']) ?></td><td><?= e($r['Nama_Jenis']) ?></td><td class="text-end"><?= e(formatRupiah($r['Jumlah_Setor'])) ?></td></tr><?php endforeach; ?></tbody><tfoot><tr class="table-light"><th colspan="2" class="text-end">Total Setoran</th><th class="text-end fs-5" style="color:var(--kopdes-red)"><?= e(formatRupiah($total)) ?></th></tr></tfoot></table>
  </div>
</div>
    <?php
    renderHtmlFoot();
    exit;
}

// === CETAK: KARTU PINJAMAN (v_kartu_pinjaman) ===
if ($hal === 'cetak_pinjaman') {
    $user = requireLogin();
    $no = trim((string)($_GET['no'] ?? ''));
    $backHal = $user['role'] === 'pengurus' ? 'pengurus_pinjaman' : 'anggota_pinjaman';
    $stmt = $pdo->prepare("SELECT * FROM v_kartu_pinjaman WHERE No_Pinjaman=:no ORDER BY Angsuran_Ke ASC");
    $stmt->execute([':no' => $no]);
    $rows = $stmt->fetchAll();
    if (empty($rows)) { setFlash('danger', 'Kartu pinjaman tidak ditemukan.'); redirectHal($backHal); }
    $header = $rows[0];
    if ($user['role'] === 'anggota' && $header['ID_Anggota'] !== $user['id_anggota']) {
        setFlash('danger', 'Anda tidak memiliki akses ke kartu pinjaman anggota lain.');
        redirectHal('anggota_pinjaman');
    }
    $angList = array_values(array_filter($rows, fn($r) => $r['Angsuran_Ke'] !== null));
    $totPokok = array_sum(array_map(fn($r) => (float)$r['Pokok_Dibayar'], $angList));
    $totBunga = array_sum(array_map(fn($r) => (float)$r['Bunga_Dibayar'], $angList));
    $totBayar = array_sum(array_map(fn($r) => (float)$r['Jumlah_Bayar'], $angList));
    $sisa = $header['Status_Pinjaman'] === 'Ditolak' ? 0.0 : max(0.0, (float)$header['Jumlah_Pinjaman'] - $totPokok);
    $sim = hitungCicilan((float)$header['Jumlah_Pinjaman'], (int)$header['Tenor_Bulan'], (float)$header['Bunga_Persen']);
    renderHtmlHead("Kartu Pinjaman {$no}");
    ?>
<div class="container py-4" style="max-width:860px">
  <div class="d-flex justify-content-between mb-3 no-print"><a href="<?= e(halUrl($backHal)) ?>" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-arrow-left"></i> Kembali</a><button onclick="window.print()" class="btn-kopdes btn-kopdes-primary"><i class="bi bi-printer"></i> Cetak</button></div>
  <div class="kopdes-card print-sheet">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-4"><div class="d-flex align-items-center gap-3"><?= renderBrandSvg(40) ?><div><div class="fw-bold fs-5" style="color:var(--kopdes-red)"><?= e(APP_NAME) ?></div><div class="small text-muted">Kartu Pinjaman &amp; Riwayat Angsuran</div></div></div><div class="text-end"><div class="small text-muted">No. Pinjaman</div><div class="fw-bold fs-5"><?= e($header['No_Pinjaman']) ?></div><div><?= statusBadge($header['Status_Pinjaman']) ?></div></div></div>
    <div class="row g-3 mb-4 small"><div class="col-md-6"><div><strong>Anggota:</strong> <?= e($header['ID_Anggota']) ?> - <?= e($header['Nama_Anggota']) ?></div><div><strong>Alamat:</strong> <?= e($header['Alamat']) ?>, <?= e($header['Dusun']) ?> RW <?= e($header['RW']) ?></div><div><strong>Tgl Pengajuan:</strong> <?= e(formatTanggal($header['Tgl_Pengajuan'])) ?></div></div><div class="col-md-6"><div><strong>Pinjaman:</strong> <?= e(formatRupiah($header['Jumlah_Pinjaman'])) ?> (<?= (int)$header['Tenor_Bulan'] ?> bln &middot; <?= number_format((float)$header['Bunga_Persen'], 1, ',', '.') ?>%)</div><div><strong>Cicilan/bln:</strong> <?= e(formatRupiah($sim['cicilan_bulanan'])) ?></div><div><strong>Sisa Pokok:</strong> <span class="text-danger fw-bold"><?= e(formatRupiah($sisa)) ?></span></div></div></div>
    <table class="table table-bordered mb-0"><thead class="table-light"><tr><th>Ke-</th><th>Tanggal Bayar</th><th class="text-end">Pokok</th><th class="text-end">Bunga</th><th class="text-end">Total</th></tr></thead><tbody><?php foreach ($angList as $a): ?><tr><td>Ke-<?= (int)$a['Angsuran_Ke'] ?></td><td><?= e(formatTanggal($a['Tgl_Bayar'])) ?></td><td class="text-end"><?= e(formatRupiah($a['Pokok_Dibayar'])) ?></td><td class="text-end"><?= e(formatRupiah($a['Bunga_Dibayar'])) ?></td><td class="text-end fw-semibold"><?= e(formatRupiah($a['Jumlah_Bayar'])) ?></td></tr><?php endforeach; if (!$angList): ?><tr><td colspan="5" class="text-center text-muted">Belum ada angsuran.</td></tr><?php endif; ?></tbody><?php if ($angList): ?><tfoot><tr class="table-light"><th colspan="2" class="text-end">Total</th><th class="text-end"><?= e(formatRupiah($totPokok)) ?></th><th class="text-end"><?= e(formatRupiah($totBunga)) ?></th><th class="text-end text-success"><?= e(formatRupiah($totBayar)) ?></th></tr></tfoot><?php endif; ?></table>
  </div>
</div>
    <?php
    renderHtmlFoot();
    exit;
}

// === CETAK: STRUK BELANJA (v_struk_belanja) ===
if ($hal === 'cetak_belanja') {
    $user = requireLogin();
    $no = trim((string)($_GET['no'] ?? ''));
    $backHal = $user['role'] === 'pengurus' ? 'pengurus_transaksi' : 'anggota_belanja';
    $stmt = $pdo->prepare("SELECT * FROM v_struk_belanja WHERE No_Transaksi=:no ORDER BY Kode_Barang ASC");
    $stmt->execute([':no' => $no]);
    $rows = $stmt->fetchAll();
    if (empty($rows)) { setFlash('danger', 'Struk belanja tidak ditemukan.'); redirectHal($backHal); }
    $header = $rows[0];
    if ($user['role'] === 'anggota' && $header['ID_Anggota'] !== $user['id_anggota']) {
        setFlash('danger', 'Anda tidak memiliki akses ke struk belanja anggota lain.');
        redirectHal('anggota_belanja');
    }
    $grand = array_sum(array_column($rows, 'Subtotal'));
    renderHtmlHead("Struk Belanja {$no}");
    ?>
<div class="container py-4" style="max-width:720px">
  <div class="d-flex justify-content-between mb-3 no-print"><a href="<?= e(halUrl($backHal)) ?>" class="btn-kopdes btn-kopdes-secondary"><i class="bi bi-arrow-left"></i> Kembali</a><button onclick="window.print()" class="btn-kopdes btn-kopdes-primary"><i class="bi bi-printer"></i> Cetak</button></div>
  <div class="no-print"><?= renderFlash() ?></div>
  <div class="kopdes-card print-sheet">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-4"><div class="d-flex align-items-center gap-3"><?= renderBrandSvg(40) ?><div><div class="fw-bold fs-5" style="color:var(--kopdes-red)"><?= e(APP_NAME) ?></div><div class="small text-muted">Struk Belanja Unit Sembako</div></div></div><div class="text-end"><div class="small text-muted">No. Transaksi</div><div class="fw-bold fs-5"><?= e($header['No_Transaksi']) ?></div></div></div>
    <div class="row mb-4 small"><div class="col-6"><div class="text-muted">Pembeli</div><div class="fw-bold fs-6"><?= e($header['Nama_Anggota']) ?> (<?= e($header['ID_Anggota']) ?>)</div><div class="text-muted"><?= e($header['Dusun']) ?>, RW <?= e($header['RW']) ?></div></div><div class="col-6 text-end"><div class="text-muted">Tanggal</div><div class="fw-bold"><?= e(formatTanggal($header['Tgl_Transaksi'])) ?></div></div></div>
    <table class="table table-bordered mb-0"><thead class="table-light"><tr><th>Kode</th><th>Barang</th><th>Satuan</th><th class="text-end">Harga Saat Beli</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['Kode_Barang']) ?></td><td><?= e($r['Nama_Barang']) ?></td><td><?= e($r['Satuan']) ?></td><td class="text-end"><?= e(formatRupiah($r['Harga_Satuan'])) ?></td><td class="text-center"><?= (int)$r['Jumlah_Beli'] ?></td><td class="text-end fw-semibold"><?= e(formatRupiah($r['Subtotal'])) ?></td></tr><?php endforeach; ?></tbody><tfoot><tr class="table-light"><th colspan="5" class="text-end">Total Belanja</th><th class="text-end fs-5" style="color:var(--kopdes-red)"><?= e(formatRupiah($grand)) ?></th></tr></tfoot></table>
  </div>
</div>
    <?php
    renderHtmlFoot();
    exit;
}

redirectHal('beranda');
