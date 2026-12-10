<dialog data-reading-dialog class="plan-dialog" aria-labelledby="reading-dialog-title" aria-describedby="reading-dialog-description">
    <div class="space-y-3">
        <h2 id="reading-dialog-title">Ще трохи часу на теорію?</h2>
        <div id="reading-dialog-description" class="space-y-2 text-sm leading-relaxed text-muted">
            <p>Ваш час перегляду — <strong data-viewed-time></strong>. Рекомендований час — <strong data-recommended-time></strong>.</p>
            <p>Можете перечитати матеріал. Якщо все зрозуміло, завершіть перегляд і переходьте далі.</p>
        </div>
        <div class="flex flex-wrap justify-end gap-2 pt-1">
            <form method="dialog">
                <x-button variant="secondary" autofocus>Ще почитати</x-button>
            </form>
            <x-button type="button" data-confirm>Все одно завершити</x-button>
        </div>
    </div>
</dialog>
