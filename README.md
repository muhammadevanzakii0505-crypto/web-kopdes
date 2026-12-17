# Sistem Informasi Koperasi Desa Merah Putih

Aplikasi web untuk mengelola anggota, simpanan, pinjaman, angsuran, dan penjualan sembako koperasi desa. Seluruh aplikasi (tampilan, logika, dan skema database) ada dalam satu file PHP.

> Proyek ini bukan situs resmi instansi pemerintah dan tidak berafiliasi dengan SIMKOPDES.

## Fitur

**Halaman publik**
- Beranda, informasi layanan, katalog sembako beserta stok, dan kontak.

**Pengurus**
- Dashboard ringkasan dan grafik.
- Kelola anggota, simpanan, pinjaman, angsuran, barang sembako, dan transaksi.
- Menyetujui atau menolak pengajuan pinjaman.
- Laporan.

**Anggota**
- Ringkasan akun, riwayat simpanan dan belanja.
- Pengajuan pinjaman dengan simulasi cicilan.

**Cetak**
- Bukti setoran, kartu pinjaman, dan struk belanja.

## Teknologi
- PHP 8.2 (PDO)
- MariaDB 10.4
- Bootstrap 5.3, Bootstrap Icons, Chart.js 4 (lewat CDN, perlu internet)

## Cara Menjalankan (XAMPP)

1. Pasang [XAMPP](https://www.apachefriends.org/) dengan PHP 8.2.
2. Salin `kopdes-merah-putih.php` ke folder `htdocs/kopdes/`.
3. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
4. Buka `http://localhost/kopdes/kopdes-merah-putih.php`.

Database `db_kopdes`, tabel, view, dan data contoh dibuat otomatis saat pertama kali dibuka.

> **Jangan impor `db_kopdes_rev.sql` sebelum menjalankan aplikasi.** Struktur di file itu belum memiliki kolom tambahan yang dibutuhkan, sehingga pembuatan database otomatis akan gagal. Jika sudah terlanjur, hapus database `db_kopdes` (cadangkan dulu bila berisi data penting), lalu buka aplikasi lagi.

### Konfigurasi database
Ubah konstanta di bagian atas file PHP jika pengaturan Anda berbeda:

```php
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'db_kopdes';
const DB_USER = 'root';
const DB_PASS = '';
```

## Akun Demo

| Peran    | ID   | Kata sandi    |
|----------|------|---------------|
| Pengurus | G01  | `pengurus123` |
| Anggota  | A001 | `anggota123`  |

## Aturan Pinjaman
Bunga flat 1,5% per bulan:

```
cicilan per bulan = (pokok / tenor) + (pokok × 1,5%)
```

Contoh: pinjaman Rp5.000.000 selama 5 bulan = Rp1.075.000 per bulan.

## Struktur Repository

```
.
├── kopdes-merah-putih.php   # aplikasi lengkap
├── db_kopdes_rev.sql        # skema dan data awal (referensi)
└── README.md
```

## Catatan Keamanan
Akun demo dan konfigurasi `root` tanpa kata sandi hanya untuk pengujian lokal. Sebelum dipakai di server publik:
- ganti semua kata sandi akun demo;
- hapus petunjuk akun demo di halaman login;
- gunakan user database khusus dengan kata sandi;
- aktifkan HTTPS.

Data anggota di repository ini adalah data contoh.
