<?php

namespace Tests\Feature\Student;

use App\Enums\PlanItemType;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\SubjectPlanItem;
use App\Models\SubjectTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopicProgressTest extends TestCase
{
    use RefreshDatabase;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = Subject::create([
            'title' => 'Алгебра',
            'description' => 'Підготовка до НМТ.',
            'icon_path' => 'subject-icons/algebra.png',
        ]);
    }

    public function test_students_must_be_enrolled_to_see_topic_progress(): void
    {
        $this->get(route('subjects.progress', $this->subject))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('subjects.progress', $this->subject))
            ->assertRedirect(route('subjects.show', $this->subject));
    }

    public function test_topic_progress_shows_completion_weighted_skills_and_learning_habits(): void
    {
        $topic = $this->subject->topics()->create(['title' => 'Квадратні рівняння', 'position' => 1]);
        $other = $this->subject->topics()->create(['title' => 'Теорема Вієта', 'position' => 2]);
        $firstTheory = $this->addItem($topic, PlanItemType::Theory, 'Що таке дискримінант', 1, ['Дискримінант', 'Формула коренів']);
        $this->addItem($topic, PlanItemType::Theory, 'Ще про дискримінант', 2, ['Дискримінант']);
        $practice = $this->addItem($topic, PlanItemType::Practice, 'Практика з дискримінантом', 3, ['Дискримінант']);
        $test = $this->addItem($topic, PlanItemType::Test, 'Тест за темою', 4, ['Формула коренів']);
        $this->addItem($other, PlanItemType::Theory, 'Теорема Вієта', 1, ['Теорема Вієта']);

        $student = User::factory()->create();
        $enrollment = $this->enroll($student);
        $entry = fn (SubjectPlanItem $item) => $enrollment->planItems()->where('subject_plan_item_id', $item->id)->sole();

        // Theory read in one second of the one expected minute is rushed.
        $entry($firstTheory)->forceFill(['viewed_ms' => 1_000, 'completed_at' => now()])->save();

        // First practice attempt: 1 of 2 with a hint; the retry repeats the same mistake.
        $practiceEntry = $entry($practice);
        $practiceEntry->practiceAttempts()->create([
            'number' => 1,
            'step_progress' => ['s1' => ['correct' => false, 'hints' => 1], 's2' => ['correct' => true]],
            'score' => 1,
            'max_score' => 2,
            'total_viewed_ms' => 60_000,
            'completed_at' => now(),
        ]);
        $practiceEntry->forceFill([
            'practice_attempt' => 2,
            'viewed_ms' => 70_000,
            'practice_step_progress' => ['s1' => ['correct' => false]],
        ])->save();

        // A failed test finished after one of ten minutes.
        $questions = [
            ['id' => 'q1', 'title' => 'Питання 1', 'content' => '1', 'options' => ['a', 'b'], 'correct_option' => 0],
            ['id' => 'q2', 'title' => 'Питання 2', 'content' => '2', 'options' => ['a', 'b'], 'correct_option' => 1],
        ];
        $attempt = $entry($test)->testAttempts()->create([
            'number' => 1,
            'questions' => $questions,
            'answers' => [0, 0],
            'flagged' => [],
            'started_at' => now()->subMinutes(2),
            'expires_at' => now()->addMinutes(8),
            'max_score' => 2,
        ]);
        $attempt->forceFill(['finished_at' => now()->subMinute(), 'score' => 1, 'passed' => false])->save();

        $topicId = $enrollment->planTopics()->where('subject_topic_id', $topic->id)->value('id');
        $this->actingAs($student)
            ->get(route('subjects.progress', [$this->subject, 'topic' => $topicId]))
            ->assertOk()
            ->assertSee('Тема 1 з 2 · Прогрес')
            ->assertSee('Квадратні рівняння')
            ->assertSee('2 з 4 кроки')
            ->assertSee('Виконано 50% теми')
            ->assertSeeInOrder([
                'Формула коренів', 'Залишився лише тест', '70%',
                'Дискримінант', 'Залишилася лише теорія', '50%',
            ])
            ->assertSee('data-skill-level="fair"', escape: false)
            ->assertSee('data-skill-level="low"', escape: false)
            ->assertDontSee('Теорема Вієта</p>', escape: false)
            ->assertSee('Як ти вчишся')
            ->assertSee('40%')
            ->assertSee('2 з 5 відповідей у практиках і тестах')
            ->assertSee('67%')
            ->assertSee('2 з 3 набагато швидше')
            ->assertSee('1 з 3')
            ->assertSee('відкрито підказок: 1')
            ->assertSee('Найчастіше: «Практика з дискримінантом»', escape: false);
    }

    public function test_navigation_links_point_to_the_progress_of_the_shown_topic(): void
    {
        $topic = $this->subject->topics()->create(['title' => 'Лінійні нерівності', 'position' => 1]);
        $this->addItem($topic, PlanItemType::Theory, 'Нерівності', 1, []);
        $student = User::factory()->create();
        $planTopic = $this->enroll($student)->planTopics()->sole();
        $url = route('subjects.progress', [$this->subject, 'topic' => $planTopic->id]);

        $this->actingAs($student)->get(route('subjects.show', $this->subject))
            ->assertOk()
            ->assertSee('href="'.e($url).'"', escape: false);

        $this->get($url)->assertOk()
            ->assertSee('Для матеріалів цієї теми ще не вказано навичок.')
            ->assertSee('Ще не розпочато')
            ->assertSee('0 з 1 крок');
    }

    private function addItem(SubjectTopic $topic, PlanItemType $type, string $title, int $position, array $skills): SubjectPlanItem
    {
        $content = match ($type) {
            PlanItemType::Practice => json_encode(['html' => '<p>Практика</p>', 'steps' => [
                ['id' => 's1', 'title' => 'Крок 1', 'prompt' => null, 'hints' => ['Підказка']],
                ['id' => 's2', 'title' => 'Крок 2', 'prompt' => null, 'hints' => []],
            ]]),
            PlanItemType::Test => json_encode([]),
            default => '<p>Теорія</p>',
        };

        $item = $topic->items()->make([
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'expected_minutes' => $type === PlanItemType::Test ? 10 : 1,
            'is_visible' => true,
            'position' => $position,
            'is_final_test' => $type === PlanItemType::Test,
            'test_question_count' => $type === PlanItemType::Test ? 2 : null,
        ]);
        $item->subject_id = $topic->subject_id;
        $item->save();
        $item->syncSkills($skills);

        return $item;
    }

    private function enroll(User $student): SubjectEnrollment
    {
        $this->actingAs($student)->post(route('subjects.enroll', $this->subject));

        return $student->subjectEnrollments()->sole();
    }
}
