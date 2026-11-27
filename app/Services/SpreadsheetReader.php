<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Đọc sheet đầu tiên của file Excel (.xlsx) hoặc CSV thành các dòng chữ.
 *
 * Ô số được đổi về chuỗi ("10.0" thành "10"), ô trống thành null, dòng trống bị bỏ.
 */
class SpreadsheetReader
{
    /** Đuôi file nhận được. File .txt được đọc như CSV. */
    public const array EXTENSIONS = ['xlsx', 'csv', 'txt'];

    /** MIME cho ô chọn file. */
    public const array MIME_TYPES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        'text/plain',
        'application/csv',
        'application/vnd.ms-excel',
    ];

    /** Giới hạn số dòng đọc, tránh file quá lớn làm treo request. */
    public const int MAX_ROWS = 2000;

    /**
     * @return list<array{line: int, cells: list<string|null>}>
     */
    public function rows(string $path, string $extension): array
    {
        $reader = $this->makeReader($path, Str::lower($extension));
        $reader->open($path);

        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $cells = array_map($this->cellToString(...), $row->toArray());

                    if (array_filter($cells, fn (?string $cell): bool => $cell !== null) === []) {
                        continue;
                    }

                    $rows[] = ['line' => (int) $line, 'cells' => $this->trimTrailingNulls($cells)];

                    if (count($rows) >= self::MAX_ROWS) {
                        break 2;
                    }
                }

                break; // Chỉ đọc sheet đầu tiên.
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * Ghép dòng đầu (tiêu đề) với các cột cần đọc. Mỗi cột khai báo các tên tiêu đề chấp nhận,
     * so khớp không phân biệt hoa thường và dấu ("Số áo" = "so ao").
     *
     * Trả về null khi dòng đầu không khớp tiêu đề nào (file không có tiêu đề).
     *
     * @param  list<array{line: int, cells: list<string|null>}>  $rows
     * @param  array<string, list<string>>  $headers  khoá => các tên tiêu đề chấp nhận
     * @return list<array{line: int, data: array<string, string|null>, raw: string}>|null
     */
    public function keyByHeaders(array $rows, array $headers): ?array
    {
        if ($rows === []) {
            return [];
        }

        $columnIndexes = $this->matchHeaders($rows[0]['cells'], $headers);

        if ($columnIndexes === []) {
            return null;
        }

        $keyed = [];

        foreach (array_slice($rows, 1) as $row) {
            $data = [];

            foreach ($headers as $key => $aliases) {
                $data[$key] = isset($columnIndexes[$key]) ? ($row['cells'][$columnIndexes[$key]] ?? null) : null;
            }

            $keyed[] = ['line' => $row['line'], 'data' => $data, 'raw' => $this->rawText($row['cells'])];
        }

        return $keyed;
    }

    /**
     * Nối các ô của một dòng để lưu làm "dòng gốc".
     *
     * @param  list<string|null>  $cells
     */
    public function rawText(array $cells): string
    {
        return Str::limit(implode(' | ', array_filter($cells, fn (?string $cell): bool => $cell !== null)), 250, '');
    }

    /** Chuẩn hoá chữ để so khớp: bỏ dấu, chữ thường, chỉ giữ chữ và số. */
    public static function normalize(string $value): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))));
    }

    /**
     * @param  list<string|null>  $headerCells
     * @param  array<string, list<string>>  $headers
     * @return array<string, int>
     */
    private function matchHeaders(array $headerCells, array $headers): array
    {
        $normalizedCells = array_map(fn (?string $cell): string => self::normalize((string) $cell), $headerCells);
        $indexes = [];

        foreach ($headers as $key => $aliases) {
            $normalizedAliases = array_map(self::normalize(...), $aliases);

            foreach ($normalizedCells as $index => $cell) {
                if ($cell !== '' && in_array($cell, $normalizedAliases, true) && ! in_array($index, $indexes, true)) {
                    $indexes[$key] = $index;

                    break;
                }
            }
        }

        return $indexes;
    }

    private function makeReader(string $path, string $extension): CsvReader|XlsxReader
    {
        return match ($extension) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader($this->csvOptions($path)),
            default => throw new InvalidArgumentException('Chỉ nhận file .xlsx hoặc .csv.'),
        };
    }

    /**
     * Excel bản tiếng Việt hay lưu CSV bằng dấu chấm phẩy, nên đoán dấu phân cách từ dòng đầu.
     */
    private function csvOptions(string $path): CsvOptions
    {
        $options = new CsvOptions;
        $handle = fopen($path, 'r');
        $firstLine = $handle ? (string) fgets($handle) : '';

        if ($handle) {
            fclose($handle);
        }

        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $options->FIELD_DELIMITER = ';';
        }

        return $options;
    }

    private function cellToString(mixed $value): ?string
    {
        $string = match (true) {
            $value === null => '',
            is_bool($value) => $value ? '1' : '0',
            is_int($value) => (string) $value,
            is_float($value) => floor($value) === $value ? (string) (int) $value : (string) $value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_scalar($value) => (string) $value,
            default => '',
        };

        $string = trim($string);

        return $string === '' ? null : $string;
    }

    /**
     * @param  list<string|null>  $cells
     * @return list<string|null>
     */
    private function trimTrailingNulls(array $cells): array
    {
        while ($cells !== [] && end($cells) === null) {
            array_pop($cells);
        }

        return $cells;
    }
}
