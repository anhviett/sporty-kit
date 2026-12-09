<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Thông tin shop
    |--------------------------------------------------------------------------
    |
    | Hiển thị trên các trang khách (tên shop, nút "Chat Zalo").
    | Được chia sẻ cho mọi trang Inertia qua HandleInertiaRequests.
    |
    */

    'name' => env('SHOP_NAME', env('APP_NAME', 'Laravel')),

    'zalo_phone' => env('SHOP_ZALO_PHONE'),

    /*
    |--------------------------------------------------------------------------
    | Mạng xã hội
    |--------------------------------------------------------------------------
    |
    | Link trang của shop, hiện ở chân trang. Để trống mạng nào thì nút đó
    | bị ẩn; trống hết thì ẩn luôn cột "Theo dõi".
    |
    */

    'socials' => [
        'Facebook' => env('SHOP_FACEBOOK_URL'),
        'Instagram' => env('SHOP_INSTAGRAM_URL'),
        'TikTok' => env('SHOP_TIKTOK_URL'),
        'YouTube' => env('SHOP_YOUTUBE_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Đặt cọc
    |--------------------------------------------------------------------------
    |
    | Tỉ lệ cọc khi chốt danh sách và tài khoản nhận cọc (hiện ở trang
    | quản lý đơn của đội trưởng). Nội dung chuyển khoản là mã đơn.
    |
    | "bin" là mã ngân hàng theo chuẩn VietQR (vd. 970436 hoặc "vcb" cho
    | Vietcombank), cần cùng số tài khoản để hiện mã QR chuyển khoản.
    | "holder" là tên chủ tài khoản, in dưới mã QR.
    |
    */

    'deposit_rate' => (float) env('SHOP_DEPOSIT_RATE', 0.5),

    'bank' => [
        'name' => env('SHOP_BANK_NAME'),
        'bin' => env('SHOP_BANK_BIN'),
        'account' => env('SHOP_BANK_ACCOUNT'),
        'holder' => env('SHOP_BANK_HOLDER'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Bảng gợi ý size
    |--------------------------------------------------------------------------
    |
    | Dùng ở link tự điền (/d/...): mỗi size mặc vừa tới chiều cao (cm) và
    | cân nặng (kg) này. Lệch nhau thì chọn size lớn hơn. Môn nào cần bảng
    | riêng thì đặt khóa "size_chart" trong sports.config.
    |
    */

    'size_chart' => [
        ['size' => 'S', 'height' => 160, 'weight' => 55],
        ['size' => 'M', 'height' => 167, 'weight' => 62],
        ['size' => 'L', 'height' => 173, 'weight' => 70],
        ['size' => 'XL', 'height' => 178, 'weight' => 78],
        ['size' => '2XL', 'height' => 183, 'weight' => 86],
        ['size' => '3XL', 'height' => 250, 'weight' => 250],
    ],

    /*
    |--------------------------------------------------------------------------
    | File PDF in tên, số
    |--------------------------------------------------------------------------
    |
    | Khổ giấy và chiều cao thật của chữ trên bản in chuyển nhiệt (đo theo
    | chiều cao chữ in hoa / chữ số). Tên hoặc số dài quá khổ sẽ tự thu nhỏ
    | cho vừa và được ghi chú trên bản in.
    |
    */

    'print' => [
        'paper' => env('SHOP_PRINT_PAPER', 'a3'),
        'orientation' => env('SHOP_PRINT_ORIENTATION', 'landscape'),
        'margin_cm' => (float) env('SHOP_PRINT_MARGIN_CM', 1),
        'number_height_cm' => (float) env('SHOP_PRINT_NUMBER_HEIGHT_CM', 20),
        'name_height_cm' => (float) env('SHOP_PRINT_NAME_HEIGHT_CM', 6),
    ],

];
