<?php

namespace App\Exports;

use App\Models\Question;
use App\Support\SpreadsheetSanitizer;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class QuestionsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly ?int $subjectId = null) {}

    public function collection(): Collection
    {
        $query = Question::with('subject')->orderBy('id');

        if ($this->subjectId !== null) {
            $query->where('subject_id', $this->subjectId);
        }

        return $query->get();
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'id',
            'subject_id',
            'subject_name',
            'question_text',
            'option_a',
            'option_b',
            'option_c',
            'option_d',
            'correct_answer',
            'difficulty',
            'is_active',
        ];
    }

    /**
     * @param  Question  $question
     * @return array<int, mixed>
     */
    public function map($question): array
    {
        return [
            $question->id,
            $question->subject_id,
            SpreadsheetSanitizer::sanitizeForExport($question->subject?->name ?? ''),
            SpreadsheetSanitizer::sanitizeForExport($question->question_text),
            SpreadsheetSanitizer::sanitizeForExport($question->option_a),
            SpreadsheetSanitizer::sanitizeForExport($question->option_b),
            SpreadsheetSanitizer::sanitizeForExport($question->option_c),
            SpreadsheetSanitizer::sanitizeForExport($question->option_d),
            SpreadsheetSanitizer::sanitizeForExport($question->correct_answer),
            SpreadsheetSanitizer::sanitizeForExport($question->difficulty ?? 'medium'),
            $question->is_active ? '1' : '0',
        ];
    }
}
