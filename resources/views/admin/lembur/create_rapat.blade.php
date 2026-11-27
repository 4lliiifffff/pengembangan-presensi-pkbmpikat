@extends(auth()->user()->role === 'kepala_sekolah' ? 'layouts.kepsek' : 'layouts.admin')

@php
    $rolePrefix = auth()->user()->role === 'kepala_sekolah' ? 'kepsek' : 'admin';
@endphp

@section('title', 'Jadwalkan Rapat Bersama / Kegiatan Lembur - ' . ($rolePrefix === 'kepsek' ? 'Kepala Sekolah' : 'Admin'))

@section('content')
<div class="laporanPageWrapper">
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="laporanHeaderLabel">AGENDA KEGIATAN &amp; RAPAT</div>
                <h1 class="laporanHeaderTitle">Jadwalkan Agenda Rapat &amp; Kegiatan Bersama</h1>
                <div class="laporanHeaderSub">Buat agenda rapat dinas, evaluasi guru, atau kepanitiaan resmi sekolah</div>
                <p class="laporanHeaderDesc">Undang dewan guru, staf admin, dan peserta yang berhak mendapatkan kompensasi flat per sesi.</p>
            </div>
            <div class="laporanHeaderActions">
                <a href="{{ route($rolePrefix . '.lembur.index') }}" class="btnOutline btn-header-action" title="Kembali ke Manajemen Lembur">
                    <ion-icon name="arrow-back-outline"></ion-icon>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger d-flex items-center gap-2 mb-4">
            <ion-icon name="alert-circle-outline" class="text-xl flex-shrink-0"></ion-icon>
            <div>
                <strong class="d-block mb-1">Periksa isian formulir:</strong>
                <ul class="mb-0 pl-4 text-sm">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="form-card-container">
        <form method="POST" action="{{ route($rolePrefix . '.lembur.rapat.store') }}">
            @csrf

            <div class="form-grid-responsive">
                <div class="form-field-wrapper form-grid-full">
                    <label class="filterFieldLabel">Kategori Kegiatan / Rapat <span class="text-danger">*</span></label>
                    <select name="kategori_lembur_id" required class="filterSelect" id="kategoriSelect" onchange="updateDefaultNominal(this)">
                        <option value="">-- Pilih Kategori Kegiatan --</option>
                        @foreach($kategoriList as $kat)
                            <option value="{{ $kat->id }}" data-nominal="{{ $kat->nominal_default }}" {{ old('kategori_lembur_id') == $kat->id ? 'selected' : '' }}>
                                {{ $kat->nama_kategori }} (Standar: Rp {{ number_format($kat->nominal_default, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-field-wrapper form-grid-full">
                    <label class="filterFieldLabel">Judul Agenda Kegiatan / Rapat <span class="text-danger">*</span></label>
                    <input type="text" name="judul_kegiatan" value="{{ old('judul_kegiatan') }}" required placeholder="Contoh: Rapat Evaluasi Capaian Pembelajaran Semester 1" class="profileInput text-md">
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Tanggal Kegiatan <span class="text-danger">*</span></label>
                    <input type="date" name="tgl_kegiatan" value="{{ old('tgl_kegiatan', date('Y-m-d')) }}" required class="profileInput text-md">
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Nominal Honor per Sesi (Rp)</label>
                    <input type="number" id="nominalPerSesi" name="nominal_per_sesi" value="{{ old('nominal_per_sesi') }}" placeholder="Kosongkan untuk gunakan standar kategori" class="profileInput text-md">
                    <span class="text-xs text-muted d-block mt-1">Kosongkan jika ingin menggunakan tarif default kategori secara otomatis.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Jam Mulai</label>
                    <input type="time" name="jam_mulai" value="{{ old('jam_mulai', '13:00') }}" class="profileInput text-md">
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Jam Selesai</label>
                    <input type="time" name="jam_selesai" value="{{ old('jam_selesai', '15:00') }}" class="profileInput text-md">
                </div>

                <div class="form-field-wrapper form-grid-full">
                    <label class="filterFieldLabel">Deskripsi / Poin Pembahasan</label>
                    <textarea name="deskripsi" rows="3" placeholder="Poin pembahasan atau agenda rapat..." class="profileInput text-md">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="form-field-wrapper form-grid-full">
                    <div class="d-flex items-center justify-between mb-2">
                        <label class="filterFieldLabel m-0">Pilih Peserta Undangan Rapat ({{ $pesertaOptions->count() }} Terdaftar)</label>
                        <button type="button" class="btnOutline py-1 px-2 text-xs" onclick="toggleAllPeserta(this)">
                            Pilih Semua
                        </button>
                    </div>
                    <div class="peserta-select-container">
                        @foreach($pesertaOptions as $p)
                            <label class="peserta-item-label">
                                <input type="checkbox" name="peserta_ids[]" value="{{ $p->id }}" {{ in_array($p->id, old('peserta_ids', [])) ? 'checked' : '' }} class="peserta-checkbox">
                                <div class="d-flex items-center justify-between w-full">
                                    <span class="font-semibold text-dark text-sm">{{ $p->nama_lengkap }}</span>
                                    <span class="badge-chip {{ $p->role === 'tutor' ? 'jam' : 'izin' }} text-xs uppercase">{{ $p->role }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <span class="text-xs text-muted d-block mt-1">Peserta terpilih akan otomatis terdaftar dan dapat check-in kehadiran rapat.</span>
                </div>
            </div>

            <div class="form-action-footer">
                <a href="{{ route($rolePrefix . '.lembur.index') }}" class="btnOutline">
                    <ion-icon name="close-outline"></ion-icon> Batal
                </a>
                <button type="submit" class="profileBtnPrimary">
                    <ion-icon name="checkmark-circle-outline"></ion-icon> Jadwalkan Agenda Rapat
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function updateDefaultNominal(selectEl) {
        const option = selectEl.options[selectEl.selectedIndex];
        const nominalInput = document.getElementById('nominalPerSesi');
        if (option && option.dataset.nominal && !nominalInput.value) {
            nominalInput.placeholder = 'Standar: Rp ' + Number(option.dataset.nominal).toLocaleString('id-ID');
        }
    }

    let allSelected = false;
    function toggleAllPeserta(btn) {
        allSelected = !allSelected;
        document.querySelectorAll('.peserta-checkbox').forEach(cb => cb.checked = allSelected);
        btn.textContent = allSelected ? 'Batalkan Semua' : 'Pilih Semua';
    }
</script>
@endpush
@endsection
