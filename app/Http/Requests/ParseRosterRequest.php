<?php

namespace App\Http\Requests;

use App\Enums\PrintColor;
use App\Enums\PrintMode;
use App\Services\SpreadsheetReader;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ParseRosterRequest extends FormRequest
{
    /** Định dạng Gemini đọc được. Điện thoại hay gửi ảnh HEIC (iPhone) và video .mov (video/quicktime). */
    public const array IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];

    public const array VIDEO_TYPES = ['video/mp4', 'video/quicktime', 'video/webm', 'video/3gpp'];

    public const int MAX_IMAGES = 10;

    /** 50MB: đủ cho khoảng 60 giây quay màn hình. */
    public const int MAX_FILE_KB = 51200;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'raw' => ['required_without_all:sheet,media', 'nullable', 'string', 'max:20000'],
            'sheet' => ['nullable', 'file', 'extensions:'.implode(',', SpreadsheetReader::EXTENSIONS), 'max:5120'],
            // Ảnh chụp màn hình hoặc một video quay màn hình, đọc bằng Gemini (GeminiRosterReader).
            'media' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'media.*' => ['file', 'mimetypes:'.implode(',', [...self::IMAGE_TYPES, ...self::VIDEO_TYPES]), 'max:'.self::MAX_FILE_KB],
            'source' => ['nullable', 'in:paste'],
            'print_mode' => ['nullable', Rule::enum(PrintMode::class)],
            'print_color' => ['nullable', Rule::enum(PrintColor::class)],
        ];
    }

    /**
     * Mỗi lần chỉ một video (Gemini đọc cả video một lượt; nhiều video thì nên gộp lại thành một lần quay).
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $videos = collect($this->file('media', []))
                    ->filter(fn (UploadedFile $file): bool => in_array($file->getMimeType(), self::VIDEO_TYPES, true));

                if ($videos->count() > 1) {
                    $validator->errors()->add('media', 'Mỗi lần chỉ chọn 1 video. Quay lại một lần, cuộn từ đầu đến cuối danh sách.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'raw.required_without_all' => 'Dán danh sách, tải ảnh/video hoặc chọn file Excel.',
            'media.max' => 'Chọn tối đa '.self::MAX_IMAGES.' ảnh.',
            'media.*.mimetypes' => 'Chỉ nhận ảnh (JPG, PNG, HEIC…) hoặc video (MP4, MOV).',
            'media.*.max' => 'Mỗi file tối đa 50MB. Quay ngắn lại (dưới 60 giây) rồi thử lại.',
            'media.*.uploaded' => 'Tải file lên không được (file quá lớn hoặc mạng yếu). Thử lại.',
            'sheet.extensions' => 'Chỉ nhận file Excel (.xlsx) hoặc .csv.',
            'sheet.max' => 'File tối đa 5MB.',
        ];
    }
}
