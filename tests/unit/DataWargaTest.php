<?php

use App\Libraries\DataCipher;
use App\Libraries\WargaData;
use App\Libraries\WargaSpreadsheet;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * @internal
 */
final class DataWargaTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config('Encryption')->key = random_bytes(32);
    }

    private function contoh(array $override = []): array
    {
        return array_merge([
            'nik'             => '7303010101900001',
            'no_kk'           => '7303010101900099',
            'nama_lengkap'    => 'Contoh Warga',
            'jenis_kelamin'   => 'Laki-laki',
            'tempat_lahir'    => 'Bantaeng',
            'tanggal_lahir'   => '1990-08-17',
            'agama'           => 'Islam',
            'pendidikan'      => 'SLTA/Sederajat',
            'pekerjaan'       => 'Petani',
            'golongan_darah'  => 'O',
            'status_keluarga' => 'Kepala Keluarga',
            'alamat'          => 'Dusun Contoh',
        ], $override);
    }

    public function testCipherRoundTripAndBlindIndex(): void
    {
        $cipher = new DataCipher();
        $first  = $cipher->encrypt('7303010101900001');

        $this->assertStringNotContainsString('7303010101900001', $first);
        $this->assertNotSame($first, $cipher->encrypt('7303010101900001'));
        $this->assertSame('7303010101900001', $cipher->decrypt($first));
        $this->assertSame('data-lama', $cipher->decrypt('data-lama'));
        $this->assertSame($cipher->hash('7303010101900001'), $cipher->hash(' 7303010101900001 '));
    }

    public function testCipherRefusesMissingKey(): void
    {
        config('Encryption')->key = '';
        $this->expectException(RuntimeException::class);
        (new DataCipher())->hash('x');
    }

    public function testNormalizeAcceptsCommonVariants(): void
    {
        $result = WargaData::normalize($this->contoh([
            'jenis_kelamin'   => 'p',
            'tanggal_lahir'   => '17/08/1990',
            'status_keluarga' => 'istri',
            'golongan_darah'  => 'ab',
        ]));

        $this->assertSame([], $result['errors']);
        $this->assertSame('Perempuan', $result['data']['jenis_kelamin']);
        $this->assertSame('1990-08-17', $result['data']['tanggal_lahir']);
        $this->assertSame('Istri', $result['data']['status_keluarga']);
        $this->assertSame('AB', $result['data']['golongan_darah']);
    }

    public function testNormalizeRejectsBadValues(): void
    {
        $result = WargaData::normalize($this->contoh(['nik' => '123', 'nama_lengkap' => '', 'tanggal_lahir' => '31-02-1990']));

        $this->assertCount(3, $result['errors']);
    }

    public function testGroupByKkPutsHeadFirst(): void
    {
        $groups = WargaData::groupByKk([
            $this->contoh(['nik' => '1', 'status_keluarga' => 'Anak', 'nama_lengkap' => 'Anak']),
            $this->contoh(['nik' => '2', 'nama_lengkap' => 'Kepala']),
        ]);

        $this->assertCount(1, $groups);
        $this->assertSame('Kepala', $groups[0]['kepala']);
        $this->assertSame('Kepala', $groups[0]['anggota'][0]['nama_lengkap']);
    }

    public function testExportCanBeImportedAgainWithoutLosingDigits(): void
    {
        $sheet = new WargaSpreadsheet();
        $path  = tempnam(sys_get_temp_dir(), 'warga');
        file_put_contents($path, $sheet->export([$this->contoh(['alamat' => '=1+1'])]));

        $read = $sheet->read($path);
        unlink($path);

        $this->assertNull($read['error']);
        // Rumus tidak pernah dijalankan; saat import ditolak dengan pesan.
        $this->assertSame(['Baris 2: Rumus Excel tidak diperbolehkan.'], $read['errors']);

        file_put_contents($path, $sheet->export([$this->contoh()]));
        $read = $sheet->read($path);
        unlink($path);

        $this->assertSame('7303010101900001', $read['rows'][2]['nik']);
        $this->assertSame([], WargaData::normalize($read['rows'][2])['errors']);
    }

    public function testNikStoredAsNumberIsRejected(): void
    {
        $sheet = new WargaSpreadsheet();
        $path  = tempnam(sys_get_temp_dir(), 'warga');
        file_put_contents($path, $sheet->export([$this->contoh()]));

        $book = IOFactory::createReader('Xlsx')->load($path);
        $book->getActiveSheet()->setCellValueExplicit('A2', 7303010101900001, DataType::TYPE_NUMERIC);
        IOFactory::createWriter($book, 'Xlsx')->save($path);

        $read = $sheet->read($path);
        unlink($path);

        $this->assertSame([], $read['rows']);
        $this->assertStringContainsString('tersimpan sebagai angka', $read['errors'][0]);
    }
}
