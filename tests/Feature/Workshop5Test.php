<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop5Test extends TestCase
{
    use RefreshDatabase;

    public function test_course_live_search_is_limited_to_the_owner_and_admins_can_search_all_courses(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $ownCourse = $owner->courses()->create([
            'name' => 'Laravel Basics', 'description' => 'Starter course', 'duration' => 8,
            'fee' => 100, 'difficulty' => 'Easy', 'is_active' => true,
        ]);
        $otherOwner->courses()->create([
            'name' => 'Laravel Advanced', 'description' => 'Advanced course', 'duration' => 12,
            'fee' => 200, 'difficulty' => 'Hard', 'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $ownCourse->id);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(2);

        $this->getJson(route('courses.search', [
            'search' => 'Laravel',
            'difficulty' => 'Hard',
            'status' => 'active',
        ]))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Laravel Advanced');
    }

    public function test_student_data_searches_and_returns_server_paginated_results(): void
    {
        for ($index = 1; $index <= 12; $index++) {
            Student::create([
                'name' => "Student {$index}",
                'email' => "student{$index}@example.com",
                'phone' => '5551234567',
            ]);
        }

        $this->actingAs(User::factory()->create())
            ->getJson(route('students.data', ['page' => 1]))
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 12);

        $this->getJson(route('students.data', ['search' => 'Student 12']))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.name', 'Student 12')
            ->assertJsonPath('total', 1);
    }

    public function test_student_index_loads_the_interface_without_server_rendering_student_rows(): void
    {
        Student::create([
            'name' => 'AJAX Loaded Student',
            'email' => 'ajax@example.com',
            'phone' => '5551234567',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('student-table-body', false)
            ->assertDontSee('AJAX Loaded Student');
    }

    public function test_admin_can_assign_courses_to_a_student(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $student = Student::create([
            'name' => 'Assigned Learner',
            'email' => 'learner@example.com',
            'phone' => '5551234567',
        ]);
        $course = $owner->courses()->create([
            'name' => 'Web Development', 'description' => 'Build web applications.', 'duration' => 12,
            'fee' => 100, 'difficulty' => 'Medium', 'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('Save course assignments')
            ->assertSee('Web Development');

        $this->put(route('students.courses.update', $student), ['course_ids' => [$course->id]])
            ->assertRedirect(route('students.show', $student));

        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_student_registration_links_to_existing_profile_and_student_only_sees_assigned_courses(): void
    {
        $student = Student::create([
            'name' => 'Portal Learner',
            'email' => 'portal@example.com',
            'phone' => '5551234567',
        ]);
        $otherStudent = Student::create([
            'name' => 'Private Another Learner',
            'email' => 'private@example.com',
            'phone' => '5557654321',
        ]);
        $owner = User::factory()->create();
        $assignedCourse = $owner->courses()->create([
            'name' => 'Assigned Course', 'description' => 'For this learner.', 'duration' => 10,
            'fee' => 150, 'difficulty' => 'Easy', 'is_active' => true,
        ]);
        $owner->courses()->create([
            'name' => 'Unassigned Course', 'description' => 'Not for this learner.', 'duration' => 10,
            'fee' => 150, 'difficulty' => 'Easy', 'is_active' => true,
        ]);
        $student->courses()->attach($assignedCourse);

        $this->post('/register', [
            'name' => 'Portal Learner',
            'email' => 'portal@example.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ])->assertRedirect(route('my-courses'));

        $studentUser = User::where('email', 'portal@example.com')->firstOrFail();
        $this->assertSame('student', $studentUser->role);
        $this->assertSame($student->id, $studentUser->student_id);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('STUDENT OVERVIEW')
            ->assertSee('My details')
            ->assertSee('My courses')
            ->assertDontSee('Create a course');

        $this->get(route('my-courses'))
            ->assertOk()
            ->assertSee('Assigned Course')
            ->assertDontSee('Unassigned Course')
            ->assertDontSee('Add course');
        $this->get(route('students.index'))
            ->assertOk()
            ->assertSee('Portal Learner')
            ->assertDontSee($otherStudent->name)
            ->assertDontSee($otherStudent->email);
        $this->get(route('students.show', $student))->assertOk()->assertSee('Portal Learner');
        $this->get(route('students.show', $otherStudent))->assertNotFound();
        $this->get('/courses/create')->assertForbidden();
        $this->post('/courses', [])->assertForbidden();
        $this->get('/students/data')->assertForbidden();
    }

    public function test_non_admin_cannot_assign_courses_to_a_student(): void
    {
        $student = Student::create([
            'name' => 'Learner',
            'email' => 'learner2@example.com',
            'phone' => '5551234567',
        ]);

        $this->actingAs(User::factory()->create())
            ->put(route('students.courses.update', $student), ['course_ids' => []])
            ->assertForbidden();
    }
}
