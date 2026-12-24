@props([
    'title' => 'Belum ada data',
    'description' => '',
    'badge' => null,
])

<div class="tp-empty-state">
    @if ($badge)
        <div class="mb-2">
            <span class="tp-status-pill tp-status-pill-mustard">{{ $badge }}</span>
        </div>
    @endif
    <h2 class="h6 fw-bold mb-2">{{ $title }}</h2>
    @if ($description)
        <p class="text-muted small mx-auto mb-0" style="max-width: 520px;">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
