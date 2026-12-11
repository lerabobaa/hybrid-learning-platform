<?php

namespace App\Livewire\Student\MathAi;

use App\Models\MathAi\Subtopic;
use App\Models\MathAi\SubtopicView;
use App\Models\MathAi\Topic;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Subtopic page: cheat sheet, link to the online lesson and a placeholder for the future interactive.
 */
#[Layout('layouts::app')]
class SubtopicShow extends Component
{
    public Topic $topic;

    public Subtopic $subtopic;

    public function mount(Topic $topic, Subtopic $subtopic): void
    {
        $this->topic = $topic;
        $this->subtopic = $subtopic;

        SubtopicView::firstOrCreate(['user_id' => Auth::id(), 'subtopic_id' => $subtopic->id]);
    }

    public function render()
    {
        $siblings = $this->topic->subtopics()->get(['id', 'topic_id', 'slug', 'title', 'position']);
        $index = $siblings->search(fn (Subtopic $item) => $item->id === $this->subtopic->id);

        return view('livewire.student.mathai.subtopic', [
            'number' => $index + 1,
            'total' => $siblings->count(),
            'previous' => $index > 0 ? $siblings[$index - 1] : null,
            'next' => $siblings[$index + 1] ?? null,
        ])->title($this->subtopic->title);
    }
}
