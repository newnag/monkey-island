<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSession extends Model
{
    /**
     * `total_score`, `correct_answers`, and `helpers_used` are deliberately
     * excluded from mass assignment (T3.3, extended in T4.6 when the 4
     * `helper_*` boolean columns were consolidated into `helpers_used`):
     * they are server-authoritative game state, computed and written
     * exclusively by App\Services\GameService/App\Services\HelperService
     * (and GameController::useHelper()) via query-builder
     * `update()`/`increment()` calls, which bypass Eloquent mass assignment
     * entirely and are therefore unaffected by this list. Keeping them off
     * $fillable is defense-in-depth against a future
     * `GameSession::create()`/`$model->update()` call ever being fed
     * client-controlled input directly.
     */
    protected $fillable = [
        'player_id',
        'subject_id',
        'session_id',
        'mode',
        'total_questions',
        'time_taken',
        'answers',
        'started_at',
        'finished_at',
        'status',
        'is_completed',
        'current_question_index',
        'question_started_at',
        'question_extra_seconds',
        'completed_at',
    ];

    protected $casts = [
        'helpers_used' => 'array',
        'answers' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'completed_at' => 'datetime',
        'question_started_at' => 'datetime',
        'is_completed' => 'boolean',
    ];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function leaderboard()
    {
        return $this->hasOne(Leaderboard::class);
    }

    public function getAccuracyAttribute()
    {
        return $this->total_questions > 0
            ? round(($this->correct_answers / $this->total_questions) * 100, 2)
            : 0;
    }

    public function getFormattedTimeAttribute()
    {
        $minutes = floor($this->time_taken / 60);
        $seconds = $this->time_taken % 60;

        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByMode($query, $mode)
    {
        return $query->where('mode', $mode);
    }
}
