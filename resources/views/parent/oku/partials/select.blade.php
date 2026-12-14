{{-- Needs: $name, $label, $options (list), $values, $prefilled. Optional: $span --}}
@php($value = old($name, $values[$name] ?? ''))
<label class="form-group {{ ($span ?? false) ? 'span-2' : '' }}">
    {{ $label }}
    @if (in_array($name, $prefilled, true))<span class="auto-tag">auto-filled</span>@endif
    <select name="{{ $name }}" id="f_{{ $name }}" class="{{ $errors->has($name) ? 'has-error' : '' }}">
        <option value="">-- Pilih --</option>
        @foreach ($options as $option)
            <option value="{{ $option }}" {{ (string) $value === (string) $option ? 'selected' : '' }}>{{ $option }}</option>
        @endforeach
    </select>
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
</label>
