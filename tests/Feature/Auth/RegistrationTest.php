<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->validRegistrationPayload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseCount('users', 1);
    }

    /**
     * T-security: a freshly registered user must never end up with any
     * role — admin accounts are only ever created/assigned manually (see
     * docs/DEPLOYMENT.md §8); there must be no path from public
     * self-registration to an admin/privileged role.
     */
    public function test_newly_registered_users_have_no_roles(): void
    {
        $this->post('/register', $this->validRegistrationPayload());

        $user = User::sole();

        $this->assertSame([], $user->getRoleNames()->all());
    }

    public function test_registration_is_rejected_silently_when_honeypot_field_is_filled(): void
    {
        $response = $this->post('/register', $this->validRegistrationPayload([
            'website' => 'https://spambot.example.com',
        ]));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        // Silent rejection: redirected back, no validation error surfaced.
        $response->assertSessionHasNoErrors();
    }

    public function test_registration_is_rejected_silently_when_submitted_too_fast(): void
    {
        $response = $this->post('/register', $this->validRegistrationPayload([
            // Rendered "now" instead of a few seconds ago — faster than any
            // human could plausibly fill in the form.
            'form_rendered_at' => encrypt(now()->timestamp),
        ]));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $response->assertSessionHasNoErrors();
    }

    public function test_registration_is_rejected_silently_when_time_trap_field_is_missing(): void
    {
        $payload = $this->validRegistrationPayload();
        unset($payload['form_rendered_at']);

        $response = $this->post('/register', $payload);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $response->assertSessionHasNoErrors();
    }

    public function test_registration_is_rejected_silently_when_time_trap_field_is_tampered(): void
    {
        $response = $this->post('/register', $this->validRegistrationPayload([
            'form_rendered_at' => 'not-a-real-encrypted-value',
        ]));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_is_throttled_beyond_the_per_hour_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/register', $this->validRegistrationPayload([
                'email' => "user{$i}@example.com",
            ]));

            $response->assertRedirect(route('dashboard', absolute: false));
            $this->post('/logout');
        }

        $response = $this->post('/register', $this->validRegistrationPayload([
            'email' => 'one-too-many@example.com',
        ]));

        $response->assertStatus(429);
        $this->assertDatabaseCount('users', 5);
    }

    public function test_registration_form_and_submission_are_blocked_when_disabled(): void
    {
        config(['auth_registration.enabled' => false]);

        $getResponse = $this->get('/register');
        $getResponse->assertRedirect(route('login'));

        $postResponse = $this->post('/register', $this->validRegistrationPayload());
        $postResponse->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    /**
     * @return array<string, string>
     */
    private function validRegistrationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            // Honeypot left blank (as a human would) and the time-trap
            // timestamp backdated so it clears the min-seconds check.
            'website' => '',
            'form_rendered_at' => encrypt(now()->subSeconds(5)->timestamp),
        ], $overrides);
    }
}
