@extends('layouts.app')
@section('title', 'My courses')
@section('section', 'My courses')
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">YOUR LEARNING</p>
        <h1>My courses <span class="heading-count">{{ $courses->count() }}</span></h1>
        <p class="page-lede">{{ $student ? 'Courses assigned to '.$student->name.'.' : 'Courses assigned to your account.' }}</p>
    </div>
</div>
<section class="data-panel">
    <div class="panel-toolbar">
        <div><h2>Course panel</h2><p>{{ $courses->count() }} {{ Str::plural('course', $courses->count()) }} assigned to your student account</p></div>
    </div>
    @if($courses->isEmpty())
        <div class="empty-courses-state"><h3>No courses assigned yet</h3><p>Your course list will appear here after an administrator assigns courses to your student record.</p></div>
    @else
        <div class="table-wrap">
            <table class="data-table course-table">
                <thead><tr><th>COURSE</th><th>DURATION</th><th>LEVEL</th><th>STATUS</th></tr></thead>
                <tbody>
                    @foreach($courses as $course)
                        <tr>
                            <td><div class="course-cell"><span class="course-icon course-icon-{{ $course->id % 4 }}">{{ ['✳', '◈', '⌘', '✦'][$course->id % 4] }}</span><span><strong>{{ $course->name }}</strong><small class="course-code-label">Code: {{ $course->code ?: 'Not assigned' }}</small><small>{{ Str::limit($course->description, 90) }}</small></span></div></td>
                            <td>{{ $course->duration }} {{ Str::plural('week', $course->duration) }}</td>
                            <td><span class="level-pill level-{{ Str::lower($course->difficulty) }}">{{ $course->difficulty }}</span></td>
                            <td><span class="status-pill {{ $course->is_active ? 'is-active' : 'is-inactive' }}"><i></i>{{ $course->is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
