<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

/**
 * Template, export, dan baca file Excel data warga.
 */
class WargaSpreadsheet
{
    public const MAX_ROWS = 5000;

    // Judul kolom lain yang sering dipakai di file desa.
    private const HEADER_ALIASES = [
        'nomor induk kependudukan' => 'nik',
        'no. kk'                   => 'no_kk',
        'nomor kk'                 => 'no_kk',
        'nomor kartu keluarga'     => 'no_kk',
        'nama'                     => 'nama_lengkap',
        'pekerjaan'                => 'pekerjaan',
        'gol darah'                => 'golongan_darah',
        'gol. darah'               => 'golongan_darah',
        'status keluarga'          => 'status_keluarga',
        'hubungan keluarga'        => 'status_keluarga',
    ];

    public function template(): string
    {
        return $this->build([]);
    }

    public function export(array $list): string
    {
        return $this->build($list);
    }

    /**
     * @return array{rows: array<int,array<string,string>>, errors: list<string>, error: ?string}
     */
    public function read(string $path): array
    {
        $fail = static fn (string $message): array => ['rows' => [], 'errors' => [], 'error' => $message];

        try {
            $reader = new XlsxReader();
            $info   = $reader->listWorksheetInfo($path)[0];
            if ($info['totalRows'] > self::MAX_ROWS + 1) {
                return $fail('File terlalu panjang. Maksimal ' . self::MAX_ROWS . ' baris data.');
            }

            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly($info['worksheetName']);
            $sheet = $reader->load($path)->getSheet(0);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal membaca file import warga: ' . $e->getMessage());

            return $fail('File Excel tidak bisa dibaca. Simpan ulang sebagai .xlsx lalu coba lagi.');
        }

        $labels = self::HEADER_ALIASES;
        foreach (WargaData::FIELDS as $field => $label) {
            $labels[strtolower($label)] = $field;
        }

        $columns     = [];
        $lastColumn  = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        for ($column = 1; $column <= $lastColumn; $column++) {
            $header = strtolower(trim($this->text($sheet->getCell([$column, 1])->getValue())));
            if (isset($labels[$header])) {
                $columns[$column] = $labels[$header];
            }
        }

        $missing = array_diff(WargaData::REQUIRED, $columns);
        if ($missing !== []) {
            $names = array_map(static fn (string $field): string => WargaData::FIELDS[$field], $missing);

            return $fail('Kolom wajib tidak ditemukan di baris pertama: ' . implode(', ', $names) . '.');
        }

        $rows   = [];
        $errors = [];
        $last   = min($sheet->getHighestDataRow(), self::MAX_ROWS + 1);
        for ($line = 2; $line <= $last; $line++) {
            $row     = [];
            $problem = null;

            foreach ($columns as $column => $field) {
                $value = $sheet->getCell([$column, $line])->getValue();

                if (is_int($value) || is_float($value)) {
                    if ($field === 'nik' || $field === 'no_kk') {
                        // Excel hanya menyimpan 15 digit angka, jadi digit terakhir sudah rusak.
                        $problem = WargaData::FIELDS[$field] . ' tersimpan sebagai angka. Ubah format kolom menjadi Teks lalu ketik ulang.';
                    }
                    $value = $field === 'tanggal_lahir'
                        ? Date::excelToDateTimeObject($value)->format('Y-m-d')
                        : (string) $value;
                }

                $text = trim($this->text($value));
                if (str_starts_with($text, '=')) {
                    $problem = 'Rumus Excel tidak diperbolehkan.';
                }
                $row[$field] = $text;
            }

            if (implode('', $row) === '') {
                continue;
            }
            if ($problem !== null) {
                $errors[] = "Baris {$line}: {$problem}";
                continue;
            }
            $rows[$line] = $row;
        }

        if ($rows === [] && $errors === []) {
            return $fail('Tidak ada data di file tersebut.');
        }

        return ['rows' => $rows, 'errors' => $errors, 'error' => null];
    }

    private function text(mixed $value): string
    {
        if ($value instanceof RichText) {
            return $value->getPlainText();
        }

        return is_scalar($value) ? (string) $value : '';
    }

    private function build(array $list): string
    {
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Data Warga');

        $fields = array_keys(WargaData::FIELDS);
        $last   = Coordinate::stringFromColumnIndex(count($fields));

        // Semua kolom berformat Teks supaya NIK/No KK 16 digit tidak berubah.
        $sheet->getStyle("A:{$last}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        foreach ($fields as $index => $field) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit($letter . '1', WargaData::FIELDS[$field], DataType::TYPE_STRING);
            $sheet->getColumnDimension($letter)->setWidth($field === 'alamat' ? 40 : 22);
        }
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $line = 2;
        foreach ($list as $warga) {
            foreach ($fields as $index => $field) {
                $value = (string) ($warga[$field] ?? '');
                if ($field === 'tanggal_lahir' && $value !== '') {
                    $value = date('d-m-Y', strtotime($value));
                }
                // TYPE_STRING: isi yang diawali "=" tidak pernah dijalankan sebagai rumus.
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($index + 1) . $line, $value, DataType::TYPE_STRING);
            }
            $line++;
        }

        ob_start();
        (new XlsxWriter($book))->save('php://output');
        $binary = (string) ob_get_clean();
        $book->disconnectWorksheets();

        return $binary;
    }
}
