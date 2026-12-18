@extends('layouts.app')
@section('title', 'Create account')
@section('section', 'Register')
@section('content')
<div class="auth-page">
    <div class="form-page-heading"><p class="eyebrow">JOIN YOUR WORKSPACE</p><h1>Create your account</h1><p class="page-lede">Register as institute staff, or use the email on your student record to view your assigned courses.</p></div>
    <form class="form-card auth-card" method="POST" action="{{ url('/register') }}">
        @csrf
        <div class="field full-field"><label for="name">Full name <span>*</span></label><input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>@error('name')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field full-field"><label for="email">Email address <span>*</span></label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field full-field"><label for="password">Password <span>*</span></label><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required><small>Use at least 8 characters.</small>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field full-field"><label for="password_confirmation">Confirm password <span>*</span></label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></div>
        <div class="form-actions"><p>Already have an account? <a class="text-link" href="{{ route('login') }}">Log in</a></p><div><button class="button button-primary" type="submit">Create account <span>→</span></button></div></div>
    </form>
</div>
@endsection
