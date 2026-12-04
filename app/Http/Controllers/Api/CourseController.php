<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        if ($this->wantsBrowserPage($request)) {
            return redirect()->route('courses.index');
        }

        return CourseResource::collection(Course::all());
    }

    public function store(StoreCourseRequest $request)
    {
        $course = Course::create($request->validated());

        return (new CourseResource($course))->response()->setStatusCode(201);
    }

    public function show(Request $request, Course $course)
    {
        if ($this->wantsBrowserPage($request)) {
            return redirect()->route('courses.show', $course);
        }

        return new CourseResource($course);
    }

    public function update(UpdateCourseRequest $request, Course $course)
    {
        $course->update($request->validated());

        return new CourseResource($course->fresh());
    }

    public function destroy(Course $course): JsonResponse
    {
        $course->delete();

        return response()->json(null, 204);
    }

    private function wantsBrowserPage(Request $request): bool
    {
        $accept = strtolower($request->header('Accept', ''));

        return str_contains($accept, 'text/html') && ! str_contains($accept, 'application/json');
    }
}
