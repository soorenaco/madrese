<?php

namespace App\Modules\Curriculum\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grade_id'   => ['required', 'uuid', 'exists:grades,id'],
            'field_id'   => ['nullable', 'uuid', 'exists:fields,id'],
            'title'      => ['required', 'string', 'max:100'],
            'code'       => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'status'     => ['sometimes', 'in:active,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'grade_id.required' => 'انتخاب پایه الزامی است.',
            'grade_id.exists'   => 'پایه انتخاب‌شده معتبر نیست.',
            'field_id.exists'   => 'رشته انتخاب‌شده معتبر نیست.',
            'title.required'    => 'عنوان درس الزامی است.',
            'code.required'     => 'کد درس الزامی است.',
            'code.regex'        => 'کد فقط شامل حروف کوچک انگلیسی، عدد و زیرخط باشد.',
        ];
    }
}
