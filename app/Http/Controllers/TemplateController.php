<?php

namespace App\Http\Controllers;

use App\Enums\ColorGroup;
use App\Models\Fabric;
use App\Models\PriceTier;
use App\Models\Sport;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TemplateController extends Controller
{
    /**
     * Trang "Mẫu áo": lưới mẫu, lọc theo môn (?mon=football) và màu ở phía trình duyệt.
     */
    public function index(Request $request): Response
    {
        $sports = Sport::query()->orderBy('id')->get();

        $lowestPriceBySport = PriceTier::lowestPriceBySport();

        $templates = Template::query()
            ->with('sport')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Template $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'color' => $template->displayColor(),
                'image' => $this->publicUrl($template->image_path),
                'colorGroups' => $template->color_groups ?? [],
                'sport' => $template->sport->code,
                'price' => $lowestPriceBySport->get($template->sport_id),
            ]);

        return Inertia::render('Templates/Index', [
            'templates' => $templates,
            'sports' => $sports->map(fn (Sport $sport): array => ['code' => $sport->code, 'name' => $sport->name]),
            'colorGroups' => ColorGroup::options(),
            'initialSport' => $request->string('mon')->toString() ?: $sports->first()?->code,
        ]);
    }

    /**
     * Trang chi tiết mẫu: chọn gói, vải, số lượng và xem bảng giá theo bậc.
     */
    public function show(Template $template): Response
    {
        abort_unless($template->is_active, 404);

        $sport = $template->sport;

        $tiersByBundle = PriceTier::query()
            ->where('sport_id', $sport->id)
            ->orderBy('min_qty')
            ->get()
            ->groupBy('bundle')
            ->map(fn (Collection $tiers): array => $this->tierRows($tiers));

        return Inertia::render('Templates/Show', [
            'template' => [
                'id' => $template->id,
                'name' => $template->name,
                'color' => $template->displayColor(),
                'frontImage' => $this->publicUrl($template->image_path),
                'backImage' => $this->publicUrl($template->back_image_path),
                'gallery' => collect($template->gallery_paths ?? [])
                    ->map(fn (string $path): string => $this->publicUrl($path))
                    ->values(),
            ],
            'bundles' => collect($sport->bundles())
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values(),
            'tiersByBundle' => $tiersByBundle,
            'fabrics' => Fabric::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Fabric $fabric): array => [
                    'id' => $fabric->id,
                    'name' => $fabric->name,
                    'extra' => $fabric->extra_price,
                ]),
            'minQty' => (int) (PriceTier::query()->where('sport_id', $sport->id)->min('min_qty') ?? 10),
            'depositRate' => (float) config('shop.deposit_rate'),
        ]);
    }

    /**
     * Đổi các bậc giá thành dòng hiển thị: "10 – 19 bộ", "20 – 39 bộ", "Từ 40 bộ".
     *
     * @param  Collection<int, PriceTier>  $tiers
     * @return array<int, array{from: int, label: string, price: int|null}>
     */
    private function tierRows(Collection $tiers): array
    {
        $tiers = $tiers->values();

        return $tiers->map(function (PriceTier $tier, int $index) use ($tiers): array {
            $next = $tiers->get($index + 1);

            return [
                'from' => $tier->min_qty,
                'label' => $next ? $tier->min_qty.' – '.($next->min_qty - 1).' bộ' : 'Từ '.$tier->min_qty.' bộ',
                'price' => $tier->unit_price,
            ];
        })->all();
    }

    /**
     * Đường dẫn công khai của ảnh đã upload, null nếu chưa có ảnh.
     */
    private function publicUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
