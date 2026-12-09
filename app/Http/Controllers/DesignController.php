<?php

namespace App\Http\Controllers;

use App\Enums\ColorGroup;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Trang tự thiết kế áo (/design): khách chưa ưng mẫu nào thì tải ảnh áo lên, thêm chữ, số, logo,
 * tải ảnh đã chỉnh về rồi gửi shop qua Zalo. Chưa lưu gì vào đơn.
 */
class DesignController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Design/Show', [
            'colorGroups' => ColorGroup::options(),
        ]);
    }
}
