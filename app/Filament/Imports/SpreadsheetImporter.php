<?php

namespace App\Filament\Imports;

use App\Services\SpreadsheetReader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Nhập danh mục từ file Excel/CSV (chạy ngay, không qua queue vì danh mục chỉ vài trăm dòng).
 *
 * Lớp con khai báo cột qua columns() và lưu từng dòng qua saveRow().
 * Dòng lỗi được bỏ qua và báo lại theo số dòng trong file, các dòng khác vẫn được nhập.
 *
 * @phpstan-type ImportColumn array{label: string, aliases: list<string>, required?: bool, example: string}
 * @phpstan-type ImportResult array{created: int, updated: int, failures: list<string>}
 */
abstract class SpreadsheetImporter
{
    /**
     * Model được nhập, dùng để kiểm tra quyền "create".
     *
     * @return class-string<Model>
     */
    abstract public static function model(): string;

    /** Tên số nhiều hiện trên nút và thông báo, vd "mẫu áo". */
    abstract public static function label(): string;

    /**
     * Cột đọc được, theo thứ tự trong file mẫu.
     *
     * @return array<string, ImportColumn>
     */
    abstract public static function columns(): array;

    /**
     * Lưu một dòng. Ném InvalidArgumentException với thông báo tiếng Việt khi dòng không hợp lệ.
     *
     * @param  array<string, string|null>  $data
     * @return bool true khi tạo mới, false khi cập nhật bản ghi có sẵn
     */
    abstract protected function saveRow(array $data): bool;

    public function __construct(private SpreadsheetReader $reader) {}

    /**
     * @return ImportResult
     */
    public function import(string $path, string $extension): array
    {
        $columns = static::columns();
        $rows = $this->reader->keyByHeaders(
            $this->reader->rows($path, $extension),
            array_map(fn (array $column): array => [$column['label'], ...$column['aliases']], $columns),
        );

        if ($rows === null) {
            return ['created' => 0, 'updated' => 0, 'failures' => ['Dòng đầu tiên phải là tiêu đề cột. Tải file mẫu để xem đúng tên cột.']];
        }

        $result = ['created' => 0, 'updated' => 0, 'failures' => []];

        foreach ($rows as $row) {
            try {
                foreach ($columns as $key => $column) {
                    if (($column['required'] ?? false) && blank($row['data'][$key])) {
                        throw new InvalidArgumentException('thiếu "'.$column['label'].'".');
                    }
                }

                $created = DB::transaction(fn (): bool => $this->saveRow($row['data']));
                $result[$created ? 'created' : 'updated']++;
            } catch (InvalidArgumentException $exception) {
                $result['failures'][] = 'Dòng '.$row['line'].': '.$exception->getMessage();
            }
        }

        return $result;
    }

    /**
     * Ghi file mẫu .xlsx gồm dòng tiêu đề và một dòng ví dụ.
     */
    public static function writeSample(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(array_values(array_map(fn (array $column): string => $column['label'], static::columns()))));
        $writer->addRow(Row::fromValues(array_values(array_map(fn (array $column): string => $column['example'], static::columns()))));
        $writer->close();
    }

    /**
     * "1", "x", "có", "đang bán", "yes" là bật; "0", "không", "ngừng", "no" là tắt; trống là $default.
     */
    protected function toBool(?string $value, bool $default = true): bool
    {
        if ($value === null) {
            return $default;
        }

        $normalized = SpreadsheetReader::normalize($value);

        return match (true) {
            in_array($normalized, ['1', 'x', 'co', 'dang ban', 'yes', 'true', 'bat'], true) => true,
            in_array($normalized, ['0', 'khong', 'ngung', 'ngung ban', 'no', 'false', 'tat'], true) => false,
            default => throw new InvalidArgumentException('không hiểu giá trị "'.$value.'" (dùng Có/Không).'),
        };
    }

    /**
     * Số nguyên không âm, chấp nhận "10.000", "10,000đ". Trống là null.
     *
     * @return int<0, max>|null
     */
    protected function toAmount(?string $value, string $label): ?int
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/[^\d]/', '', $value);

        if ($digits === '' || $digits === null) {
            throw new InvalidArgumentException('"'.$label.'" phải là số, đang là "'.$value.'".');
        }

        return max(0, (int) $digits);
    }
}
