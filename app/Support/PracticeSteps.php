<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;

class PracticeSteps
{
    public const MAX_STEPS = 40;

    public const MAX_HINTS = 5;

    public static function validated(string $json): array
    {
        try {
            $steps = json_decode($json, true, depth: 16, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $steps = null;
        }

        $validator = Validator::make(['steps' => $steps], [
            'steps' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_STEPS],
            'steps.*' => ['required', 'array:id,title,prompt,hints'],
            'steps.*.id' => ['required', 'string', 'regex:/^[a-z][a-z0-9-]{0,39}$/D', 'distinct:strict'],
            'steps.*.title' => ['required', 'string', 'max:160'],
            'steps.*.prompt' => ['nullable', 'string', 'max:1000'],
            'steps.*.hints' => ['sometimes', 'array', 'list', 'max:'.self::MAX_HINTS],
            'steps.*.hints.*' => ['required', 'string', 'max:600'],
        ]);

        if (! str_starts_with(ltrim($json), '[') || $validator->fails()) {
            throw ValidationException::withMessages([
                'practice_steps' => 'Додайте від 1 до '.self::MAX_STEPS.' кроків у JSON. Кожен крок має містити унікальний id і назву title. Поле prompt приймає текст, а hints — до '.self::MAX_HINTS.' текстових підказок.',
            ]);
        }

        return array_map(fn (array $step) => $step + ['prompt' => null, 'hints' => []], $steps);
    }

    public static function current(array $steps, array $progress): ?string
    {
        foreach ($steps as $step) {
            if (! isset($progress[$step['id']]['correct'])) {
                return $step['id'];
            }
        }

        return null;
    }

    public static function summary(array $progress): array
    {
        $summary = ['correct' => 0, 'wrong' => 0, 'hints' => 0];

        foreach ($progress as $step) {
            if (isset($step['correct'])) {
                $summary[$step['correct'] ? 'correct' : 'wrong']++;
            }
            $summary['hints'] += $step['hints'] ?? 0;
        }

        return $summary;
    }
}
