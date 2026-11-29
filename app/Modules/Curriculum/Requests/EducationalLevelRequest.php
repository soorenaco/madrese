<?php

namespace App\Modules\Curriculum\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EducationalLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // اعمال دسترسی در سطح middleware کنترلر انجام می‌شود
    }

    public function rules(): array
    {
        return [
            'title'          => ['required', 'string', 'max:100'],
            'code'           => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'requires_field' => ['sometimes', 'boolean'],
            'sort_order'     => ['sometimes', 'integer', 'min:0'],
            'status'         => ['sometimes', 'in:active,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'          => 'عنوان مقطع الزامی است.',
            'title.max'               => 'عنوان نباید بیشتر از ۱۰۰ کاراکتر باشد.',
            'code.required'           => 'کد مقطع الزامی است.',
            'code.regex'              => 'کد فقط شامل حروف کوچک انگلیسی، عدد و زیرخط باشد.',
            'requires_field.boolean'  => 'وضعیت نیازمندی به رشته باید true یا false باشد.',
            'sort_order.integer'      => 'ترتیب باید عدد صحیح باشد.',
            'status.in'               => 'وضعیت باید active یا archived باشد.',
        ];
    }
}
