<?php

namespace App\Http\Requests\Admin;

use App\Models\Manga;
use App\Support\ImageStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MangaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $manga = $this->route('manga');

        return $manga instanceof Manga
            ? $this->user()->can('update', $manga)
            : $this->user()->can('create', Manga::class);
    }

    protected function prepareForValidation(): void
    {
        $alt = collect(preg_split('/\r\n|\r|\n/', (string) $this->input('alternative_titles_text', '')))
            ->map(fn ($t) => trim($t))->filter()->unique()->take(20)->values()->all();

        $slug = trim((string) $this->input('slug'));
        $auto = $slug === '';

        $this->merge([
            'alternative_titles' => $alt,
            'slug' => $auto ? $this->uniqueSlug(Str::slug((string) $this->input('title'))) : Str::lower($slug),
            'slug_was_generated' => $auto,
            'genres' => array_values(array_filter((array) $this->input('genres', []), 'is_numeric')),
        ]);
    }

    public function rules(): array
    {
        $manga = $this->route('manga');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required', 'string', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                // Checked against trashed rows too, so restoring a manga can never collide.
                Rule::unique('manga', 'slug')->ignore($manga?->id),
            ],
            'alternative_titles' => ['array', 'max:20'],
            'alternative_titles.*' => ['string', 'max:200'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'author' => ['nullable', 'string', 'max:160'],
            'artist' => ['nullable', 'string', 'max:160'],
            'format' => ['nullable', 'string', 'max:60'],
            'release_year' => ['nullable', 'integer', 'between:1900,'.(now()->year + 1)],
            'status' => ['required', Rule::in(array_keys(Manga::STATUSES))],
            'publication_status' => ['required', Rule::in(array_keys(Manga::PUBLICATION_STATUSES))],
            'genres' => ['array', 'max:12'],
            'genres.*' => ['integer', 'exists:genres,id'],
            'cover' => ImageStore::rules(config('reed.uploads.cover_max_kb')),
            'banner' => ImageStore::rules(config('reed.uploads.banner_max_kb')),
            'remove_cover' => ['boolean'],
            'remove_banner' => ['boolean'],
            'metadata_source' => ['nullable', 'url:http,https', 'max:500'],
            'metadata_verification_status' => ['required', Rule::in(array_keys(Manga::VERIFICATION_STATUSES))],
            'metadata_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Give the manga a title.',
            'slug.regex' => 'Use lowercase letters, numbers and single dashes only (for example "solo-leveling").',
            'slug.unique' => 'Another manga (possibly one in the trash) already uses this slug.',
            'release_year.between' => 'Enter a year between 1900 and '.(now()->year + 1).'.',
            'cover.max' => 'The cover must be '.(config('reed.uploads.cover_max_kb') / 1024).' MB or smaller.',
            'banner.max' => 'The banner must be '.(config('reed.uploads.banner_max_kb') / 1024).' MB or smaller.',
            'cover.mimes' => 'Upload the cover as JPG, PNG or WebP.',
            'banner.mimes' => 'Upload the banner as JPG, PNG or WebP.',
            'metadata_source.url' => 'Enter a full link starting with https:// or http://.',
        ];
    }

    private function uniqueSlug(string $base): string
    {
        $base = $base !== '' ? mb_substr($base, 0, 200) : 'manga';
        $ignore = $this->route('manga')?->id;
        $slug = $base;
        $i = 2;
        while (Manga::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
