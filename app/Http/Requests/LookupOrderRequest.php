<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Đội trưởng mất link /q: nhập số điện thoại lúc đặt và/hoặc mã đơn (DH0012, #0012 hay 12 đều được).
 */
class LookupOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'required_without:code', 'string', 'regex:/^(0|\+84)[0-9 .]{8,12}$/'],
            'code' => ['nullable', 'required_without:phone', 'string', 'max:20', 'regex:/\d/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required_without' => 'Nhập số điện thoại hoặc mã đơn, một trong hai là đủ.',
            'phone.regex' => 'Số điện thoại chưa đúng, ví dụ 0901 234 567.',
            'code.required_without' => 'Hoặc nhập mã đơn, ví dụ DH0012.',
            'code.regex' => 'Mã đơn có chữ số, ví dụ DH0012.',
        ];
    }
}
