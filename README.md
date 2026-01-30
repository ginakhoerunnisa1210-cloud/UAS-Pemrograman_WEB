# ATK Online Store - Aplikasi E-Commerce Sederhana

Aplikasi e-commerce sederhana untuk toko Alat Tulis Kantor (ATK) dengan fitur:

## Fitur Utama
1. **Halaman Login** - Login untuk admin dan pelanggan
2. **Dashboard** - Ringkasan statistik dan pesanan terbaru
3. **Halaman Produk** - Daftar produk dengan fitur pencarian dan filter
4. **Halaman Keranjang** - Tambah, ubah, hapus produk dalam keranjang
5. **Halaman Checkout** - Proses pembayaran dan pengiriman

## Teknologi yang Digunakan
- HTML5
- CSS3 (dengan Flexbox dan Grid)
- PHP 7+
- MySQL
- JavaScript (Vanilla)

## Instalasi dan Konfigurasi

### 1. Persiapan Database
- Import file `database.sql` ke MySQL
- File ini akan membuat:
  - Database `atk_online_store`
  - Tabel-tabel yang diperlukan
  - Data admin dan pelanggan contoh
  - Data produk contoh

### 2. Login Default
- **Admin**: username: `admin`, password: `admin123`
- **Pelanggan**: username: `customer`, password: `customer123`

### 3. Konfigurasi Koneksi Database
Edit file `config/database.php` untuk mengatur koneksi ke database:
```php
$host = 'localhost';
$username = 'root';     // username database
$password = '';         // password database
$database = 'atk_online_store';