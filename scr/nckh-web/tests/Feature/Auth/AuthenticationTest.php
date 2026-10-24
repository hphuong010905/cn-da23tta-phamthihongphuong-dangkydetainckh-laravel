<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_logout_and_session_protection(): void
    {
        $user = User::factory()->create([
            'email' => 'student@st.tvu.edu.vn',
            'role' => UserRole::Student,
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập');
        $this->post(route('login.store'), [
            'email' => ' STUDENT@ST.TVU.EDU.VN ',
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertRedirect(route('app.student'));
        $this->get(route('app.student'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('app.student'))->assertRedirect(route('login'));
    }

    public function test_invalid_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'student@st.tvu.edu.vn', 'role' => UserRole::Student]);

        $this->post(route('login.store'), [
            'email' => 'student@st.tvu.edu.vn',
            'password' => 'incorrect',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_existing_account_without_role_cannot_enter_portal(): void
    {
        User::factory()->create(['email' => 'legacy@example.test', 'role' => null]);

        $this->post(route('login.store'), [
            'email' => 'legacy@example.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
