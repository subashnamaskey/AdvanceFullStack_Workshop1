<?php

namespace App\Http\Requests\Course;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'duration' => ['required', 'integer', 'min:1', 'max:520'],
            'fee' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'difficulty' => ['required', 'in:Easy,Medium,Hard'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($this->user()?->role === 'admin') {
            $course = $this->route('course');
            $uniqueCode = 'unique:courses,code'.($course instanceof \App\Models\Course ? ','.$course->id : '');
            $rules['code'] = ['nullable', 'string', 'max:50', $uniqueCode];
        }

        return $rules;
    }
}
