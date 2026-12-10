<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TestQuestionBank
{
    public const MAX_QUESTIONS = 100;

    public const MAX_OPTIONS = 12;

    public static function validated(Request $request): array
    {
        if ($request->has('question_bank')) {
            $json = $request->input('question_bank');
            $request->merge(['questions' => is_string($json) ? json_decode($json, true) : null]);
        }

        $data = $request->validate([
            'is_final_test' => ['required', 'boolean'],
            'test_question_count' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUESTIONS],
            'questions' => ['required', 'list', 'min:1', 'max:'.self::MAX_QUESTIONS],
            'questions.*' => ['required', 'array:id,title,content,options,correct_option'],
            'questions.*.id' => ['nullable', 'uuid', 'distinct'],
            'questions.*.title' => ['required', 'string', 'max:'.TheoryContent::MAX_LENGTH],
            'questions.*.content' => ['required', 'string', 'max:'.TheoryContent::MAX_LENGTH],
            'questions.*.options' => ['required', 'list', 'min:2', 'max:'.self::MAX_OPTIONS],
            'questions.*.options.*' => ['required', 'string', 'max:2000'],
            'questions.*.correct_option' => ['required', 'integer', 'min:0'],
        ], [], [
            'test_question_count' => 'кількість питань для учня',
            'questions' => 'банк питань',
            'questions.*.title' => 'заголовок питання',
            'questions.*.content' => 'текст питання',
            'questions.*.options' => 'варіанти відповіді',
            'questions.*.options.*' => 'варіант відповіді',
            'questions.*.correct_option' => 'правильний варіант',
        ]);

        if ($data['test_question_count'] > count($data['questions'])) {
            throw ValidationException::withMessages(['test_question_count' => 'Кількість питань для учня має бути не більшою за розмір банку.']);
        }

        $questions = [];
        foreach ($data['questions'] as $index => $question) {
            $number = $index + 1;
            $correctOption = (int) $question['correct_option'];
            if (! isset($question['options'][$correctOption])) {
                throw ValidationException::withMessages(["questions.{$index}.correct_option" => "Виберіть правильний варіант у питанні {$number}."]);
            }

            $title = TheoryContent::sanitize($question['title']);
            $content = TheoryContent::sanitize($question['content']);
            if (! TheoryContent::hasContent($title) || ! TheoryContent::hasContent($content)) {
                throw ValidationException::withMessages(["questions.{$index}.content" => "Додайте заголовок і текст у питанні {$number}."]);
            }

            $questions[] = [
                'id' => $question['id'] ?? (string) Str::uuid(),
                'title' => $title,
                'content' => $content,
                'options' => $question['options'],
                'correct_option' => $correctOption,
            ];
        }

        return [
            'is_final_test' => $data['is_final_test'],
            'test_question_count' => $data['test_question_count'],
            'content' => json_encode($questions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
    }
}
