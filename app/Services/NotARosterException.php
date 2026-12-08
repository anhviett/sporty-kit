<?php

namespace App\Services;

use UnexpectedValueException;

/**
 * Gemini xem ảnh/video và cho biết đây không phải danh sách đội (ảnh người, phong cảnh, ảnh chụp màn hình khác...).
 * $reason là mô tả ngắn bằng tiếng Việt của Gemini về nội dung file, có thể rỗng.
 */
class NotARosterException extends UnexpectedValueException
{
    public function __construct(public readonly string $reason = '')
    {
        parent::__construct('Ảnh/video không phải danh sách đội'.($reason !== '' ? ': '.$reason : ''));
    }
}
