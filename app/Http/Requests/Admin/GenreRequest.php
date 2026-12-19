<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GenreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaff();
    }

    protected function prepareForValidation(): void
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $this->input('name')));
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'name' => $name,
            'slug' => $slug === '' ? Str::slug($name) : Str::lower($slug),
        ]);
    }

    public function rules(): array
    {
        $genre = $this->route('genre');

        return [
            'name' => ['required', 'string', 'min:2', 'max:60', Rule::unique('genres', 'name')->ignore($genre?->id)],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('genres', 'slug')->ignore($genre?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A genre with this name already exists.',
            'slug.unique' => 'A genre already uses this slug.',
            'slug.regex' => 'Use lowercase letters, numbers and single dashes only.',
        ];
    }
}
