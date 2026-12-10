<?php

namespace Tests\Feature\Student;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_catalog_uses_the_application_brand(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Jane Student']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('lang="uk"', escape: false)
            ->assertSee('Привіт, Jane Student')
            ->assertSee('>Зошит</span>', escape: false)
            ->assertSee('Доступних предметів поки немає');
    }

    public function test_catalog_links_to_each_available_subject_with_its_icon(): void
    {
        $subject = Subject::create([
            'title' => 'Фізика',
            'description' => 'Вступ до механіки.',
            'icon_path' => 'subject-icons/physics.png',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($subject->title)
            ->assertSee(route('subjects.show', $subject))
            ->assertSee($subject->iconUrl())
            ->assertDontSee('Приклад плану');
    }
}
