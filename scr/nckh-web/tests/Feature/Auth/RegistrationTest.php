<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_pages_render_with_the_correct_email_domain(): void
    {
        $this->get(route('register.student'))->assertOk()->assertSee('@st.tvu.edu.vn')
            ->assertSee('name="student_code"', false)->assertSee('name="class_name"', false);
        $this->get(route('register.lecturer'))->assertOk()->assertSee('@tvu.edu.vn')
            ->assertDontSee('name="student_code"', false)->assertDontSee('name="class_name"', false);
    }

    public function test_student_registration_normalizes_email_assigns_role_and_sends_verification(): void
    {
        Notification::fake();

        $response = $this->post(route('register.student.store'), $this->studentData('  SINHVIEN@ST.TVU.EDU.VN  '));

        $response->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'sinhvien@st.tvu.edu.vn')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertSame('001SVTEST', $user->student_code);
        $this->assertSame('Công nghệ thông tin A', $user->class_name);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->approved_at);
        $this->assertNull($user->approved_by_user_id);
        $this->assertTrue(Hash::check('password123', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_student_registration_requires_both_profile_fields_and_rejects_invalid_input(): void
    {
        $this->from(route('register.student'))
            ->post(route('register.student.store'), $this->data('student@st.tvu.edu.vn'))
            ->assertSessionHasErrors(['student_code', 'class_name']);

        foreach ([
            ['student_code' => ' ', 'class_name' => ' '],
            ['student_code' => ['invalid'], 'class_name' => ['invalid']],
            ['student_code' => str_repeat('0', 51), 'class_name' => str_repeat('a', 256)],
        ] as $fields) {
            $this->from(route('register.student'))->post(route('register.student.store'), $fields + $this->data('student@st.tvu.edu.vn'))
                ->assertRedirect(route('register.student'))
                ->assertSessionHasErrors(['student_code', 'class_name']);
            $this->get(route('register.student'))->assertOk();
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_student_code_is_rejected_regardless_of_case_and_outer_spaces(): void
    {
        User::factory()->create([
            'role' => UserRole::Student,
            'email' => 'existing@st.tvu.edu.vn',
            'student_code' => '001SVTEST',
        ]);

        $this->from(route('register.student'))
            ->post(route('register.student.store'), $this->studentData('new@st.tvu.edu.vn'))
            ->assertRedirect(route('register.student'))
            ->assertSessionHasErrors(['student_code' => 'Mã số sinh viên này đã được đăng ký.']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_student_code_collision_between_validation_and_save_returns_a_field_error(): void
    {
        Notification::fake();

        User::creating(function (User $user): void {
            if ($user->email === 'second@st.tvu.edu.vn') {
                User::query()->insert([
                    'name' => 'Sinh viên đã đăng ký trước',
                    'email' => 'first@st.tvu.edu.vn',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Student->value,
                    'student_code' => $user->student_code,
                    'class_name' => $user->class_name,
                ]);
            }
        });

        $this->from(route('register.student'))
            ->post(route('register.student.store'), $this->studentData('second@st.tvu.edu.vn'))
            ->assertRedirect(route('register.student'))
            ->assertSessionHasErrors(['student_code' => 'Mã số sinh viên này đã được đăng ký.']);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['email' => 'first@st.tvu.edu.vn', 'student_code' => '001SVTEST']);
        $this->assertGuest();
        Notification::assertNothingSent();
    }

    public function test_existing_students_can_keep_a_null_student_code_and_class(): void
    {
        $students = User::factory()->count(2)->create(['role' => UserRole::Student]);

        foreach ($students as $student) {
            $this->assertNull($student->fresh()->student_code);
            $this->assertNull($student->fresh()->class_name);
        }
    }

    public function test_student_wrong_domain_is_rejected(): void
    {
        foreach (['user@tvu.edu.vn', 'user@st.tvu.edu.vn.evil'] as $email) {
            $this->post(route('register.student.store'), $this->studentData($email))
                ->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_lecturer_registration_requires_exact_domain_and_remains_unapproved(): void
    {
        Notification::fake();

        $this->post(route('register.lecturer.store'), $this->data('  GIANGVIEN@TVU.EDU.VN '))
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'giangvien@tvu.edu.vn')->firstOrFail();
        $this->assertSame(UserRole::Lecturer, $user->role);
        $this->assertNull($user->approved_at);
        $this->assertNull($user->student_code);
        $this->assertNull($user->class_name);
        Notification::assertSentTo($user, VerifyEmail::class);

        auth()->logout();
        $this->post(route('register.lecturer.store'), $this->data('user@st.tvu.edu.vn'))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_lecturer_registration_does_not_accept_student_profile_fields(): void
    {
        $this->post(route('register.lecturer.store'), $this->studentData('lecturer@tvu.edu.vn'))
            ->assertSessionHasErrors(['student_code', 'class_name']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_role_and_approval_fields_cannot_be_supplied_by_public_registration(): void
    {
        foreach ([UserRole::SchoolStaff, UserRole::Admin] as $role) {
            $this->post(route('register.student.store'), $this->studentData('user@st.tvu.edu.vn') + [
                'role' => $role->value,
                'approved_at' => now()->toDateTimeString(),
                'approved_by_user_id' => 1,
                'email_verified_at' => now()->toDateTimeString(),
            ])->assertSessionHasErrors(['role', 'approved_at', 'approved_by_user_id', 'email_verified_at']);
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_email_is_rejected_after_normalization(): void
    {
        User::factory()->create(['email' => 'taken@st.tvu.edu.vn']);

        $this->post(route('register.student.store'), $this->studentData('  TAKEN@ST.TVU.EDU.VN '))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_signed_in_user_cannot_create_another_account(): void
    {
        $user = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($user)->post(route('register.lecturer.store'), $this->data('other@tvu.edu.vn'))
            ->assertRedirect(route('home'));
        $this->assertDatabaseCount('users', 1);
    }

    private function data(string $email): array
    {
        return [
            'name' => 'Người kiểm thử',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    private function studentData(string $email): array
    {
        return $this->data($email) + [
            'student_code' => '  001svtest  ',
            'class_name' => '  Công nghệ thông tin A  ',
        ];
    }
}
