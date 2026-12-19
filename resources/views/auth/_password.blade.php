{{-- Password input with a show/hide toggle. --}}
<div class="field @error($name, $bag ?? 'default') has-error @enderror">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="password-wrap">
        <input class="input" id="{{ $id }}" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required maxlength="255"
               @if (!empty($describedby)) aria-describedby="{{ $describedby }}" @endif
               @error($name, $bag ?? 'default') aria-invalid="true" aria-errormessage="{{ $id }}-error" @enderror>
        <button class="reveal" type="button" data-reveal="{{ $id }}" aria-pressed="false" aria-label="Show password">
            <x-icon name="eye" class="reveal-show" /><x-icon name="eye-off" class="reveal-hide" hidden />
        </button>
    </div>
    @if (! empty($hint))<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @error($name, $bag ?? 'default')<p class="field-error" id="{{ $id }}-error">{{ $message }}</p>@enderror
</div>
