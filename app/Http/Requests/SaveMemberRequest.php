<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Đội trưởng thêm / sửa một dòng ở trang soát lại.
 * Cho lưu cả khi còn thiếu size hay trùng số (vd đang đổi số giữa hai người): RosterChecker sẽ đánh dấu lại.
 */
class SaveMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('print_name')));

        $this->merge([
            'print_name' => $name !== '' ? Str::upper($name) : null,
            'number' => filled($this->input('number')) ? trim((string) $this->input('number')) : null,
            'size' => filled($this->input('size')) ? $this->input('size') : null,
            'role' => filled($this->input('role')) ? $this->input('role') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');
        $sport = $order->sport;

        return [
            'print_name' => ['nullable', 'string', 'max:30'],
            'number' => ['nullable', 'regex:/^\d{1,2}$/'],
            'size' => ['nullable', Rule::in($sport->setting('sizes', []))],
            'role' => ['nullable', Rule::in(array_keys($sport->setting('roles') ?? []))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number.regex' => 'Số áo từ 0 tới 99.',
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
            'size' => 'size',
            'role' => 'vị trí',
        ];
    }
}
