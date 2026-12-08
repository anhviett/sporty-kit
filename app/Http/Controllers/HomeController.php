<?php

namespace App\Http\Controllers;

use App\Models\PriceTier;
use App\Models\Sport;
use App\Models\Template;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /** Số mẫu hiện ở phần "Mẫu áo nổi bật". */
    private const FEATURED_LIMIT = 8;

    /** Mẫu tạo trong số ngày này được gắn nhãn "Mới". */
    private const NEW_FOR_DAYS = 30;

    /**
     * Trang chủ: mẫu áo nổi bật và dữ liệu cho thanh ước tính giá nhanh.
     */
    public function index(): Response
    {
        $sports = Sport::query()->with('priceTiers')->orderBy('id')->get();
        $lowestPriceBySport = PriceTier::lowestPriceBySport();

        $featured = Template::query()
            ->with('sport')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(self::FEATURED_LIMIT)
            ->get()
            ->map(fn (Template $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'color' => $template->displayColor(),
                'image' => $template->image_path ? Storage::disk('public')->url($template->image_path) : null,
                'sport' => $template->sport->code,
                'sportName' => $template->sport->name,
                'price' => $lowestPriceBySport->get($template->sport_id),
                'isNew' => $template->created_at?->greaterThanOrEqualTo(now()->subDays(self::NEW_FOR_DAYS)) ?? false,
            ]);

        return Inertia::render('Home', [
            'featured' => $featured,
            'sports' => $sports->map(fn (Sport $sport): array => [
                'code' => $sport->code,
                'name' => $sport->name,
                'bundles' => collect($sport->bundles())
                    ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                    ->values(),
                'tiers' => $this->tiersByBundle($sport->priceTiers),
            ]),
        ]);
    }

    /**
     * Bậc giá theo gói, sắp tăng dần theo số lượng tối thiểu.
     *
     * @param  Collection<int, PriceTier>  $tiers
     * @return Collection<string, array<int, array{min: int, price: int|null}>>
     */
    private function tiersByBundle(Collection $tiers): Collection
    {
        return $tiers
            ->sortBy('min_qty')
            ->groupBy('bundle')
            ->map(fn (Collection $group): array => $group
                ->map(fn (PriceTier $tier): array => ['min' => $tier->min_qty, 'price' => $tier->unit_price])
                ->values()
                ->all());
    }
}
