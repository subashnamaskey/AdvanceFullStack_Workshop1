@extends('layouts.app')
@section('title', $student->name)
@section('section', 'Students / Details')
@section('content')
<a href="{{ route('students.index') }}" class="back-link">← <span>All students</span></a>
<section class="detail-hero"><span class="detail-avatar avatar-tone-{{ $student->id % 5 }}">{{ Str::upper(Str::substr($student->name, 0, 1)) }}</span><div><p class="eyebrow">STUDENT PROFILE · #{{ str_pad((string) $student->id, 4, '0', STR_PAD_LEFT) }}</p><h1>{{ $student->name }}</h1><p class="page-lede">Student record created {{ $student->created_at->format('F j, Y') }}</p></div><a class="button button-primary" href="{{ route('students.edit', $student) }}">✎ Edit profile</a></section>
<section class="detail-card"><div class="detail-card-heading"><div><p class="eyebrow">PROFILE INFORMATION</p><h2>Personal details</h2></div><span class="detail-badge">Student</span></div><dl class="detail-grid"><div><dt>Email address</dt><dd><a href="mailto:{{ $student->email }}">{{ $student->email }}</a></dd></div><div><dt>Phone number</dt><dd><a href="tel:{{ $student->phone }}">{{ $student->phone }}</a></dd></div><div><dt>Date of birth</dt><dd>{{ $student->date_of_birth?->format('F j, Y') ?? 'Not provided' }}</dd></div><div><dt>Address</dt><dd>{{ $student->address ?: 'Not provided' }}</dd></div></dl></section>
<section class="detail-card course-assignment-card">
    <div class="detail-card-heading"><div><p class="eyebrow">LEARNING PLAN</p><h2>Assigned courses</h2></div><span class="detail-badge">{{ $student->courses->count() }} {{ Str::plural('course', $student->courses->count()) }}</span></div>
    @if(auth()->user()->role === 'admin')
        <form method="POST" action="{{ route('students.courses.update', $student) }}">
            @csrf
            @method('PUT')
            <div class="course-assignment-list">
                @forelse($availableCourses as $course)
                    <label class="course-assignment-option">
                        <input type="checkbox" name="course_ids[]" value="{{ $course->id }}" @checked($student->courses->contains('id', $course->id))>
                        <span><strong>{{ $course->name }}</strong><small>{{ $course->code ?: 'No course code' }} · {{ $course->is_active ? 'Active' : 'Inactive' }}</small></span>
                    </label>
                @empty
                    <p>No courses are available to assign yet.</p>
                @endforelse
            </div>
            <button class="button button-primary" type="submit">Save course assignments</button>
        </form>
    @else
        @forelse($student->courses as $course)
            <p class="assigned-course-row"><strong>{{ $course->name }}</strong><span>{{ $course->code ?: 'No course code' }}</span></p>
        @empty
            <p>No courses have been assigned yet.</p>
        @endforelse
    @endif
</section>
<div class="detail-footer"><span>Last updated {{ $student->updated_at->diffForHumans() }}</span><x-delete-form :action="route('students.destroy', $student)" :message="'Delete '.$student->name.' student record?'" button-class="button button-danger-quiet" button-text="Delete student" :label="'Delete '.$student->name" /></div>
@endsection
