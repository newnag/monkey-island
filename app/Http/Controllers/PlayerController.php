<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetupNicknameRequest;
use App\Http\Requests\UpdateNicknameRequest;
use App\Models\Player;
use App\Services\PlayerCookieService;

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

        // Set hardened cookies for 30 days
        $this->playerCookies->issue($player, $request);
        $this->playerCookies->issueNickname((string) $player->nickname, $request);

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

        // Update hardened nickname cookie
        $this->playerCookies->issueNickname((string) $player->nickname, $request);

        return redirect()->route('home')->with('success', 'เปลี่ยนชื่อเล่นเป็น '.$player->nickname.' แล้ว!');
    }
}
