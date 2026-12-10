<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Support\PlanOrder;
use App\Support\StudentTests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EnrollmentPlanController extends Controller
{
    public function show(Subject $subject, int $enrollment): View
    {
        $enrollment = $subject->enrollments()->with('user')->findOrFail($enrollment);
        $testsAvailable = StudentTests::storageAvailable();
        $relations = ['topic', 'items.item:id,title,type,is_visible,expected_minutes'];
        if ($testsAvailable) {
            StudentTests::finishExpired($enrollment);
            $relations[1] .= ',is_final_test';
            $relations[] = 'items.latestTestAttempt:id,enrollment_plan_item_id,number,finished_at,score,max_score,passed';
        }
        $topics = $enrollment->planTopics()->with($relations)->get();

        return view('admin.enrollment-plan', compact('subject', 'enrollment', 'topics', 'testsAvailable'));
    }

    public function updateTopic(Request $request, Subject $subject, int $enrollment, int $topic): RedirectResponse
    {
        $data = $request->validate(['position' => ['required', 'integer', 'min:1']]);

        DB::transaction(function () use ($subject, $enrollment, $topic, $data) {
            $plan = $subject->enrollments()->lockForUpdate()->findOrFail($enrollment);
            $entry = $plan->planTopics()->findOrFail($topic);
            $topics = $plan->planTopics();
            PlanOrder::move($topics, $topics, $entry, $data['position']);
        }, 3);

        return $this->saved($subject, $enrollment);
    }

    public function updateItem(Request $request, Subject $subject, int $enrollment, int $item): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'integer'],
            'position' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($subject, $enrollment, $item, $data) {
            $plan = $subject->enrollments()->lockForUpdate()->findOrFail($enrollment);
            $entry = $plan->planItems()->findOrFail($item);
            $topic = $plan->planTopics()->findOrFail($data['topic']);
            PlanOrder::move($entry->planTopic->items(), $topic->items(), $entry, $data['position']);
        }, 3);

        return $this->saved($subject, $enrollment);
    }

    private function saved(Subject $subject, int $enrollment): RedirectResponse
    {
        return to_route('admin.subjects.enrollments.show', [$subject, $enrollment])
            ->with('planStatus', 'Порядок у плані учня збережено.');
    }
}
