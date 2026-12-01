@props(['type' => 'success'])

@if ($type === 'success' && session('success'))
    <div class="flash-success" role="status"><span class="flash-check">✓</span>{{ session('success') }}<button type="button" class="flash-close" aria-label="Dismiss message" onclick="this.parentElement.remove()">×</button></div>
@elseif ($type === 'errors' && $errors->any())
    <div class="form-errors" role="alert"><strong>There are a few details to check.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
