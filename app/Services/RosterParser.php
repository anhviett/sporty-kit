<?php

namespace App\Services;

use App\Models\Sport;
use Illuminate\Support\Str;

/**
 * Tách danh sách dán từ nhóm chat thành từng người: tên in, số áo, size, vai trò.
 *
 * Mỗi dòng có thể viết tự do ("Minh - 10 - L", "Hùng béo 7 XL", "Đạt gk 1 M").
 * Dòng nào nghi sai được gắn flag để đội trưởng soát lại ở bước sau.
 * Cũng đọc được file Excel/CSV có cột tên in, số áo, size... (xem parseSpreadsheet()).
 *
 * @phpstan-type RosterRow array{print_name: string|null, number: string|null, size: string|null, role: string|null, gender: string|null, height_cm: int|null, weight_kg: int|null, raw_text: string, flag: string|null, flag_note: string|null}
 */
class RosterParser
{
    /** Tên tiêu đề cột chấp nhận trong file Excel/CSV (so khớp không dấu, không phân biệt hoa thường). */
    public const array SPREADSHEET_HEADERS = [
        'print_name' => ['tên in', 'tên', 'họ tên', 'họ và tên', 'tên trên áo', 'biệt danh', 'name', 'print name'],
        'number' => ['số áo', 'số', 'số in', 'number', 'no'],
        'size' => ['size', 'cỡ', 'cỡ áo', 'kích cỡ', 'size áo'],
        'height_cm' => ['chiều cao', 'cao', 'chiều cao cm', 'cao cm', 'height'],
        'weight_kg' => ['cân nặng', 'nặng', 'cân nặng kg', 'nặng kg', 'weight'],
        'role' => ['vị trí', 'role', 'position'],
        'gender' => ['giới tính', 'gender'],
    ];

    /** Thứ tự cột khi file không có dòng tiêu đề. */
    private const array POSITIONAL_COLUMNS = ['print_name', 'number', 'size', 'height_cm', 'weight_kg'];

    public function __construct(private SpreadsheetReader $reader) {}

    /** Từ chỉ thủ môn. */
    private const GOALKEEPER_WORDS = ['gk', 'tm', 'thu mon', 'thủ môn', 'goalkeeper'];

    /** Biệt danh hay gặp trong nhóm chat, bỏ khỏi tên in. */
    private const NICKNAME_WORDS = ['béo', 'gầy', 'còi', 'lùn', 'đen', 'trắng', 'to', 'nhỏ', 'bé'];

    /**
     * @return list<RosterRow>
     */
    public function parse(string $text, Sport $sport): array
    {
        $sizes = $sport->setting('sizes', ['S', 'M', 'L', 'XL', '2XL', '3XL']);
        $hasGoalkeeper = array_key_exists('goalkeeper', $sport->setting('roles') ?? []);
        $numberRequired = (bool) $sport->setting('number.required', true);
        $normalizedSizes = array_values(array_map(fn (string $s): string => Str::upper($s), $sizes));

        $lines = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $raw = trim($line);

            if ($raw !== '' && ! $this->isNoiseLine($raw)) {
                $lines[] = $raw;
            }
        }

        // Danh sách biệt danh Messenger (chép tay hoặc đọc từ ảnh): mỗi người là dòng "XL-28" rồi dòng tên thật.
        $codeLines = count(array_filter($lines, fn (string $line): bool => $this->parseCode($line, $normalizedSizes) !== null));
        $codeFirst = $codeLines >= 2 && $this->parseCode($lines[0], $normalizedSizes) !== null;

        $rows = [];

        for ($i = 0, $count = count($lines); $i < $count; $i++) {
            $code = $this->parseCode($lines[$i], $normalizedSizes);

            if ($code !== null) {
                $nameLine = $codeFirst && isset($lines[$i + 1]) && $this->isNameLine($lines[$i + 1], $normalizedSizes) ? $lines[++$i] : null;
                $rows[] = $this->codeRow($code, $nameLine, $lines[$i - ($nameLine !== null ? 1 : 0)]);

                continue;
            }

            $rows[] = $this->parseLine($lines[$i], $sizes, $hasGoalkeeper, $numberRequired);
        }

