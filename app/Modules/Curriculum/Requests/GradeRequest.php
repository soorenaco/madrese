<?php

namespace App\Modules\Curriculum\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'educational_level_id' => ['required', 'uuid', 'exists:educational_levels,id'],
            'title'                => ['required', 'string', 'max:100'],
            'code'                 => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'sort_order'           => ['sometimes', 'integer', 'min:0'],
            'status'               => ['sometimes', 'in:active,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'educational_level_id.required' => 'انتخاب مقطع الزامی است.',
            'educational_level_id.exists'   => 'مقطع انتخاب‌شده معتبر نیست.',
            'title.required'                => 'عنوان پایه الزامی است.',
            'code.required'                 => 'کد پایه الزامی است.',
            'code.regex'                    => 'کد فقط شامل حروف کوچک انگلیسی، عدد و زیرخط باشد.',
        ];
    }
}
