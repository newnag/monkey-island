<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates POST /game/use-helper (GameController::useHelper()).
 */
class UseHelperRequest extends FormRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'session_id' => 'required|string',
            'helper_type' => 'required|string|in:'.implode(',', config('game.helper_types')),
            'question_id' => 'required|integer',
        ];
    }
}
