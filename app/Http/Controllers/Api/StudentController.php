<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Requests\Student\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        if ($this->wantsBrowserPage($request)) {
            return redirect()->route('students.index');
        }

        return StudentResource::collection(Student::all());
    }

    public function store(StoreStudentRequest $request)
    {
        $student = Student::create($request->validated());

        return (new StudentResource($student))->response()->setStatusCode(201);
    }

    public function show(Request $request, Student $student)
    {
        if ($this->wantsBrowserPage($request)) {
            return redirect()->route('students.show', $student);
        }

        return new StudentResource($student);
    }

    public function update(UpdateStudentRequest $request, Student $student)
    {
        $student->update($request->validated());

        return new StudentResource($student->fresh());
    }

    public function destroy(Student $student): JsonResponse
    {
        $student->delete();

        return response()->json(null, 204);
    }

    private function wantsBrowserPage(Request $request): bool
    {
        $accept = strtolower($request->header('Accept', ''));

        return str_contains($accept, 'text/html') && ! str_contains($accept, 'application/json');
    }
}
