<?php

namespace App\Livewire\Student\MathAi;

use App\Models\MathAi\Topic;
use App\Support\MathAi\StudentProgress;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class TopicShow extends Component
{
    public Topic $topic;

    public function mount(Topic $topic): void
    {
        $this->topic = $topic;
    }

    public function render()
    {
        $this->topic->load(['subtopics', 'tasks:id,topic_id,type']);
        $progress = StudentProgress::for(Auth::user());

        return view('livewire.student.mathai.topic', [
            'progress' => $progress,
            'summary' => $progress->forTopic($this->topic),
            'taskTypes' => $this->topic->tasks->countBy(fn ($task) => $task->type->value),
        ])->title($this->topic->title);
    }
}
