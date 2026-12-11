<?php

namespace App\Livewire\Admin\MathAi;

use App\Models\MathAi\Subtopic;
use App\Models\MathAi\Topic;
use App\Support\MathAi\MathMarkdown;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Create or edit a subtopic: cheat sheet (Markdown + LaTeX), online lesson link, future interactive type.
 */
#[Layout('layouts::admin')]
class SubtopicForm extends Component
{
    public Topic $topic;

    public ?Subtopic $subtopic = null;

    public string $title = '';

    public string $slug = '';

    public string $summary = '';

    public string $cheat_sheet = '';

    public string $lesson_url = '';

    public string $interactive_type = '';

    public int $position = 1;

    public function mount(Topic $topic, ?Subtopic $subtopic = null): void
    {
        $this->topic = $topic;

        if ($subtopic?->exists) {
            $this->subtopic = $subtopic;
            $this->fill($subtopic->only('title', 'slug', 'position'));
            $this->summary = (string) $subtopic->summary;
            $this->cheat_sheet = (string) $subtopic->cheat_sheet;
            $this->lesson_url = (string) $subtopic->lesson_url;
            $this->interactive_type = (string) $subtopic->interactive_type;
        } else {
            $this->position = (int) $topic->subtopics()->max('position') + 1;
        }
    }

    public function save()
    {
        if (trim($this->slug) === '') {
            $this->slug = Str::slug($this->title);
        }

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required', 'string', 'max:120', 'alpha_dash:ascii', Rule::notIn(['test', 'create']),
                Rule::unique('mathai_subtopics', 'slug')->where('topic_id', $this->topic->id)->ignore($this->subtopic?->id),
            ],
            'summary' => ['nullable', 'string', 'max:500'],
            'cheat_sheet' => ['nullable', 'string', 'max:100000'],
            'lesson_url' => ['nullable', 'url:http,https', 'max:2048'],
            'interactive_type' => ['nullable', Rule::in(array_keys(Subtopic::INTERACTIVE_TYPES))],
            'position' => ['required', 'integer', 'min:1', 'max:999'],
        ], attributes: [
            'title' => 'назва', 'slug' => 'адреса', 'summary' => 'короткий опис', 'cheat_sheet' => 'шпаргалка',
            'lesson_url' => 'посилання на урок', 'interactive_type' => 'тип інтерактиву', 'position' => 'порядок',
        ]);

        $data = array_map(fn ($value) => $value === '' ? null : $value, $validated);

        if ($this->subtopic) {
            $this->subtopic->update($data);
        } else {
            $this->subtopic = $this->topic->subtopics()->create($data);
        }

        session()->flash('status', 'Підтему збережено.');

        return $this->redirectRoute('admin.lessons.subtopics.edit', [$this->topic, $this->subtopic], navigate: true);
    }

    public function delete()
    {
        $this->subtopic?->delete();

        session()->flash('status', 'Підтему видалено.');

        return $this->redirectRoute('admin.lessons.topic', $this->topic, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.mathai.subtopic-form', [
            'preview' => MathMarkdown::render($this->cheat_sheet),
        ])->title($this->subtopic ? $this->subtopic->title : 'Нова підтема');
    }
}
