<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates POST /game/submit-answer (GameController::submitAnswer()).
 *
 * All correctness/scoring logic is server-authoritative and lives in
 * GameService — this only validates the shape of what the client supplied.
 */
class SubmitAnswerRequest extends FormRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'session_id' => 'required|string',
            'question_id' => 'required|integer',
            'selected_answer' => 'nullable|string|in:option_a,option_b,option_c,option_d',
            'time_left' => 'required|integer',
            'time_up' => 'boolean',
        ];
    }
}
