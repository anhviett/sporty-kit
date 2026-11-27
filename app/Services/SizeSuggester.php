<?php

namespace App\Services;

use App\Models\Sport;

/**
 * Gợi ý size từ chiều cao, cân nặng theo bảng size (config('shop.size_chart') hoặc sports.config.size_chart).
 * Trang tự điền tính lại cùng công thức ở trình duyệt để gợi ý ngay khi gõ.
 *
 * @phpstan-type SizeChartRow array{size: string, height: int, weight: int}
 */
class SizeSuggester
{
    /**
     * Các dòng bảng size thuộc môn này, từ nhỏ tới lớn.
     *
     * @return list<SizeChartRow>
     */
    public function chart(Sport $sport): array
    {
        $chart = $sport->setting('size_chart', config('shop.size_chart'));
        $sizes = $sport->setting('sizes', []);
        $rows = [];

        foreach (is_array($chart) ? $chart : [] as $row) {
            if (! is_array($row) || ! isset($row['size'], $row['height'], $row['weight'])) {
                continue;
            }

            if (is_array($sizes) && $sizes !== [] && ! in_array($row['size'], $sizes, true)) {
                continue;
            }

            $rows[] = ['size' => (string) $row['size'], 'height' => (int) $row['height'], 'weight' => (int) $row['weight']];
        }

        return $rows;
    }

    /**
     * Size vừa cả chiều cao lẫn cân nặng; lệch nhau thì lấy size lớn hơn. Không có số đo thì trả null.
     */
    public function suggest(Sport $sport, ?int $heightCm, ?int $weightKg): ?string
    {
        $chart = $this->chart($sport);

        if ($chart === [] || ($heightCm === null && $weightKg === null)) {
            return null;
        }

        $rank = max(
            $heightCm === null ? 0 : $this->firstFitting($chart, 'height', $heightCm),
            $weightKg === null ? 0 : $this->firstFitting($chart, 'weight', $weightKg),
        );

        return $chart[$rank]['size'];
    }

    /**
     * @param  list<SizeChartRow>  $chart
     * @param  'height'|'weight'  $field
     */
    private function firstFitting(array $chart, string $field, int $value): int
    {
        foreach ($chart as $index => $row) {
            if ($value <= $row[$field]) {
                return $index;
            }
        }

        return count($chart) - 1;
    }
}
