<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\EnrollmentPlanItem;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\SubjectTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_attaches_ordered_skills_to_theory_practice_and_tests(): void
    {
        [$subject, $topic] = $this->subject();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('admin.subjects.theory.create', $subject))->assertOk()->assertSee('data-skill-tags', escape: false);
        $this->post(route('admin.subjects.theory.store', $subject), $this->theoryData($topic, [
            'skills' => ['  Лінійні   рівняння ', 'Графіки', 'лінійні рівняння', ''],
        ]))->assertRedirect(route('admin.subjects.plan', $subject));
        $theory = $topic->items()->sole();
        $this->assertSame(['Лінійні рівняння', 'Графіки'], $theory->skills->pluck('name')->all());

        $this->post(route('admin.subjects.practice.store', $subject), $this->theoryData($topic, [
            'title' => 'Практика', 'skills' => ['Графіки', 'Модуль числа'],
        ]) + $this->practiceCode())->assertRedirect();
        $practice = $topic->items()->where('type', 'practice')->sole();
        $this->assertSame(['Графіки', 'Модуль числа'], $practice->skills->pluck('name')->all());
        $this->assertSame(3, $subject->skills()->count(), 'Skills with the same name are shared within a subject.');

        $this->post(route('admin.subjects.test.store', $subject), $this->examPayload($topic, ['skills' => ['Модуль числа']]))->assertRedirect();
        $test = $topic->items()->where('type', 'test')->sole();
        $this->assertSame(['Модуль числа'], $test->skills->pluck('name')->all());

        $this->get(route('admin.subjects.practice.edit', [$subject, $practice]))->assertOk()
            ->assertSee('value="Модуль числа"', escape: false)
            ->assertSee('<option value="Лінійні рівняння">', escape: false);

        $this->patch(route('admin.subjects.theory.update', [$subject, $theory]), $this->theoryData($topic, [
            'skills' => ['Графіки', 'Нова навичка'],
        ]))->assertRedirect();
        $this->assertSame(['Графіки', 'Нова навичка'], $theory->fresh()->skills->pluck('name')->all());
        $this->assertFalse($subject->skills()->where('name', 'Лінійні рівняння')->exists(), 'Unused skills are removed.');

        // Removing every tag sends no skills field at all.
        $this->patch(route('admin.subjects.theory.update', [$subject, $theory]), $this->theoryData($topic))->assertRedirect();
        $this->assertTrue($theory->fresh()->skills->isEmpty());
        $this->assertSame(['Графіки', 'Модуль числа'], $subject->skills()->orderBy('name')->pluck('name')->all());
    }

    public function test_skill_validation_limits_the_count_and_length(): void
    {
        [$subject, $topic] = $this->subject();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->post(route('admin.subjects.theory.store', $subject), $this->theoryData($topic, [
            'skills' => array_map(fn (int $number) => "Навичка {$number}", range(1, Skill::MAX_PER_ITEM + 1)),
        ]))->assertSessionHasErrors('skills');
        $this->post(route('admin.subjects.theory.store', $subject), $this->theoryData($topic, [
            'skills' => [str_repeat('а', Skill::MAX_NAME_LENGTH + 1)],
        ]))->assertSessionHasErrors('skills.0');

        $this->assertSame(0, $topic->items()->count());
        $this->assertSame(0, Skill::count());
    }

    public function test_students_see_the_skills_block_only_on_materials_with_skills(): void
    {
        [$subject, $topic] = $this->subject();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->post(route('admin.subjects.practice.store', $subject), $this->theoryData($topic, [
            'title' => 'Практика', 'skills' => ['Модуль числа', 'Числова пряма'],
        ]) + $this->practiceCode())->assertRedirect();
        $this->post(route('admin.subjects.theory.store', $subject), $this->theoryData($topic, ['skills' => ['Числова пряма']]))->assertRedirect();
        $this->post(route('admin.subjects.practice.store', $subject), $this->theoryData($topic, ['title' => 'Без навичок']) + $this->practiceCode())->assertRedirect();

        $student = User::factory()->create();
        $this->actingAs($student, 'web')->post(route('subjects.enroll', $subject))->assertRedirect();
        [$practice, $theory, $plain] = $student->subjectEnrollments()->sole()->planItems()->orderBy('position')->get()->all();

        $this->get(route('subjects.practice.show', [$subject, $practice]))->assertOk()
            ->assertSee('Навички в фокусі')->assertSeeInOrder(['Модуль числа', 'Числова пряма']);

        $this->completePractice($subject, $practice);
        $this->get(route('subjects.theory.show', [$subject, $theory]))->assertOk()
            ->assertSee('Навички в фокусі')->assertSee('Числова пряма')->assertDontSee('Модуль числа');

        $this->postJson(route('subjects.theory.complete', [$subject, $theory]), [
            'token' => fake()->uuid(), 'visible_ms' => 60_000, 'confirmed' => true,
        ])->assertOk();
        $this->get(route('subjects.practice.show', [$subject, $plain]))->assertOk()
            ->assertSee('Без навичок')->assertDontSee('Навички в фокусі');
    }

    private function completePractice(Subject $subject, EnrollmentPlanItem $entry): void
    {
        $entry->forceFill(['completed_at' => now()])->save();
    }

    /** @return array{Subject, SubjectTopic} */
    private function subject(): array
    {
        $subject = Subject::create(['title' => 'Алгебра', 'description' => 'Опис предмета.', 'icon_path' => 'subject-icons/icon.png']);

        return [$subject, $subject->topics()->create(['title' => 'Модуль', 'position' => 1])];
    }

    private function theoryData(SubjectTopic $topic, array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Основи', 'topic' => $topic->id, 'content' => '<p>Теорія</p>',
            'expected_minutes' => 1, 'is_visible' => true,
        ];
    }

    private function practiceCode(): array
    {
        return [
            'practice_html' => '<button type="button">Перевірити</button>',
            'practice_javascript' => 'document.querySelector("button").onclick = () => practice.submit(true);',
            'practice_steps' => json_encode([['id' => 'first', 'title' => 'Перше завдання']], JSON_UNESCAPED_UNICODE),
        ];
    }

    private function examPayload(SubjectTopic $topic, array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Тест', 'topic' => $topic->id, 'is_visible' => true, 'expected_minutes' => 1,
            'is_final_test' => false, 'test_question_count' => 1,
            'questions' => [['title' => '<p>Питання</p>', 'content' => '<p>Обери</p>', 'options' => ['Так', 'Ні'], 'correct_option' => 0]],
        ];
    }
}
