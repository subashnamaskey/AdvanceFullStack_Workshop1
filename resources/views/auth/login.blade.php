@extends('layouts.app')
@section('title', 'Log in')
@section('section', 'Log in')
@section('content')
<div class="auth-page">
    <div class="form-page-heading"><p class="eyebrow">WELCOME BACK</p><h1>Log in to Campus Desk</h1><p class="page-lede">Use your institute account to manage students and courses.</p></div>
    <form class="form-card auth-card" method="POST" action="{{ url('/login') }}">
        @csrf
        <div class="field full-field"><label for="email">Email address <span>*</span></label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field full-field"><label for="password">Password <span>*</span></label><input id="password" name="password" type="password" autocomplete="current-password" required>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
        <label class="auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in</label>
        <div class="form-actions"><p>New to Campus Desk? <a class="text-link" href="{{ route('register') }}">Create an account</a></p><div><button class="button button-primary" type="submit">Log in <span>→</span></button></div></div>
    </form>
</div>
@endsection
