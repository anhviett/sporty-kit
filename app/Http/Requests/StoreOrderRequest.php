<?php

namespace App\Http\Requests;

use App\Models\Template;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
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
            'template_id' => ['required', 'integer', Rule::exists('templates', 'id')->where('is_active', true)],
            'bundle' => ['required', 'string', 'max:30'],
            'fabric_id' => ['nullable', 'integer', Rule::exists('fabrics', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'team' => ['required', 'string', 'max:100'],
            'captain' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(0|\+84)[0-9 .]{8,12}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg,pdf,ai', 'max:10240'],
        ];
    }

    /**
     * Gói (bundle) phải thuộc môn của mẫu đã chọn.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $template = Template::query()->with('sport')->find($this->integer('template_id'));

                if ($template && ! array_key_exists($this->string('bundle')->toString(), $template->sport->bundles())) {
                    $validator->errors()->add('bundle', 'Gói đã chọn không có cho môn này.');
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
            'email.email' => 'Email chưa đúng, ví dụ ten@gmail.com.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'template_id' => 'mẫu áo',
            'bundle' => 'gói',
            'fabric_id' => 'loại vải',
            'quantity' => 'số lượng',
            'team' => 'tên đội',
            'captain' => 'tên đội trưởng',
            'phone' => 'số điện thoại',
            'email' => 'email',
            'due_date' => 'ngày cần áo',
            'logo' => 'logo',
        ];
    }
}
