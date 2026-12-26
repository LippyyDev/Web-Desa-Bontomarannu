# Penjelasan Sistem: Website Desa Bonto Marannu

Website resmi Desa Bonto Marannu, Kecamatan Uluere, Kabupaten Bantaeng. Sistem ini dipakai untuk menyebarkan informasi desa, melayani pengajuan surat secara online, menerima pengaduan, serta memperkenalkan UMKM dan pariwisata desa.

Ada empat tingkat akses: **Pengunjung** (tanpa login), **Warga**, **Staf**, dan **Admin**.

---

## 1. Teknologi

| Bagian | Yang dipakai |
|---|---|
| Bahasa dan framework | PHP 8.2 ke atas, CodeIgniter 4.7 |
| Database | MySQL |
| Tampilan | Bootstrap 5, CSS dan JavaScript sendiri |
| Cetak surat | PHPWord (berkas `.docx`) |
| Impor dan ekspor data warga | PhpSpreadsheet (berkas `.xlsx`) |
| Email | PHPMailer lewat SMTP, dengan antrean |

---

## 2. Fitur per Peran

### A. Pengunjung

- **Beranda:** perkenalan desa, pengumuman dan berita terbaru, galeri, produk UMKM, destinasi wisata, info cuaca, serta jalur pertanyaan dan laporan.
- **Profil desa:** sejarah, visi, misi, jumlah penduduk dan KK, kontak dan media sosial, serta lokasi pada peta.
- **Geografi:** luas dan batas wilayah, kondisi geografis, dan peta.
- **Perangkat desa:** daftar aparatur beserta foto, jabatan, dan kontak.
- **Berita dan pengumuman:** daftar dengan pencarian dan halaman detail.
- **Inventaris desa:** daftar aset desa.
- **Galeri:** album foto dan video YouTube.
- **UMKM:** toko yang sudah disetujui, produk beserta harga, kontak, dan tautan toko online.
- **Pariwisata:** tempat wisata beserta deskripsi, alamat, peta, dan foto.
- **Pengaduan:** mengirim laporan tanpa akun, dengan foto opsional dan CAPTCHA.

### Pendaftaran dan Login

Ada dua cara mendaftar:

- **Dengan NIK:** NIK dan tanggal lahir harus cocok dengan Data Warga. Akun langsung aktif dan username dibuat otomatis.
- **Dengan email:** mengisi username, email, dan password, lalu verifikasi dengan kode OTP atau tautan dari email.

Admin dapat membatasi pendaftaran hanya memakai NIK. Login memakai email, username, atau NIK. Password yang lupa diatur ulang lewat kode atau tautan email; warga yang sudah mengisi pertanyaan keamanan juga dapat memakai jawabannya.

### B. Warga

- **Dashboard:** ringkasan surat, pengaduan, dan UMKM milik sendiri.
- **Profil:** data diri, foto profil, ganti password, dan pertanyaan keamanan.
- **Surat online:** Keterangan Usaha, Keterangan Tidak Mampu, Keterangan Belum Menikah, Keterangan Domisili, Undangan, dan Lain-lain. Lampiran berupa PDF, Word, atau gambar, maksimal 1 MB per berkas. Warga dapat membuat, mengubah, menghapus, memantau status, dan mengunduh lampiran balasan.
- **Status surat:** Menunggu, lalu Dibaca, kemudian Diterima atau Ditolak beserta alasannya.
- **Panduan surat.**
- **Pengaduan:** mengirim laporan dengan foto opsional dan CAPTCHA.
- **UMKM Saya:** mendaftarkan toko dan produk. Toko tampil untuk publik setelah disetujui staf. Kalau ditolak, alasannya ditampilkan dan toko dapat diajukan ulang.
- **Notifikasi:** perubahan status surat, balasan staf, dan hasil pengajuan UMKM.

### C. Staf

