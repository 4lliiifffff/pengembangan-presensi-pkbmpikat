@props([
    'icon' => 'folder-open-outline',
    'title' => 'Belum Ada Data',
    'description' => 'Data yang Anda cari belum tersedia untuk filter atau periode ini.',
])

<div {{ $attributes->merge(['class' => 'ds-empty-state text-center py-8 px-4']) }} role="status">
    <div class="ds-empty-state-icon mx-auto mb-3">
        <ion-icon name="{{ $icon }}" aria-hidden="true"></ion-icon>
    </div>
    <h3 class="ds-empty-state-title">{{ $title }}</h3>
    @if ($description)
        <p class="ds-empty-state-desc">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
