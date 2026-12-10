<li>
    <a href="{{ route(request()->routeIs('subjects.progress') ? 'subjects.progress' : 'subjects.show', [$activeSubject, 'topic' => $navigationTopic->id]) }}"
        class="my-plan-topic-link" wire:navigate
        @if (($activeTopicId ?? $plan->currentTopic()?->id) === $navigationTopic->id) aria-current="step" @endif>
        <x-plan-progress :label="$plan->topicNumbers[$navigationTopic->id].'. '.$navigationTopic->topic->title" :items="$navigationTopic->requiredItems()" compact />
    </a>
</li>
