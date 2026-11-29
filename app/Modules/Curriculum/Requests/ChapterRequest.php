<?php

namespace App\Modules\Curriculum\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject_id'  => ['required', 'uuid', 'exists:subjects,id'],
            'title'       => ['required', 'string', 'max:150'],
            'number'      => ['required', 'integer', 'min:1', 'max:999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status'      => ['sometimes', 'in:active,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'subject_id.required' => 'انتخاب درس الزامی است.',
            'subject_id.exists'   => 'درس انتخاب‌شده معتبر نیست.',
            'title.required'      => 'عنوان فصل الزامی است.',
            'title.max'           => 'عنوان فصل نباید بیشتر از ۱۵۰ کاراکتر باشد.',
            'number.required'     => 'شماره فصل الزامی است.',
            'number.integer'      => 'شماره فصل باید عدد صحیح باشد.',
            'number.min'          => 'شماره فصل باید حداقل ۱ باشد.',
            'description.max'     => 'توضیحات نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
        ];
    }
}
