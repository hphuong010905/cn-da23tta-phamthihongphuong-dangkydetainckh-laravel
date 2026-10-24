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
        $this->get(route('register.student'))->assertOk()->assertSee('@st.tvu.edu.vn');
        $this->get(route('register.lecturer'))->assertOk()->assertSee('@tvu.edu.vn');
    }

    public function test_student_registration_normalizes_email_assigns_role_and_sends_verification(): void
    {
        Notification::fake();

        $response = $this->post(route('register.student.store'), $this->data('  SINHVIEN@ST.TVU.EDU.VN  '));

        $response->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'sinhvien@st.tvu.edu.vn')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->approved_at);
        $this->assertNull($user->approved_by_user_id);
        $this->assertTrue(Hash::check('password123', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_student_wrong_domain_is_rejected(): void
    {
        foreach (['user@tvu.edu.vn', 'user@st.tvu.edu.vn.evil'] as $email) {
            $this->post(route('register.student.store'), $this->data($email))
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
        Notification::assertSentTo($user, VerifyEmail::class);

        auth()->logout();
        $this->post(route('register.lecturer.store'), $this->data('user@st.tvu.edu.vn'))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_role_and_approval_fields_cannot_be_supplied_by_public_registration(): void
    {
        foreach ([UserRole::SchoolStaff, UserRole::Admin] as $role) {
            $this->post(route('register.student.store'), $this->data('user@st.tvu.edu.vn') + [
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

        $this->post(route('register.student.store'), $this->data('  TAKEN@ST.TVU.EDU.VN '))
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
}
