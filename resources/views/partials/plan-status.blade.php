@if (session('planStatus'))
    <p class="panel bg-ink-soft px-4 py-3 text-sm font-semibold text-ink" role="status">{{ session('planStatus') }}</p>
@endif

@if ($errors->any())
    <ul class="panel space-y-1 px-4 py-3 text-sm text-error" role="alert">
        @foreach ($errors->all() as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
