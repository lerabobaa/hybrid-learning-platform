@if (session('status'))
    <p class="panel bg-done-soft p-3 text-sm font-semibold text-done" role="status">{{ session('status') }}</p>
@endif
