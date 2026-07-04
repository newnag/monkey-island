<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Security-critical coverage for the `admin.*` route group, which is
 * protected by `['auth', 'verified', 'role:admin']` (routes/web.php). Uses
 * the real Spatie\Permission `role:admin` middleware — no mocking.
 */
class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_without_admin_role_is_forbidden(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin/dashboard');

        $response->assertForbidden();
    }

    public function test_authenticated_user_with_admin_role_can_access_dashboard(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
    }

    public function test_admin_role_gate_also_protects_subject_and_question_resource_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/subjects')->assertForbidden();
        $this->actingAs($user)->get('/admin/questions')->assertForbidden();
    }

    /**
     * SECURITY FINDING (documented, not fixed here — out of scope for a test
     * suite per task constraints): `routes/web.php` protects `/admin/*` with
     * `['auth', 'verified', 'role:admin']`, implying email verification is
     * meant to be enforced before granting admin access. However
     * `App\Models\User` has `implements MustVerifyEmail` commented out
     * (`// use Illuminate\Contracts\Auth\MustVerifyEmail;`), so
     * `Illuminate\Auth\Middleware\EnsureEmailIsVerified` treats every user as
     * already verified (it only enforces verification when
     * `$user instanceof MustVerifyEmail`). The net effect: the `verified`
     * middleware on admin routes is currently a silent no-op, and an
     * unverified account with the `admin` role gets straight through. This
     * test locks in and documents *actual* current behavior; it should be
     * flipped to assert a redirect to `verification.notice` once
     * `MustVerifyEmail` is (re-)enabled on the User model — a decision for
     * the backend team, not something this test suite should silently patch.
     */
    public function test_unverified_admin_currently_bypasses_email_verification_no_op(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $admin = User::factory()->unverified()->create();
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
    }
}
