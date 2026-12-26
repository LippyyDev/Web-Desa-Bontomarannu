<?php

namespace App\Libraries;

/**
 * Sumber isi halaman Panduan Surat (User, Staff, Admin).
 *
 * Nama jenis surat harus sama persis dengan nilai ENUM letters.tipe_surat
 * dan daftar $allowedTypes di User\LetterController.
 */
class LetterGuide
{
    /**
     * Ketentuan yang berlaku untuk semua jenis surat.
     *
     * @return array<int, array{judul: string, isi: string}>
     */
    public static function umum(): array
    {
        return [
            [
                'judul' => 'Profil harus lengkap',
                'isi'   => 'Nama lengkap, jenis kelamin, tempat dan tanggal lahir, agama, pekerjaan, NIK, dan alamat harus terisi di menu Profil. Surat tidak bisa dikirim sebelum itu.',
            ],
            [
                'judul' => 'Lampiran wajib',
                'isi'   => 'Unggah minimal satu file. Format yang diterima: PDF, Word, JPG, atau PNG, maksimal 1 MB per file.',
            ],
            [
                'judul' => 'Status surat',
                'isi'   => 'Surat berstatus Menunggu, lalu Dibaca saat staf membukanya, lalu Diterima atau Ditolak. Balasan staf muncul di menu Notifikasi.',
            ],
        ];
    }

    /**
     * Daftar jenis surat beserta penjelasannya.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function jenisSurat(): array
    {
        return [
            [
                'slug'    => 'keterangan-usaha',
                'nama'    => 'Keterangan Usaha',
                'apa'     => 'Surat dari pemerintah desa yang menyatakan bahwa seseorang menjalankan usaha tertentu di wilayah Desa Bonto Marannu.',
                'kapan'   => [
                    'Mengajukan pinjaman atau kredit usaha ke bank atau koperasi.',
                    'Mengurus izin usaha, misalnya NIB atau IUMK.',
                    'Mendaftar bantuan modal atau program UMKM.',
                ],
                'syarat'  => [
                    'Foto atau fotokopi KTP.',
                    'Foto atau fotokopi Kartu Keluarga.',
                    'Foto tempat usaha.',
                    'Surat pengantar dari kepala dusun.',
                ],
                'isian'   => ['Nama usaha', 'Tahun berdiri', 'Letak dusun'],
                'catatan' => null,
            ],
            [
                'slug'    => 'keterangan-tidak-mampu',
                'nama'    => 'Keterangan Tidak Mampu',
                'apa'     => 'Surat dari pemerintah desa yang menyatakan bahwa kondisi ekonomi seseorang atau keluarganya kurang mampu.',
                'kapan'   => [
                    'Meminta keringanan biaya sekolah atau mendaftar beasiswa.',
                    'Meminta keringanan biaya berobat di puskesmas atau rumah sakit.',
                    'Mendaftar bantuan sosial.',
                ],
                'syarat'  => [
                    'Foto atau fotokopi KTP.',
                    'Foto atau fotokopi Kartu Keluarga.',
                    'Surat pengantar dari kepala dusun.',
                ],
                'isian'   => [],
                'catatan' => 'Tulis keperluannya di kolom Judul/Perihal, misalnya "Keterangan Tidak Mampu untuk keringanan biaya sekolah".',
            ],
            [
                'slug'    => 'keterangan-belum-menikah',
                'nama'    => 'Keterangan Belum Menikah',
                'apa'     => 'Surat dari pemerintah desa yang menyatakan bahwa seseorang belum pernah menikah.',
                'kapan'   => [
                    'Melamar pekerjaan atau mendaftar CPNS, TNI, atau Polri.',
                    'Mendaftar sekolah, kuliah, atau beasiswa.',
                    'Melengkapi berkas administrasi lain yang meminta keterangan status.',
                ],
                'syarat'  => [
                    'Foto atau fotokopi KTP.',
                    'Foto atau fotokopi Kartu Keluarga.',
                    'Surat pengantar dari kepala dusun.',
                ],
                'isian'   => [],
                'catatan' => null,
            ],
            [
                'slug'    => 'keterangan-domisili',
                'nama'    => 'Keterangan Domisili',
                'apa'     => 'Surat dari pemerintah desa yang menyatakan bahwa seseorang tinggal di alamat tertentu di Desa Bonto Marannu.',
                'kapan'   => [
                    'Membuka rekening bank atau mengurus layanan yang meminta bukti tempat tinggal.',
                    'Melamar pekerjaan atau mendaftar sekolah.',
                    'Mengurus administrasi bagi warga pendatang.',
                ],
                'syarat'  => [
                    'Foto atau fotokopi KTP.',
                    'Foto atau fotokopi Kartu Keluarga.',
                    'Surat pengantar dari kepala dusun.',
                ],
                'isian'   => ['Nama dusun'],
                'catatan' => null,
            ],
            [
                'slug'    => 'undangan',
                'nama'    => 'Undangan',
                'apa'     => 'Surat resmi dari pemerintah desa untuk mengundang orang atau pihak tertentu menghadiri suatu kegiatan.',
                'kapan'   => [
                    'Mengadakan rapat atau musyawarah.',
                    'Mengadakan kegiatan desa yang perlu mengundang warga atau instansi lain.',
                ],
                'syarat'  => [
                    'Daftar pihak yang diundang.',
                    'Hari dan tanggal kegiatan.',
                    'Jam dan tempat kegiatan.',
                    'Acara atau keperluan kegiatan.',
                ],
                'isian'   => [],
                'catatan' => 'Semua keterangan di atas cukup ditulis dalam satu file lampiran, misalnya dokumen Word atau foto catatan.',
            ],
            [
                'slug'    => 'lain-lain',
                'nama'    => 'Lain Lain',
                'apa'     => 'Pilihan untuk keperluan yang tidak termasuk lima jenis surat di atas. Staf memprosesnya secara manual karena belum ada format surat otomatis.',
                'kapan'   => [
                    'Keperluan yang tidak cocok dengan jenis surat lain.',
                ],
                'syarat'  => [
                    'Dokumen pendukung yang sesuai dengan keperluan Anda.',
                ],
                'isian'   => [],
                'catatan' => 'Jelaskan keperluannya sejelas mungkin di kolom Judul/Perihal agar staf tahu surat apa yang Anda butuhkan.',
            ],
        ];
    }
}
