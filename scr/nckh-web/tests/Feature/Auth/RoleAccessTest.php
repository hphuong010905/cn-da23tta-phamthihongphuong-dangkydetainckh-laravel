<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_can_open_only_its_own_area(): void
    {
        $areas = [
            UserRole::Student->value => 'app.student',
            UserRole::Lecturer->value => 'app.lecturer',
            UserRole::SchoolStaff->value => 'app.school-staff',
            UserRole::Admin->value => 'app.admin',
        ];

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'approved_at' => $role === UserRole::Lecturer ? now() : null,
            ]);
            $this->actingAs($user);

            foreach ($areas as $areaRole => $routeName) {
                $this->get(route($routeName))->assertStatus($role->value === $areaRole ? 200 : 403);
            }

            $this->get(route('home'))->assertRedirect(route($areas[$role->value]));
            auth()->logout();
        }
    }

    public function test_verified_but_unapproved_lecturer_is_blocked_from_business_area(): void
    {
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]);

        $this->actingAs($lecturer)->get(route('home'))
            ->assertRedirect(route('account.approval-pending'));
        $this->get(route('account.approval-pending'))->assertOk();
        $this->get(route('app.lecturer'))->assertForbidden();
    }

    public function test_unverified_users_cannot_access_any_business_area(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->unverified()->create([
                'role' => $role,
                'approved_at' => $role === UserRole::Lecturer ? now() : null,
            ]);
            $this->actingAs($user)->get(route(match ($role) {
                UserRole::Student => 'app.student',
                UserRole::Lecturer => 'app.lecturer',
                UserRole::SchoolStaff => 'app.school-staff',
                UserRole::Admin => 'app.admin',
            }))->assertRedirect(route('verification.notice'));
            auth()->logout();
        }
    }

    public function test_prototype_routes_still_render_without_authentication(): void
    {
        foreach (['login', 'dashboard', 'projects', 'projects.create', 'schedule', 'documents'] as $routeName) {
            $this->get(route('prototype.'.$routeName))->assertOk();
        }
    }
}
