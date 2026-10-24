<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_verification_link_unlocks_student_area(): void
    {
        $user = User::factory()->unverified()->create(['role' => UserRole::Student]);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get(route('app.student'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee($user->email);
        $this->get($url)->assertRedirect(route('home'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('app.student'))->assertOk();
    }

    public function test_invalid_signature_cannot_verify_email(): void
    {
        $user = User::factory()->unverified()->create(['role' => UserRole::Student]);

        $this->actingAs($user)->get(route('verification.verify', [
            'id' => $user->getKey(), 'hash' => sha1($user->email),
        ]))->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_uses_notification_and_is_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['role' => UserRole::Student]);
        $this->actingAs($user);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('verification.send'))->assertRedirect();
        }

        Notification::assertSentToTimes($user, VerifyEmail::class, 6);
        $this->post(route('verification.send'))->assertStatus(429);
    }
}
