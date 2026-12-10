<label class="block text-sm font-semibold">
    Назва матеріалу
    <input class="field mt-1.5" name="title" maxlength="120" value="{{ old('title', $item->title ?? '') }}" required>
</label>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)]">
    <label class="text-sm font-semibold">
        Тема
        <select class="field mt-1.5" name="topic">
            @foreach ($topics as $topic)
                <option value="{{ $topic->id }}" @selected((int) old('topic', $selectedTopic->id) === $topic->id)>{{ $topic->title }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-semibold">
        Позиція в темі
        <input class="field mt-1.5" name="position" type="number" min="1" value="{{ old('position', $item->position ?? '') }}" placeholder="У кінці">
    </label>
    <label class="text-sm font-semibold">
        {{ $durationLabel ?? 'Тривалість (хв)' }}
        <input class="field mt-1.5" name="expected_minutes" type="number" min="1" max="1440" value="{{ old('expected_minutes', $item->expected_minutes ?? '') }}" required>
    </label>
    <label class="text-sm font-semibold">
        Видимість
        <select class="field mt-1.5" name="is_visible">
            <option value="1" @selected((bool) old('is_visible', $item->is_visible ?? true))>Видимий</option>
            <option value="0" @selected(! (bool) old('is_visible', $item->is_visible ?? true))>Прихований</option>
        </select>
    </label>
</div>

@if (\App\Models\Skill::storageAvailable())
    @php
        $skillNames = old('skills', isset($item) ? $item->skills->pluck('name')->all() : []);
        $skillNames = is_array($skillNames) ? array_values(array_filter($skillNames, 'is_string')) : [];
        $skillOptions = $subject->skills()->orderBy('name')->pluck('name');
        $skillError = $errors->first('skills') ?: $errors->first('skills.*');
    @endphp
    <div class="skill-tags-field" data-skill-tags data-skill-limit="{{ \App\Models\Skill::MAX_PER_ITEM }}">
        <label class="text-sm font-semibold" for="skill-input">Навички</label>
        <p id="skill-help" class="mt-0.5 text-sm text-muted">
            Учень побачить їх праворуч від теорії чи практики на комп’ютері. До {{ \App\Models\Skill::MAX_PER_ITEM }} навичок, кожну додавайте кнопкою або клавішею Enter.
        </p>
        <ul class="skill-tags-list" data-skill-list aria-label="Додані навички" @if ($skillNames === []) hidden @endif>
            @foreach ($skillNames as $skillName)
                @include('admin.skill-tag', ['name' => $skillName])
            @endforeach
        </ul>
        <div class="skill-tags-entry">
            <input id="skill-input" class="field" maxlength="{{ \App\Models\Skill::MAX_NAME_LENGTH }}" list="skill-options" autocomplete="off"
                placeholder="Наприклад, Розв’язування квадратних рівнянь" aria-describedby="skill-help @if ($skillError) skill-error @endif"
                @if ($skillError) aria-invalid="true" @endif data-skill-input>
            <button type="button" class="action action-secondary" data-skill-add>Додати</button>
        </div>
        <datalist id="skill-options">
            @foreach ($skillOptions as $skillOption)
                <option value="{{ $skillOption }}"></option>
            @endforeach
        </datalist>
        <template data-skill-template>@include('admin.skill-tag', ['name' => ''])</template>
        <p id="skill-error" class="mt-1.5 text-sm text-error" data-skill-status role="status" @unless ($skillError) hidden @endunless>{{ $skillError }}</p>
    </div>
@endif
