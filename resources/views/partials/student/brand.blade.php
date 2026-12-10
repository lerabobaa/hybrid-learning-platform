<a href="{{ isset($activeSubject) ? route('subjects.show', $activeSubject) : route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 rounded-xl" wire:navigate>
    @isset($activeSubject)
        <x-subject-icon :subject="$activeSubject" class="size-9" />
    @else
        <x-logo />
    @endisset
    <span class="min-w-0">
        <span class="block font-heading text-base leading-snug font-bold wrap-anywhere">{{ $activeSubject->title ?? 'Зошит' }}</span>
        @isset($activeSubject)
            <span class="my-plan-profile-detail">Гібридний тренажер</span>
        @endisset
    </span>
</a>
