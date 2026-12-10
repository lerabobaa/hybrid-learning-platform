<?php

namespace App\Http\Controllers\Student;

use App\Enums\PlanItemType;
use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Support\StudentPlan;
use App\Support\StudentPlanActivity;
use App\Support\StudentTests;
use App\Support\TopicProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function show(Request $request, Subject $subject): View
    {
        $enrollment = $request->user()->subjectEnrollments()->where('subject_id', $subject->id)->first();
        if ($enrollment) {
            StudentTests::finishExpired($enrollment);
            $plan = new StudentPlan($enrollment);
            $topic = $plan->topics->firstWhere('id', $request->integer('topic')) ?? $plan->currentTopic();
            $activity = new StudentPlanActivity($enrollment);

            return view('student.subject', compact('subject', 'enrollment', 'plan', 'topic', 'activity'));
        }

        $visible = fn ($query) => $query->where('is_visible', true);
        $previewTopics = $subject->topics()->whereHas('items', $visible)->withCount([
            'items as theory_count' => fn ($query) => $visible($query)->where('type', PlanItemType::Theory->value),
            'items as test_count' => fn ($query) => $visible($query)->where('type', PlanItemType::Test->value),
            'items as practice_count' => fn ($query) => $visible($query)->where('type', PlanItemType::Practice->value),
        ])->get();

        return view('student.subject', compact('subject', 'enrollment', 'previewTopics'));
    }

    public function progress(Request $request, Subject $subject): View|RedirectResponse
    {
        $enrollment = $request->user()->subjectEnrollments()->where('subject_id', $subject->id)->first();
        if (! $enrollment) {
            return to_route('subjects.show', $subject);
        }

        StudentTests::finishExpired($enrollment);
        $plan = new StudentPlan($enrollment);
        $topic = $plan->topics->firstWhere('id', $request->integer('topic')) ?? $plan->currentTopic();
        $activity = new StudentPlanActivity($enrollment);
        $progress = $topic ? new TopicProgress($topic) : null;

        return view('student.progress', compact('subject', 'enrollment', 'plan', 'topic', 'activity', 'progress'));
    }

    public function enroll(Request $request, Subject $subject): RedirectResponse
    {
        DB::transaction(function () use ($request, $subject) {
            $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            $enrollment = $request->user()->subjectEnrollments()->firstOrCreate(
                ['subject_id' => $subject->id],
                ['started_at' => now()],
            );

            if ($enrollment->wasRecentlyCreated) {
                $enrollment->copyPlanFrom($subject);
            }
        }, 3);

        return to_route('subjects.show', $subject);
    }

    public function resetPlan(Request $request, Subject $subject): RedirectResponse
    {
        $request->validateWithBag('planReset', ['confirm_reset' => ['accepted']], [
            'confirm_reset.accepted' => 'Підтвердьте, що погоджуєтеся втратити весь прогрес із цього предмета.',
        ]);

        DB::transaction(function () use ($request, $subject) {
            $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            $enrollment = $request->user()->subjectEnrollments()
                ->where('subject_id', $subject->id)->lockForUpdate()->firstOrFail();

            $enrollment->delete();
        }, 3);

        return to_route('subjects.show', $subject)->with('planStatus', 'Ви відписалися від предмета. План і весь прогрес видалено.');
    }
}
