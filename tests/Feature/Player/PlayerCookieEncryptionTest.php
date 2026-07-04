<?php

namespace Tests\Feature\Player;

use Database\Factories\PlayerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

/**
 * T3.1: coverage for App\Services\PlayerCookieService — the encrypted
 * `player_code` identity cookie and its time-boxed legacy plain-text
 * fallback. Uses `GET /edit-nickname` as the "protected resource" probe
 * throughout (it 200s with the resolved player when the cookie is honored,
 * and redirects to nickname-setup otherwise) since PlayerCookieService
 * itself has no dedicated HTTP surface.
 */
class PlayerCookieEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_properly_encrypted_player_code_cookie_resolves_to_the_correct_player(): void
    {
        $player = PlayerFactory::new()->create();

        $encrypted = Crypt::encryptString($player->player_code);

        $response = $this->withUnencryptedCookie('player_code', $encrypted)->get('/edit-nickname');

        $response->assertOk();
        $response->assertViewHas('player', fn ($viewPlayer) => $viewPlayer->id === $player->id);
    }

    public function test_a_legacy_plaintext_player_code_cookie_is_accepted_once_and_self_heals_to_encrypted(): void
    {
        $player = PlayerFactory::new()->create();

        $response = $this->withUnencryptedCookie('player_code', $player->player_code)->get('/edit-nickname');

        $response->assertOk();
        $response->assertViewHas('player', fn ($viewPlayer) => $viewPlayer->id === $player->id);

        $cookie = $response->getCookie('player_code', decrypt: false);
        $this->assertNotNull($cookie, 'A re-issued player_code cookie should be queued on the response.');
        $this->assertNotSame(
            $player->player_code,
            $cookie->getValue(),
            'The re-issued cookie must be encrypted, never the bare code.'
        );
        $this->assertSame($player->player_code, Crypt::decryptString($cookie->getValue()));
    }

    public function test_a_garbage_player_code_cookie_value_does_not_authenticate(): void
    {
        PlayerFactory::new()->create();

        $response = $this->withUnencryptedCookie('player_code', 'not-a-valid-cookie-value')->get('/edit-nickname');

        $response->assertRedirect(route('player.nickname-setup'));
    }

    public function test_a_tampered_encrypted_player_code_cookie_does_not_authenticate(): void
    {
        $player = PlayerFactory::new()->create();

        $encrypted = Crypt::encryptString($player->player_code);
        $lastChar = substr($encrypted, -1);
        $tampered = substr($encrypted, 0, -1).($lastChar === 'a' ? 'b' : 'a');

        $response = $this->withUnencryptedCookie('player_code', $tampered)->get('/edit-nickname');

        $response->assertRedirect(route('player.nickname-setup'));
    }

    /**
     * Proves the legacy fallback is genuinely time-boxed: once ops disable
     * it (docs/DEPLOYMENT.md, ~30 days after this change deploys), a bare
     * 10-digit player_code — guessed, leaked, or otherwise obtained without
     * the encrypted cookie — can no longer be used to impersonate a player.
     */
    public function test_disabling_the_legacy_fallback_rejects_a_bare_plaintext_player_code(): void
    {
        config(['player.legacy_cookie_fallback' => false]);

        $player = PlayerFactory::new()->create();

        $response = $this->withUnencryptedCookie('player_code', $player->player_code)->get('/edit-nickname');

        $response->assertRedirect(route('player.nickname-setup'));
    }

    public function test_a_bare_code_that_does_not_belong_to_any_player_does_not_authenticate(): void
    {
        $response = $this->withUnencryptedCookie('player_code', '9999999999')->get('/edit-nickname');

        $response->assertRedirect(route('player.nickname-setup'));
    }
}
