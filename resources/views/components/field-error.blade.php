@props(['name'])
{{-- Inline validation message for one field. Pair with @class(['form-control', 'is-invalid' => $errors->has(...)]). --}}
@error($name)
    <div class="invalid-feedback" id="{{ str_replace(['.', '[', ']'], '-', $name) }}-error"><x-icon name="alert-circle" size="14" /><span>{{ $message }}</span></div>
@enderror
