<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderMember;
use Barryvdh\DomPDF\PDF;
use Dompdf\Adapter\CPDF;
use Dompdf\FontMetrics;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Tạo file PDF cho xưởng từ danh sách đã chốt của một đơn:
 * trang tổng hợp theo size, bản in tên (nhiều tên một trang) và bản in số (mỗi số một trang),
 * chữ đúng chiều cao thật theo config('shop.print').
 *
 * @phpstan-type PrintRow array{index: int, name: string|null, number: string|null, size: string, role: string|null, height_cm: int|null, weight_kg: int|null}
 * @phpstan-type PrintText array{index: int, text: string, size: string, name: string|null, number: string|null, font_pt: float, lift_pt: float, height_cm: float, shrunk: bool}
 */
class PrintSheetBuilder
{
    /** Font có đủ dấu tiếng Việt, đi kèm dompdf. */
    public const string FONT_FAMILY = 'DejaVu Sans';

    /** Chiều cao chữ in hoa / chữ số so với cỡ chữ của DejaVu Sans Bold (1493 / 2048). */
    private const float CAP_HEIGHT_RATIO = 0.729;

    private const float POINTS_PER_CM = 72 / 2.54;

    /**
     * Khoảng từ mép trên khung chữ tới đỉnh chữ hoa trong dompdf, so với cỡ chữ (đo trên bản render).
     * Dùng để kéo khung chữ lên cho đỉnh chữ nằm đúng vị trí đã tính.
     */
    private const float GLYPH_TOP_RATIO = 0.293;

    /** Chỗ chừa phía trên / dưới tên cho dấu tiếng Việt ("Ễ", "Ộ"), so với chiều cao chữ hoa. */
    private const float NAME_ACCENT_ABOVE = 0.45;

    private const float NAME_ACCENT_BELOW = 0.25;

    /** Phần chú thích phía trên mỗi tên / số (cm). */
    public const float CAPTION_CM = 1.2;

    /** Khoảng trống giữa hai tên trên cùng một trang (cm). */
    private const float NAME_GAP_CM = 0.5;

    /** Nhãn nhóm cho người chưa có size (không xảy ra khi đơn đã chốt qua web, nhưng admin có thể sửa tay). */
    private const string NO_SIZE = 'Chưa có size';

    public function build(Order $order): PDF
    {
        $order->loadMissing(['team', 'sport', 'items.template', 'items.fabric']);

        $config = config('shop.print');
        $pdf = app('dompdf.wrapper');
        $pdf->setPaper($config['paper'], $config['orientation']);

        $metrics = $pdf->getDomPDF()->getFontMetrics();
        [$pageWidthPt, $pageHeightPt] = $this->pageSizePt($config['paper'], $config['orientation']);
        $usableWidthPt = $pageWidthPt - 2 * $config['margin_cm'] * self::POINTS_PER_CM;
        $usableHeightCm = $pageHeightPt / self::POINTS_PER_CM - 2 * $config['margin_cm'];
        $nameAboveCm = $config['name_height_cm'] * self::NAME_ACCENT_ABOVE;
        $nameSlotCm = self::CAPTION_CM + $nameAboveCm + $config['name_height_cm'] * (1 + self::NAME_ACCENT_BELOW) + self::NAME_GAP_CM;

        $rows = $this->rows($order);
        $sizes = $this->sizeOrder($order, $rows);
        $roles = $order->sport->setting('roles') ?? [];

        return $pdf->loadView('pdf.print-sheet', [
            'order' => $order,
            'item' => $order->items->firstWhere('kind', 'main') ?? $order->items->first(),
            'bundles' => $order->sport->bundles(),
            'roles' => is_array($roles) ? $roles : [],
            'groups' => $rows->groupBy('size')->sortBy(fn (Collection $group, string $size): int => (int) array_search($size, $sizes, true)),
            'sizeCounts' => collect($sizes)->mapWithKeys(fn (string $size): array => [$size => $rows->where('size', $size)->count()]),
            'total' => $rows->count(),
            'names' => $this->texts($rows, 'name', $config['name_height_cm'], $usableWidthPt, $metrics),
            'namesPerPage' => max(1, (int) floor($usableHeightCm / $nameSlotCm)),
            'nameSlotCm' => round($nameSlotCm, 2),
            'nameTopCm' => round(self::CAPTION_CM + $nameAboveCm, 2),
            'numbers' => $this->texts($rows, 'number', $config['number_height_cm'], $usableWidthPt, $metrics),
            'numberTopCm' => round(max(self::CAPTION_CM + 0.5, ($usableHeightCm - $config['number_height_cm']) / 2), 2),
            'config' => $config,
            'usableHeightCm' => round($usableHeightCm, 2),
            'captionCm' => self::CAPTION_CM,
            'fontFamily' => self::FONT_FAMILY,
            'shopName' => config('shop.name'),
        ]);
    }

