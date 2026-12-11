<?php

namespace Tests\Feature\MathAi;

use App\Livewire\Student\MathAi\SubtopicShow;
use App\Livewire\Student\MathAi\Topics;
use App\Models\MathAi\Subtopic;
use App\Models\MathAi\SubtopicView;
use App\Models\MathAi\Topic;
use App\Models\User;
use Database\Seeders\MathAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentLessonsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MathAiSeeder::class);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('lessons'))->assertRedirect(route('login'));
        $this->get(route('lessons.topic', 'funktsii'))->assertRedirect(route('login'));
    }

    public function test_lessons_page_lists_the_three_topics(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('lessons'))
            ->assertOk()
            ->assertSeeLivewire(Topics::class)
            ->assertSeeInOrder(['Функції', 'Тригонометрія', 'Стереометрія'])
            ->assertSee('Не пройдено');
    }

    public function test_dashboard_and_sidebar_link_to_the_lessons(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('lessons'));
    }

    public function test_topic_page_lists_subtopics_and_the_test(): void
    {
        $topic = Topic::where('slug', 'tryhonometriia')->first();

        $this->actingAs(User::factory()->create())
            ->get(route('lessons.topic', $topic))
            ->assertOk()
            ->assertSeeInOrder($topic->subtopics->pluck('title')->all())
            ->assertSee('Тест за темою')
            ->assertSee('Почати тест')
            ->assertSee(route('lessons.test', $topic));
    }

    public function test_subtopic_page_shows_cheat_sheet_lesson_and_interactive_placeholder(): void
    {
        $user = User::factory()->create();
        $subtopic = Subtopic::where('slug', 'pokhidna')->first();

        $this->actingAs($user)
            ->get(route('lessons.subtopic', [$subtopic->topic, $subtopic]))
            ->assertOk()
            ->assertSeeLivewire(SubtopicShow::class)
            ->assertSee('Шпаргалка')
            ->assertSee('Таблиця похідних')
            ->assertSee('Посилання на онлайн-урок з’явиться згодом.', false)
            ->assertSee('Інтерактив')
            ->assertSee('Інтерактивний графік з’явиться тут згодом.', false)
            ->assertSee('До тесту за темою');

        $this->assertTrue(SubtopicView::where('user_id', $user->id)->where('subtopic_id', $subtopic->id)->exists());
    }

    public function test_lesson_link_is_shown_when_set(): void
    {
        $subtopic = Subtopic::where('slug', 'pryzma')->first();
        $subtopic->update(['lesson_url' => 'https://example.com/lesson/prism']);

        $this->actingAs(User::factory()->create())
            ->get(route('lessons.subtopic', [$subtopic->topic, $subtopic]))
            ->assertSee('Перейти до уроку')
            ->assertSee('https://example.com/lesson/prism');
    }

    public function test_opening_a_subtopic_twice_records_one_view(): void
    {
        $user = User::factory()->create();
        $subtopic = Subtopic::where('slug', 'pokhidna')->first();

        $this->actingAs($user)->get(route('lessons.subtopic', [$subtopic->topic, $subtopic]))->assertOk();
        $this->actingAs($user)->get(route('lessons.subtopic', [$subtopic->topic, $subtopic]))->assertOk();

        $this->assertSame(1, SubtopicView::count());
        $this->actingAs($user)->get(route('lessons'))->assertSee('1 з 5');
    }

    public function test_subtopic_of_another_topic_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('lessons.subtopic', ['tryhonometriia', 'pokhidna']))
            ->assertNotFound();
    }
}
