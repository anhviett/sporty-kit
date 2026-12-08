<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Các trang chính sách (/policies/{policy}). Nội dung viết bằng Markdown trong resources/policies để shop tự sửa.
 *
 * Trong file có thể dùng các chỗ thay thế: {shop} tên shop, {zalo} số Zalo, {deposit} phần trăm cọc.
 */
class PolicyController extends Controller
{
    /** @var array<string, string> slug => tiêu đề */
    public const PAGES = [
        'returns' => 'Chính sách đổi trả',
        'shipping' => 'Giao hàng và thanh toán',
        'privacy' => 'Chính sách bảo mật',
        'terms' => 'Điều khoản dịch vụ',
    ];

    public function show(string $policy): Response
    {
        $markdown = strtr((string) file_get_contents(resource_path("policies/{$policy}.md")), [
            '{shop}' => (string) config('shop.name'),
            '{zalo}' => (string) (config('shop.zalo_phone') ?: 'số Zalo ở chân trang'),
            '{deposit}' => (string) round((float) config('shop.deposit_rate') * 100),
        ]);

        return Inertia::render('Policies/Show', [
            'slug' => $policy,
            'title' => self::PAGES[$policy],
            'html' => Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            'pages' => collect(self::PAGES)
                ->map(fn (string $title, string $slug): array => ['slug' => $slug, 'title' => $title])
                ->values()
                ->all(),
        ]);
    }
}
