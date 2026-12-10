<li class="tag tag-ink skill-tag" data-skill-tag>
    <span data-skill-name>{{ $name }}</span>
    <input type="hidden" name="skills[]" value="{{ $name }}">
    <button type="button" class="skill-tag-remove" data-skill-remove aria-label="Прибрати навичку «{{ $name }}»">
        <x-icon name="close" class="size-3.5" />
    </button>
</li>