    public function filename(Order $order): string
    {
        $order->loadMissing('team');

        return 'in-'.Str::lower((string) $order->code).'-'.Str::slug((string) $order->team?->name).'.pdf';
    }

    /**
     * Danh sách in theo thứ tự size của môn, trong mỗi size xếp theo số áo rồi tên.
     *
     * @return Collection<int, PrintRow>
     */
    private function rows(Order $order): Collection
    {
        $sizes = $this->sportSizes($order);

        return $order->members()->get()
            ->sortBy([
                fn (OrderMember $a, OrderMember $b): int => $this->sizeRank($a->size, $sizes) <=> $this->sizeRank($b->size, $sizes),
                fn (OrderMember $a, OrderMember $b): int => [$a->number === null, (int) $a->number, $a->number] <=> [$b->number === null, (int) $b->number, $b->number],
                fn (OrderMember $a, OrderMember $b): int => strcmp((string) $a->print_name, (string) $b->print_name),
            ])
            ->values()
            ->map(fn (OrderMember $member, int $index): array => [
                'index' => $index + 1,
                'name' => filled($member->print_name) ? (string) $member->print_name : null,
                'number' => filled($member->number) ? (string) $member->number : null,
                'size' => filled($member->size) ? (string) $member->size : self::NO_SIZE,
                'role' => $member->role,
                'height_cm' => $member->height_cm,
                'weight_kg' => $member->weight_kg,
            ]);
    }

    /**
     * Size của môn, thêm các size lạ trong danh sách (admin nhập tay) và nhóm chưa có size ở cuối.
     *
     * @param  Collection<int, PrintRow>  $rows
     * @return list<string>
     */
    private function sizeOrder(Order $order, Collection $rows): array
    {
        $used = $rows->pluck('size')->unique();
        $sizes = array_values(array_filter($this->sportSizes($order), fn (string $size): bool => $used->contains($size)));
        $extra = $used->reject(fn (string $size): bool => in_array($size, $sizes, true) || $size === self::NO_SIZE)->sort()->values()->all();

        return [...$sizes, ...$extra, ...($used->contains(self::NO_SIZE) ? [self::NO_SIZE] : [])];
    }

    /**
     * @return list<string>
     */
    private function sportSizes(Order $order): array
    {
        $sizes = $order->sport->setting('sizes', ['S', 'M', 'L', 'XL', '2XL', '3XL']);

        return array_values(array_map(strval(...), is_array($sizes) ? $sizes : []));
    }

    /**
     * @param  list<string>  $sizes
     */
    private function sizeRank(?string $size, array $sizes): int
    {
        if (blank($size)) {
            return PHP_INT_MAX;
        }

        $rank = array_search($size, $sizes, true);

        return $rank === false ? count($sizes) : $rank;
    }

    /**
     * Cỡ chữ cho từng tên / số để chữ cao đúng $heightCm; quá rộng thì thu nhỏ cho vừa khổ giấy.
     *
     * @param  Collection<int, PrintRow>  $rows
     * @param  'name'|'number'  $field
     * @return list<PrintText>
     */
    private function texts(Collection $rows, string $field, float $heightCm, float $maxWidthPt, FontMetrics $metrics): array
    {
        $font = $metrics->getFont(self::FONT_FAMILY, 'bold');

        return array_values($rows
            ->filter(fn (array $row): bool => $row[$field] !== null)
            ->map(function (array $row) use ($field, $heightCm, $maxWidthPt, $metrics, $font): array {
                $text = (string) $row[$field];
                $fontPt = $heightCm * self::POINTS_PER_CM / self::CAP_HEIGHT_RATIO;
                $widthPt = $metrics->getTextWidth($text, $font, $fontPt);
                $shrunk = $widthPt > $maxWidthPt;

                if ($shrunk) {
                    $fontPt *= $maxWidthPt / $widthPt;
                }

                return [
                    'index' => $row['index'],
                    'text' => $text,
                    'size' => $row['size'],
                    'name' => $row['name'],
                    'number' => $row['number'],
                    'font_pt' => round($fontPt, 2),
                    'lift_pt' => round($fontPt * self::GLYPH_TOP_RATIO, 2),
                    'height_cm' => round($fontPt * self::CAP_HEIGHT_RATIO / self::POINTS_PER_CM, 1),
                    'shrunk' => $shrunk,
                ];
            })
            ->all());
    }

    /**
     * @return array{0: float, 1: float} [rộng, cao] theo point
     */
    private function pageSizePt(string $paper, string $orientation): array
    {
        [, , $width, $height] = CPDF::$PAPER_SIZES[Str::lower($paper)] ?? CPDF::$PAPER_SIZES['a3'];
        $short = min($width, $height);
        $long = max($width, $height);

        return $orientation === 'landscape' ? [$long, $short] : [$short, $long];
    }
}
