<?php

namespace Tests\Feature\Player;

use App\Models\Player;
use Database\Factories\PlayerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

/**
 * Coverage for the cookie-based (no-login) player identity flow:
 * Player::generatePlayerCode() + PlayerController's nickname setup/edit
 * actions and the `player_code` / `player_nickname` cookies they manage.
 */
class PlayerNicknameTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_player_code_produces_a_unique_ten_digit_zero_padded_code(): void
    {
        $code = Player::generatePlayerCode();

        $this->assertSame(10, strlen($code));
        $this->assertMatchesRegularExpression('/^\d{10}$/', $code);
    }

    public function test_generate_player_code_never_collides_with_an_existing_code(): void
    {
        // Force every "random" candidate to collide with an existing code
        // except the very last one, proving the retry loop in
        // Player::generatePlayerCode() actually re-queries the DB.
        $existing = PlayerFactory::new()->create(['player_code' => '0000000001']);

        for ($i = 0; $i < 20; $i++) {
            $code = Player::generatePlayerCode();
            $this->assertDatabaseMissing('players', ['player_code' => $code]);
        }

        $this->assertDatabaseHas('players', ['player_code' => $existing->player_code]);
    }

    public function test_visiting_the_site_without_a_player_cookie_redirects_to_nickname_setup(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('player.nickname-setup'));
    }

    public function test_new_player_can_set_a_nickname_and_receives_a_player_code_cookie(): void
    {
        $response = $this->post('/nickname-setup', ['nickname' => 'TestHero']);

        $response->assertRedirect(route('home'));

        $player = Player::where('nickname', 'TestHero')->first();
        $this->assertNotNull($player);
        $this->assertNotEmpty($player->player_code);

        // player_code is excluded from Laravel's automatic cookie
        // encryption/decryption (see bootstrap/app.php) and instead
        // encrypted directly by PlayerCookieService, so the raw Set-Cookie
        // value on the response is ciphertext, not the plain code — assert
        // by decrypting it ourselves instead of assertCookie()'s built-in
        // (differently-formatted) decryption.
        $cookie = $response->getCookie('player_code', decrypt: false);
        $this->assertNotNull($cookie);
        $this->assertSame($player->player_code, Crypt::decryptString($cookie->getValue()));

        $response->assertCookie('player_nickname', 'TestHero');
    }

    public function test_nickname_is_required_and_bounded_between_one_and_twenty_characters(): void
    {
        $this->post('/nickname-setup', ['nickname' => ''])
            ->assertSessionHasErrors('nickname');

        $this->post('/nickname-setup', ['nickname' => str_repeat('a', 21)])
            ->assertSessionHasErrors('nickname');

        $this->assertDatabaseCount('players', 0);
    }

    public function test_setting_nickname_again_with_an_existing_player_code_cookie_updates_the_same_player_instead_of_creating_a_new_one(): void
    {
        $player = PlayerFactory::new()->create(['nickname' => 'OldName']);

        // Bare/plain-text cookie: simulates a returning player whose cookie
        // predates the encrypted `player_code` change (see PlaysGame's
        // playAsNewPlayer() docblock and PlayerCookieEncryptionTest).
        $response = $this->withUnencryptedCookie('player_code', $player->player_code)
            ->post('/nickname-setup', ['nickname' => 'NewName']);

        $response->assertRedirect(route('home'));

        $this->assertDatabaseCount('players', 1);
        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'nickname' => 'NewName',
        ]);
    }

    public function test_edit_nickname_page_redirects_to_setup_when_no_player_cookie_present(): void
    {
        $response = $this->get('/edit-nickname');

        $response->assertRedirect(route('player.nickname-setup'));
    }

    public function test_edit_nickname_page_renders_for_a_known_player_cookie(): void
    {
        $player = PlayerFactory::new()->create();

        $response = $this->withUnencryptedCookie('player_code', $player->player_code)->get('/edit-nickname');

        $response->assertOk();
        $response->assertViewHas('player', fn ($viewPlayer) => $viewPlayer->id === $player->id);
    }

    public function test_update_nickname_persists_the_new_nickname_and_cookie(): void
    {
        $player = PlayerFactory::new()->create(['nickname' => 'Before']);

        $response = $this->withUnencryptedCookie('player_code', $player->player_code)
            ->post('/edit-nickname', ['nickname' => 'After']);

        $response->assertRedirect(route('home'));
        $response->assertCookie('player_nickname', 'After');

        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'nickname' => 'After',
        ]);
    }

    /**
     * T3.6: the `/clear-player` debug route (marked "remove in production")
     * has been deleted outright — it served no purpose beyond local
     * debugging and had no auth/CSRF protection of its own beyond the
     * default `web` group.
     */
    public function test_clear_player_debug_route_no_longer_exists(): void
    {
        $player = PlayerFactory::new()->create();

        $response = $this->withUnencryptedCookie('player_code', $player->player_code)->get('/clear-player');

        $response->assertNotFound();
    }
}
