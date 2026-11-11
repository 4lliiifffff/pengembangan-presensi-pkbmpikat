@props([
    'status' => 'pending',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));
    $variantMap = [
        'hadir' => ['class' => 'ds-badge-success', 'icon' => 'checkmark-circle-outline', 'text' => 'Hadir'],
        'selesai' => ['class' => 'ds-badge-success', 'icon' => 'checkmark-done-outline', 'text' => 'Selesai'],
        'disetujui' => ['class' => 'ds-badge-success', 'icon' => 'checkmark-circle-outline', 'text' => 'Disetujui'],
        'aktif' => ['class' => 'ds-badge-success', 'icon' => 'radio-button-on-outline', 'text' => 'Aktif'],
        'terjadwal' => ['class' => 'ds-badge-primary', 'icon' => 'calendar-outline', 'text' => 'Terjadwal'],
        'berlangsung' => ['class' => 'ds-badge-primary', 'icon' => 'time-outline', 'text' => 'Berlangsung'],
        'pending' => ['class' => 'ds-badge-warning', 'icon' => 'hourglass-outline', 'text' => 'Menunggu Verifikasi'],
        'izin' => ['class' => 'ds-badge-warning', 'icon' => 'document-text-outline', 'text' => 'Izin'],
        'sakit' => ['class' => 'ds-badge-warning', 'icon' => 'medkit-outline', 'text' => 'Sakit'],
        'ditolak' => ['class' => 'ds-badge-danger', 'icon' => 'close-circle-outline', 'text' => 'Ditolak'],
        'dibatalkan' => ['class' => 'ds-badge-danger', 'icon' => 'ban-outline', 'text' => 'Dibatalkan'],
        'alpa' => ['class' => 'ds-badge-danger', 'icon' => 'alert-circle-outline', 'text' => 'Alpa'],
        'nonaktif' => ['class' => 'ds-badge-neutral', 'icon' => 'pause-circle-outline', 'text' => 'Nonaktif'],
    ];
    $cfg = $variantMap[$normalized] ?? ['class' => 'ds-badge-neutral', 'icon' => 'information-circle-outline', 'text' => ucfirst($normalized ?: '-')];
    $displayLabel = $label ?? $cfg['text'];
@endphp

<span {{ $attributes->merge(['class' => 'ds-status-badge ' . $cfg['class']]) }}>
    <ion-icon name="{{ $cfg['icon'] }}" aria-hidden="true"></ion-icon>
    <span>{{ $displayLabel }}</span>
</span>
