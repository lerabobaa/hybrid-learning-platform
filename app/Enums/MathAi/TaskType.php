<?php

namespace App\Enums\MathAi;

/**
 * НМТ task formats.
 */
enum TaskType: string
{
    /** Choose one correct answer out of five (А–Д). */
    case SingleChoice = 'single_choice';

    /** Match 3 statements (1–3) with 5 options (А–Д). */
    case Matching = 'matching';

    /** Short open answer: a number. */
    case ShortAnswer = 'short_answer';

    public const LETTERS = ['А', 'Б', 'В', 'Г', 'Д'];

    public const OPTION_COUNT = 5;

    public const MATCHING_ROWS = 3;

    public function label(): string
    {
        return match ($this) {
            self::SingleChoice => 'Вибір однієї відповіді',
            self::Matching => 'Відповідність',
            self::ShortAnswer => 'Коротка відповідь',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::SingleChoice => '1 з 5',
            self::Matching => '3 × 5',
            self::ShortAnswer => 'Число',
        };
    }

    /**
     * Maximum points, as in the НМТ in mathematics.
     */
    public function maxPoints(): int
    {
        return match ($this) {
            self::SingleChoice => 1,
            self::Matching => self::MATCHING_ROWS,
            self::ShortAnswer => 2,
        };
    }
}
