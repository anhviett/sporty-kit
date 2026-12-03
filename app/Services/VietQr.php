<?php

namespace App\Services;

/**
 * Tạo link ảnh mã VietQR (img.vietqr.io) để khách quét bằng app ngân hàng:
 * số tài khoản, số tiền và nội dung chuyển khoản được điền sẵn.
 */
class VietQr
{
    private const string BASE_URL = 'https://img.vietqr.io/image/';

    /**
     * Link ảnh QR, null khi shop chưa cấu hình mã ngân hàng hoặc số tài khoản.
     */
    public function imageUrl(?int $amount, string $content): ?string
    {
        $bankId = config('shop.bank.bin');
        $account = config('shop.bank.account');

        if (blank($bankId) || blank($account)) {
            return null;
        }

        $query = array_filter([
            'amount' => $amount !== null && $amount > 0 ? $amount : null,
            'addInfo' => $content,
            'accountName' => config('shop.bank.holder'),
        ], fn (mixed $value): bool => filled($value));

        return self::BASE_URL.rawurlencode($bankId.'-'.$account.'-compact2').'.png?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
