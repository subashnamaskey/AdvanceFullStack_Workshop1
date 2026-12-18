@extends('layouts.app')
@section('title', 'My details')
@section('section', 'My details')
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">YOUR STUDENT RECORD</p>
        <h1>My details</h1>
        <p class="page-lede">Your personal information held by the institute.</p>
    </div>
</div>
@if($student)
<section class="detail-card">
    <div class="detail-card-heading"><div><p class="eyebrow">PROFILE INFORMATION</p><h2>{{ $student->name }}</h2></div><span class="detail-badge">Student</span></div>
    <dl class="detail-grid">
        <div><dt>Email address</dt><dd><a href="mailto:{{ $student->email }}">{{ $student->email }}</a></dd></div>
        <div><dt>Phone number</dt><dd><a href="tel:{{ $student->phone }}">{{ $student->phone }}</a></dd></div>
        <div><dt>Date of birth</dt><dd>{{ $student->date_of_birth?->format('F j, Y') ?? 'Not provided' }}</dd></div>
        <div><dt>Address</dt><dd>{{ $student->address ?: 'Not provided' }}</dd></div>
    </dl>
</section>
@else
<section class="detail-card"><h2>No student profile linked</h2><p>Your account doesn’t match a student record yet. Please contact an administrator to link your profile.</p></section>
@endif
@endsection
