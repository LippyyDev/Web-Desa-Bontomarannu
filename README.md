<p align="center">
  <img src="public/assets/img/logo.webp" alt="Lambang Kabupaten Bantaeng" width="96">
</p>

<h1 align="center">Website Desa Bonto Marannu</h1>

<p align="center">
  Sistem informasi dan layanan administrasi Desa Bonto Marannu,<br>
  Kecamatan Uluere, Kabupaten Bantaeng, Sulawesi Selatan.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/CodeIgniter-4.7-EF4223?logo=codeigniter&logoColor=white" alt="CodeIgniter 4.7">
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white" alt="MySQL 8.0">
  <img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white" alt="Bootstrap 5.3">
</p>

---

## Daftar Isi

- [Tentang](#tentang)
- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Instalasi](#instalasi)
- [Pengiriman Email](#pengiriman-email)
- [Penerapan di Hosting](#penerapan-di-hosting)
- [Struktur Proyek](#struktur-proyek)
- [Keamanan](#keamanan)
- [Pengembang](#pengembang)
- [Lisensi](#lisensi)

## Tentang

Website ini menjadi satu pintu untuk informasi publik desa dan layanan warga: pengajuan surat secara online, penyampaian pengaduan, serta promosi UMKM dan pariwisata. Pengelolaannya dibagi ke dalam empat tingkat akses, yaitu pengunjung, warga, staf, dan admin.

## Fitur

| Peran | Fitur utama |
|---|---|
| **Pengunjung** | Profil dan geografi desa, perangkat desa, berita, pengumuman, inventaris, galeri, UMKM, pariwisata, serta pengaduan tanpa akun |
| **Warga** | Pendaftaran dengan NIK atau email, surat online dan pelacakan statusnya, pengaduan, pengelolaan toko UMKM, dan notifikasi |
| **Staf** | Pemrosesan surat dan cetak Word, pengelolaan konten dan data desa, persetujuan UMKM, pariwisata, serta pengaduan |
| **Admin** | Pengelolaan akun, Data Warga per Kartu Keluarga dengan impor dan ekspor Excel, serta pengaturan cara pendaftaran |

Jenis surat yang tersedia: Keterangan Usaha, Keterangan Tidak Mampu, Keterangan Belum Menikah, Keterangan Domisili, Undangan, dan Lain-lain.

Penjelasan lengkap setiap fitur ada di [Penjelasan_Sistem_Desa.md](Penjelasan_Sistem_Desa.md).

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.2+, CodeIgniter 4.7 |
| Database | MySQL 8 |
| Frontend | Bootstrap 5, CSS dan JavaScript native |
| Dokumen | PHPWord (surat `.docx`), PhpSpreadsheet (`.xlsx`) |
| Email | PHPMailer melalui SMTP dengan antrean |

## Instalasi

### Prasyarat

- PHP 8.2 atau lebih baru dengan ekstensi `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `mysqli`, `openssl`, dan `zip`
- Composer 2
- MySQL 8

### 1. Ambil kode dan dependensi

```bash
git clone https://github.com/LippyyDev/Web-Desa-Bontomarannu.git
cd Web-Desa-Bontomarannu
composer install
```

### 2. Siapkan konfigurasi

```bash
cp env .env
php spark key:generate
```

Lalu tambahkan atau sesuaikan isian berikut di `.env`:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = desa_bontomarannu
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi

email.fromEmail  = alamat@contoh.com
email.fromName   = 'Desa Bonto Marannu'
email.protocol   = smtp
email.SMTPHost   = smtp.gmail.com
email.SMTPUser   = alamat@contoh.com
email.SMTPPass   = 'app-password-gmail'
email.SMTPPort   = 587
email.SMTPCrypto = tls

CRON_SECRET = isi-dengan-teks-acak-yang-panjang
```

> [!WARNING]
> `encryption.key` dipakai untuk mengenkripsi data warga. Simpan cadangannya di tempat aman. Jika kunci hilang atau diganti, data yang sudah terenkripsi tidak dapat dibaca.

### 3. Buat database

```bash
mysql -u root -p -e "CREATE DATABASE desa_bontomarannu CHARACTER SET utf8mb4"
mysql -u root -p desa_bontomarannu -e "source app/Database/schema.sql"
php spark migrate
```

Berkas `schema.sql` hanya berisi struktur tabel. Berkas ini juga bisa diimpor lewat phpMyAdmin.

### 4. Buat akun admin pertama

Buat hash password:

```bash
php -r "echo password_hash('GANTI-PASSWORD-INI', PASSWORD_DEFAULT), PHP_EOL;"
```

Jalankan di database, dengan hash hasil perintah di atas:

```sql
INSERT INTO users (username, email, password_hash, role, status, is_verified)
VALUES ('admin', 'admin@contoh.com', 'TEMPEL-HASH-DI-SINI', 'admin', 'aktif', 1);
```

Akun staf dan warga selanjutnya dapat dibuat dari menu **Kelola Akun**.

### 5. Jalankan

```bash
php spark serve
```

Buka <http://localhost:8080>.

## Pengiriman Email

Email, termasuk kode OTP, masuk antrean terlebih dahulu dan baru terkirim saat antrean diproses. Pasang cron:

```bash
* * * * * cd /path/ke/proyek && php spark email:process
```

Jika hosting hanya mendukung pemanggilan URL, gunakan `POST /api/email-queue/process` dengan header `X-Cron-Secret` berisi nilai `CRON_SECRET`.

## Penerapan di Hosting

- Arahkan *document root* ke folder `public/`.
- Setel `CI_ENVIRONMENT = production` dan `app.baseURL` ke alamat HTTPS situs.
- Pasang dependensi dengan `composer install --no-dev --optimize-autoloader`.
- Pastikan folder `writable/` dan `public/uploads/` dapat ditulis oleh server.
- Jangan menaruh `.env`, arsip `.zip`, atau cadangan database di dalam `public/`.

## Struktur Proyek

```text
app/
├── Controllers/     Admin, Staff, User, Guest, Api
├── Database/        Migrations dan schema.sql
├── Filters/         Header keamanan dan penyaring input
├── Libraries/       Email, enkripsi, spreadsheet, sanitasi HTML
├── Models/
└── Views/
public/              Document root, aset, dan unggahan
writable/            Log, cache, dan sesi
```

## Keamanan

- Password disimpan sebagai hash, ID sesi diganti saat login, dan percobaan login serta OTP dibatasi.
- Data Warga dan NIK disimpan terenkripsi.
- Formulir dilindungi token CSRF, dan formulir pengaduan memakai CAPTCHA.
- Unggahan diperiksa jenis, ukuran, dan isinya. Lampiran surat hanya dapat diunduh oleh yang berhak.
- Header keamanan HTTP dikirim pada setiap halaman.

Jika menemukan celah keamanan, sampaikan secara pribadi kepada pengembang dan jangan lewat *issue* publik.

## Pengembang

**Muhammad Alif Qadri** ([LippyyDev](https://github.com/LippyyDev))

## Lisensi

Dibangun di atas [CodeIgniter 4](https://codeigniter.com) yang berlisensi MIT. Lihat berkas [LICENSE](LICENSE).
