{{-- Needs: $name, $label, $values, $prefilled. Optional: $span --}}
@php($value = old($name, $values[$name] ?? ''))
<label class="form-group {{ ($span ?? true) ? 'span-2' : '' }}">
    {{ $label }}
    @if (in_array($name, $prefilled, true))<span class="auto-tag">auto-filled</span>@endif
    <textarea name="{{ $name }}" id="f_{{ $name }}" rows="2" maxlength="500" class="{{ $errors->has($name) ? 'has-error' : '' }}">{{ $value }}</textarea>
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
</label>
