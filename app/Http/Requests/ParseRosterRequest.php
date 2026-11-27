<?php

namespace App\Http\Requests;

use App\Services\SpreadsheetReader;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ParseRosterRequest extends FormRequest
{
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
            'raw' => ['required_without_all:image,sheet', 'nullable', 'string', 'max:20000'],
            'image' => ['required_without_all:raw,sheet', 'nullable', 'image', 'max:10240'],
            'sheet' => ['nullable', 'file', 'extensions:'.implode(',', SpreadsheetReader::EXTENSIONS), 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'raw.required_without_all' => 'Dán danh sách, tải ảnh hoặc chọn file Excel.',
            'sheet.extensions' => 'Chỉ nhận file Excel (.xlsx) hoặc .csv.',
            'sheet.max' => 'File tối đa 5MB.',
        ];
    }
}
