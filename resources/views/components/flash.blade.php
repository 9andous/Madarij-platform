{{-- The one-line result of the last action, if any. --}}
@if (session('status'))
    <p class="alert alert-success mb-6" role="status">
        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/></svg>
        <span>{{ session('status') }}</span>
    </p>
@endif
