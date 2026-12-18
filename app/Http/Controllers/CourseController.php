<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureCourseAccess($request);

        if ($request->user()->role !== 'admin') {
            $student = $request->user()->student;
            $courses = $student ? $student->courses()->latest()->paginate(10) : Course::query()->whereRaw('1 = 0')->paginate(10);

            return view('students.my-courses', compact('student', 'courses'));
        }

        $query = Course::query();

        if ($request->user()->role !== 'admin') {
            if ($request->user()->student) {
                $query->whereIn('id', $request->user()->student->courses()->select('courses.id'));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $courses = $query
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('difficulty'), fn ($query) => $query->where('difficulty', $request->string('difficulty')->toString()))
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->string('status')->toString() === 'active'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('courses.index', compact('courses'));
    }

    public function search(Request $request): JsonResponse
    {
        $this->ensureCourseAccess($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', 'in:Easy,Medium,Hard'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $query = Course::query();

        if ($request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id);
        }

        $search = trim($validated['search'] ?? '');

        $courses = $query
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when(isset($validated['difficulty']), fn ($query) => $query->where('difficulty', $validated['difficulty']))
            ->when(isset($validated['status']), fn ($query) => $query->where('is_active', $validated['status'] === 'active'))
            ->latest()
            ->get(['id', 'code', 'name', 'description', 'duration', 'fee', 'difficulty', 'is_active']);

        return response()->json($courses);
    }

    public function create(Request $request): View
    {
        $this->ensureCourseAccess($request);

        abort_unless($request->user()->role === 'admin', 403);

        return view('courses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate($this->rules($request));
        $validated['is_active'] = $request->boolean('is_active');
        $course = $request->user()->courses()->create($validated);

        return redirect()->route('courses.index')->with('success', "{$course->name} is ready in your course catalogue.");
    }

    public function show(Course $course): View
    {
        Gate::authorize('manage-course', $course);

        return view('courses.show', compact('course'));
    }

    public function edit(Course $course): View
    {
        Gate::authorize('manage-course', $course);

        return view('courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('manage-course', $course);

        $validated = $request->validate($this->rules($request, $course));
        $validated['is_active'] = $request->boolean('is_active');
        $course->update($validated);

        return redirect()->route('courses.show', $course)->with('success', 'Course details were updated.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()->route('courses.index')->with('success', 'Course was removed from the catalogue.');
    }

    /** @return array<string, array<int, string>> */
    private function rules(Request $request, ?Course $course = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'duration' => ['required', 'integer', 'min:1', 'max:520'],
            'fee' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'difficulty' => ['required', 'in:Easy,Medium,Hard'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($request->user()->role === 'admin') {
            $uniqueCode = 'unique:courses,code'.($course ? ','.$course->id : '');
            $rules['code'] = ['nullable', 'string', 'max:50', $uniqueCode];
        }

        return $rules;
    }

    private function ensureCourseAccess(Request $request): void
    {
        // Authenticated non-admin accounts have access to their assigned-course panel,
        // even when no student profile has been linked yet.
    }
}
