<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_forgot_password_requests_are_throttled_beyond_the_per_hour_limit(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        // Note: requests 2 and 3 also trip Laravel's own PasswordBroker
        // cooldown (config('auth.passwords.users.throttle'), 60s between
        // sends to the *same* email) and come back as a normal redirect
        // with a "please wait" session error — that's independent, existing
        // behaviour. What we're asserting here is our own named limiter:
        // it runs in front of the controller, so the request count alone
        // (regardless of whether the broker actually sent anything) is
        // what trips the 429 on the 4th attempt.
        for ($i = 0; $i < 3; $i++) {
            $response = $this->post('/forgot-password', ['email' => $user->email]);
            $response->assertStatus(302);
        }

        // 4th request within the hour for the same IP+email must be throttled.
        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertStatus(429);
    }

    public function test_forgot_password_throttle_is_keyed_per_email_not_shared_across_emails(): void
    {
        Notification::fake();

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['email' => $userA->email])
                ->assertStatus(302);
        }

        // userA is now throttled (4th request for that email)...
        $this->post('/forgot-password', ['email' => $userA->email])
            ->assertStatus(429);

        // ...but the same IP requesting a different email must be unaffected.
        $response = $this->post('/forgot-password', ['email' => $userB->email]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
    }

    public function test_reset_password_requests_are_throttled_beyond_the_per_hour_limit(): void
    {
        $user = User::factory()->create();

        $payload = [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        for ($i = 0; $i < 10; $i++) {
            $response = $this->post('/reset-password', $payload);
            $response->assertStatus(302);
        }

        $response = $this->post('/reset-password', $payload);

        $response->assertStatus(429);
    }
}
