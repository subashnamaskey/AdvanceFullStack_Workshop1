@extends('layouts.app')
@section('title', 'Courses')
@section('section', 'Courses')
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">LEARNING DIRECTORY</p>
        <h1>Courses <span class="heading-count" id="course-count">{{ $courses->total() }}</span></h1>
        <p class="page-lede">Your institute’s course catalogue, all in one place.</p>
    </div>
    <a class="button button-primary" href="{{ route('courses.create') }}"><span>＋</span> Add course</a>
</div>
<section class="data-panel">
    <div class="panel-toolbar">
        <div>
            <h2>Course catalogue</h2>
            <p><span id="course-count-label">{{ $courses->total() }}</span> <span id="course-count-word">{{ Str::plural('course', $courses->total()) }}</span> in your catalogue</p>
        </div>
        <div class="course-tools">
            <label class="sr-only" for="course-search">Search courses</label>
            <div class="search-form course-live-search"><span class="search-icon">⌕</span><input type="search" id="course-search" placeholder="Search by course name..."></div>
            <form class="search-form course-filter-form" method="GET" action="{{ route('courses.index') }}">
                <label class="sr-only" for="difficulty-filter">Filter by difficulty</label>
                <select id="difficulty-filter" name="difficulty">
                    <option value="">All levels</option>
                    @foreach(['Easy', 'Medium', 'Hard'] as $difficulty)
                        <option value="{{ $difficulty }}" @selected(request('difficulty') === $difficulty)>{{ $difficulty }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="status-filter">Filter by status</label>
                <select id="status-filter" name="status">
                    <option value="">All status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
                <button type="submit">Filter</button>
            </form>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table course-table">
            <thead><tr><th>COURSE</th><th>DURATION</th><th>FEE</th><th>LEVEL</th><th>STATUS</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody id="course-results" aria-live="polite">
                @forelse($courses as $course)
                    <tr>
                        <td><a class="course-cell" href="{{ route('courses.show', $course) }}"><span class="course-icon course-icon-{{ $course->id % 4 }}">{{ ['✳', '◈', '⌘', '✦'][$course->id % 4] }}</span><span><strong>{{ $course->name }}</strong><small class="course-code-label">Code: {{ $course->code ?: 'Not assigned' }}</small><small>{{ Str::limit($course->description, 70) }}</small></span></a></td>
                        <td>{{ $course->duration }} {{ Str::plural('week', $course->duration) }}</td>
                        <td>{{ number_format((float) $course->fee, 2) }}</td>
                        <td><span class="level-pill level-{{ Str::lower($course->difficulty) }}">{{ $course->difficulty }}</span></td>
                        <td><span class="status-pill {{ $course->is_active ? 'is-active' : 'is-inactive' }}"><i></i>{{ $course->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td><div class="row-actions"><a href="{{ route('courses.show', $course) }}" class="icon-action" aria-label="View {{ $course->name }}">↗</a><a href="{{ route('courses.edit', $course) }}" class="icon-action" aria-label="Edit {{ $course->name }}">✎</a><x-delete-form :action="route('courses.destroy', $course)" :message="'Delete the '.$course->name.' course?'" :label="'Delete '.$course->name" /></div></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No courses found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-bar" id="course-pagination">
        <p>Showing <strong>{{ $courses->firstItem() ?? 0 }}–{{ $courses->lastItem() ?? 0 }}</strong> of <strong>{{ $courses->total() }}</strong> courses</p>
        {{ $courses->onEachSide(1)->links('vendor.pagination.campus') }}
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('#course-search');
    const courseResults = document.querySelector('#course-results');
    const courseCount = document.querySelector('#course-count');
    const courseCountLabel = document.querySelector('#course-count-label');
    const courseCountWord = document.querySelector('#course-count-word');
    const coursePagination = document.querySelector('#course-pagination');
    const difficultyFilter = document.querySelector('#difficulty-filter');
    const statusFilter = document.querySelector('#status-filter');
    const filterForm = document.querySelector('.course-filter-form');
    let searchTimeout;
    let courseController = null;

    function escapeCourseText(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[character]);
    }

    function buildTableRow(course) {
        const id = Number(course.id);
        const safeName = escapeCourseText(course.name);
        const code = escapeCourseText(course.code || 'Not assigned');
        const description = escapeCourseText(course.description || '').slice(0, 70);
        const difficulty = escapeCourseText(course.difficulty);
        const fee = Number(course.fee).toFixed(2);
        const active = Boolean(course.is_active);
        const icon = ['✳', '◈', '⌘', '✦'][id % 4];
        const token = escapeCourseText(document.querySelector('meta[name="csrf-token"]')?.content || '');

        return `<tr>
            <td><a class="course-cell" href="/courses/${id}"><span class="course-icon course-icon-${id % 4}">${icon}</span><span><strong>${safeName}</strong><small class="course-code-label">Code: ${code}</small><small>${description}</small></span></a></td>
            <td>${Number(course.duration)} ${Number(course.duration) === 1 ? 'week' : 'weeks'}</td>
            <td>${fee}</td>
            <td><span class="level-pill level-${difficulty.toLowerCase()}">${difficulty}</span></td>
            <td><span class="status-pill ${active ? 'is-active' : 'is-inactive'}"><i></i>${active ? 'Active' : 'Inactive'}</span></td>
            <td><div class="row-actions"><a href="/courses/${id}" class="icon-action" aria-label="View ${safeName}">↗</a><a href="/courses/${id}/edit" class="icon-action" aria-label="Edit ${safeName}">✎</a><form action="/courses/${id}" method="POST" class="inline-form" onsubmit="return confirm('Delete this course?')"><input type="hidden" name="_token" value="${token}"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="icon-action" aria-label="Delete ${safeName}">×</button></form></div></td>
        </tr>`;
    }

    async function searchCourses(search) {
        courseController?.abort();
        courseController = new AbortController();
        const controller = courseController;
        const params = new URLSearchParams({ search });
        if (difficultyFilter.value) params.set('difficulty', difficultyFilter.value);
        if (statusFilter.value) params.set('status', statusFilter.value);
        courseResults.innerHTML = '<tr><td colspan="6">Searching courses...</td></tr>';

        try {
            const response = await fetch(`{{ route('courses.search') }}?${params}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(`Search failed with status ${response.status}`);
            const courses = await response.json();
            if (controller !== courseController) return;

            courseResults.innerHTML = courses.length
                ? courses.map(buildTableRow).join('')
                : '<tr><td colspan="6">No courses found.</td></tr>';
            courseCount.textContent = courses.length;
            courseCountLabel.textContent = courses.length;
            courseCountWord.textContent = courses.length === 1 ? 'course' : 'courses';
            coursePagination.hidden = true;
        } catch (error) {
            if (error.name === 'AbortError') return;
            courseResults.innerHTML = '<tr><td colspan="6">Unable to load courses. Please try again.</td></tr>';
            courseCount.textContent = '—';
            courseCountLabel.textContent = '—';
            coursePagination.hidden = true;
        }
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimeout);
        courseController?.abort();
        searchTimeout = setTimeout(() => searchCourses(this.value.trim()), 300);
    });

    function applyCourseFilters() {
        clearTimeout(searchTimeout);
        searchCourses(searchInput.value.trim());
    }

    difficultyFilter.addEventListener('change', applyCourseFilters);
    statusFilter.addEventListener('change', applyCourseFilters);
    filterForm.addEventListener('submit', event => {
        event.preventDefault();
        applyCourseFilters();
    });
});
</script>
@endpush
