@props(['name', 'label', 'value' => '', 'type' => 'text', 'hint' => null])

<div {{ $attributes->class(['field']) }}>
    <label for="{{ $name }}">{{ $label }} @if ($attributes->get('required'))<span>*</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->except('class') }}>
    @if ($hint)<small>{{ $hint }}</small>@endif
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
</div>
