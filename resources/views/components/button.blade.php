@props(['target' => null])

<button {{ $attributes->merge(['type' => 'submit'])->class([
    'inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:cursor-not-allowed disabled:opacity-60',
]) }} wire:loading.attr="disabled" @if ($target) wire:target="{{ $target }}" @endif>
    {{ $slot }}
</button>
