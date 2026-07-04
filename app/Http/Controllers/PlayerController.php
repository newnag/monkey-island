<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetupNicknameRequest;
use App\Http\Requests\UpdateNicknameRequest;
use App\Models\Player;
use App\Services\PlayerCookieService;
use Illuminate\Support\Facades\Cookie;

class PlayerController extends Controller
{
    public function __construct(private readonly PlayerCookieService $playerCookies) {}

    public function showNicknameSetup()
    {
        return view('player.nickname-setup');
    }

    public function setupNickname(SetupNicknameRequest $request)
    {
        $validated = $request->validated();

        // Check if player already exists with cookie
        $player = $this->currentPlayer();

        // Create new player or update existing
        if ($player) {
            $player->update([
                'nickname' => $validated['nickname'],
                'ip_address' => $request->ip(),
            ]);
        } else {
            $player = Player::create([
                'player_code' => Player::generatePlayerCode(),
                'nickname' => $validated['nickname'],
                'ip_address' => $request->ip(),
            ]);
        }

        // Set cookies for 30 days
        $this->playerCookies->issue($player);
        Cookie::queue('player_nickname', $player->nickname, config('game.player_cookie_minutes'));

        return redirect()->route('home')->with('success', 'ยินดีต้อนรับ '.$player->nickname.'!');
    }

    public function editNickname()
    {
        $player = $this->currentPlayer();

        if (! $player) {
            return redirect()->route('player.nickname-setup');
        }

        return view('player.edit-nickname', compact('player'));
    }

    public function updateNickname(UpdateNicknameRequest $request)
    {
        $validated = $request->validated();

        $player = $this->currentPlayer();

        if (! $player) {
            return redirect()->route('player.nickname-setup');
        }

        $player->update([
            'nickname' => $validated['nickname'],
        ]);

        // Update cookie
        Cookie::queue('player_nickname', $player->nickname, config('game.player_cookie_minutes'));

        return redirect()->route('home')->with('success', 'เปลี่ยนชื่อเล่นเป็น '.$player->nickname.' แล้ว!');
    }
}
