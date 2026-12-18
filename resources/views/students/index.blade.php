@extends('layouts.app')
@section('title', 'Students')
@section('section', 'Students')
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">PEOPLE DIRECTORY</p>
        <h1>Students <span class="heading-count" id="student-count">0</span></h1>
        <p class="page-lede">A thoughtful home for every student record.</p>
    </div>
    <a class="button button-primary" href="{{ route('students.create') }}"><span>＋</span> Add student</a>
</div>
<section class="data-panel">
    <div class="panel-toolbar">
        <div>
            <h2>All students</h2>
            <p><span id="student-total">Loading</span> records in your directory</p>
        </div>
        <label class="sr-only" for="student-search">Search students</label>
        <div class="search-form student-live-search"><span class="search-icon">⌕</span><input type="search" id="student-search" placeholder="Search name, email or phone"></div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>STUDENT</th><th>PHONE</th><th>DATE OF BIRTH</th><th>ADDED</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody id="student-table-body" aria-live="polite"></tbody>
        </table>
    </div>
    <div class="pagination-bar student-pagination-bar">
        <p id="student-summary">Loading student records...</p>
        <div id="student-pagination" class="student-pagination-controls">
            <button type="button" class="button button-secondary" id="student-previous" disabled>Previous</button>
            <span id="student-page">Page 1</span>
            <button type="button" class="button button-secondary" id="student-next" disabled>Next</button>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const studentSearch = document.querySelector('#student-search');
    const studentTableBody = document.querySelector('#student-table-body');
    const studentCount = document.querySelector('#student-count');
    const studentTotal = document.querySelector('#student-total');
    const studentSummary = document.querySelector('#student-summary');
    const canAssignCourses = @json(auth()->user()->role === 'admin');
    const previousButton = document.querySelector('#student-previous');
    const nextButton = document.querySelector('#student-next');
    const pageLabel = document.querySelector('#student-page');
    let currentStudentPage = 1;
    let lastStudentPage = 1;
    let studentController = null;
    let studentSearchTimeout;

    function escapeStudentText(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[character]);
    }

    function formatDate(value) {
        if (!value) return '—';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? '—' : date.toLocaleDateString();
    }

    function renderStudents(students) {
        if (students.length === 0) {
            return '<tr><td colspan="5">No students found.</td></tr>';
        }

        const token = escapeStudentText(document.querySelector('meta[name="csrf-token"]')?.content || '');

        return students.map(student => {
            const id = Number(student.id);
            const name = escapeStudentText(student.name);
            const email = escapeStudentText(student.email);
            const phone = escapeStudentText(student.phone);
            const initial = escapeStudentText((student.name || '?').slice(0, 1).toUpperCase());
            const assignmentLink = canAssignCourses
                ? `<small><a class="student-course-assignment-link" href="/students/${id}">Assign courses</a></small>`
                : '';

            return `<tr>
                <td><a class="person-cell" href="/students/${id}"><span class="person-avatar avatar-tone-${id % 5}">${initial}</span><span><strong>${name}</strong><small>${email}</small></span></a>${assignmentLink}</td>
                <td>${phone}</td>
                <td>${formatDate(student.date_of_birth)}</td>
                <td>${formatDate(student.created_at)}</td>
                <td><div class="row-actions"><a href="/students/${id}" class="icon-action" aria-label="View ${name}">↗</a><a href="/students/${id}/edit" class="icon-action" aria-label="Edit ${name}">✎</a><form action="/students/${id}" method="POST" class="inline-form" onsubmit="return confirm('Delete this student record?')"><input type="hidden" name="_token" value="${token}"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="icon-action" aria-label="Delete ${name}">×</button></form></div></td>
            </tr>`;
        }).join('');
    }

    function updateStudentPagination(currentPage, lastPage, total) {
        currentStudentPage = currentPage;
        lastStudentPage = lastPage;
        previousButton.disabled = currentStudentPage === 1;
        nextButton.disabled = currentStudentPage === lastStudentPage;
        pageLabel.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
        studentCount.textContent = total;
        studentTotal.textContent = `${total} ${total === 1 ? 'record' : 'records'}`;
        studentSummary.textContent = total
            ? `Showing page ${currentStudentPage} of ${lastStudentPage}`
            : 'No student records to show';
    }

    async function loadStudents(page = 1) {
        studentController?.abort();
        studentController = new AbortController();
        const controller = studentController;
        const params = new URLSearchParams({ page, search: studentSearch.value.trim() });
        studentTableBody.innerHTML = '<tr><td colspan="5">Loading students...</td></tr>';

        try {
            const response = await fetch(`{{ route('students.data') }}?${params}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(`Student request failed with status ${response.status}`);
            const data = await response.json();
            if (controller !== studentController) return;

            studentTableBody.innerHTML = renderStudents(data.students);
            updateStudentPagination(data.current_page, data.last_page, data.total);
        } catch (error) {
            if (error.name === 'AbortError') return;
            studentTableBody.innerHTML = '<tr><td colspan="5">Unable to load students. Please try again.</td></tr>';
            studentSummary.textContent = 'Student records could not be loaded';
        }
    }

    previousButton.addEventListener('click', () => {
        if (currentStudentPage > 1) loadStudents(currentStudentPage - 1);
    });

    nextButton.addEventListener('click', () => {
        if (currentStudentPage < lastStudentPage) loadStudents(currentStudentPage + 1);
    });

    studentSearch.addEventListener('input', () => {
        clearTimeout(studentSearchTimeout);
        studentController?.abort();
        studentSearchTimeout = setTimeout(() => loadStudents(1), 300);
    });

    loadStudents(1);
});
</script>
@endpush
