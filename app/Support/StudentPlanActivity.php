<?php

namespace App\Support;

use App\Models\SubjectEnrollment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class StudentPlanActivity
{
    public readonly CarbonImmutable $today;

    public readonly int $streak;

    public readonly bool $showingPreviousWeek;

    public readonly array $week;

    public readonly int $weeklyTopics;

    public readonly int $weeklyViewedMs;

    public function __construct(SubjectEnrollment $enrollment)
    {
        $this->today = CarbonImmutable::today(config('learning.timezone'));

        $attempts = DB::table('practice_attempts as attempts')
            ->join('enrollment_plan_items as items', 'items.id', '=', 'attempts.enrollment_plan_item_id')
            ->where('items.subject_enrollment_id', $enrollment->id)
            ->select('items.id', 'items.enrollment_plan_topic_id', 'attempts.completed_at');

        $completions = $enrollment->planItems()->getQuery()->toBase()
            ->whereNotNull('completed_at')->select('id', 'enrollment_plan_topic_id', 'completed_at')
            ->unionAll($attempts)->get();

        $activity = [];
        foreach ($completions as $entry) {
            $day = CarbonImmutable::parse($entry->completed_at, config('app.timezone'))
                ->setTimezone($this->today->timezone)->toDateString();
            $activity[$day][$entry->id] = $entry->enrollment_plan_topic_id;
        }

        $day = isset($activity[$this->today->toDateString()]) ? $this->today : $this->today->subDay();
        $streak = 0;
        while (isset($activity[$day->toDateString()])) {
            $streak++;
            $day = $day->subDay();
        }
        $this->streak = $streak;

        $monday = $this->today->startOfWeek(CarbonImmutable::MONDAY);
        $lastMonday = $monday->subWeek();
        $this->showingPreviousWeek = $this->today->isMonday()
            && ! isset($activity[$this->today->toDateString()])
            && collect($activity)->keys()->contains(fn (string $day) => $day >= $lastMonday->toDateString() && $day < $monday->toDateString());
        $weekStart = $this->showingPreviousWeek ? $lastMonday : $monday;

        $weeklyTopics = [];
        $week = [];
        for ($index = 0; $index < 7; $index++) {
            $date = $weekStart->addDays($index);
            $steps = $activity[$date->toDateString()] ?? [];
            $weeklyTopics = array_merge($weeklyTopics, array_values($steps));
            $week[] = ['date' => $date, 'steps' => count($steps)];
        }
        $this->week = $week;
        $this->weeklyTopics = count(array_unique($weeklyTopics));

        $this->weeklyViewedMs = (int) DB::table('plan_study_days as days')
            ->join('enrollment_plan_items as items', 'items.id', '=', 'days.enrollment_plan_item_id')
            ->where('items.subject_enrollment_id', $enrollment->id)
            ->whereBetween('days.study_date', [$weekStart->toDateString(), $weekStart->addDays(6)->toDateString()])
            ->sum('days.viewed_ms');
    }

    public function streakLabel(): string
    {
        return trans_choice('learning.streak', $this->streak);
    }

    public function examCountdown(): ?string
    {
        $date = config('learning.nmt_date');
        if (! $date || ! CarbonImmutable::canBeCreatedFromFormat($date, 'Y-m-d')) {
            return null;
        }

        $exam = CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->today->timezone);
        $days = (int) $this->today->diffInDays($exam);

        return match (true) {
            $days < 0 => null,
            $days === 0 => 'До НМТ: сьогодні',
            $days < 7 => trans_choice('learning.exam_days', $days),
            default => trans_choice('learning.exam_weeks', (int) ceil($days / 7)),
        };
    }

    public static function duration(int $milliseconds): string
    {
        if ($milliseconds === 0) {
            return '0 хв';
        }

        $seconds = intdiv($milliseconds, 1000);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainder = $seconds % 60;

        return match (true) {
            $seconds === 0 => '< 1 с',
            $hours > 0 => $hours.' год'.($minutes ? " $minutes хв" : ''),
            $minutes === 0 => "$remainder с",
            $remainder === 0 => "$minutes хв",
            default => "$minutes хв $remainder с",
        };
    }
}
