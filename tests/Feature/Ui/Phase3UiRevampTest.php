<?php

namespace Tests\Feature\Ui;

use App\Models\Card;
use App\Models\Player;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class Phase3UiRevampTest extends TestCase
{
    use RefreshDatabase;

    private function playerCookies(): array
    {
        $player = Player::create([
            'player_code' => Player::generatePlayerCode(),
            'nickname' => 'มังกี้เทส',
        ]);

        return [
            'player_code' => Crypt::encryptString($player->player_code),
            'player_nickname' => $player->nickname,
        ];
    }

    public function test_home_renders_modern_playful_quiz_ui_without_font_awesome_cdn(): void
    {
        Subject::create(['name' => 'วิทยาศาสตร์', 'description' => 'ทดสอบ', 'is_active' => true]);

        $response = $this->withUnencryptedCookies($this->playerCookies())->get(route('home'));

        $response->assertOk();
        $response->assertSee('IBM Plex Sans Thai', false);
        $response->assertDontSee('font-awesome', false);
        $response->assertSee('Single Mode');
        $response->assertSee('Mixed Mode');
        $response->assertSee('Fun Mode');
        $response->assertSee('Ranking Mode');
        $response->assertSee('อันดับ');
        $response->assertSee('การ์ดสะสม');
        $response->assertSee('Streak สูงสุด');
    }

    public function test_gacha_cards_collection_and_leaderboard_render_with_lazy_images_and_no_font_awesome(): void
    {
        Card::create([
            'name' => 'หนุมานทองคำ',
            'description' => 'การ์ดทดสอบ',
            'rarity' => 'legendary',
            'image_path' => 'cards/test.png',
            'rarity_weight' => 3,
        ]);

        $cookies = $this->playerCookies();

        foreach ([
            route('game.leaderboard'),
            route('gacha.index'),
            route('cards.index'),
            route('cards.collection'),
        ] as $url) {
            $resp = $this->withUnencryptedCookies($cookies)->get($url);
            $resp->assertOk();
            $resp->assertDontSee('font-awesome', false);
        }

        $cardsResp = $this->withUnencryptedCookies($cookies)->get(route('cards.index'));
        $cardsResp->assertSee('loading="lazy"', false);
    }

    public function test_play_and_ranking_start_pages_render_cleanly(): void
    {
        Subject::create(['name' => 'คณิตศาสตร์', 'description' => 'ทดสอบ', 'is_active' => true]);
        $cookies = $this->playerCookies();

        $this->withUnencryptedCookies($cookies)->get(route('game.play', 'single'))->assertOk()->assertDontSee('font-awesome', false);
        $this->withUnencryptedCookies($cookies)->get(route('game.play', 'ranking'))->assertOk()->assertDontSee('font-awesome', false);
    }
}
