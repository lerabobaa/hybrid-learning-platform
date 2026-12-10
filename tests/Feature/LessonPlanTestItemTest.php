<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Subject;
use App\Models\SubjectPlanItem;
use App\Models\SubjectTopic;
use App\Models\User;
use App\Support\StudentPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonPlanTestItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_and_edit_a_test_with_rich_questions_and_one_correct_option(): void
    {
        [$subject, $topic] = $this->subject();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get(route('admin.subjects.test.create', $subject))
            ->assertOk()->assertSee('Імпортувати питання з JSON')->assertSee('data-theory-editor', false);

        $data = $this->data($topic, bankSize: 2, draw: 3);
        $store = route('admin.subjects.test.store', $subject);
        $this->post($store, $data)->assertSessionHasErrors('test_question_count');
        $data['test_question_count'] = 2;
        $data['questions'][0]['correct_option'] = 2;
        $this->post($store, $data)->assertSessionHasErrors('questions.0.correct_option');

        $data['questions'][0]['correct_option'] = 0;
        $data['question_bank'] = json_encode($data['questions'], JSON_THROW_ON_ERROR);
        unset($data['questions']);
        $this->post($store, $data)->assertRedirect(route('admin.subjects.plan', $subject));
        $test = $topic->items()->sole();
        $this->assertTrue($test->is_final_test);
        $this->assertSame(2, $test->test_question_count);
        $this->assertSame('<p style="color:#123456;">Питання 1</p>', $test->testQuestions()[0]['title']);
        $this->assertStringContainsString('\\(x^2\\)', $test->testQuestions()[0]['content']);
        $this->assertStringNotContainsString('onclick', $test->testQuestions()[0]['content']);
        $this->get(route('admin.subjects.test.edit', [$subject, $test]))->assertOk()->assertSee('Питання 1');

        unset($data['question_bank']);
        $data['questions'] = $test->testQuestions();
        $data['questions'][0]['title'] = 'Оновлене питання';
        $this->patch(route('admin.subjects.test.update', [$subject, $test]), $data)->assertRedirect();
        $this->assertSame($data['questions'][0]['id'], $test->fresh()->testQuestions()[0]['id']);
        $this->assertSame('Оновлене питання', $test->fresh()->testQuestions()[0]['title']);
    }

    public function test_final_test_enforces_the_deadline_retake_and_pass_threshold(): void
    {
        $this->freezeTime();
        [$subject, $topic, $nextTopic] = $this->subject();
        $test = $this->publish($subject, $topic);
        $this->addTheory($subject, $nextTopic);
        $student = User::factory()->create();
        $this->actingAs($student, 'web')->post(route('subjects.enroll', $subject))->assertRedirect();
        $enrollment = $student->subjectEnrollments()->sole();
        [$entry, $next] = $enrollment->planItems()->orderBy('id')->get()->all();
        $show = route('subjects.test.show', [$subject, $entry]);
        $start = route('subjects.test.start', [$subject, $entry]);
        $nextUrl = route('subjects.theory.show', [$subject, $next]);

        $this->get($nextUrl)->assertRedirect(route('subjects.show', $subject));
        $this->get($show)->assertOk()->assertSee('Розпочати тест')->assertDontSee('Питання 1');
        $this->post($start, ['previous_attempt' => 0])->assertRedirect($show);
        $this->post($start, ['previous_attempt' => 0])->assertRedirect($show);
        $first = $entry->testAttempts()->sole();
        $this->assertCount(5, $first->questions);
        $update = route('subjects.test.update', [$subject, $entry, $first]);
        $this->get($show)->assertOk()->assertSee('Карта питань')->assertDontSee('correct_option');
        $this->patchJson($update, ['index' => 0, 'option' => 12])->assertUnprocessable();
        $this->patchJson($update, ['index' => 0, 'option' => 0, 'flag' => true])->assertOk();
        $this->patchJson($update, ['index' => 4])->assertOk();
        $this->assertSame([0 => true], $first->fresh()->flagged);
        $this->assertSame(4, $first->fresh()->question_index);
        $this->travel(61)->seconds();

        $this->patchJson($update, ['index' => 1, 'option' => 0])->assertExactJson(['finished' => true]);
        $first->refresh();
        $this->assertTrue($first->finished_at->equalTo($first->expires_at));
        $this->assertSame([0 => 0], $first->answers);
        $this->assertSame(1, $first->score);
        $this->assertFalse($first->passed);
        $this->assertSame(60_000, $entry->fresh()->viewed_ms);
        $this->assertFalse((new StudentPlan($enrollment))->topics->first()->isComplete());
        $this->get($nextUrl)->assertRedirect();
        $this->get($show)->assertOk()->assertSee('Час вичерпано')->assertSee('Спробувати ще раз');

        $this->post($start, ['previous_attempt' => $first->id])->assertRedirect($show);
        $second = $entry->latestTestAttempt()->firstOrFail();
        $this->assertSame(2, $second->number);
        $this->assertSame([], array_intersect(array_column($first->questions, 'id'), array_column($second->questions, 'id')));

        // Editing the question key leaves an active attempt's grading snapshot intact.
        $bank = array_map(fn (array $question) => array_replace($question, ['correct_option' => 1]), $test->testQuestions());
        $test->update(['content' => json_encode($bank, JSON_THROW_ON_ERROR)]);
        $secondUpdate = route('subjects.test.update', [$subject, $entry, $second]);
        for ($index = 0; $index < 3; $index++) {
            $this->patchJson($secondUpdate, ['index' => $index, 'option' => 0])->assertOk();
        }

        // The client can leave. Opening the plan settles the expired attempt at the saved deadline.
        $this->travel(61)->seconds();
        $this->get(route('subjects.show', $subject))->assertOk()->assertSee('Наступний матеріал');
        $this->assertSame(60, $second->fresh()->percentage());
        $this->assertTrue($second->fresh()->passed);
        $this->assertTrue((new StudentPlan($enrollment))->topics->first()->isComplete());
        $this->get($nextUrl)->assertOk();
        $this->get($show)->assertOk()->assertSee('Повторних спроб: 1')->assertSee('Тест пройдено');
        $this->post($start, ['previous_attempt' => $second->id])->assertRedirect($show);
        $this->assertSame(2, $entry->testAttempts()->count());

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.subjects.enrollments.show', [$subject, $enrollment]))
            ->assertOk()->assertSee('Повторних спроб: 1')->assertSee('3/5');
    }

    public function test_non_final_tests_can_be_revisited_and_attempts_are_bound_to_the_student(): void
    {
        [$subject, $topic, $nextTopic] = $this->subject();
        $this->publish($subject, $topic, false);
        $this->addTheory($subject, $nextTopic);
        $student = User::factory()->create();
        $this->actingAs($student, 'web')->post(route('subjects.enroll', $subject))->assertRedirect();
        $enrollment = $student->subjectEnrollments()->sole();
        [$entry, $next] = $enrollment->planItems()->orderBy('id')->get()->all();
        $this->get(route('subjects.theory.show', [$subject, $next]))->assertOk();
        $start = route('subjects.test.start', [$subject, $entry]);
        $show = route('subjects.test.show', [$subject, $entry]);
        $this->post($start, ['previous_attempt' => 0])->assertRedirect($show);
        $attempt = $entry->testAttempts()->sole();
        $finish = route('subjects.test.finish', [$subject, $entry, $attempt]);
        $update = route('subjects.test.update', [$subject, $entry, $attempt]);

        $otherStudent = User::factory()->create();
        $this->actingAs($otherStudent, 'web')->post(route('subjects.enroll', $subject))->assertRedirect();
        $this->get($show)->assertNotFound();
        $this->patchJson($update, ['index' => 0, 'option' => 0])->assertNotFound();
        $this->post($finish)->assertNotFound();

        $this->actingAs($student, 'web')->post($finish)->assertRedirect($show);
        $this->get($show)->assertOk()->assertSee('Потрібна повторна спроба');
        $this->assertSame(0, $attempt->fresh()->score);
        $this->assertTrue((new StudentPlan($enrollment))->topics->first()->isComplete());
        $this->get(route('subjects.theory.show', [$subject, $next]))->assertOk();
    }

    private function subject(): array
    {
        $subject = Subject::create(['title' => 'Алгебра', 'description' => 'Опис предмета', 'icon_path' => 'subjects/algebra.svg']);

        return [
            $subject,
            $subject->topics()->create(['title' => 'Дійсні числа', 'position' => 1]),
            $subject->topics()->create(['title' => 'Нерівності', 'position' => 2]),
        ];
    }

    private function data(SubjectTopic $topic, int $bankSize = 10, int $draw = 5, bool $final = true): array
    {
        return [
            'title' => 'Тест з алгебри',
            'topic' => $topic->id,
            'is_visible' => true,
            'expected_minutes' => 1,
            'is_final_test' => $final,
            'test_question_count' => $draw,
            'questions' => array_map(fn (int $number) => [
                'title' => '<p style="color:#123456">Питання '.$number.'</p>',
                'content' => '<p onclick="alert(1)">Обери варіант для \\(x^2\\)</p>',
                'options' => ['Перший', 'Другий'],
                'correct_option' => 0,
            ], range(1, $bankSize)),
        ];
    }

    private function publish(Subject $subject, SubjectTopic $topic, bool $final = true): SubjectPlanItem
    {
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->post(route('admin.subjects.test.store', $subject), $this->data($topic, final: $final))
            ->assertRedirect();

        return $topic->items()->sole();
    }

    private function addTheory(Subject $subject, SubjectTopic $topic): void
    {
        $this->post(route('admin.subjects.theory.store', $subject), [
            'title' => 'Наступний матеріал',
            'content' => '<p>Теорія</p>',
            'topic' => $topic->id,
            'expected_minutes' => 2,
            'is_visible' => true,
        ])->assertRedirect();
    }
}