- **Dashboard:** statistik surat, pengaduan, dan UMKM.
- **Surat masuk:** membaca, menerima, menolak dengan catatan, membalas dengan lampiran, dan menghapus.
- **Cetak surat:** membuat berkas Word dari data surat. Penandatangan diambil dari data Kepala Desa di Perangkat Desa. Tersedia juga templat kosong untuk lima jenis surat.
- **Pengaduan:** melihat dan menghapus. Tindak lanjut dilakukan di luar sistem lewat kontak pelapor.
- **Konten:** berita, pengumuman, dan galeri.
- **Data desa:** profil desa, geografi, perangkat desa (Kepala Desa tidak dapat dihapus), dan inventaris.
- **UMKM dan pariwisata:** menyetujui atau menolak pengajuan UMKM warga, serta mengelola data UMKM dan tempat wisata.
- **Notifikasi:** surat, pengaduan, dan pengajuan UMKM yang baru masuk.
- **Profil sendiri dan panduan surat.**

### D. Admin

- **Dashboard:** ringkasan akun pengguna.
- **Kelola akun:** menambah, mengubah, menghapus, mengganti password, serta mengaktifkan atau menonaktifkan akun admin, staf, dan warga.
- **Data warga:** dikelompokkan per Kartu Keluarga. Admin dapat menambah, mengubah, menghapus, mencari, mengimpor dan mengekspor Excel, serta mengatur pendaftaran hanya dengan NIK.
- **Notifikasi:** pendaftaran akun baru.
- **Profil sendiri dan panduan surat.**

---

## 3. Alur Utama

1. **Surat:** warga mengajukan, staf menerima notifikasi lalu membaca, menerima, menolak, atau membalas. Warga menerima notifikasi, dan staf mencetak Word untuk ditandatangani Kepala Desa.
2. **UMKM:** warga mengajukan, staf menyetujui atau menolak, dan toko yang disetujui tampil untuk publik.
3. **Pengaduan:** pengunjung atau warga mengirim laporan, staf menerima notifikasi, lalu menindaklanjuti.

---

## 4. Keamanan

- **Akun dan sesi:** password disimpan sebagai hash. ID sesi diganti saat login, status dan peran akun diperiksa pada setiap permintaan, dan ganti password mengakhiri sesi di perangkat lain.
- **Pembatasan percobaan:** login, kode OTP, dan jawaban pertanyaan keamanan dibatasi.
- **Data pribadi:** Data Warga (termasuk NIK dan nomor KK) serta NIK di profil akun disimpan terenkripsi.
- **Formulir:** token CSRF pada setiap pengiriman (kecuali endpoint antrean email yang memakai kunci sendiri), CAPTCHA pada pengaduan, dan isian berbentuk tidak wajar diabaikan.
- **Tampilan:** teks dari pengguna di-escape, isi berita dan pengumuman disaring, tautan toko dan media sosial hanya menerima alamat web, serta dikirim header keamanan (CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, dan HSTS saat HTTPS).
- **Database:** memakai Query Builder dan query berparameter.
- **Unggahan gambar:** hanya JPG atau PNG maksimal 1 MB, diperiksa ekstensi, tipe, dan isi awal berkasnya. Foto profil dan foto konten dikonversi ke WebP.
- **Lampiran surat:** jenis dan ukurannya dibatasi, dan hanya dapat diunduh lewat aplikasi oleh yang berhak. Folder unggahan menolak menjalankan skrip.
- **Halaman error:** pada mode `production`, pengunjung hanya melihat pesan umum tanpa rincian teknis.

---

## 5. Catatan Pengoperasian

- Di hosting, setel `CI_ENVIRONMENT = production`.
- Cadangkan `encryption.key` dari `.env` di tempat yang aman. Tanpa kunci yang sama, data terenkripsi tidak dapat dibaca.
- Email, termasuk kode OTP, masuk antrean dan baru terkirim saat antrean diproses. Pasang cron yang menjalankan `php spark email:process`, atau yang memanggil `/api/email-queue/process` dengan `CRON_SECRET`.
- Jangan menyimpan `.env` atau cadangan database di dalam repositori.
