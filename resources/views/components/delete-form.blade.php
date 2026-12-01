@props(['action', 'message' => 'Delete this record?', 'buttonClass' => 'icon-action danger-action', 'buttonText' => '⌫', 'label' => 'Delete record'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" onsubmit="return confirm(this.dataset.confirm)" {{ $attributes }}>
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ $buttonClass }}" aria-label="{{ $label }}">{{ $buttonText }}</button>
</form>
