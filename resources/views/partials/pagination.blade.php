<div>
    @if ($paginator->hasPages())
        <nav aria-label="Сторінки списку" class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-muted">
                Записи {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} з {{ $paginator->total() }}
            </p>
            <div class="flex flex-wrap items-center gap-1">
                <button type="button" class="action action-secondary px-2.5 disabled:opacity-55" aria-label="Попередня сторінка"
                    wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" x-on:click="window.scrollTo(0, 0)" @disabled($paginator->onFirstPage())>
                    <x-icon name="back" class="size-4" />
                </button>

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="hidden px-1 text-muted md:inline">{{ $element }}</span>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page === $paginator->currentPage())
                                <span class="action bg-ink-soft px-2.5 text-ink" aria-current="page">{{ $page }}</span>
                            @else
                                <button type="button" class="action action-secondary hidden px-2.5 md:inline-flex" aria-label="Сторінка {{ $page }}"
                                    wire:key="page-{{ $page }}" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" x-on:click="window.scrollTo(0, 0)">
                                    {{ $page }}
                                </button>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                <button type="button" class="action action-secondary px-2.5 disabled:opacity-55" aria-label="Наступна сторінка"
                    wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" x-on:click="window.scrollTo(0, 0)" @disabled(! $paginator->hasMorePages())>
                    <x-icon name="arrow" class="size-4" />
                </button>
            </div>
        </nav>
    @endif
</div>
