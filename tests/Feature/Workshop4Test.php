<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Workshop4Test extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_hashed_regular_user_even_if_admin_role_is_submitted(): void
    {
        $this->post('/register', [
            'name' => 'New Staff',
            'email' => 'staff@example.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'role' => 'admin',
        ])->assertRedirect('/');

        $user = User::where('email', 'staff@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
        $this->assertNotSame('SecurePass123', $user->password);
        $this->assertTrue(Hash::check('SecurePass123', $user->password));
    }

    public function test_registration_rejects_missing_duplicate_invalid_and_mismatched_details(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', [])->assertSessionHasErrors(['name', 'email', 'password']);
        $this->from('/register')->post('/register', [
            'name' => 'Staff',
            'email' => 'not-an-email',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ])->assertSessionHasErrors('email');
        $this->from('/register')->post('/register', [
            'name' => 'Staff',
            'email' => 'taken@example.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ])->assertSessionHasErrors('email');
        $this->from('/register')->post('/register', [
            'name' => 'Staff',
            'email' => 'new@example.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'DifferentPass123',
        ])->assertSessionHasErrors('password');
    }

    public function test_login_regenerates_the_session_and_uses_a_generic_invalid_credentials_error(): void
    {
        $user = User::factory()->create(['password' => 'SecurePass123']);
        $this->get('/login');
        $oldSessionId = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'SecurePass123'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->post('/logout');
        $wrongPassword = $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        $wrongEmail = $this->post('/login', ['email' => 'missing@example.com', 'password' => 'wrong-password']);

        $wrongPassword->assertSessionHasErrors(['email' => 'The provided credentials are incorrect.']);
        $wrongEmail->assertSessionHasErrors(['email' => 'The provided credentials are incorrect.']);
    }

    public function test_guest_is_redirected_from_student_and_course_routes(): void
    {
        foreach (['/students', '/students/create', '/courses', '/courses/create'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_api_requests_require_login_and_browser_visits_redirect_to_the_styled_pages(): void
    {
        $this->getJson('/api/students')->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->get('/api/students', ['Accept' => 'text/html'])
            ->assertRedirect('/students');

        $this->getJson('/api/students')->assertOk();
    }

    public function test_students_are_shared_between_authenticated_users_through_the_data_endpoint(): void
    {
        $student = Student::create([
            'name' => 'Shared Student',
            'email' => 'student@example.com',
            'phone' => '5551234567',
        ]);

        $this->actingAs(User::factory()->create())
            ->get('/students')
            ->assertOk()
            ->assertDontSee($student->name);

        $this->getJson('/students/data')
            ->assertOk()
            ->assertJsonPath('students.0.name', $student->name);
    }

    public function test_course_creation_uses_the_authenticated_owner_not_submitted_user_id(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($owner)->post('/courses', [
            'name' => 'Owned Course',
            'description' => 'A course created by a staff member.',
            'duration' => 12,
            'fee' => 500,
            'difficulty' => 'Easy',
            'user_id' => $otherUser->id,
        ])->assertRedirect('/courses');

        $this->assertDatabaseHas('courses', [
            'name' => 'Owned Course',
            'user_id' => $owner->id,
        ]);
    }

    public function test_regular_users_only_see_and_manage_their_own_courses(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownCourse = $otherUser->courses()->create([
            'name' => 'My Course', 'description' => 'Owned', 'duration' => 10,
            'fee' => 100, 'difficulty' => 'Easy', 'is_active' => true,
        ]);

        $this->actingAs($owner)->get('/courses')->assertOk()->assertDontSee('My Course');
        $this->get('/courses/'.$ownCourse->id)->assertForbidden();
        $this->get('/courses/'.$ownCourse->id.'/edit')->assertForbidden();
        $this->put('/courses/'.$ownCourse->id, [
            'name' => 'Changed', 'description' => 'Changed', 'duration' => 10,
            'fee' => 100, 'difficulty' => 'Easy',
        ])->assertForbidden();
        $this->delete('/courses/'.$ownCourse->id)->assertForbidden();
    }

    public function test_admin_can_view_and_manage_other_users_courses(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $course = $owner->courses()->create([
            'name' => 'Owner Course', 'description' => 'Owned', 'duration' => 10,
            'fee' => 100, 'difficulty' => 'Easy', 'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/courses')->assertOk()->assertSee($course->name);
        $this->get('/courses/'.$course->id)->assertOk();
        $this->get('/courses/'.$course->id.'/edit')->assertOk();
        $this->put('/courses/'.$course->id, [
            'name' => 'Admin Updated Course', 'description' => 'Updated by an admin', 'duration' => 14,
            'fee' => 200, 'difficulty' => 'Medium',
        ])->assertRedirect('/courses/'.$course->id);
        $this->delete('/courses/'.$course->id)->assertRedirect('/courses');
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_course_api_uses_authenticated_owner_and_applies_the_course_gate(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherCourse = $otherUser->courses()->create([
            'name' => 'Private API Course', 'description' => 'Owned by another user', 'duration' => 10,
            'fee' => 100, 'difficulty' => 'Easy', 'is_active' => true,
        ]);

        $this->actingAs($owner)->postJson('/api/courses', [
            'name' => 'API Owned Course',
            'description' => 'Created through the API.',
            'duration' => 8,
            'fee' => 150,
            'difficulty' => 'Medium',
            'user_id' => $otherUser->id,
        ])->assertCreated();

        $this->assertDatabaseHas('courses', [
            'name' => 'API Owned Course',
            'user_id' => $owner->id,
        ]);

        $this->getJson('/api/courses')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/courses/'.$otherCourse->id)->assertForbidden();
        $this->deleteJson('/api/courses/'.$otherCourse->id)->assertForbidden();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/students')->assertRedirect('/login');
    }
}
