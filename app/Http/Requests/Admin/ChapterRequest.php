<?php

namespace App\Http\Requests\Admin;

use App\Models\Chapter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaff();
    }

    public function rules(): array
    {
        $chapter = $this->route('chapter');
        $mangaId = $chapter instanceof Chapter ? $chapter->manga_id : $this->route('manga')?->id;

        return [
            'number' => [
                'required', 'numeric', 'min:0', 'max:999999.99', 'regex:/^\d{1,6}(\.\d{1,2})?$/',
                Rule::unique('chapters', 'number')->where('manga_id', $mangaId)->ignore($chapter?->id),
            ],
            'title' => ['nullable', 'string', 'max:200'],
            'synopsis' => ['nullable', 'string', 'max:2000'],
            'release_date' => ['nullable', 'date', 'after:1900-01-01', 'before:2100-01-01'],
            'status' => ['required', Rule::in(array_keys(Chapter::STATUSES))],
        ];
    }

    public function messages(): array
    {
        return [
            'number.required' => 'Enter the chapter number.',
            'number.regex' => 'Use a number like 12 or 12.5 (up to two decimals).',
            'number.unique' => 'This manga already has a chapter with that number.',
        ];
    }
}
