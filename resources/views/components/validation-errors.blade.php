@props([
    'title' => 'Terdapat kesalahan pada data yang dimasukkan:',
    'errors' => $errors ?? null,
])

@if ($errors && $errors->any())
    <div {{ $attributes->merge(['class' => 'ds-validation-alert rounded-xl border border-danger bg-danger-subtle text-danger text-sm p-3 mb-3', 'role' => 'alert', 'aria-live' => 'polite']) }}>
        <div class="font-bold d-flex items-center gap-2 mb-1">
            <ion-icon name="alert-circle-outline" style="font-size: 20px; flex-shrink: 0;" aria-hidden="true"></ion-icon>
            <span>{{ $title }}</span>
        </div>
        <ul class="m-0 pl-5 text-xs space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
