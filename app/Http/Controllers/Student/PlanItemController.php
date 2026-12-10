<?php

namespace App\Http\Controllers\Student;

use App\Enums\PlanItemType;
use App\Http\Controllers\Controller;
use App\Models\EnrollmentPlanItem;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\TheoryStep;
use App\Support\PracticeSteps;
use App\Support\StudentPlan;
use App\Support\StudentTests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use JsonException;

class PlanItemController extends Controller
{
    public function show(Request $request, Subject $subject, int $item, string $type): View|RedirectResponse
    {
        $enrollment = $this->enrollment($request, $subject);
        StudentTests::finishExpired($enrollment);
        $plan = new StudentPlan($enrollment);
        $entry = $plan->items->firstWhere('id', $item);
        abort_unless($entry?->item->type->value === $type, 404);

        if (! $plan->canOpen($entry)) {
            return to_route('subjects.show', $subject)
                ->with('planStatus', 'Спочатку завершіть поточний матеріал.');
        }

        $material = $entry->item()->firstOrFail();
        $next = $entry->completed_at || $material->isPcOnlyPractice() ? $plan->nextDirectLessonAfter($entry) : null;
        $skills = Skill::storageAvailable() ? $material->skills()->pluck('name') : collect();

        if ($material->type === PlanItemType::Practice) {
            $steps = $material->practiceSteps();
            $progress = $this->stepProgress($entry, $steps);
            $attemptStartedMs = $steps !== [] && $entry->practice_attempt > 1
                ? (int) $entry->practiceAttempts()->where('number', $entry->practice_attempt - 1)->value('total_viewed_ms')
                : 0;

            return view('student.practice', compact('subject', 'entry', 'material', 'next', 'steps', 'progress', 'attemptStartedMs', 'skills'));
        }

        $topic = $plan->topics->firstWhere('id', $entry->enrollment_plan_topic_id);
        $upcoming = $topic->items->skipUntil(fn (EnrollmentPlanItem $item) => $item->is($entry))->skip(1)->take(3);
        $steps = TheoryStep::storageAvailable() ? $material->theorySteps()->get(['id', 'position', 'title']) : collect();
        $current = $entry->currentTheoryStep($steps);
        $selected = $steps->firstWhere('id', $request->query('step'));
        $step = $selected && $entry->hasCompletedTheoryStep($selected) ? $selected : ($current ?? $steps->first());
        $following = $step ? $steps->get($step->position) : null;
        $step = $step ? $material->theorySteps()->findOrFail($step->id) : null;

        return view('student.plan-item', compact('subject', 'plan', 'topic', 'entry', 'material', 'next', 'upcoming', 'steps', 'current', 'step', 'following', 'skills'));
    }

