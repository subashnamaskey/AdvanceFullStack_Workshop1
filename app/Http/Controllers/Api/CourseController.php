<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        if ($this->wantsBrowserPage($request)) {
            if ($request->user()->role === 'student') {
                return redirect()->route('my-courses');
            }

            return redirect()->route('courses.index');
        }

        abort_if($request->user()->role === 'student', 403);

        $courses = Course::query()
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest()
            ->get();

        return CourseResource::collection($courses);
    }

    public function store(StoreCourseRequest $request)
    {
        $course = $request->user()->courses()->create($request->validated());

        return (new CourseResource($course))->response()->setStatusCode(201);
    }

    public function show(Request $request, Course $course)
    {
        if ($this->wantsBrowserPage($request)) {
            return redirect()->route('courses.show', $course);
        }

        Gate::authorize('manage-course', $course);

        return new CourseResource($course);
    }

    public function update(UpdateCourseRequest $request, Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->update($request->validated());

        return new CourseResource($course->fresh());
    }

    public function destroy(Course $course): JsonResponse
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return response()->json(null, 204);
    }

    private function wantsBrowserPage(Request $request): bool
    {
        $accept = strtolower($request->header('Accept', ''));

        return str_contains($accept, 'text/html') && ! str_contains($accept, 'application/json');
    }
}
