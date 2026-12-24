@props([
    'title',
    'subtitle' => null,
])

<div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-4">
    <div style="min-width: 0;">
        <h1 class="tp-page-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-muted small mb-0 mt-1">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
