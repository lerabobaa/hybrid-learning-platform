<?php

namespace App\Livewire\Admin\MathAi;

use App\Models\MathAi\TestAttempt;
use App\Models\MathAi\Topic;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Test results of every registered student, per topic.
 */
#[Layout('layouts::admin')]
#[Title('Результати тестів')]
class Results extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'tested', except: false)]
    public bool $onlyTested = false;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'onlyTested'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $term = trim($this->search);

        $students = User::query()
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($this->onlyTested, fn ($query) => $query->whereIn(
                'id', TestAttempt::query()->whereNotNull('finished_at')->select('user_id'),
            ))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20);

        $attempts = TestAttempt::whereIn('user_id', $students->pluck('id'))
            ->whereNotNull('finished_at')
            ->get()
            ->groupBy(['user_id', 'topic_id']);

        return view('livewire.admin.mathai.results', [
            'students' => $students,
            'topics' => Topic::orderBy('position')->orderBy('id')->get(['id', 'title', 'slug']),
            'attempts' => $attempts,
            'testedCount' => TestAttempt::whereNotNull('finished_at')->distinct()->count('user_id'),
        ]);
    }
}
