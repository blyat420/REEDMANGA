{{-- Shared chapter fields for create and edit. --}}
<div class="form-row">
    <div class="field @error('number') has-error @enderror">
        <label for="number">Chapter number<span class="req" aria-hidden="true">*</span></label>
        <input class="input" id="number" name="number" inputmode="decimal" value="{{ old('number', $chapter->number !== null ? \App\Models\Chapter::formatNumber($chapter->number) : '') }}" required maxlength="9" pattern="\d{1,6}(\.\d{1,2})?" aria-describedby="number-hint">
        <p class="hint" id="number-hint">For example 12, or 12.5 for an extra chapter. The reader address uses this number.</p>
        @error('number')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="field @error('release_date') has-error @enderror">
        <label for="release_date">Official release date</label>
        <input class="input" id="release_date" name="release_date" type="date" value="{{ old('release_date', $chapter->release_date?->toDateString()) }}" aria-describedby="date-hint">
        <p class="hint" id="date-hint">Leave empty if you don't know it. Readers see it next to the chapter.</p>
        @error('release_date')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</div>
<div class="field @error('title') has-error @enderror">
    <label for="ch_title">Chapter title</label>
    <input class="input" id="ch_title" name="title" value="{{ old('title', $chapter->title) }}" maxlength="200" placeholder="Optional">
    @error('title')<p class="field-error">{{ $message }}</p>@enderror
</div>
<div class="field @error('synopsis') has-error @enderror">
    <label for="ch_synopsis">Notes or summary</label>
    <textarea class="textarea" id="ch_synopsis" name="synopsis" rows="3" maxlength="2000" style="min-height: 80px" placeholder="Optional">{{ old('synopsis', $chapter->synopsis) }}</textarea>
    @error('synopsis')<p class="field-error">{{ $message }}</p>@enderror
</div>
