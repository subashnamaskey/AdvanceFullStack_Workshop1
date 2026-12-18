<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->user()->role !== 'admin') {
            return view('students.my-profile', ['student' => $request->user()->student]);
        }

        $this->ensureNotStudent($request);

        return view('students.index');
    }

    public function data(Request $request): JsonResponse
    {
        $this->ensureNotStudent($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($validated['search'] ?? '');
        $page = (int) ($validated['page'] ?? 1);
        $perPage = 10;

        $query = Student::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            });

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);

        $students = $query
            ->latest()
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get(['id', 'name', 'email', 'phone', 'date_of_birth', 'created_at']);

        return response()->json([
            'students' => $students,
            'current_page' => $page,
            'last_page' => $lastPage,
            'total' => $total,
        ]);
    }

    public function create(Request $request): View
    {
        $this->ensureNotStudent($request);

        return view('students.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureNotStudent($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:students,email'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $student = Student::create($validated);

        return redirect()->route('students.index')->with('success', "{$student->name} was added to the student records.");
    }

    public function show(Request $request, Student $student): View
    {
        if ($request->user()->role !== 'admin') {
            abort_unless($request->user()->student_id === $student->id, 404);

            return view('students.my-profile', compact('student'));
        }

        $this->ensureNotStudent($request);
        $student->load('courses');
        $availableCourses = $request->user()->role === 'admin'
            ? Course::query()->orderBy('name')->get()
            : collect();

        return view('students.show', compact('student', 'availableCourses'));
    }

    public function updateCourses(Request $request, Student $student): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'course_ids' => ['sometimes', 'array'],
            'course_ids.*' => ['integer', 'exists:courses,id'],
        ]);

        $student->courses()->sync($validated['course_ids'] ?? []);

        return redirect()->route('students.show', $student)->with('success', 'Course assignments were updated.');
    }

    public function myCourses(Request $request): View
    {
        abort_if($request->user()->role === 'admin', 404);

        $student = $request->user()->student;
        $courses = $student ? $student->courses()->orderBy('name')->get() : collect();

        return view('students.my-courses', compact('student', 'courses'));
    }

    public function edit(Request $request, Student $student): View
    {
        $this->ensureNotStudent($request);

        return view('students.edit', compact('student'));
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $this->ensureNotStudent($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:students,email,'.$student->id],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $student->update($validated);

        return redirect()->route('students.show', $student)->with('success', 'Student details were updated.');
    }

    public function destroy(Request $request, Student $student): RedirectResponse
    {
        $this->ensureNotStudent($request);

        $student->delete();

        return redirect()->route('students.index')->with('success', 'Student record was deleted.');
    }

    private function ensureNotStudent(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403);
    }
}
