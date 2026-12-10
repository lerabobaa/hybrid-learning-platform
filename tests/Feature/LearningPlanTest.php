<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\SubjectPlanItem;
use App\Models\SubjectTopic;
use App\Models\User;
use App\Support\StudentPlan;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LearningPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_order_topics_and_publish_sanitized_theory_in_its_subject(): void
    {
        $admin = Admin::factory()->create();
        $subject = $this->subject();
        $otherSubject = $this->subject('Хімія');
        $foreignTopic = $otherSubject->topics()->create(['title' => 'Реакції', 'position' => 1]);
        $this->actingAs($admin, 'admin');

        $this->post(route('admin.subjects.topics.store', $subject), ['title' => 'Спочатку'])->assertRedirect();
        $this->post(route('admin.subjects.topics.store', $subject), ['title' => 'Потім'])->assertRedirect();
        [$first, $second] = $subject->topics()->get()->all();

        $this->patch(route('admin.subjects.topics.update', [$subject, $second]), ['title' => 'Потім', 'position' => 1])->assertRedirect();
        $this->assertSame([$second->id, $first->id], $subject->topics()->pluck('id')->all());
        $this->get(route('admin.subjects.theory.create', ['subject' => $subject, 'topic' => $first->id]))
            ->assertOk()->assertSee('data-theory-editor', escape: false);

        $this->post(route('admin.subjects.theory.store', $subject), $this->theoryData($foreignTopic))
            ->assertSessionHasErrors('topic');

        $draft = $this->addTheory($subject, $first, [
            'is_visible' => false,
            'content' => '<h2>Вступ</h2><p><strong>Текст</strong></p><img src="/storage/example.png" alt="Діаграма">'
                .'<div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/M7lc1UVf-VE" allowfullscreen></iframe>'
                .'<iframe src="https://example.com/video"></iframe></div>',
            'type' => 'test',
            'subject_id' => $otherSubject->id,
        ]);
        $visible = $this->addTheory($subject, $first, ['title' => 'Опубліковано', 'position' => 1]);

        $this->assertFalse($draft->is_visible);
        $this->assertSame('theory', $draft->type->value);
        $this->assertSame($subject->id, $draft->subject_id);
        $this->assertStringContainsString('<strong>Текст</strong>', $draft->content);
        $this->assertStringContainsString('alt="Діаграма"', $draft->content);
        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/M7lc1UVf-VE', $draft->content);
        $this->assertStringNotContainsString('example.com', $draft->content);
        $this->assertStringNotContainsString('<iframe></iframe>', $draft->content);
        $this->assertSame([$visible->id, $draft->id], $first->items()->pluck('id')->all());

        $this->patch(route('admin.subjects.theory.update', [$otherSubject, $draft]), $this->theoryData($foreignTopic))->assertNotFound();
        $this->get(route('admin.subjects.theory.edit', [$subject, $draft]))->assertOk()->assertSee('Тривалість');
    }

    public function test_an_admin_can_reorder_theory_and_practice_within_the_same_topic(): void
    {
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $otherTopic = $subject->topics()->create(['title' => 'Сили', 'position' => 2]);
        $url = route('admin.subjects.topics.items.reorder', [$subject, $topic]);
        $this->actingAs(User::factory()->create(), 'web')->patchJson($url)->assertUnauthorized();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $intro = $this->addTheory($subject, $topic, ['title' => 'Швидкість']);
        $this->post(route('admin.subjects.practice.store', $subject), $this->theoryData($topic, [
            'title' => 'Задача про рух', 'is_visible' => false,
        ]) + $this->practiceCode())->assertRedirect();
        $practice = $topic->items()->where('type', 'practice')->sole();
        $last = $this->addTheory($subject, $topic, ['title' => 'Прискорення']);
        $other = $this->addTheory($subject, $otherTopic, ['title' => 'Маса']);

        $move = ['item' => $practice->id, 'target' => $last->id, 'placement' => 'after'];
        $this->patchJson($url, ['item' => $other->id] + $move)->assertNotFound();
        $this->patchJson($url, ['target' => $other->id] + $move)->assertNotFound();
        $this->patchJson($url, $move)->assertExactJson(['order' => [$intro->id, $last->id, $practice->id]]);
        $this->patchJson($url, $move)->assertExactJson(['order' => [$intro->id, $last->id, $practice->id]]);
        $this->patchJson($url, ['target' => $intro->id, 'placement' => 'before'] + $move)
            ->assertExactJson(['order' => [$practice->id, $intro->id, $last->id]]);

        $this->assertSame([1 => $practice->id, 2 => $intro->id, 3 => $last->id], $topic->items()->pluck('id', 'position')->all());
        $this->assertFalse($practice->fresh()->is_visible);
        $this->get(route('admin.subjects.plan', $subject))->assertOk()
            ->assertSee('data-plan-order="'.$url.'"', escape: false)
            ->assertSee('bg-paper text-muted grayscale')
            ->assertSeeInOrder([$practice->title, $intro->title, $last->title]);
    }

    public function test_enrollments_share_content_and_visibility_but_keep_their_own_placement(): void
    {
        $subject = $this->subject();
        $student = User::factory()->create();
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $first = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $second = $subject->topics()->create(['title' => 'Сили', 'position' => 2]);
        $theory = $this->addTheory($subject, $first, ['title' => 'Швидкість']);
        $hidden = $this->addTheory($subject, $first, ['title' => 'Прихований матеріал', 'is_visible' => false]);

        $firstPlan = $this->enroll($student, $subject);
        [$firstPlacement, $secondPlacement] = $firstPlan->planTopics()->get()->all();
        $this->assertSame([$theory->id, $hidden->id], $firstPlacement->items()->pluck('subject_plan_item_id')->all());

        $this->actingAs($admin, 'admin');
        $this->patch(route('admin.subjects.theory.update', [$subject, $theory]), $this->theoryData($second, [
            'title' => 'Оновлена швидкість', 'content' => '<p>Нова версія матеріалу.</p>',
        ]))->assertRedirect();
        $late = $this->addTheory($subject, $second, ['title' => 'Додано після запису']);
        $secondPlan = $this->enroll(User::factory()->create(), $subject);
        $this->enroll($student, $subject);

        $this->assertSame([$theory->id, $hidden->id], $firstPlacement->items()->pluck('subject_plan_item_id')->all());
        $this->assertSame([$theory->id, $late->id], $secondPlan->planTopics()->where('subject_topic_id', $second->id)->firstOrFail()
            ->items()->pluck('subject_plan_item_id')->all());

        $entry = $firstPlan->planItems()->where('subject_plan_item_id', $theory->id)->firstOrFail();
        $this->get(route('subjects.theory.show', [$subject, $entry]))
            ->assertOk()->assertSee('Оновлена швидкість')->assertSee('Нова версія матеріалу.');
        $this->get(route('subjects.show', $subject))
            ->assertOk()->assertSee('0/1')->assertDontSee('Прихований матеріал')->assertDontSee('Додано після запису');

        $this->actingAs($admin, 'admin');
        $this->get(route('admin.subjects.plan', $subject))->assertOk()->assertSee($student->email);
        $this->get(route('admin.subjects.enrollments.show', [$subject, $firstPlan]))
            ->assertOk()->assertSee('Прихований матеріал')->assertDontSee('Додано після запису');

        $this->patch(route('admin.subjects.enrollments.topics.update', [$subject, $firstPlan, $secondPlacement]), ['position' => 1])->assertRedirect();
        $this->patch(route('admin.subjects.enrollments.items.update', [$subject, $firstPlan, $entry]), [
            'topic' => $secondPlacement->id, 'position' => 1,
        ])->assertRedirect();
        $this->assertSame([$second->id, $first->id], $firstPlan->planTopics()->pluck('subject_topic_id')->all());
        $this->assertSame([$first->id, $second->id], $subject->topics()->pluck('id')->all());
        $this->assertSame($secondPlacement->id, $entry->fresh()->enrollment_plan_topic_id);

        $this->patch(route('admin.subjects.theory.update', [$subject, $hidden]), $this->theoryData($first, [
            'title' => $hidden->title, 'is_visible' => true,
        ]))->assertRedirect();
        $this->actingAs($student, 'web')->get(route('subjects.show', $subject))
            ->assertOk()->assertSee('Тема 1 з 2')->assertSee('Оновлена швидкість')->assertDontSee('Прихований матеріал');
        $this->get(route('subjects.show', [$subject, 'topic' => $firstPlacement->id]))
            ->assertOk()->assertSee('Тема 2 з 2')->assertSee('Прихований матеріал')->assertDontSee('Додано після запису');
    }

    public function test_an_admin_can_upload_an_image_for_the_theory_editor(): void
    {
        $storage = Storage::fake('public');
        $subject = $this->subject();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1ZkAAAAASUVORK5CYII=');
        $image = UploadedFile::fake()->createWithContent('diagram.png', $png);
        $url = route('admin.subjects.theory.images.store', $subject);
        $path = "theory-images/{$subject->id}/".$image->hashName();

        $this->actingAs(User::factory()->create(), 'web')
            ->postJson($url, ['image' => $image])->assertUnauthorized();
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->postJson($url, ['image' => $image])->assertExactJson(['url' => $storage->url($path)]);
        $storage->assertExists($path);
    }

    public function test_styled_html_and_latex_are_preserved_in_preview_and_saved_theory(): void
    {
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Квадратні рівняння', 'position' => 1]);
        $url = route('admin.subjects.theory.preview', $subject);
        $content = <<<'HTML'
            <section style="background-color:#eef2ff;padding:16px;border-radius:12px">
                <h2 style="color:#3439a3">Дискримінант</h2>
                <p>Використовуємо \(D=b^2-4ac\).</p>
                <p>$$x=\frac{-b\pm\sqrt{D}}{2a}$$</p>
                <table><tr><th scope="col">Умова</th><td style="text-align:center">Два корені</td></tr></table>
            </section>
            <style>p { color: red; }</style>
            HTML;

        $this->actingAs(User::factory()->create(), 'web')->postJson($url, ['content' => $content])->assertUnauthorized();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $preview = $this->postJson($url, ['content' => $content])->assertOk()->json('html');

        $this->assertStringContainsString('background-color:#eef2ff;padding:16px;border-radius:12px;', $preview);
        $this->assertStringContainsString('<h2 style="color:#3439a3;">', $preview);
        $this->assertStringContainsString('scope="col"', $preview);
        $this->assertStringContainsString('\(D=b^2-4ac\)', $preview);
        $this->assertStringContainsString('$$x=\frac{-b\pm\sqrt{D}}{2a}$$', $preview);
        $this->assertStringNotContainsString('<style>', $preview);
        $this->assertDatabaseCount('subject_plan_items', 0);

        $theory = $this->addTheory($subject, $topic, ['content' => $content]);
        $this->assertSame($preview, $theory->content);

        $this->get(route('admin.subjects.theory.edit', [$subject, $theory]))
            ->assertOk()->assertSee('HTML-код')->assertSee('Перегляд для учня')->assertSee($preview);

        $plan = $this->enroll(User::factory()->create(), $subject);
        $this->get(route('subjects.theory.show', [$subject, $plan->planItems()->sole()]))
            ->assertOk()->assertSee('data-theory-math', escape: false)->assertSee($preview, escape: false);
    }

    public function test_reading_reports_are_idempotent_and_completion_warns_only_below_the_threshold(): void
    {
        $this->freezeTime();
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->addTheory($subject, $topic, ['title' => 'Швидкість']);
        $this->addTheory($subject, $topic, ['title' => 'Чернетка', 'is_visible' => false]);
        $this->addTheory($subject, $topic, ['title' => 'Прискорення']);
        $student = User::factory()->create();
        $plan = $this->enroll($student, $subject);
        [$entry, $hidden, $next] = $plan->planTopics()->sole()->items()->get()->all();
        $track = route('subjects.theory.track', [$subject, $entry]);
        $complete = route('subjects.theory.complete', [$subject, $entry]);
        $nextUrl = route('subjects.theory.show', [$subject, $next]);

        $this->get($nextUrl)->assertRedirect(route('subjects.show', $subject));
        $this->get(route('subjects.theory.show', [$subject, $hidden]))->assertNotFound();
        $this->actingAs(User::factory()->create(), 'web')->postJson($track, ['token' => Str::uuid()->toString()])->assertNotFound();
        $this->actingAs($student, 'web');

        $token = Str::uuid()->toString();
        $this->postJson($track, ['token' => $token])->assertNoContent();
        $this->travel(10)->seconds();
        $this->postJson($track, ['token' => $token, 'visible_ms' => 10_000])->assertNoContent();
        $this->postJson($track, ['token' => $token, 'visible_ms' => 8_000])->assertNoContent();
        $this->travel(90)->seconds();
        $nextToken = Str::uuid()->toString();
        $this->postJson($track, ['token' => $nextToken])->assertNoContent();
        $this->travel(5)->seconds();
        $payload = ['token' => $nextToken, 'visible_ms' => 5_000];

        $this->postJson($complete, $payload + ['confirmed' => false])->assertExactJson([
            'confirmation_required' => true,
            'viewed_ms' => 15_000,
            'expected_minutes' => 1,
        ]);
        $this->assertSame(15_000, $entry->fresh()->viewed_ms);
        $this->assertNull($entry->fresh()->completed_at);

        $this->postJson($complete, $payload + ['confirmed' => true])->assertExactJson(['url' => $nextUrl]);
        $this->assertNotNull($entry->fresh()->completed_at);
        $this->get(route('subjects.theory.show', [$subject, $entry]))
            ->assertOk()->assertSee('Завершено')->assertDontSee('data-theory-reader', escape: false)->assertSee($nextUrl);
        $this->postJson($track, ['token' => $nextToken, 'visible_ms' => 60_000])->assertNoContent();
        $this->assertSame(15_000, $entry->fresh()->viewed_ms);
        $this->get($nextUrl)->assertOk()->assertSee('1/2');

        $this->postJson(route('subjects.theory.track', [$subject, $next]), ['token' => $token])->assertNoContent();
        $this->travel(45)->seconds();
        $this->postJson(route('subjects.theory.complete', [$subject, $next]), [
            'token' => $token, 'visible_ms' => 45_000, 'confirmed' => false,
        ])->assertExactJson(['url' => route('subjects.show', $subject)]);
        $this->get(route('subjects.show', $subject))->assertOk()->assertSee('2/2 · 100%');
    }

    public function test_theory_steps_keep_their_content_and_resume_with_individual_viewing_time(): void
    {
        $this->freezeTime();
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');
        $steps = [
            ['title' => 'Означення', 'summary' => 'Швидкість описує рух.', 'button_label' => 'Подивитися приклад', 'html' => '<p>Відстань за одиницю часу</p>'],
            ['title' => 'Приклад', 'summary' => 'Поділи відстань на час.', 'button_label' => 'Зрозуміло',
                'html' => '<button class="answer">Розкрити відповідь</button>', 'css' => '.answer { color: blue; }',
                'javascript' => 'document.querySelector(".answer").onclick = () => {};'],
        ];
        $data = $this->theoryData($topic, ['title' => 'Швидкість']);
        $store = route('admin.subjects.theory.store', $subject);
        $this->post($store, $data + ['steps' => []])->assertSessionHasErrors('steps');
        $this->post($store, $data + ['steps' => $steps])->assertRedirect(route('admin.subjects.plan', $subject));
        $material = $subject->planItems()->sole();
        [$first, $second] = $material->theorySteps()->get();
        $this->assertSame($steps[1]['html'], $second->html);
        $this->assertSame($steps[1]['css'], $second->css);
        $this->assertSame($steps[1]['javascript'], $second->javascript);
        $update = route('admin.subjects.theory.update', [$subject, $material]);
        $this->get(route('admin.subjects.theory.edit', [$subject, $material]))
            ->assertOk()->assertSee('Кроки теорії')->assertSee($second->id);
        $stepsWithIds = [$steps[0] + ['id' => $first->id], $steps[1] + ['id' => $second->id]];
        $this->patch($update, $data + ['steps' => $stepsWithIds])->assertRedirect(route('admin.subjects.plan', $subject));
        $this->assertSame([$first->id, $second->id], $material->theorySteps()->pluck('id')->all());
        $following = $this->addTheory($subject, $topic, ['title' => 'Прискорення', 'position' => 2]);
        $foreignStep = $following->theorySteps()->create(['position' => 1, 'title' => 'Інший крок', 'html' => '<p>Інший матеріал</p>']);
        $this->patch($update, $data + ['steps' => [['id' => $foreignStep->id] + $steps[0]]])
            ->assertSessionHasErrors('steps.0.id');

        $student = User::factory()->create();
        $enrollment = $this->enroll($student, $subject);
        [$entry, $next] = $enrollment->planItems()->orderBy('position')->get();
        $page = route('subjects.theory.show', [$subject, $entry]);
        $nextPage = route('subjects.theory.show', [$subject, $next]);
        $track = route('subjects.theory.track', [$subject, $entry]);
        $complete = route('subjects.theory.complete', [$subject, $entry]);
        $this->get($page.'?step='.$second->id)->assertOk()
            ->assertSee('Крок 1 з 2')->assertSee('Швидкість описує рух.')->assertSee('Подивитися приклад')
            ->assertSee('Повернутися до плану')->assertSee('Прискорення')->assertDontSee('data-theory-frame', false);
        $this->get($nextPage)->assertRedirect(route('subjects.show', $subject));

        $token = Str::uuid()->toString();
        $secondToken = Str::uuid()->toString();
        $startFirst = ['token' => $token, 'step' => $first->id];
        $startSecond = ['token' => $secondToken, 'step' => $second->id];
        $this->postJson($track, $startSecond)->assertConflict();
        $this->postJson($complete, $startSecond + ['visible_ms' => 0, 'confirmed' => true])->assertConflict();
        $this->postJson($track, $startFirst)->assertNoContent();
        $this->travel(12)->seconds();
        $this->postJson($track, $startFirst + ['visible_ms' => 8_000])->assertNoContent();
        $firstCompletion = $startFirst + ['visible_ms' => 12_000, 'confirmed' => false];
        $this->postJson($complete, $firstCompletion)->assertExactJson(['url' => $page]);
        $this->postJson($complete, $firstCompletion)->assertExactJson(['url' => $page]);
        $this->assertNull($entry->fresh()->completed_at);
        $this->assertSame(12_000, $entry->fresh()->theory_step_progress[$first->id]['viewed_ms']);
        $this->get($nextPage)->assertRedirect(route('subjects.show', $subject));
        $this->get($page)->assertOk()->assertSee('Крок 2 з 2')->assertSee('Поділи відстань на час.')
            ->assertSee('data-theory-frame', false)->assertDontSee($second->html, false)->assertSee('Зрозуміло');
        $this->get($page.'?step='.$first->id)->assertOk()->assertSee('Крок 1 з 2')->assertDontSee('data-theory-reader', false);

        $this->postJson($track, $startSecond)->assertNoContent();
        $this->travel(9)->seconds();
        $this->postJson($track, $startFirst + ['visible_ms' => 21_000])->assertNoContent();
        $this->postJson($complete, $startSecond + ['visible_ms' => 9_000, 'confirmed' => false])
            ->assertExactJson(['url' => $nextPage]);
        $entry->refresh();
        $this->assertSame(21_000, (int) $entry->viewed_ms);
        $this->assertSame(9_000, $entry->theory_step_progress[$second->id]['viewed_ms']);
        $this->assertNotNull($entry->completed_at);
        $this->assertNull($entry->practice_score);
        $this->get($nextPage)->assertOk();
    }

    public function test_theory_migration_splits_existing_algebra_content_and_keeps_completed_enrollments(): void
    {
        $subject = $this->subject('Алгебра - НМТ');
        $topic = $subject->topics()->create(['title' => 'Дійсні числа та дії з ними', 'position' => 1]);
        $this->actingAs(Admin::factory()->create(), 'admin');
        $html = '<article lang="uk"><p>Перша частина.</p><div><p>Кожне ціле число є раціональним.</p></div>'
            .'<h3>Приклади визначення множини</h3><p>\(\sqrt{49}=7\)</p></article>';
        $theory = $this->addTheory($subject, $topic, ['title' => 'Множини чисел', 'content' => $html]);
        $entry = $this->enroll(User::factory()->create(), $subject)->planItems()->sole();
        $entry->forceFill(['viewed_ms' => 33_000]);
        $entry->complete();
        $migration = require database_path('migrations/2026_12_09_000005_convert_existing_theory_content_to_steps.php');
        $migration->up();
        $migration->up();

        $steps = $theory->theorySteps()->get();
        $this->assertSame(['Види чисел', 'Як вкладені множини', 'Визначаємо множини'], $steps->pluck('title')->all());
        $this->assertStringContainsString('\(\sqrt{49}=7\)', $steps->last()->html);
        $this->assertStringNotContainsString('Кожне ціле число', $steps->first()->html);
        $this->assertSame('Зрозуміло, до практики', $steps->last()->button_label);
        $this->assertNotNull($entry->fresh()->completed_at);
        $this->assertSame(33_000, (int) $entry->fresh()->viewed_ms);
        $this->get(route('subjects.theory.show', [$subject, $entry, 'step' => $steps->last()->id]))
            ->assertOk()->assertSee('Крок 3 з 3')->assertSee('Завершено');
    }

    public function test_students_move_between_theory_and_practice_and_save_only_their_own_progress(): void
    {
        $this->freezeTime();
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $admin = Admin::factory()->create();
        $student = User::factory()->create();
        $this->actingAs($student, 'web')
            ->get(route('admin.subjects.practice.create', $subject))->assertRedirect(route('admin.login'));

        $this->actingAs($admin, 'admin');
        $this->addTheory($subject, $topic, ['title' => 'Швидкість']);
        $code = [
            'practice_html' => '<button id="answer">Відповісти</button>',
            'practice_css' => 'button { color: red; }',
            'practice_javascript' => "const markup = '</script><script>window.result = 1</script>';",
        ];
        $practiceData = $code + $this->theoryData($topic, ['title' => 'Вправа', 'expected_minutes' => 2]);
        $this->get(route('admin.subjects.practice.create', ['subject' => $subject, 'topic' => $topic->id]))
            ->assertOk()->assertSee('data-preview-dialog', escape: false)->assertSee('practice.save');
        $practice = $this->createLegacyPractice($topic, 'Вправа', [
            'expected_minutes' => 2,
            'content' => json_encode(['html' => $code['practice_html'], 'css' => $code['practice_css'], 'javascript' => $code['practice_javascript']]),
        ]);
        $this->assertSame('practice', $practice->type->value);
        $this->assertSame($code['practice_javascript'], $practice->practiceCode()['javascript']);
        $this->get(route('admin.subjects.practice.edit', [$subject, $practice]))
            ->assertOk()->assertSee($code['practice_html'])->assertSee($code['practice_css']);
        $this->patch(route('admin.subjects.practice.update', [$subject, $practice]), ['title' => 'Практика з руху'] + $practiceData)
            ->assertRedirect(route('admin.subjects.plan', $subject));
        $this->addTheory($subject, $topic, ['title' => 'Прискорення']);

        $otherStudent = User::factory()->create();
        $otherPlan = $this->enroll($otherStudent, $subject);
        $plan = $this->enroll($student, $subject);
        [$theory, $entry, $last] = $plan->planTopics()->sole()->items()->get()->all();
        $page = route('subjects.practice.show', [$subject, $entry]);
        $progress = route('subjects.practice.progress.show', [$subject, $entry]);
        $this->get(route('subjects.show', $subject))->assertOk()->assertSee('Теорія')->assertSee('Практика з руху');
        $this->get($page)->assertRedirect(route('subjects.show', $subject));
        $this->putJson($progress, ['score' => 2])->assertNotFound();
        $this->getJson(route('subjects.practice.progress.show', [$subject, $theory]))->assertNotFound();

        $token = Str::uuid()->toString();
        $this->postJson(route('subjects.theory.complete', [$subject, $theory]), [
            'token' => $token, 'visible_ms' => 0, 'confirmed' => true,
        ])->assertExactJson(['url' => route('subjects.show', $subject)]);
        $this->get(route('subjects.show', $subject))->assertOk()->assertSee($page);
        $this->get($page)->assertOk()->assertSee('Практика з руху')->assertSee('sandbox="allow-scripts"', escape: false)
            ->assertDontSee($code['practice_javascript'], escape: false);
        $this->getJson($progress)->assertOk()->assertContent('null');
        $this->call('PUT', $progress, server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
        ], content: '{')->assertUnprocessable();
        $this->putJson($progress, ['score' => 2, 'results' => (object) [], 'answer' => '  рух  '])->assertNoContent();
        $this->getJson($progress)->assertOk()->assertContent('{"score":2,"results":{},"answer":"  \u0440\u0443\u0445  "}');

        $otherEntry = $otherPlan->planItems()->where('subject_plan_item_id', $practice->id)->sole();
        $this->getJson(route('subjects.practice.progress.show', [$subject, $otherEntry]))->assertNotFound();
        $this->actingAs($otherStudent, 'web')->getJson($progress)->assertNotFound();
        $this->actingAs($student, 'web');

        $this->postJson(route('subjects.practice.track', [$subject, $entry]), ['token' => $token])->assertNoContent();
        $this->travel(90)->seconds();
        $this->postJson(route('subjects.practice.complete', [$subject, $entry]), [
            'token' => $token, 'visible_ms' => 90_000, 'confirmed' => false,
        ])->assertExactJson(['url' => route('subjects.show', $subject)]);
        $this->get(route('subjects.show', $subject))->assertOk()->assertSee(route('subjects.theory.show', [$subject, $last]));
        $this->assertSame(90_000, $entry->fresh()->viewed_ms);
        $this->assertNotNull($entry->fresh()->completed_at);
        $this->getJson($progress)->assertOk()->assertJsonPath('score', 2);

        $practice->update(['is_visible' => false]);
        $this->getJson($progress)->assertNotFound();
        $this->putJson($progress, ['score' => 3])->assertNotFound();
    }

    public function test_pc_only_practice_can_be_skipped_and_completed_later_without_counting_as_a_step(): void
    {
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $nextTopic = $subject->topics()->create(['title' => 'Сили', 'position' => 2]);
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');
        $this->addTheory($subject, $topic, ['title' => 'Швидкість']);
        $practiceData = $this->theoryData($topic, [
            'title' => 'Симуляція руху', 'practice_html' => '<p>Завдання</p>', 'expected_minutes' => 15,
        ]);
        $practice = $this->createLegacyPractice($topic, 'Симуляція руху', ['expected_minutes' => 15]);
        $this->assertFalse($practice->isPcOnlyPractice());
        $this->createLegacyPractice($topic, 'Обчислення швидкості', ['position' => 3, 'expected_minutes' => 2]);
        $this->addTheory($subject, $nextTopic, ['title' => 'Сила тяжіння']);

        $student = User::factory()->create();
        $enrollment = $this->enroll($student, $subject);
        [$intro, $pcOnly, $requiredPractice, $later] = $enrollment->planItems()->orderBy('id')->get();

        $this->actingAs($admin, 'admin');
        $update = route('admin.subjects.practice.update', [$subject, $practice]);
        $this->patch($update, ['is_pc_only' => 'desktop'] + $practiceData)->assertSessionHasErrors('is_pc_only');
        $this->patch($update, ['is_pc_only' => '1', 'position' => 2] + $practiceData)->assertRedirect();
        $this->get(route('admin.subjects.practice.edit', [$subject, $practice]))
            ->assertOk()->assertSee('<option value="1" selected>Лише ПК</option>', escape: false);

        $this->actingAs($student, 'web');
        $planUrl = route('subjects.show', $subject);
        $pcUrl = route('subjects.practice.show', [$subject, $pcOnly]);
        $requiredUrl = route('subjects.practice.show', [$subject, $requiredPractice]);
        $laterUrl = route('subjects.theory.show', [$subject, $later]);
        $progress = route('subjects.practice.progress.show', [$subject, $pcOnly]);
        $completion = ['token' => (string) Str::uuid(), 'visible_ms' => 0, 'confirmed' => true];

        $this->get($planUrl)->assertOk()->assertSee('Оптимізовано для ПК')->assertSee('0 з 2 кроків')
            ->assertSee('≈ 3 хв до кінця теми')->assertDontSee($pcUrl);
        $this->getJson($progress)->assertNotFound();
        $this->postJson(route('subjects.theory.complete', [$subject, $intro]), $completion)
            ->assertExactJson(['url' => $planUrl]);
        $page = $this->get($planUrl)->assertOk()->assertSee($pcUrl)->assertSee('1 з 2 кроків')
            ->assertSee('≈ 2 хв до кінця теми');
        $this->assertMatchesRegularExpression('/my-plan-step-number[^>]*>\s*2\s*<\/span>/', $page->getContent());
        $this->get($pcUrl)->assertOk()->assertSee('Виконати пізніше')->assertSee($requiredUrl);
        $this->get($requiredUrl)->assertOk();
        $this->postJson(route('subjects.practice.complete', [$subject, $requiredPractice]), $completion)
            ->assertExactJson(['url' => $planUrl]);
        $this->assertNull($pcOnly->fresh()->completed_at);
        $this->assertTrue((new StudentPlan($enrollment))->topics->first()->isComplete());
        $this->get($laterUrl)->assertOk();

        $this->get($pcUrl)->assertOk();
        $this->postJson(route('subjects.practice.track', [$subject, $pcOnly]), ['token' => $completion['token']])->assertNoContent();
        $this->putJson($progress, ['answer' => 42])->assertNoContent();
        $this->getJson($progress)->assertExactJson(['answer' => 42]);
        $this->postJson(route('subjects.practice.complete', [$subject, $pcOnly]), $completion)
            ->assertExactJson(['url' => $planUrl]);
        $this->assertNotNull($pcOnly->fresh()->completed_at);
    }

    public function test_practice_restart_archives_scores_and_answers_and_keeps_total_time(): void
    {
        $this->freezeTime();
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $nextTopic = $subject->topics()->create(['title' => 'Сили', 'position' => 2]);
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->createLegacyPractice($topic, 'Вправа', ['expected_minutes' => 3]);
        $this->addTheory($subject, $nextTopic, ['title' => 'Сила тяжіння', 'expected_minutes' => 4]);
        $this->addTheory($subject, $nextTopic, ['is_visible' => false, 'expected_minutes' => 1440]);

        $student = User::factory()->create();
        [$entry, $theory] = $this->enroll($student, $subject)->planItems()->orderBy('id')->get();
        $plan = route('subjects.show', $subject);
        $practiceTopicPlan = route('subjects.show', [$subject, 'topic' => $entry->enrollment_plan_topic_id]);
        $practice = route('subjects.practice.show', [$subject, $entry]);
        $track = route('subjects.practice.track', [$subject, $entry]);
        $complete = route('subjects.practice.complete', [$subject, $entry]);
        $restart = route('subjects.practice.restart', [$subject, $entry]);
        $progress = route('subjects.practice.progress.show', [$subject, $entry]);
        $next = route('subjects.theory.show', [$subject, $theory]);
        $token = (string) Str::uuid();
        $scored = ['progress' => '{"results":{},"answer":"  рух  "}', 'score' => 7.5, 'maxScore' => 10];

        $this->get($plan)->assertOk()->assertSee('Залишилося на весь предмет ≈ 7 хв')
            ->assertSee('≈ 3 хв до кінця теми')->assertSee('Рекомендовано ≈ 3 хв')
            ->assertDontSee('Витрачено')->assertDontSee('Пройти ще раз');
        $this->post($restart, ['attempt' => 1])->assertConflict();
        $this->postJson($track, ['token' => $token])->assertNoContent();
        $this->get($plan)->assertOk()->assertSee('Витрачено &lt; 1 с', escape: false);
        $this->travel(60)->seconds();
        $this->postJson($track, ['token' => $token, 'visible_ms' => 60_000])->assertNoContent();
        $this->get($plan)->assertOk()->assertSee('Витрачено 1 хв')
            ->assertSee('≈ 2 хв до кінця теми')->assertSee('Залишилося на весь предмет ≈ 6 хв');

        $this->patchJson($progress, ['score' => 11] + $scored)->assertUnprocessable()->assertJsonValidationErrors('score');
        $this->getJson($progress)->assertContent('null');
        $this->patchJson($progress, $scored)->assertNoContent();
        $this->getJson($progress)->assertContent($scored['progress']);
        $this->postJson($complete, ['token' => $token, 'visible_ms' => 60_000, 'confirmed' => true])
            ->assertExactJson(['url' => $plan]);

        $this->get($practice)->assertOk()->assertSee('Пройти ще раз');
        $this->get($practiceTopicPlan)->assertOk()->assertSeeInOrder(['data-practice-result="good"', '75%', 'Добре, є що покращити'], escape: false)
            ->assertSee('Завершено спроб: 1')->assertSee('Залишилося на весь предмет ≈ 4 хв');

        $this->actingAs(User::factory()->create())->post($restart, ['attempt' => 1])->assertNotFound();
        $this->actingAs($student)->post($restart, ['attempt' => 1])->assertRedirect($practice);
        $this->post($restart, ['attempt' => 1])->assertRedirect($practice);

        $archive = $entry->practiceAttempts()->sole();
        $this->assertSame(1, (int) $archive->number);
        $this->assertSame(7.5, (float) $archive->score);
        $this->assertSame(10.0, (float) $archive->max_score);
        $this->assertSame($scored['progress'], $archive->progress);
        $this->assertSame(60_000, $archive->total_viewed_ms);
        $this->assertNotNull($archive->completed_at);
        $this->assertNull($entry->fresh()->completed_at);
        $this->get($next)->assertOk();
        $this->get($practiceTopicPlan)->assertOk()->assertDontSee('data-practice-result=', escape: false)->assertDontSee('Пройти ще раз')
            ->assertSee('Повторна спроба')->assertSee('Завершено спроб: 1')->assertSee('Витрачено 1 хв');

        $this->patchJson($progress, $scored)->assertConflict();
        $this->postJson($track, ['token' => $token])->assertConflict();
        $this->postJson($complete, ['token' => $token, 'visible_ms' => 60_000, 'confirmed' => true])->assertConflict();
        $second = ['X-Practice-Attempt' => '2'];
        $this->getJson($progress, $second)->assertContent('null');
        $this->patchJson($progress, ['score' => 0, 'maxScore' => 0] + $scored, $second)->assertUnprocessable();
        $this->patchJson($progress, ['progress' => '[]', 'score' => 0] + $scored, $second)->assertNoContent();
        $newToken = (string) Str::uuid();
        $this->postJson($track, ['token' => $newToken], $second)->assertNoContent();
        $this->travel(32)->seconds();
        $this->postJson($complete, ['token' => $newToken, 'visible_ms' => 32_000, 'confirmed' => true], $second)
            ->assertExactJson(['url' => $plan]);
        $this->post($restart, ['attempt' => 1])->assertRedirect($practice);

        $this->assertSame(92_000, $entry->fresh()->viewed_ms);
        $this->assertNotNull($entry->fresh()->completed_at);
        $this->assertSame(1, $entry->practiceAttempts()->count());
        $this->get($practiceTopicPlan)->assertOk()->assertSee('Витрачено 1 хв 32 с')->assertSee('Завершено спроб: 2')
            ->assertSeeInOrder(['data-practice-result="low"', '0%', 'Є над чим попрацювати'], escape: false);
    }

    public function test_my_plan_keeps_last_weeks_activity_until_the_first_monday_completion(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 18:00', 'Europe/Kyiv'));
        config(['learning.nmt_date' => '2027-06-07']);
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $this->createStep($topic, 'Швидкість');
        $this->createStep($topic, 'Розрахунок', ['type' => 'practice', 'position' => 2]);
        $enrollment = $this->enroll(User::factory()->create(['name' => 'Софія К.']), $subject);
        [$theory, $practice] = $enrollment->planItems()->orderBy('position')->get()->all();
        $theory->complete();

        $this->travelTo(CarbonImmutable::parse('2026-12-06 23:59:45', 'Europe/Kyiv'));
        $practice->complete();
        $this->post(route('subjects.practice.restart', [$subject, $practice]), ['attempt' => 1])->assertRedirect();
        $token = (string) Str::uuid();
        $track = route('subjects.practice.track', [$subject, $practice]);
        $headers = ['X-Practice-Attempt' => '2'];
        $this->postJson($track, ['token' => $token], $headers)->assertNoContent();
        $this->travel(30)->seconds();
        $report = ['token' => $token, 'visible_ms' => 30_000];
        $this->postJson($track, $report, $headers)->assertNoContent();
        $this->postJson($track, $report, $headers)->assertNoContent();

        $page = route('subjects.show', $subject);
        $this->get($page)->assertOk()
            ->assertSee('Минулий тиждень')->assertSee('2 дні поспіль')
            ->assertSee('15 с навчання · Опрацьовано 1 тему')->assertSee('До НМТ: 26 тижнів');

        $this->postJson(route('subjects.practice.complete', [$subject, $practice]), $report + ['confirmed' => true], $headers)->assertOk();
        $this->get($page)->assertOk()
            ->assertSee('Цей тиждень')->assertDontSee('Минулий тиждень')->assertSee('3 дні поспіль')
            ->assertSee('15 с навчання · Опрацьовано 1 тему')
            ->assertSeeInOrder(['понеділок', 'data-activity="1"'], escape: false);

        $this->travelTo(CarbonImmutable::parse('2026-12-15 08:00', 'Europe/Kyiv'));
        $this->get($page)->assertOk()->assertSee('Цей тиждень')->assertSee('0 днів поспіль');
    }

    public function test_step_practice_checks_each_outcome_and_archives_hints_and_time_on_restart(): void
    {
        $this->freezeTime();
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $this->actingAs(Admin::factory()->create(), 'admin');
        $create = route('admin.subjects.practice.store', $subject);
        $data = $this->theoryData($topic, ['title' => 'Практика з руху', 'expected_minutes' => 5]) + $this->practiceCode();

        $this->post($create, array_diff_key($data, ['practice_steps' => true]))->assertSessionHasErrors('practice_steps');
        $this->post($create, ['practice_steps' => '[{"id":"first","title":"A"},{"id":"first","title":"B"}]'] + $data)
            ->assertSessionHasErrors('practice_steps');
        $this->post($create, $data)->assertRedirect(route('admin.subjects.plan', $subject));
        $material = $topic->items()->sole();
        $this->assertCount(2, $material->practiceSteps());
        $this->get(route('admin.subjects.practice.edit', [$subject, $material]))->assertOk()->assertSee('Скопіювати інструкцію');
        $this->addTheory($subject, $topic, ['title' => 'Наступна теорія']);

        $student = User::factory()->create();
        [$entry, $nextTheory] = $this->enroll($student, $subject)->planItems()->orderBy('position')->get();
        $page = route('subjects.practice.show', [$subject, $entry]);
        $progress = route('subjects.practice.progress.show', [$subject, $entry]);
        $step = route('subjects.practice.step.update', [$subject, $entry]);
        $complete = route('subjects.practice.complete', [$subject, $entry]);
        $track = route('subjects.practice.track', [$subject, $entry]);
        $restart = route('subjects.practice.restart', [$subject, $entry]);
        $plan = route('subjects.show', $subject);
        $token = (string) Str::uuid();
        $tracking = ['token' => $token, 'visible_ms' => 15_000, 'confirmed' => false];
        $first = ['X-Practice-Step' => 'first'];
        $second = ['X-Practice-Step' => 'second'];

        $this->get($page)->assertOk()->assertSee('data-structured-practice', escape: false)->assertSee('Вийти до плану');
        $this->postJson($complete, $tracking)->assertConflict();
        $this->patchJson($step, ['step' => 'second', 'correct' => true])->assertConflict();
        $this->patchJson($step, ['step' => 'first', 'hint' => 2])->assertConflict();
        $this->patchJson($step, ['step' => 'first', 'hint' => 1])->assertOk()->assertJsonPath('progress.first.hints', 1);
        $this->patchJson($step, ['step' => 'first', 'hint' => 1])->assertOk()->assertJsonPath('progress.first.hints', 1);
        $this->putJson($progress, ['answer' => (object) []], $first)->assertNoContent();
        $this->getJson($progress, $first)->assertContent('{"answer":{}}');
        $this->patchJson($step, ['step' => 'first', 'correct' => false])->assertOk()->assertJsonPath('progress.first.correct', false);
        $this->patchJson($step, ['step' => 'first', 'correct' => false])->assertOk();
        $this->patchJson($step, ['step' => 'first', 'correct' => true])->assertConflict();
        $this->getJson($progress, $first)->assertConflict();
        $this->getJson($progress, $second)->assertContent('null');

        $this->actingAs(User::factory()->create())->patchJson($step, ['step' => 'second', 'correct' => true])->assertNotFound();
        $this->actingAs($student)->postJson($track, ['token' => $token])->assertNoContent();
        $this->travel(15)->seconds();
        $this->patchJson($step, ['step' => 'second', 'correct' => true])->assertOk();
        $this->postJson($complete, $tracking)->assertExactJson(['url' => $plan]);
        $nextPage = route('subjects.theory.show', [$subject, $nextTheory]);
        $this->get($page)->assertOk()->assertSee('Практику завершено')->assertSee('Пройти ще раз')->assertSee('Використано підказок')
            ->assertSee('href="'.$plan.'" class="practice-button practice-primary"', escape: false)->assertDontSee($nextPage);
        $this->get($plan)->assertOk()->assertSeeInOrder(['data-practice-result="low"', '50%', 'Є над чим попрацювати'], escape: false)
            ->assertSee($nextPage)
            ->assertSee('Витрачено 15 с · Завершено спроб: 1')->assertDontSee('Підказок 1')->assertDontSee('Правильно 1');

        $this->post($restart, ['attempt' => 1])->assertRedirect($page);
        $attempt = $entry->practiceAttempts()->sole();
        $this->assertSame(false, $attempt->step_progress['first']['correct']);
        $this->assertSame(1, $attempt->step_progress['first']['hints']);
        $this->assertSame(true, $attempt->step_progress['second']['correct']);
        $this->assertSame(15_000, $attempt->total_viewed_ms);
        $this->assertSame(15_000, $entry->fresh()->viewed_ms);
        $this->assertNull($entry->fresh()->practice_step_progress);
        $this->get($plan)->assertOk()->assertDontSee('Підказок 1')->assertSee('Завершено спроб: 1');
        $this->patchJson($step, ['step' => 'first', 'hint' => 1])->assertConflict();
    }

    public function test_practice_results_in_the_plan_use_the_requested_score_boundaries(): void
    {
        $subject = $this->subject();
        $topic = $subject->topics()->create(['title' => 'Рух', 'position' => 1]);
        $this->createLegacyPractice($topic, 'Вправа', []);
        $entry = $this->enroll(User::factory()->create(), $subject)->planItems()->sole();
        $entry->complete();

        foreach ([
            [0.5999, 1, 'low', '59%', 'Є над чим попрацювати'],
            [0.6, 1, 'fair', '60%', 'Непогано, варто повторити'],
            [0.7499, 1, 'fair', '74%', 'Непогано, варто повторити'],
            [0.75, 1, 'good', '75%', 'Добре, є що покращити'],
            [0.8999, 1, 'good', '89%', 'Добре, є що покращити'],
            [0.0009, 0.001, 'excellent', '90%', 'Виконано відмінно'],
            [1, 1, 'excellent', '100%', 'Виконано відмінно'],
        ] as [$score, $max, $level, $percent, $feedback]) {
            $entry->forceFill(['practice_score' => $score, 'practice_max_score' => $max])->save();

            $this->get(route('subjects.show', $subject))->assertOk()
                ->assertSeeInOrder(['data-practice-result="'.$level.'"', $percent, $feedback], escape: false);
        }
    }

    public function test_the_topic_menu_keeps_three_topics_visible_throughout_the_plan(): void
    {
        $subject = $this->subject();
        foreach (range(1, 5) as $index) {
            $topic = $subject->topics()->create(['title' => 'Розділ '.$index, 'position' => $index]);
            $this->createStep($topic, 'Крок '.$index);
        }

        $enrollment = $this->enroll(User::factory()->create(), $subject);
        $menu = fn () => (new StudentPlan($enrollment))->navigationTopics()->pluck('position')->all();
        $this->assertSame([1, 2, 3], $menu());

        $items = $enrollment->planItems()->orderBy('id')->get();
        $items->take(2)->each->complete();
        $this->assertSame([2, 3, 4], $menu());

        $items->skip(2)->take(2)->each->complete();
        $this->assertSame([3, 4, 5], $menu());
        $items->last()->complete();
        $this->assertSame([3, 4, 5], $menu());
    }

    private function createStep(SubjectTopic $topic, string $title, array $overrides = []): void
    {
        $item = $topic->items()->make($overrides + [
            'type' => 'theory', 'title' => $title, 'content' => '', 'expected_minutes' => 1, 'is_visible' => true, 'position' => 1,
        ]);
        $item->subject_id = $topic->subject_id;
        $item->save();
    }

    private function subject(string $title = 'Фізика'): Subject
    {
        return Subject::create(['title' => $title, 'description' => 'Опис предмета.', 'icon_path' => 'subject-icons/icon.png']);
    }

    private function practiceCode(): array
    {
        return [
            'practice_html' => '<button type="button">Перевірити</button>',
            'practice_javascript' => 'document.querySelector("button").onclick = () => practice.submit(true);',
            'practice_steps' => json_encode([
                ['id' => 'first', 'title' => 'Перше завдання', 'hints' => ['Пригадай формулу.']],
                ['id' => 'second', 'title' => 'Друге завдання'],
            ], JSON_UNESCAPED_UNICODE),
        ];
    }

    private function createLegacyPractice(SubjectTopic $topic, string $title, array $overrides): SubjectPlanItem
    {
        $item = $topic->items()->make($overrides + [
            'type' => 'practice', 'title' => $title, 'content' => '{"html":"<p>Завдання</p>"}',
            'expected_minutes' => 1, 'is_visible' => true, 'position' => $topic->items()->count() + 1,
        ]);
        $item->subject_id = $topic->subject_id;
        $item->save();

        return $item;
    }

    private function addTheory(Subject $subject, SubjectTopic $topic, array $overrides): SubjectPlanItem
    {
        $this->post(route('admin.subjects.theory.store', $subject), $this->theoryData($topic, $overrides))
            ->assertRedirect(route('admin.subjects.plan', $subject));

        return $subject->planItems()->latest('id')->firstOrFail();
    }

    private function theoryData(SubjectTopic $topic, array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Основи', 'topic' => $topic->id, 'content' => '<p>Теорія</p>',
            'expected_minutes' => 1, 'is_visible' => true,
        ];
    }

    private function enroll(User $user, Subject $subject): SubjectEnrollment
    {
        $this->actingAs($user, 'web')->post(route('subjects.enroll', $subject))->assertRedirect(route('subjects.show', $subject));

        return $user->subjectEnrollments()->sole();
    }
}
