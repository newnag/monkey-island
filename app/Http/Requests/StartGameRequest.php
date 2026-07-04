<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates POST /game/start (GameController::start()).
 */
class StartGameRequest extends FormRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'subject_id' => 'required|exists:subjects,id',
            'mode' => 'required|in:'.implode(',', config('game.modes')),
        ];
    }
}