        return $this->flagDuplicateNumbers($this->dropExactDuplicates($rows));
    }

    /**
     * Dòng chỉ có size và số áo, viết kiểu biệt danh: "XL-28", "28 XL", "l.15". Sửa luôn lỗi đọc ảnh hay gặp ("xi-17", "x1-17" là XL).
     *
     * @param  list<string>  $sizes
     * @return array{size: string, number: string}|null
     */
    private function parseCode(string $line, array $sizes): ?array
    {
        $line = Str::upper(trim($line));
        $separator = '[\s\-–—_.:,;|\/]*';

        foreach ([
            '/^(?<size>[0-9]?X{0,3}[SML1I|]){1}'.$separator.'(?<number>\d{1,2})$/u',
            '/^(?<number>\d{1,2})'.$separator.'(?<size>[0-9]?X{0,3}[SML1I|])$/u',
        ] as $pattern) {
            if (preg_match($pattern, $line, $match)) {
                $size = $this->matchSize((string) preg_replace('/(?<=X)[1I|]$/', 'L', $match['size']), $sizes);

                return $size === null ? null : ['size' => $size, 'number' => $match['number']];
            }
        }

        return null;
    }

    /**
     * Dòng chỉ có tên (không số, không phải size), dùng để ghép với dòng biệt danh ngay trên.
     *
     * @param  list<string>  $sizes
     */
    private function isNameLine(string $line, array $sizes): bool
    {
        return preg_match('/\p{L}/u', $line) === 1
            && preg_match('/\d/u', $line) === 0
            && $this->matchSize(Str::upper(trim($line)), $sizes) === null
            && count(preg_split('/\s+/u', trim($line)) ?: []) <= 6;
    }

    /**
     * Chữ của giao diện chụp vào ảnh ("Biệt danh", "Đặt biệt danh") hoặc dòng không có chữ, không có số.
     */
    private function isNoiseLine(string $line): bool
    {
        $normalized = SpreadsheetReader::normalize($line);

        if ($normalized === '') {
            return true;
        }

        return str_word_count($normalized) <= 4
            && preg_match('/\b(biet danh|nickname|nicknames|set nickname)\b/', $normalized) === 1;
    }

    /**
     * @param  array{size: string, number: string}  $code
     * @return RosterRow
     */
    private function codeRow(array $code, ?string $name, string $codeLine): array
    {
        $name = $name !== null ? trim((string) preg_replace('/\s+/u', ' ', $name)) : null;

        return [
            'print_name' => $name !== null ? Str::limit(Str::upper($name), 60, '') : null,
            'number' => $code['number'],
            'size' => $code['size'],
            'role' => null,
            'gender' => null,
            'height_cm' => null,
            'weight_kg' => null,
            'raw_text' => Str::limit($codeLine.($name !== null ? ' / '.$name : ''), 250, ''),
            'flag' => null,
            'flag_note' => null,
        ];
    }

    /**
     * Bỏ dòng giống hệt dòng trước (cùng tên, số, size): thường do hai ảnh chụp nối tiếp chồng lên nhau.
     * Khác tên mà cùng số thì giữ lại để báo trùng số.
     *
     * @param  list<RosterRow>  $rows
     * @return list<RosterRow>
     */
    private function dropExactDuplicates(array $rows): array
    {
        $seen = [];
        $kept = [];

        foreach ($rows as $row) {
            if ($row['number'] === null && $row['print_name'] === null) {
                $kept[] = $row;

                continue;
            }

            $key = implode('|', [SpreadsheetReader::normalize((string) $row['print_name']), $row['number'], $row['size']]);

            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $kept[] = $row;
            }
        }

        return $kept;
    }

    /**
     * @param  list<string>  $sizes
     * @return RosterRow
     */
    private function parseLine(string $raw, array $sizes, bool $hasGoalkeeper, bool $numberRequired): array
    {
        $tokens = preg_split('/[\s\-–—,;|\/.]+/u', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $number = null;
        $size = null;
        $role = null;
        $nameParts = [];
        $removedNicknames = [];

        $normalizedSizes = array_map(fn (string $s): string => Str::upper($s), $sizes);

        foreach ($tokens as $index => $token) {
            $upper = Str::upper($token);
            $lower = Str::lower($token);

            if ($number === null && preg_match('/^\d{1,2}$/', $token)) {
                $number = $token;

                continue;
            }

            if ($size === null && $index > 0 && ($matched = $this->matchSize($upper, $normalizedSizes)) !== null) {
                $size = $matched;

                continue;
            }

            if ($hasGoalkeeper && in_array($lower, self::GOALKEEPER_WORDS, true)) {
                $role = 'goalkeeper';

                continue;
            }

            if ($index > 0 && in_array($lower, self::NICKNAME_WORDS, true)) {
                $removedNicknames[] = $token;

                continue;
            }

            $nameParts[] = $token;
        }

        $displayName = $nameParts ? implode(' ', $nameParts) : null;

        [$flag, $note] = match (true) {
            $size === null => $this->missingSizeFlag($displayName),
            $number === null && $numberRequired => ['missing_number', 'Thiếu số áo.'],
            $removedNicknames !== [] => ['name_cleaned', 'Đã bỏ chữ “'.implode(' ', $removedNicknames).'” khỏi tên in. Sửa nếu bạn muốn giữ.'],
            $role === 'goalkeeper' => ['role_detected', 'Hiểu là thủ môn, sẽ dùng màu áo thủ môn.'],
            default => [null, null],
        };

        return [
            'print_name' => $displayName !== null ? Str::upper($displayName) : null,
            'number' => $number,
            'size' => $size,
            'role' => $role,
            'gender' => null,
            'height_cm' => null,
            'weight_kg' => null,
            'raw_text' => Str::limit($raw, 250, ''),
            'flag' => $flag,
            'flag_note' => $note,
        ];
    }

    /**
     * Đọc danh sách từ file Excel/CSV. Có dòng tiêu đề thì ghép theo tên cột,
     * không có thì hiểu theo thứ tự: tên in, số áo, size, chiều cao, cân nặng.
     *
     * @return list<RosterRow>
     */
    public function parseSpreadsheet(string $path, string $extension, Sport $sport): array
    {
        $rows = $this->reader->rows($path, $extension);
        $keyed = $this->reader->keyByHeaders($rows, self::SPREADSHEET_HEADERS)
            ?? array_map(fn (array $row): array => [
                'line' => $row['line'],
                'data' => array_combine(
                    self::POSITIONAL_COLUMNS,
                    array_pad(array_slice($row['cells'], 0, count(self::POSITIONAL_COLUMNS)), count(self::POSITIONAL_COLUMNS), null),
                ),
                'raw' => $this->reader->rawText($row['cells']),
            ], $rows);

        $parsed = [];

        foreach ($keyed as $row) {
            if (array_filter($row['data'], fn (?string $value): bool => $value !== null) === []) {
                continue;
            }

            $parsed[] = $this->parseColumns($row['data'], $row['raw'], $sport);
        }

        return $this->flagDuplicateNumbers($parsed);
    }

    /**
     * Danh sách đã tách sẵn theo cột (GeminiRosterReader đọc từ ảnh/video): chuẩn hoá và gắn cờ như dòng Excel.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<RosterRow>
     */
    public function parseRows(array $rows, Sport $sport): array
    {
        $parsed = [];

        foreach ($rows as $row) {
            $data = [];

            foreach (['print_name', 'number', 'size', 'role'] as $column) {
                $value = is_scalar($row[$column] ?? null) ? trim((string) $row[$column]) : '';
                $data[$column] = $value !== '' ? $value : null;
            }

            if (array_filter($data, fn (?string $value): bool => $value !== null) === []) {
                continue;
            }

            $raw = is_string($row['raw'] ?? null) && trim($row['raw']) !== ''
                ? trim($row['raw'])
                : implode(' - ', array_filter($data, fn (?string $value): bool => $value !== null));

            $parsed[] = $this->parseColumns($data, Str::limit($raw, 250, ''), $sport);
        }

        return $this->flagDuplicateNumbers($this->dropExactDuplicates($parsed));
    }

    /**
     * Một dòng đã tách sẵn theo cột: chỉ chuẩn hoá giá trị, không đoán như khi dán chữ.
     *
     * @param  array<string, string|null>  $data
     * @return RosterRow
     */
    private function parseColumns(array $data, string $raw, Sport $sport): array
    {
        $sizes = array_values(array_map(fn (string $s): string => Str::upper($s), $sport->setting('sizes', ['S', 'M', 'L', 'XL', '2XL', '3XL'])));
        $numberRequired = (bool) $sport->setting('number.required', true);

        $name = isset($data['print_name']) ? trim((string) preg_replace('/\s+/u', ' ', $data['print_name'])) : '';
        $number = isset($data['number']) && preg_match('/^\d{1,3}$/', $data['number']) ? $data['number'] : null;
        $sizeCell = $data['size'] ?? null;
        $size = $sizeCell !== null ? $this->matchSize(Str::upper(str_replace(' ', '', $sizeCell)), $sizes) : null;
        $role = $this->matchOption($data['role'] ?? null, $sport->setting('roles'));
        $gender = $this->matchOption($data['gender'] ?? null, $sport->setting('gender'));

        [$flag, $note] = match (true) {
            $size === null && $sizeCell !== null => ['missing_size', 'Size “'.$sizeCell.'” không có trong bảng size. Chọn lại size.'],
            $size === null => $this->missingSizeFlag($name !== '' ? $name : null),
            $number === null && $numberRequired => ['missing_number', isset($data['number']) ? 'Số áo “'.$data['number'].'” không hợp lệ.' : 'Thiếu số áo.'],
            default => [null, null],
        };

        return [
            'print_name' => $name !== '' ? Str::limit(Str::upper($name), 60, '') : null,
            'number' => $number,
            'size' => $size,
            'role' => $role,
            'gender' => $gender,
            'height_cm' => $this->intBetween($data['height_cm'] ?? null, 50, 250),
            'weight_kg' => $this->intBetween($data['weight_kg'] ?? null, 10, 250),
            'raw_text' => $raw,
            'flag' => $flag,
            'flag_note' => $note,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function missingSizeFlag(?string $name): array
    {
        return ['missing_size', 'Thiếu size. Chọn size cho '.($name ?? 'người này').' để tiếp tục.'];
    }

    /**
     * Khớp ô với mã hoặc tên hiển thị trong cấu hình môn ("Thủ môn" hay "goalkeeper" đều ra goalkeeper).
     */
    private function matchOption(?string $value, mixed $options): ?string
    {
        if ($value === null || ! is_array($options)) {
            return null;
        }

        $needle = SpreadsheetReader::normalize($value);

        foreach ($options as $code => $label) {
            if ($needle === SpreadsheetReader::normalize((string) $code) || $needle === SpreadsheetReader::normalize((string) $label)) {
                return (string) $code;
            }
        }

        return null;
    }

    private function intBetween(?string $value, int $min, int $max): ?int
    {
        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        $number = (int) round((float) $value);

        return $number >= $min && $number <= $max ? $number : null;
    }

    /**
     * Nhận cả cách viết "xxl" là 2XL, "xxxl" là 3XL.
     *
     * @param  list<string>  $sizes
     */
    private function matchSize(string $token, array $sizes): ?string
    {
        $aliases = ['XXL' => '2XL', 'XXXL' => '3XL'];
        $token = $aliases[$token] ?? $token;

        return in_array($token, $sizes, true) ? $token : null;
    }

    /**
     * Đánh dấu trùng số áo (chỉ ghi đè khi dòng chưa có lỗi nặng hơn).
     *
     * @param  list<RosterRow>  $rows
     * @return list<RosterRow>
     */
    private function flagDuplicateNumbers(array $rows): array
    {
        $firstByNumber = [];

        foreach ($rows as $index => $row) {
            if ($row['number'] === null) {
                continue;
            }

            if (! isset($firstByNumber[$row['number']])) {
                $firstByNumber[$row['number']] = $index;

                continue;
            }

            if (in_array($row['flag'], ['missing_size', 'missing_number'], true)) {
                continue;
            }

            $first = $rows[$firstByNumber[$row['number']]];
            $rows[$index]['flag'] = 'duplicate_number';
            $rows[$index]['flag_note'] = 'Trùng số '.$row['number'].' với '.Str::title(Str::lower((string) $first['print_name'])).'. Đổi số của một người.';
        }

        return $rows;
    }
}
