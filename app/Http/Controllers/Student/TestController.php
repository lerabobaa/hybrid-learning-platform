<?php

namespace App\Http\Controllers\Student;

use App\Enums\PlanItemType;
use App\Http\Controllers\Controller;
use App\Models\EnrollmentPlanItem;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Support\StudentPlan;
use App\Support\StudentTests;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function show(Request $request, Subject $subject, int $item): Response|RedirectResponse
    {
        $enrollment = $this->enrollment($request, $subject);
        StudentTests::finishExpired($enrollment);
        $plan = new StudentPlan($enrollment);
        $entry = $plan->items->firstWhere('id', $item);
        abort_unless($entry?->item->type === PlanItemType::Test, 404);

        if (! $plan->canOpen($entry)) {
            return to_route('subjects.show', $subject)->with('planStatus', 'Спочатку завершіть поточний матеріал.');
        }

        $material = $entry->item;
        $attempt = $entry->latestTestAttempt()->first();
        $next = $attempt?->passed ? $plan->nextAfter($entry) : null;

        return response()->view('student.test', compact('subject', 'entry', 'material', 'attempt', 'next'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function start(Request $request, Subject $subject, int $item): RedirectResponse
    {
        $previousId = (int) $request->validate(['previous_attempt' => ['required', 'integer', 'min:0']])['previous_attempt'];

        $this->change($request, $subject, $item, function (EnrollmentPlanItem $entry) use ($previousId) {
            $previous = $entry->latestTestAttempt()->first();

            if ($previousId === ($previous?->id ?? 0) && ! $entry->completed_at && (! $previous || $previous->finished_at)) {
                StudentTests::start($entry, $previous);
            }
        });

        return to_route('subjects.test.show', [$subject, $item]);
    }

    public function update(Request $request, Subject $subject, int $item, int $attempt): JsonResponse
    {
        $data = $request->validate([
            'index' => ['required', 'integer', 'min:0'],
            'option' => ['sometimes', 'required', 'integer', 'min:0'],
            'flag' => ['sometimes', 'required', 'boolean'],
        ]);

        return $this->change($request, $subject, $item, function (EnrollmentPlanItem $entry) use ($attempt, $data) {
            $current = $entry->testAttempts()->findOrFail($attempt);
            if ($current->finished_at || $current->hasExpired()) {
                $current->finish($entry);

                return response()->json(['finished' => true]);
            }

            $index = (int) $data['index'];
            abort_unless(isset($current->questions[$index]), 422);
            $answers = $current->answers;
            $flagged = $current->flagged;

            if (isset($data['option'])) {
                $option = (int) $data['option'];
                abort_unless(isset($current->questions[$index]['options'][$option]), 422);
                $answers[$index] = $option;
            }
            if (isset($data['flag'])) {
                $flagged[$index] = (bool) $data['flag'];
            }

            $current->answers = $answers;
            $current->flagged = $flagged;
            $current->question_index = $index;
            $current->save();

            return response()->json(['finished' => false]);
        });
    }

    public function finish(Request $request, Subject $subject, int $item, int $attempt): RedirectResponse
    {
        $this->change($request, $subject, $item,
            fn (EnrollmentPlanItem $entry) => $entry->testAttempts()->findOrFail($attempt)->finish($entry));

        return to_route('subjects.test.show', [$subject, $item]);
    }

    private function change(Request $request, Subject $subject, int $item, Closure $action): mixed
    {
        return DB::transaction(function () use ($request, $subject, $item, $action) {
            $enrollment = $this->enrollment($request, $subject, lock: true);
            $entry = $enrollment->planItems()->whereHas('item',
                fn ($query) => $query->where('type', PlanItemType::Test->value)->where('is_visible', true))
                ->with('item')->lockForUpdate()->findOrFail($item);
            $plan = new StudentPlan($enrollment);
            abort_unless($plan->items->contains('id', $entry->id) && $plan->canOpen($entry), 404);

            return $action($entry);
        }, 3);
    }

    private function enrollment(Request $request, Subject $subject, bool $lock = false): SubjectEnrollment
    {
        return $request->user()->subjectEnrollments()->where('subject_id', $subject->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }
}