    public function track(Request $request, Subject $subject, int $item, string $type): Response
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'visible_ms' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'step' => ['nullable', 'uuid'],
        ]);

        $enrollment = $this->enrollment($request, $subject);

        DB::transaction(function () use ($request, $enrollment, $item, $type, $data) {
            $entry = $this->visibleItem($enrollment, $item, $type, lock: true);
            $this->checkPracticeAttempt($request, $entry);
            abort_unless((new StudentPlan($enrollment))->canOpen($entry), 404);

            if ($type === PlanItemType::Theory->value && TheoryStep::storageAvailable()) {
                $steps = $entry->item->theorySteps()->get(['id']);
                if ($steps->isNotEmpty()) {
                    $step = $steps->firstWhere('id', $data['step'] ?? null);
                    abort_unless($step, 422);
                    if ($entry->hasCompletedTheoryStep($step)) {
                        return;
                    }
                    abort_unless($entry->currentTheoryStep($steps)?->is($step), 409);
                    if (isset($data['visible_ms'])) {
                        $entry->recordTheoryViewing($step, $data['token'], $data['visible_ms']);
                    } else {
                        $entry->startTracking($data['token']);
                    }

                    return;
                }
            }

            if (isset($data['visible_ms'])) {
                $entry->recordViewing($data['token'], $data['visible_ms']);
            } elseif (! $entry->completed_at) {
                $entry->startTracking($data['token']);
            }
        }, 3);

        return response()->noContent();
    }

    public function complete(Request $request, Subject $subject, int $item, string $type): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'visible_ms' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'confirmed' => ['required', 'boolean'],
            'step' => ['nullable', 'uuid'],
        ]);

        $result = DB::transaction(function () use ($request, $subject, $item, $type, $data) {
            $enrollment = $this->enrollment($request, $subject, lock: true);
            $entry = $this->visibleItem($enrollment, $item, $type, lock: true, withPracticeContent: true);
            $this->checkPracticeAttempt($request, $entry);

            if (! $entry->completed_at) {
                abort_unless((new StudentPlan($enrollment))->canOpen($entry), 404);
                if ($type === PlanItemType::Theory->value && TheoryStep::storageAvailable()) {
                    $theorySteps = $entry->item->theorySteps()->get(['id']);
                    if ($theorySteps->isNotEmpty()) {
                        $step = $theorySteps->firstWhere('id', $data['step'] ?? null);
                        abort_unless($step, 422);
                        if (! $entry->hasCompletedTheoryStep($step)) {
                            abort_unless($entry->currentTheoryStep($theorySteps)?->is($step), 409);
                            $entry->recordTheoryViewing($step, $data['token'], $data['visible_ms']);
                            $entry->completeTheoryStep($step);
                        }
                        if ($entry->currentTheoryStep($theorySteps)) {
                            return route('subjects.theory.show', [$subject, $entry]);
                        }
                        $entry->complete();

                        return $enrollment;
                    }
                }

                $steps = $entry->item->practiceSteps();
                if ($steps !== []) {
                    $progress = $this->stepProgress($entry, $steps);
                    abort_if(PracticeSteps::current($steps, $progress) !== null, 409, 'Перевірте всі завдання.');
                    $entry->practice_score = PracticeSteps::summary($progress)['correct'];
                    $entry->practice_max_score = count($steps);
                }

                $entry->recordViewing($data['token'], $data['visible_ms']);

                if ($steps === [] && $entry->isBelowExpectedTime() && ! $data['confirmed']) {
                    return $entry;
                }

                $entry->complete();
            }

            return $enrollment;
        }, 3);

        if (is_string($result)) {
            return response()->json(['url' => $result]);
        }

        if ($result instanceof EnrollmentPlanItem) {
            return response()->json([
                'confirmation_required' => true,
                'viewed_ms' => (int) $result->viewed_ms,
                'expected_minutes' => (int) $result->item->expected_minutes,
            ]);
        }

        $plan = new StudentPlan($result);
        $entry = $plan->items->firstWhere('id', $item);
        $next = $entry ? $plan->nextDirectLessonAfter($entry) : $plan->current;

        return response()->json([
            'url' => $next ? route($next->showRouteName(), [$subject, $next]) : route('subjects.show', $subject),
        ]);
    }

    public function loadProgress(Request $request, Subject $subject, int $item): Response
    {
        $enrollment = $this->enrollment($request, $subject);
        $entry = $this->practiceForProgress($enrollment, $item);
        $this->checkPracticeAttempt($request, $entry);
        $json = $entry->practice_progress;
        if ($steps = $entry->item->practiceSteps()) {
            $step = $this->currentPracticeStep($request, $entry, $steps);
            $json = $this->stepDrafts($entry)[$step] ?? null;
        }

        return response($json ?? 'null', 200, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function saveProgress(Request $request, Subject $subject, int $item): Response
    {
        abort_unless($request->isJson(), 415);

        // Keep the exercise's JSON intact, including empty objects and whitespace in strings.
        $json = $request->getContent();
        $result = null;
        if ($request->isMethod('PATCH')) {
            $result = $request->validate([
                'progress' => ['required', 'string'],
                'score' => ['required', 'numeric', 'decimal:0,4', 'min:0', 'lte:maxScore'],
                'maxScore' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:1000000'],
            ]);
            $json = $result['progress'];
        }

        abort_if(strlen($json) > 65_536, 413);

        try {
            json_decode($json, depth: 100, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(422, 'Некоректний JSON.');
        }

        DB::transaction(function () use ($request, $subject, $item, $json, $result) {
            $enrollment = $this->enrollment($request, $subject, lock: true);
            $entry = $this->practiceForProgress($enrollment, $item, lock: true);
            $this->checkPracticeAttempt($request, $entry);

            if ($steps = $entry->item->practiceSteps()) {
                abort_if($result !== null, 422, 'Використовуйте practice.submit() для перевірки кроку.');
                $step = $this->currentPracticeStep($request, $entry, $steps);
                $drafts = $this->stepDrafts($entry);
                $drafts[$step] = $json;
                $entry->practice_progress = json_encode(['stepDrafts' => $drafts], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                // Keep this step's saved state available for later review in the attempt archive.
                abort_if(strlen($entry->practice_progress) > 65_536, 413);
                $entry->save();

                return;
            }

            $entry->practice_progress = $json;
            if ($result !== null) {
                $entry->practice_score = $result['score'];
                $entry->practice_max_score = $result['maxScore'];
            }
            $entry->save();
        }, 3);

        return response()->noContent();
    }

    public function updatePracticeStep(Request $request, Subject $subject, int $item): JsonResponse
    {
        $data = $request->validate([
            'step' => ['required', 'string', 'max:40'],
            'correct' => ['required_without:hint', 'prohibits:hint', 'boolean'],
            'hint' => ['required_without:correct', 'prohibits:correct', 'integer', 'min:1', 'max:'.PracticeSteps::MAX_HINTS],
        ]);

        $progress = DB::transaction(function () use ($request, $subject, $item, $data) {
            $enrollment = $this->enrollment($request, $subject, lock: true);
            $entry = $this->practiceForProgress($enrollment, $item, lock: true);
            $this->checkPracticeAttempt($request, $entry);
            $steps = $entry->item->practiceSteps();
            $step = collect($steps)->firstWhere('id', $data['step']);
            abort_unless($step, 404);
            $progress = $this->stepProgress($entry, $steps);
            $id = $step['id'];
            $saved = $progress[$id] ?? [];
            $current = PracticeSteps::current($steps, $progress);

            if (isset($data['hint'])) {
                $hint = (int) $data['hint'];
                $used = $saved['hints'] ?? 0;
                if ($hint <= $used) {
                    return $progress;
                }

                abort_unless(! $entry->completed_at && $current === $id && $hint === $used + 1 && $hint <= count($step['hints']), 409);
                $saved['hints'] = $hint;
            } else {
                $correct = (bool) $data['correct'];
                if (isset($saved['correct']) && $saved['correct'] === $correct) {
                    return $progress;
                }

                abort_unless(! $entry->completed_at && $current === $id, 409);
                $saved['correct'] = $correct;
                $saved['finished_ms'] = (int) $entry->viewed_ms;
                $entry->practice_score = PracticeSteps::summary([$id => $saved] + $progress)['correct'];
                $entry->practice_max_score = count($steps);
            }

            $progress[$id] = $saved;
            $entry->practice_step_progress = $progress + ($entry->practice_step_progress ?? []);
            $entry->save();

            return $progress;
        }, 3);

        return response()->json(['progress' => $progress]);
    }

    public function restartPractice(Request $request, Subject $subject, int $item): RedirectResponse
    {
        $attempt = (int) $request->validate(['attempt' => ['required', 'integer', 'min:1']])['attempt'];

        DB::transaction(function () use ($request, $subject, $item, $attempt) {
            $enrollment = $this->enrollment($request, $subject, lock: true);
            $entry = $this->visibleItem($enrollment, $item, PlanItemType::Practice->value, lock: true);

            abort_unless((new StudentPlan($enrollment))->canOpen($entry), 404);

            // A retry of an already processed request must not restart the newer attempt.
            if ($attempt < $entry->practice_attempt) {
                return;
            }

            abort_unless($attempt === $entry->practice_attempt && $entry->completed_at, 409);
            $entry->restartPractice();
        }, 3);

        return to_route('subjects.practice.show', [$subject, $item]);
    }

    private function checkPracticeAttempt(Request $request, EnrollmentPlanItem $entry): void
    {
        if ($entry->item->type === PlanItemType::Practice) {
            abort_unless($request->header('X-Practice-Attempt', '1') === (string) $entry->practice_attempt, 409);
        }
    }

    private function practiceForProgress(SubjectEnrollment $enrollment, int $item, bool $lock = false): EnrollmentPlanItem
    {
        $entry = $this->visibleItem($enrollment, $item, PlanItemType::Practice->value, $lock, withPracticeContent: true);
        abort_unless((new StudentPlan($enrollment))->canOpen($entry), 404);

        return $entry;
    }

    private function stepProgress(EnrollmentPlanItem $entry, array $steps): array
    {
        return array_intersect_key($entry->practice_step_progress ?? [], array_column($steps, 'title', 'id'));
    }

    private function currentPracticeStep(Request $request, EnrollmentPlanItem $entry, array $steps): string
    {
        $step = PracticeSteps::current($steps, $this->stepProgress($entry, $steps));
        abort_unless(! $entry->completed_at && $step !== null && $request->header('X-Practice-Step') === $step, 409);

        return $step;
    }

    private function stepDrafts(EnrollmentPlanItem $entry): array
    {
        $drafts = json_decode($entry->practice_progress ?? 'null', true)['stepDrafts'] ?? [];

        return is_array($drafts) ? array_filter($drafts, 'is_string') : [];
    }

    private function enrollment(Request $request, Subject $subject, bool $lock = false): SubjectEnrollment
    {
        return $request->user()->subjectEnrollments()
            ->where('subject_id', $subject->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->firstOrFail();
    }

    private function visibleItem(SubjectEnrollment $enrollment, int $id, string $type, bool $lock, bool $withPracticeContent = false): EnrollmentPlanItem
    {
        $columns = 'item:id,type,expected_minutes,is_pc_only';

        if ($withPracticeContent && $type === PlanItemType::Practice->value) {
            $columns .= ',content';
        }

        return $enrollment->planItems()
            ->whereHas('item', fn ($query) => $query->where('type', $type)->where('is_visible', true))
            ->with($columns)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($id);
    }
}
