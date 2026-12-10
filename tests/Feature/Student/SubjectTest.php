<?php

namespace Tests\Feature\Student;

use App\Enums\PlanItemType;
use App\Models\Admin;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\SubjectPlanItem;
use App\Models\SubjectTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SubjectTest extends TestCase
{
    use RefreshDatabase;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = Subject::create([
            'title' => 'Фізика',
            'description' => 'Вступ до механіки.',
            'icon_path' => 'subject-icons/physics.png',
        ]);
    }

    public function test_subject_pages_and_enrollment_require_a_student_session(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('subjects.show', $this->subject))->assertRedirect(route('login'));
        $this->post(route('subjects.enroll', $this->subject))->assertRedirect(route('login'));
        $this->post(route('subjects.plan.reset', $this->subject), ['confirm_reset' => '1'])->assertRedirect(route('login'));
        $this->assertDatabaseCount('subject_enrollments', 0);
    }

    public function test_visiting_a_subject_shows_its_details_without_enrolling_the_student(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('subjects.show', $this->subject))
            ->assertOk()
            ->assertSee('>Зошит</span>', escape: false)
            ->assertSee($this->subject->title)
            ->assertSee($this->subject->description)
            ->assertSee($this->subject->iconUrl())
            ->assertSee('Розпочати навчання')
            ->assertSee('У плані ще немає матеріалів')
            ->assertDontSee('Скинути план');

        $this->assertDatabaseCount('subject_enrollments', 0);
    }

    public function test_the_subject_overview_previews_ordered_topics_and_counts_only_visible_materials(): void
    {
        $forces = $this->subject->topics()->create(['title' => 'Сили', 'position' => 2]);
        $motion = $this->subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $draft = $this->subject->topics()->create(['title' => 'Прихована тема', 'position' => 3]);
        $this->subject->topics()->create(['title' => 'Порожня тема', 'position' => 4]);
        $this->addItem($motion, PlanItemType::Theory, 'Швидкість');
        $this->addItem($motion, PlanItemType::Theory, 'Прискорення');
        $this->addItem($motion, PlanItemType::Practice, 'Вимірювання швидкості');
        $this->addItem($motion, PlanItemType::Practice, 'Чернетка практики')->update(['is_visible' => false]);
        $this->addItem($forces, PlanItemType::Practice, 'Рівнодійна сил');
        $this->addItem($draft, PlanItemType::Theory, 'Чернетка теорії')->update(['is_visible' => false]);

        $page = route('subjects.show', $this->subject);
        $student = User::factory()->create();
        $this->actingAs($student)->get($page)->assertOk()
            ->assertViewHas('previewTopics', fn ($topics) => $topics->map(fn (SubjectTopic $topic) => [
                $topic->title, $topic->theory_count, $topic->practice_count,
            ])->all() === [['Рух', 2, 1], ['Сили', 0, 1]])
            ->assertSeeInOrder(['Навчальний план', 'Теорія', 'Практика', 'Рух', 'Сили', 'Усього'])
            ->assertDontSee('Прихована тема')
            ->assertDontSee('Порожня тема');
        $this->assertDatabaseCount('subject_enrollments', 0);

        $this->enroll($student, $this->subject);
        $this->get($page)->assertOk()->assertSee('Мій план')->assertDontSee('subject-plan-title');
    }

    public function test_enrollment_shows_an_empty_plan_and_keeps_the_original_start_date_on_retry(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(9, 0));

        $student = User::factory()->create();
        $this->actingAs($student)
            ->post(route('subjects.enroll', $this->subject))
            ->assertRedirect(route('subjects.show', $this->subject));

        $this->travel(1)->day();
        $this->post(route('subjects.enroll', $this->subject))
            ->assertRedirect(route('subjects.show', $this->subject));

        $this->assertDatabaseCount('subject_enrollments', 1);
        $this->assertSame('2026-12-08', $student->subjectEnrollments()->sole()->started_at->toDateString());

        $this->get(route('subjects.show', $this->subject))
            ->assertOk()
            ->assertSee('>Фізика</span>', escape: false)
            ->assertSee($this->subject->iconUrl())
            ->assertSee('8 грудня 2026')
            ->assertSee('У плані ще немає матеріалів')
            ->assertDontSee('Розпочати навчання')
            ->assertDontSee($this->subject->description);

        $this->actingAs(User::factory()->create())
            ->get(route('subjects.show', $this->subject))
            ->assertOk()
            ->assertSee('Розпочати навчання')
            ->assertDontSee('Дата початку навчання');
    }

    public function test_plan_reset_requires_confirmation_and_an_existing_enrollment(): void
    {
        $url = route('subjects.plan.reset', $this->subject);
        $student = User::factory()->create();
        $this->actingAs($student)->post($url, ['confirm_reset' => '1'])->assertNotFound();
        $this->assertDatabaseCount('subject_enrollments', 0);

        $topic = $this->subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $this->addItem($topic, PlanItemType::Theory, 'Швидкість');
        $entry = $this->enroll($student, $this->subject)->planItems()->sole();
        $entry->complete();

        $page = route('subjects.show', $this->subject);
        $this->get($page)->assertOk()->assertSeeInOrder([
            '<aside class="workspace-sidebar">',
            '>Теми</p>',
            'aria-controls="plan-reset-dialog"',
            '</aside>',
            '<dialog id="plan-reset-dialog"',
            'name="confirm_reset" value="1" required',
        ], escape: false);

        $this->from($page)->post($url)->assertRedirect($page)->assertSessionHasErrorsIn('planReset', 'confirm_reset');
        $this->withCookie(config('session.cookie'), session()->getId())
            ->get($page)->assertOk()->assertSee('id="plan-reset-error"', escape: false);
        $this->from($page)->post($url, ['confirm_reset' => '0'])->assertRedirect($page)->assertSessionHasErrorsIn('planReset', 'confirm_reset');
        $this->assertNotNull($entry->fresh()->completed_at);
    }

    public function test_reset_unenrolls_the_student_and_reenrolling_copies_the_latest_subject_plan(): void
    {
        $topic = $this->subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $practice = $this->addItem($topic, PlanItemType::Practice, 'Вимірювання швидкості');
        $student = User::factory()->create();
        $enrollment = $this->enroll($student, $this->subject);
        $oldTopic = $enrollment->planTopics()->sole();
        $oldItem = $enrollment->planItems()->sole();
        $oldItem->position = 4;
        $oldItem->viewed_ms = 9000;
        $oldItem->practice_progress = '{"score":8}';
        $oldItem->complete();

        $otherStudentItem = $this->enroll(User::factory()->create(), $this->subject)->planItems()->sole();
        $otherStudentItem->complete();
        $otherSubject = Subject::create(['title' => 'Хімія', 'description' => 'Реакції.', 'icon_path' => 'subject-icons/chemistry.png']);
        $otherTopic = $otherSubject->topics()->create(['title' => 'Речовини', 'position' => 1]);
        $this->addItem($otherTopic, PlanItemType::Theory, 'Суміші');
        $otherSubjectItem = $this->enroll($student, $otherSubject)->planItems()->sole();
        $otherSubjectItem->complete();

        $topic->update(['position' => 2]);
        $newTopic = $this->subject->topics()->create(['title' => 'Сили', 'position' => 1]);
        $newTheory = $this->addItem($newTopic, PlanItemType::Theory, 'Закони Ньютона');
        $practice->topic()->associate($newTopic);
        $practice->position = 2;
        $practice->save();

        $page = route('subjects.show', $this->subject);
        $this->post(route('subjects.plan.reset', $this->subject), ['confirm_reset' => '1'])
            ->assertRedirect($page)->assertSessionHas('planStatus');

        $this->assertModelMissing($enrollment);
        $this->assertModelMissing($oldTopic);
        $this->assertModelMissing($oldItem);
        $this->assertNotNull($otherStudentItem->fresh()->completed_at);
        $this->assertNotNull($otherSubjectItem->fresh()->completed_at);
        $this->get($page)->assertOk()
            ->assertSee('Ви відписалися від предмета.')
            ->assertSee('Розпочати навчання')
            ->assertDontSee('Скинути план');
        $this->get(route('subjects.practice.show', [$this->subject, $oldItem]))->assertNotFound();

        $newEnrollment = $this->enroll($student, $this->subject);
        $this->assertSame([$newTopic->id, $topic->id], $newEnrollment->planTopics()->pluck('subject_topic_id')->all());

        [$newTheoryEntry, $newPracticeEntry] = $newEnrollment->planTopics()->firstOrFail()->items()->get()->all();
        $this->assertSame($newTheory->id, $newTheoryEntry->subject_plan_item_id);
        $this->assertSame($practice->id, $newPracticeEntry->subject_plan_item_id);
        $this->assertSame(0, $newPracticeEntry->viewed_ms);
        $this->assertNull($newPracticeEntry->completed_at);
        $this->assertNull($newPracticeEntry->practice_progress);

        $this->putJson(route('subjects.practice.progress.update', [$this->subject, $oldItem]), ['score' => 9])->assertNotFound();
        $this->postJson(route('subjects.practice.track', [$this->subject, $oldItem]), ['token' => (string) Str::uuid()])->assertNotFound();
        $this->get($page)->assertOk()->assertSee('Почати план')->assertSee('0/2')->assertSee('Закони Ньютона');
    }

    private function addItem(SubjectTopic $topic, PlanItemType $type, string $title): SubjectPlanItem
    {
        $item = $topic->items()->make([
            'type' => $type,
            'title' => $title,
            'content' => $type === PlanItemType::Practice ? '{"html":"<p>Практика</p>"}' : '<p>Теорія</p>',
            'expected_minutes' => 1,
            'is_visible' => true,
            'position' => 1,
        ]);
        $item->subject_id = $topic->subject_id;
        $item->save();

        return $item;
    }

    private function enroll(User $student, Subject $subject): SubjectEnrollment
    {
        $this->actingAs($student)->post(route('subjects.enroll', $subject))->assertRedirect(route('subjects.show', $subject));

        return $student->subjectEnrollments()->where('subject_id', $subject->id)->sole();
    }
}
