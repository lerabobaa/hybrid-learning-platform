<?php

namespace App\Models\MathAi;

use App\Enums\MathAi\TaskType;
use App\Support\MathAi\MathMarkdown;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;

/**
 * An НМТ-format test task.
 *
 * - single_choice: options = 5 strings, answer = index 0–4
 * - matching:      options = {left: 3 strings, right: 5 strings}, answer = [index 0–4 for each left row]
 * - short_answer:  options = null, answer = number as a string ("2.5")
 *
 * @property TaskType $type
 */
#[Table('mathai_tasks')]
#[Fillable(['topic_id', 'subtopic_id', 'key', 'type', 'prompt', 'options', 'answer', 'hint', 'explanation', 'position'])]
class Task extends Model
{
    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'options' => 'array',
            'answer' => 'json',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function subtopic(): BelongsTo
    {
        return $this->belongsTo(Subtopic::class);
    }

    public function maxPoints(): int
    {
        return $this->type->maxPoints();
    }

    /**
     * Grade a response.
     *
     * @return array{points: int, correct: bool}
     */
    public function grade(mixed $response): array
    {
        return match ($this->type) {
            TaskType::SingleChoice => $this->gradeSingleChoice($response),
            TaskType::Matching => $this->gradeMatching($response),
            TaskType::ShortAnswer => $this->gradeShortAnswer($response),
        };
    }

    /**
     * Number of matching rows answered correctly (matching tasks only).
     *
     * @return array<int, bool>
     */
    public function matchingRowsCorrect(mixed $response): array
    {
        $response = is_array($response) ? array_values($response) : [];

        return collect($this->answer)
            ->map(fn ($expected, $row) => isset($response[$row]) && (int) $response[$row] === (int) $expected)
            ->all();
    }

    public function promptHtml(): HtmlString
    {
        return MathMarkdown::render($this->prompt);
    }

    public function hintHtml(): ?HtmlString
    {
        return filled($this->hint) ? MathMarkdown::render($this->hint) : null;
    }

    public function explanationHtml(): ?HtmlString
    {
        return filled($this->explanation) ? MathMarkdown::render($this->explanation) : null;
    }

    public function correctAnswerText(): string
    {
        return $this->responseText($this->answer);
    }

    /**
     * Human-readable form of a response ("Б", "1 — В, 2 — А, 3 — Д", "2,5").
     */
    public function responseText(mixed $response): string
    {
        return match ($this->type) {
            TaskType::SingleChoice => TaskType::LETTERS[(int) $response] ?? '—',
            TaskType::Matching => collect(is_array($response) ? array_values($response) : [])
                ->map(fn ($choice, $row) => ($row + 1).' — '.(TaskType::LETTERS[(int) $choice] ?? '?'))
                ->implode(', ') ?: '—',
            TaskType::ShortAnswer => str_replace('.', ',', (string) $response),
        };
    }

    /**
     * Parse a typed number: allows a comma as the decimal separator and spaces.
     */
    public static function parseNumber(mixed $value): ?float
    {
        $normalized = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim((string) $value));
        $normalized = str_replace(['−', '–'], '-', $normalized);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    private function gradeSingleChoice(mixed $response): array
    {
        $correct = is_numeric($response) && (int) $response === (int) $this->answer;

        return ['points' => $correct ? 1 : 0, 'correct' => $correct];
    }

    private function gradeMatching(mixed $response): array
    {
        $rows = $this->matchingRowsCorrect($response);
        $points = count(array_filter($rows));

        return ['points' => $points, 'correct' => $points === count($rows)];
    }

    private function gradeShortAnswer(mixed $response): array
    {
        $given = self::parseNumber($response);
        $expected = self::parseNumber($this->answer);
        $correct = $given !== null && $expected !== null && abs($given - $expected) < 1e-9;

        return ['points' => $correct ? $this->maxPoints() : 0, 'correct' => $correct];
    }
}
