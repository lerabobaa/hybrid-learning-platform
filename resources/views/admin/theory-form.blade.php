@php
    $editing = isset($item);
    $stepsAvailable = \App\Models\TheoryStep::storageAvailable();
    $steps = $editing && $stepsAvailable ? $item->theorySteps()->get()->toArray() : [];
    $steps = old('steps', $steps ?: [['title' => $item->title ?? '', 'html' => $item->content ?? '']]);
    $steps = is_array($steps) ? array_filter($steps, 'is_array') : [];
    $steps = array_slice($steps ?: [[]], 0, \App\Models\TheoryStep::MAX_STEPS, preserve_keys: true);
@endphp

@component('layouts.admin', ['title' => $editing ? 'Редагувати теорію' : 'Додати теорію'])
    <div class="space-y-4">
        <a class="text-link inline-flex items-center gap-2 text-sm" href="{{ route('admin.subjects.plan', $subject) }}" wire:navigate>
            <x-icon name="back" class="size-4" /> Навчальний план
        </a>

        <header class="panel paper-grid page-heading">
            <p class="eyebrow mb-1">{{ $subject->title }}</p>
            <h1>{{ $editing ? 'Редагувати теорію' : 'Додати теорію' }}</h1>
        </header>

        @include('partials.plan-status')

        <form class="panel space-y-5 p-4 sm:p-6" method="POST"
            action="{{ $editing ? route('admin.subjects.theory.update', [$subject, $item]) : route('admin.subjects.theory.store', $subject) }}">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            @include('admin.plan-item-fields')

            @if ($stepsAvailable)
                <section class="space-y-3" aria-labelledby="theory-steps-title" data-theory-steps data-limit="{{ \App\Models\TheoryStep::MAX_STEPS }}">
                    <h2 id="theory-steps-title">Кроки теорії</h2>
                    <div class="space-y-3" data-theory-steps-list>
                        @foreach ($steps as $index => $step)
                            @include('admin.theory-step-fields', ['expanded' => $loop->first || $errors->has('steps.'.$index.'.*')])
                        @endforeach
                    </div>
                    <template data-theory-step-template>
                        @include('admin.theory-step-fields', ['index' => '__step__', 'step' => [], 'expanded' => true])
                    </template>
                    <x-button type="button" variant="secondary" data-add-theory-step>Додати крок</x-button>
                </section>
            @else
                <x-content-editor :subject="$subject" editor-id="theory" name="content" label="Зміст теорії" :content="old('content', $item->content ?? '')" required />
            @endif

            <x-button>{{ $editing ? 'Зберегти теорію' : 'Додати до плану' }}</x-button>
        </form>
    </div>
@endcomponent
