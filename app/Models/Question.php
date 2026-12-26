<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'subject_id',
        'question_text',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'image_path',
        'status',
    ];

    protected $casts = [
        'correct_answer' => 'string',
        'status' => 'boolean',
    ];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function getOptionsAttribute()
    {
        return [
            'a' => $this->option_a,
            'b' => $this->option_b,
            'c' => $this->option_c,
            'd' => $this->option_d,
        ];
    }

    public function getShuffledOptionsAndCorrectAnswer()
    {
        $originalOptions = [
            'a' => $this->option_a,
            'b' => $this->option_b,
            'c' => $this->option_c,
            'd' => $this->option_d,
        ];

        $nonEmptyOptions = array_filter($originalOptions, function ($option) {
            return ! empty(trim((string) $option));
        });

        if (count($nonEmptyOptions) < 2) {
            return [
                'options' => [
                    'option_a' => $this->option_a,
                    'option_b' => $this->option_b,
                    'option_c' => $this->option_c,
                    'option_d' => $this->option_d,
                ],
                'option_map' => ['a' => 'a', 'b' => 'b', 'c' => 'c', 'd' => 'd'],
                'correct_answer' => $this->correct_answer,
            ];
        }

        $optionsWithKeys = [];
        foreach ($nonEmptyOptions as $key => $value) {
            $optionsWithKeys[] = [
                'key' => $key,
                'value' => $value,
                'is_correct' => ($key === $this->correct_answer),
            ];
        }

        shuffle($optionsWithKeys);

        $shuffledOptions = [
            'option_a' => '',
            'option_b' => '',
            'option_c' => '',
            'option_d' => '',
        ];
        $optionMap = [
            'a' => null,
            'b' => null,
            'c' => null,
            'd' => null,
        ];

        $newCorrectAnswer = '';
        $optionKeys = ['a', 'b', 'c', 'd'];

        for ($i = 0; $i < count($optionsWithKeys) && $i < 4; $i++) {
            $slot = $optionKeys[$i];
            $shuffledOptions['option_'.$slot] = $optionsWithKeys[$i]['value'];
            $optionMap[$slot] = $optionsWithKeys[$i]['key'];

            if ($optionsWithKeys[$i]['is_correct']) {
                $newCorrectAnswer = $slot;
            }
        }

        return [
            'options' => $shuffledOptions,
            'option_map' => $optionMap,
            'correct_answer' => $newCorrectAnswer,
        ];
    }

    public function getShuffledOptionsAttribute()
    {
        $shuffledData = $this->getShuffledOptionsAndCorrectAnswer();

        return $shuffledData['options'];
    }

    public function getShuffledCorrectAnswerAttribute()
    {
        $shuffledData = $this->getShuffledOptionsAndCorrectAnswer();

        return $shuffledData['correct_answer'];
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }
}
