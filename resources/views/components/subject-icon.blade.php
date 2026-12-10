@props(['subject'])

<img
    src="{{ $subject->iconUrl() }}"
    alt=""
    {{ $attributes->class('shrink-0 rounded-xl bg-ink-soft object-contain p-1.5') }}
>
