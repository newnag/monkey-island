<?php

namespace App\Imports;

use App\Models\Question;
use App\Models\Subject;
use App\Support\SpreadsheetSanitizer;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionsImport implements ToCollection, WithHeadingRow
{
    public const MAX_ROWS = 500;

    private int $importedCount = 0;

    public function __construct(private readonly ?int $defaultSubjectId = null) {}

    public function collection(Collection $rows): void
    {
        if ($rows->count() > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'ไฟล์มีจำนวนแถวเกินกำหนด (สูงสุด '.self::MAX_ROWS.' ข้อต่อครั้ง)',
            ]);
        }

        $validSubjectIds = Subject::pluck('id')->all();

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // heading row is line 1

            $subjectId = isset($row['subject_id']) && $row['subject_id'] !== ''
                ? (int) $row['subject_id']
                : $this->defaultSubjectId;

            if (! $subjectId || ! in_array($subjectId, $validSubjectIds, true)) {
                throw ValidationException::withMessages([
                    'file' => "แถวที่ {$rowNumber}: ไม่พบ subject_id ที่ถูกต้อง",
                ]);
            }

            $questionText = SpreadsheetSanitizer::sanitizeForImport($row['question_text'] ?? '');
            $optionA = SpreadsheetSanitizer::sanitizeForImport($row['option_a'] ?? '');
            $optionB = SpreadsheetSanitizer::sanitizeForImport($row['option_b'] ?? '');
            $optionC = SpreadsheetSanitizer::sanitizeForImport($row['option_c'] ?? '');
            $optionD = SpreadsheetSanitizer::sanitizeForImport($row['option_d'] ?? '');
            $correctAnswer = strtolower(trim((string) ($row['correct_answer'] ?? '')));

            if ($questionText === '' || $optionA === '' || $optionB === '' || $optionC === '' || $optionD === '') {
                throw ValidationException::withMessages([
                    'file' => "แถวที่ {$rowNumber}: ข้อมูลคำถามหรือตัวเลือกไม่ครบถ้วน",
                ]);
            }

            if (! in_array($correctAnswer, ['a', 'b', 'c', 'd'], true)) {
                throw ValidationException::withMessages([
                    'file' => "แถวที่ {$rowNumber}: correct_answer ต้องเป็น a, b, c หรือ d",
                ]);
            }

            $difficulty = strtolower(trim((string) ($row['difficulty'] ?? 'medium')));
            if (! in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
                $difficulty = 'medium';
            }

            Question::create([
                'subject_id' => $subjectId,
                'question_text' => $questionText,
                'option_a' => $optionA,
                'option_b' => $optionB,
                'option_c' => $optionC,
                'option_d' => $optionD,
                'correct_answer' => $correctAnswer,
                'difficulty' => $difficulty,
                'is_active' => true,
            ]);

            $this->importedCount++;
        }
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }
}
