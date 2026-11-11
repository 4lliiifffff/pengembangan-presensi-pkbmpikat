@props([
    'id',
    'title' => '',
    'subtitle' => null,
    'maxWidth' => '520px',
])

<div id="{{ $id }}" {{ $attributes->merge(['class' => 'ds-modal-backdrop']) }} role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title" hidden>
    <div class="ds-modal-dialog" style="max-width: {{ $maxWidth }};">
        <div class="ds-modal-header">
            <div>
                <h3 id="{{ $id }}-title" class="ds-modal-title">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="ds-modal-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" class="ds-modal-close" data-modal-close="{{ $id }}" aria-label="Tutup dialog">
                <ion-icon name="close-outline" aria-hidden="true"></ion-icon>
            </button>
        </div>
        <div class="ds-modal-body">
            {{ $slot }}
        </div>
        @isset($footer)
            <div class="ds-modal-footer">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
