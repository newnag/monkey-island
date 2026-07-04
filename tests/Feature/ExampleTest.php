<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `/` is `GameController::welcome()`, which redirects to
     * `player.nickname-setup` whenever the visitor has no `player_code`
     * cookie or that player has no nickname yet (see
     * `GameController::playerHasNickname()`). This is a guest by default
     * with no cookie, so a 302 redirect — not a 200 — is the correct,
     * intentional response. This was previously asserting 200 (a leftover
     * from the Laravel starter template, before `welcome()` grew this
     * redirect); it was never updated to match app behavior, which is why
     * it started failing once RefreshDatabase-backed feature tests were
     * added to this suite. Not a bug introduced by the recent
     * GameService/admin-routes changes.
     */
    public function test_the_application_redirects_a_guest_without_a_player_cookie_to_nickname_setup(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('player.nickname-setup'));
    }
}
