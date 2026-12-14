{{-- Radio buttons (the tick boxes of the paper form). Needs: $name, $label, $options, $values, $prefilled. Optional: $toggle (value that shows the "Lain-lain" field) --}}
@php($value = old($name, $values[$name] ?? ''))
<div class="form-group span-2">
    <span class="group-label">
        {{ $label }}
        @if (in_array($name, $prefilled, true))<span class="auto-tag">auto-filled</span>@endif
    </span>
    <div class="choice-group" data-choice="{{ $name }}">
        @foreach ($options as $option)
            <label class="choice">
                <input type="radio" name="{{ $name }}" value="{{ $option }}" {{ (string) $value === (string) $option ? 'checked' : '' }}>
                <span>{{ $option }}</span>
            </label>
        @endforeach
    </div>
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
</div>
