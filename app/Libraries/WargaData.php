<?php

namespace App\Libraries;

use DateTimeImmutable;

/**
 * Aturan data warga: daftar kolom, pilihan, validasi, dan pengelompokan per No KK.
 * Dipakai form admin dan import Excel supaya aturannya sama.
 */
class WargaData
{
    public const FIELDS = [
        'nik'             => 'NIK',
        'no_kk'           => 'No KK',
        'nama_lengkap'    => 'Nama Lengkap',
        'jenis_kelamin'   => 'Jenis Kelamin',
        'tempat_lahir'    => 'Tempat Lahir',
        'tanggal_lahir'   => 'Tanggal Lahir',
        'agama'           => 'Agama',
        'pendidikan'      => 'Pendidikan',
        'pekerjaan'       => 'Jenis Pekerjaan',
        'golongan_darah'  => 'Golongan Darah',
        'status_keluarga' => 'Status Dalam Keluarga',
        'alamat'          => 'Alamat',
    ];

    public const REQUIRED = ['nik', 'no_kk', 'nama_lengkap', 'jenis_kelamin'];

    public const JENIS_KELAMIN = ['Laki-laki', 'Perempuan'];

    public const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];

    public const PENDIDIKAN = [
        'Tidak/Belum Sekolah', 'Belum Tamat SD/Sederajat', 'Tamat SD/Sederajat', 'SLTP/Sederajat',
        'SLTA/Sederajat', 'Diploma I/II', 'Diploma III', 'Diploma IV/Strata I', 'Strata II', 'Strata III',
    ];

    public const GOLONGAN_DARAH = ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Tidak Tahu'];

    // Urutan ini juga dipakai untuk mengurutkan anggota dalam satu KK.
    public const STATUS_KELUARGA = [
        'Kepala Keluarga', 'Suami', 'Istri', 'Anak', 'Menantu', 'Cucu', 'Orang Tua', 'Mertua', 'Famili Lain', 'Lainnya',
    ];

    private const MAX_LENGTH = [
        'nama_lengkap' => 120,
        'tempat_lahir' => 80,
        'agama'        => 30,
        'pendidikan'   => 60,
        'pekerjaan'    => 80,
        'alamat'       => 255,
    ];

    /**
     * Rapikan dan validasi satu data warga.
     *
     * @return array{data: array<string,string>, errors: list<string>}
     */
    public static function normalize(array $input): array
    {
        $data   = [];
        $errors = [];

        foreach (array_keys(self::FIELDS) as $field) {
            $value        = $input[$field] ?? '';
            $data[$field] = is_scalar($value) ? trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '') : '';
        }

        foreach (self::REQUIRED as $field) {
            if ($data[$field] === '') {
                $errors[] = self::FIELDS[$field] . ' wajib diisi.';
            }
        }

        foreach (['nik', 'no_kk'] as $field) {
            // Spasi dan tanda petik sering ikut tersalin dari Excel.
            $data[$field] = str_replace([' ', "'"], '', $data[$field]);
            if ($data[$field] !== '' && !preg_match('/^\d{16}$/', $data[$field])) {
                $errors[] = self::FIELDS[$field] . ' harus 16 digit angka.';
            }
        }

        if ($data['jenis_kelamin'] !== '') {
            $gender = match (strtolower($data['jenis_kelamin'])) {
                'l', 'lk', 'laki-laki', 'laki laki', 'pria' => 'Laki-laki',
                'p', 'pr', 'perempuan', 'wanita'            => 'Perempuan',
                default                                     => null,
            };
            if ($gender === null) {
                $errors[] = 'Jenis Kelamin harus Laki-laki atau Perempuan.';
            }
            $data['jenis_kelamin'] = $gender ?? $data['jenis_kelamin'];
        }

        foreach (['golongan_darah' => self::GOLONGAN_DARAH, 'status_keluarga' => self::STATUS_KELUARGA] as $field => $options) {
            if ($data[$field] === '') {
                continue;
            }
            $match = null;
            foreach ($options as $option) {
                if (strcasecmp($option, $data[$field]) === 0) {
                    $match = $option;
                    break;
                }
            }
            if ($match === null) {
                $errors[] = self::FIELDS[$field] . ' tidak dikenal.';
            }
            $data[$field] = $match ?? $data[$field];
        }

        if ($data['tanggal_lahir'] !== '') {
            $date = self::parseDate($data['tanggal_lahir']);
            if ($date === null) {
                $errors[] = 'Tanggal Lahir tidak valid (contoh: 17-08-1990).';
            }
            $data['tanggal_lahir'] = $date ?? $data['tanggal_lahir'];
        }

        foreach (self::MAX_LENGTH as $field => $max) {
            if (mb_strlen($data[$field]) > $max) {
                $errors[] = self::FIELDS[$field] . " maksimal {$max} karakter.";
            }
        }

        return ['data' => $data, 'errors' => $errors];
    }

    /**
     * Terima Y-m-d, d-m-Y, atau d/m/Y. Kembalikan Y-m-d, atau null jika tidak masuk akal.
     */
    public static function parseDate(string $value): ?string
    {
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
            $info = DateTimeImmutable::getLastErrors();
            if ($date === false || ($info !== false && ($info['warning_count'] > 0 || $info['error_count'] > 0))) {
                continue;
            }
            if ((int) $date->format('Y') < 1880 || $date > new DateTimeImmutable('today')) {
                continue;
            }

            return $date->format('Y-m-d');
        }

        return null;
    }

    /**
     * Kelompokkan warga per No KK. Anggota diurutkan menurut status keluarga,
     * kelompok diurutkan menurut nama anggota pertama (biasanya kepala keluarga).
     */
    public static function groupByKk(array $list): array
    {
        $groups = [];
        foreach ($list as $warga) {
            $groups[$warga['no_kk']][] = $warga;
        }

        $rank = array_flip(self::STATUS_KELUARGA);
        $result = [];
        foreach ($groups as $noKk => $members) {
            usort($members, static fn (array $a, array $b): int =>
                [$rank[$a['status_keluarga']] ?? 99, $a['tanggal_lahir'] ?: '9999']
                <=> [$rank[$b['status_keluarga']] ?? 99, $b['tanggal_lahir'] ?: '9999']);

            $result[] = [
                'no_kk'   => (string) $noKk,
                'kepala'  => $members[0]['status_keluarga'] === 'Kepala Keluarga' ? $members[0]['nama_lengkap'] : null,
                'anggota' => $members,
            ];
        }

        usort($result, static fn (array $a, array $b): int =>
            strcasecmp($a['anggota'][0]['nama_lengkap'], $b['anggota'][0]['nama_lengkap']));

        return $result;
    }
}
