{{-- Text / number input. Needs: $name, $label, $values, $prefilled. Optional: $hint, $type, $maxlength, $span, $inputmode, $placeholder --}}
@php($value = old($name, $values[$name] ?? ''))
<label class="form-group {{ ($span ?? false) ? 'span-2' : '' }}">
    {{ $label }}
    @if (in_array($name, $prefilled, true))<span class="auto-tag">auto-filled</span>@endif
    <input type="{{ $type ?? 'text' }}" name="{{ $name }}" value="{{ $value }}" id="f_{{ $name }}"
           @isset($maxlength) maxlength="{{ $maxlength }}" @endisset
           @isset($inputmode) inputmode="{{ $inputmode }}" @endisset
           @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
           class="{{ $errors->has($name) ? 'has-error' : '' }}">
    @isset($hint)<small>{{ $hint }}</small>@endisset
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
</label>
