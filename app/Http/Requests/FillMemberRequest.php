<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Models\OrderMember;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Thành viên tự điền qua link chung của đội (/d/{fill_token}).
 * Bắt buộc đủ size và số (nếu môn cần số), không cho lấy số đã có người dùng.
 */
class FillMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'print_name' => Str::upper(trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('print_name')))),
            'number' => filled($this->input('number')) ? trim((string) $this->input('number')) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');
        /** @var OrderMember|null $member */
        $member = $this->route('member');
        $sport = $order->sport;

        return [
            'print_name' => ['required', 'string', 'max:30'],
            'number' => [
                Rule::requiredIf((bool) $sport->setting('number.required', true)),
                'nullable',
                'regex:/^\d{1,2}$/',
                Rule::unique('order_members', 'number')->where('order_id', $order->id)->ignore($member?->id),
            ],
            'height_cm' => ['nullable', 'integer', 'between:100,230'],
            'weight_kg' => ['nullable', 'integer', 'between:20,200'],
            'size' => ['required', Rule::in($sport->setting('sizes', []))],
            'role' => ['nullable', Rule::in(array_keys($sport->setting('roles') ?? []))],
            'gender' => ['nullable', Rule::in(array_keys($sport->setting('gender') ?? []))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number.unique' => 'Số :input đã có người lấy. Chọn số khác.',
            'number.regex' => 'Số áo từ 0 tới 99.',
            'size.required' => 'Chọn size áo.',
            'size.in' => 'Chọn size trong bảng.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'print_name' => 'tên in',
            'number' => 'số áo',
            'height_cm' => 'chiều cao',
            'weight_kg' => 'cân nặng',
            'size' => 'size',
            'role' => 'vị trí',
            'gender' => 'giới tính',
        ];
    }
}
