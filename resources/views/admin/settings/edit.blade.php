@extends('admin.layout', ['title' => 'Site settings', 'crumbs' => [['Site settings', null]]])

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" novalidate data-dirty-form style="max-width: 900px">
    @csrf @method('PUT')

    <section class="card" aria-labelledby="idHeading">
        <div class="card-head"><h2 id="idHeading">Site identity</h2></div>
        <div class="form-row">
            <div class="field @error('site_name') has-error @enderror">
                <label for="site_name">Site name<span class="req" aria-hidden="true">*</span></label>
                <input class="input" id="site_name" name="site_name" value="{{ old('site_name', $values['site_name']) }}" required maxlength="40">
                @error('site_name')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="field @error('site_tagline') has-error @enderror">
                <label for="site_tagline">Tagline</label>
                <input class="input" id="site_tagline" name="site_tagline" value="{{ old('site_tagline', $values['site_tagline']) }}" maxlength="160">
                <p class="hint">Used as the page description for search engines.</p>
                @error('site_tagline')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="field @error('site_description') has-error @enderror">
            <label for="site_description">Footer description <span class="counter" data-counter-for="site_description"></span></label>
            <textarea class="textarea" id="site_description" name="site_description" maxlength="500" data-counter="500" rows="3">{{ old('site_description', $values['site_description']) }}</textarea>
            @error('site_description')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field @error('footer_note') has-error @enderror">
            <label for="footer_note">Footer credit line</label>
            <input class="input" id="footer_note" name="footer_note" value="{{ old('footer_note', $values['footer_note']) }}" maxlength="200">
            @error('footer_note')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid-2">
            @foreach (['logo' => ['Logo', 'Replaces the text logo in the header. A wide image about 34 px tall works best.'], 'favicon' => ['Favicon', 'Square image, at least 64 × 64 px.']] as $field => [$label, $hint])
                <div class="field @error($field) has-error @enderror">
                    <span class="label" id="{{ $field }}-label">{{ $label }}</span>
                    <div class="image-field">
                        <div class="image-preview wide" data-preview-for="{{ $field }}" data-empty-text="None" style="{{ $field === 'favicon' ? 'width:72px; aspect-ratio:1' : '' }}">
                            @if ($values[$field])<img src="{{ Storage::disk('public')->url($values[$field]) }}" alt="Current {{ strtolower($label) }}" style="object-fit: contain">@else None @endif
                        </div>
                        <div class="controls">
                            <input class="input" type="file" id="{{ $field }}" name="{{ $field }}" accept="image/jpeg,image/png,image/webp" aria-labelledby="{{ $field }}-label" data-image-input data-max-kb="{{ config('reed.uploads.brand_max_kb') }}">
                            <p class="hint">{{ $hint }} JPG, PNG or WebP, up to 1 MB.</p>
                            <p class="field-error" data-image-error hidden></p>
                            @error($field)<p class="field-error">{{ $message }}</p>@enderror
                            @if ($values[$field])<label class="check" style="margin-top: 8px"><input type="checkbox" name="remove_{{ $field }}" value="1"> Remove the {{ strtolower($label) }}</label>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card" aria-labelledby="ctHeading">
        <div class="card-head"><h2 id="ctHeading">Contact</h2><p>Shown in the footer and on the help, terms and privacy pages. Leave empty to hide.</p></div>
        <div class="form-row">
            <div class="field @error('contact_email') has-error @enderror">
                <label for="contact_email">Contact email</label>
                <input class="input" id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $values['contact_email']) }}" maxlength="255">
                @error('contact_email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="field @error('contact_instagram') has-error @enderror">
                <label for="contact_instagram">Instagram handle</label>
                <input class="input" id="contact_instagram" name="contact_instagram" value="{{ old('contact_instagram', $values['contact_instagram']) }}" maxlength="31" placeholder="@handle">
                @error('contact_instagram')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="card" id="community" aria-labelledby="cmHeading">
        <div class="card-head"><h2 id="cmHeading">Community</h2></div>
        <input type="hidden" name="community_require_approval" value="0">
        <label class="check"><input type="checkbox" name="community_require_approval" value="1" @checked(old('community_require_approval', $values['community_require_approval']) === '1')> <span>Review new posts before they're published<small>New posts stay pending until a moderator approves them. The author can still see their own pending posts.</small></span></label>
    </section>

    <div class="form-footer">
        <span class="dirty-note" data-dirty-note hidden>You have unsaved changes.</span>
        <button class="btn btn-secondary" type="reset" data-cancel disabled>Discard changes</button>
        <button class="btn btn-primary" type="submit" data-loading>Save settings</button>
    </div>
</form>
@endsection
