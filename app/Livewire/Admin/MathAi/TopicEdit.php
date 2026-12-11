<?php

namespace App\Livewire\Admin\MathAi;

use App\Models\MathAi\Topic;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin')]
class TopicEdit extends Component
{
    public Topic $topic;

    public string $title = '';

    public string $slug = '';

    public string $description = '';

    public int $position = 1;

    public function mount(Topic $topic): void
    {
        $this->topic = $topic;
        $this->fill($topic->only('title', 'slug', 'position'));
        $this->description = (string) $topic->description;
    }

    public function save()
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash:ascii', Rule::unique('mathai_topics', 'slug')->ignore($this->topic->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'position' => ['required', 'integer', 'min:1', 'max:999'],
        ], attributes: ['title' => 'назва', 'slug' => 'адреса', 'description' => 'опис', 'position' => 'порядок']);

        $this->topic->update([...$validated, 'description' => $validated['description'] ?: null]);

        session()->flash('status', 'Тему збережено.');

        return $this->redirectRoute('admin.lessons.topic', $this->topic, navigate: true);
    }

    public function render()
    {
        $this->topic->load(['subtopics' => fn ($query) => $query->withCount('tasks'), 'tasks.subtopic:id,title']);

        return view('livewire.admin.mathai.topic-edit')->title($this->topic->title);
    }
}
