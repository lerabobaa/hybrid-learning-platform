<div>
    <h1 class="text-2xl font-semibold tracking-tight">Hi, {{ auth()->user()->name }}</h1>
    <p class="mt-1 text-slate-500">This is your learning space.</p>

    {{-- Lessons and other learning content will be added here. --}}
    <section class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
            </svg>
        </div>
        <h2 class="mt-4 font-semibold">No lessons yet</h2>
        <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
            Your lessons and course materials will appear here once they are published.
        </p>
    </section>
</div>
