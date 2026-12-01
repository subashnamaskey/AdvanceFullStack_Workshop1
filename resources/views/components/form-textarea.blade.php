@props(['name', 'label', 'value' => '', 'hint' => null, 'rows' => 3])

<div {{ $attributes->class(['field']) }}>
    <label for="{{ $name }}">{{ $label }} @if ($attributes->get('required'))<span>*</span>@endif</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except('class') }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<small>{{ $hint }}</small>@endif
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
</div>
