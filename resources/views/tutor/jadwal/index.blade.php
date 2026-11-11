@extends('layouts.presensi')

@section('title', 'Jadwal Sesi Belajar & Pengganti - Tutor')

@php
    use Carbon\Carbon;
    $user = auth()->user();
    $displayName = (string) (($user->nama_lengkap ?? $user->name) ?? 'Tutor');

    $tz = 'Asia/Jakarta';
    $todayDate = Carbon::today($tz);
    $selectedDate = $selectedDate ?? Carbon::parse(request('tanggal', $todayDate->toDateString()))->startOfDay();

    $prevMonthDate = $selectedDate->copy()->subMonth()->toDateString();
    $nextMonthDate = $selectedDate->copy()->addMonth()->toDateString();

    $firstDayOfMonth = $selectedDate->copy()->startOfMonth();
    $startDayOfWeek = $firstDayOfMonth->dayOfWeekIso;
    $emptyCellsCount = $startDayOfWeek - 1;

    $dayNames = [
        ['code' => 'SEN', 'sunday' => false],
        ['code' => 'SEL', 'sunday' => false],
        ['code' => 'RAB', 'sunday' => false],
        ['code' => 'KAM', 'sunday' => false],
        ['code' => 'JUM', 'sunday' => false],
        ['code' => 'SAB', 'sunday' => true],
        ['code' => 'MIN', 'sunday' => true],
    ];

    $activeTab = request('tab', 'kalender');
@endphp

@push('topbar')
    @include('layouts.components.navigasi_atas', [
        'titleName' => $activeTab === 'agenda' ? 'Agenda & Pengumuman PKBM' : ($activeTab === 'rutin' ? 'Pola Rutin Mengajar' : 'Jadwal Sesi & Pengganti'),
        'subTitle' => $displayName . ' • Perencanaan KBM',
        'dashRoute' => route('tutor.dashboard'),
        'backRoute' => route('tutor.dashboard'),
    ])
@endpush

@section('content')

    <div class="laporanPageWrapper">
        {{-- ── Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    @if ($activeTab === 'rutin')
                        <div class="laporanHeaderLabel">MASTER POLA BERULANG</div>
                        <h1 class="laporanHeaderTitle">Pola Rutin Mengajar</h1>
                        <div class="laporanHeaderSub">Kelola pola hari dan jam belajar mingguan mandiri bersama murid
                            bimbingan Anda.</div>
                        <p class="laporanHeaderDesc">Pola rutin otomatis berulang setiap minggu dan meng-generate sesi kalender
                            belajar murid.</p>
                    @elseif ($activeTab === 'agenda')
                        <div class="laporanHeaderLabel">AGENDA RESMI &amp; PENGUMUMAN</div>
                        <h1 class="laporanHeaderTitle">Agenda KBM &amp; Libur Sekolah</h1>
                        <div class="laporanHeaderSub">Kalender akademik resmi, agenda kegiatan sekolah, dan hari libur PKBM
                            PIKAT.</div>
                        <p class="laporanHeaderDesc">Pantau agenda kegiatan resmi sekolah dan pastikan tidak bertabrakan dengan
                            jadwal bimbingan belajar murid Anda.</p>
                    @else
                        <div class="laporanHeaderLabel">PERENCANAAN KBM &amp; RESCHEDULE</div>
                        <h1 class="laporanHeaderTitle">Jadwal Sesi &amp; Pengganti</h1>
                        <div class="laporanHeaderSub">Atur jadwal belajar murid, buat jadwal sesi tunggal, atau jadwalkan sesi
                            pengganti (*make-up class*)</div>
                        <p class="laporanHeaderDesc">Jadwal yang dibuat otomatis menjadi acuan smart time-gating presensi murid
                            dan evaluasi jam masuk foto Anda.</p>
                    @endif
                </div>
                <div class="laporanHeaderActions header-actions-group {{ $activeTab === 'rutin' ? '' : 'has-three-actions' }}">
                    @if ($activeTab === 'rutin')
                        <button type="button" onclick="bukaModalJadwalBaru(true)" class="profileBtnPrimary">
                            <ion-icon name="add-circle-outline" class="icon-sm"></ion-icon> <span>Pola Rutin</span>
                        </button>
                    @else
                        <a href="{{ route('tutor.jadwal.export', ['tanggal' => $selectedDate->toDateString()]) }}"
                            class="profileBtnPrimary btn-action-success" title="Ekspor Jadwal Bulan Ini ke Excel">
                            <ion-icon name="download-outline" class="icon-sm"></ion-icon> <span>Export</span>
                        </a>
                        <button type="button" onclick="bukaModalImportJadwal()" class="profileBtnPrimary btn-action-info"
                            title="Import Jadwal KBM dari Berkas Excel">
                            <ion-icon name="cloud-upload-outline" class="icon-sm"></ion-icon> <span>Import</span>
                        </button>
                        <button type="button" onclick="bukaModalJadwalBaru(false)" class="profileBtnPrimary">
                            <ion-icon name="add-circle-outline" class="icon-sm"></ion-icon> <span>Buat Jadwal</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Alert Notifikasi Flash & Error Validasi ── --}}



        @if ($errors->has('file_excel'))
            <div class="max-w-4xl mx-auto mb-3 p-3 rounded-xl border border-danger bg-danger-subtle text-danger text-sm">
                <div class="font-bold d-flex items-center gap-2 mb-1">
                    <ion-icon name="alert-circle-outline" style="font-size: 20px; flex-shrink: 0;"></ion-icon>
                    <span>Impor berkas jadwal gagal:</span>
                </div>
                <ul class="mb-0 ps-4 text-xs">
                    @foreach ($errors->get('file_excel') as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @elseif ($errors->any())
            <div class="max-w-4xl mx-auto mb-3 p-3 rounded-xl border border-danger bg-danger-subtle text-danger text-sm">
                <div class="font-bold d-flex items-center gap-2 mb-1">
                    <ion-icon name="alert-circle-outline" style="font-size: 20px; flex-shrink: 0;"></ion-icon>
                    <span>Jadwal gagal disimpan karena kesalahan validasi:</span>
                </div>
                <ul class="mb-0 ps-4 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ── Tab Switcher Navigasi Terpadu ── --}}
        <div class="calendarNavTabsContainer">
            <a href="{{ route('tutor.jadwal', ['tab' => 'kalender', 'tanggal' => $selectedDate->toDateString()]) }}"
                class="calendarNavTab {{ $activeTab === 'kalender' ? 'active' : '' }}">
                <ion-icon name="calendar-outline"></ion-icon>
                <span>Kalender Sesi Belajar</span>
                @if(isset($todaySesiCount) && $todaySesiCount > 0)
                    <span class="calendarNavBadge">{{ $todaySesiCount }} Hari Ini</span>
                @elseif(isset($sesiHariIni) && $sesiHariIni->count() > 0)
                    <span class="calendarNavBadge">{{ $sesiHariIni->count() }} Sesi</span>
                @endif
            </a>
            <a href="{{ route('tutor.jadwal', ['tab' => 'rutin']) }}"
                class="calendarNavTab {{ $activeTab === 'rutin' ? 'active' : '' }}">
                <ion-icon name="repeat-outline"></ion-icon>
                <span>Pola Rutin Saya</span>
                <span class="calendarNavBadge">{{ $jadwalRutins->count() }}</span>
            </a>
            <a href="{{ route('tutor.jadwal', ['tab' => 'agenda', 'tanggal' => $selectedDate->toDateString()]) }}"
                class="calendarNavTab {{ $activeTab === 'agenda' ? 'active' : '' }}">
                <ion-icon name="megaphone-outline"></ion-icon>
                <span>Agenda &amp; Pengumuman PKBM</span>
                @if(isset($totalAgendaCount) && $totalAgendaCount > 0)
                    <span class="calendarNavBadge amber">{{ $totalAgendaCount }}</span>
                @endif
            </a>
        </div>

        @if ($activeTab === 'rutin')
            {{-- ══════════════════════════════════════════════════════════════ --}}
            {{-- ── TAB 2: POLA RUTIN MINGGUAN MANDIRI TUTOR ── --}}
            {{-- ══════════════════════════════════════════════════════════════ --}}
            <div class="max-w-4xl mx-auto pb-6">
                <div class="mb-3">
                    <h2 class="text-md font-extrabold text-dark m-0">
                        <ion-icon name="sync-outline" class="text-primary"></ion-icon> Master Pola Rutin Mingguan Anda
                    </h2>
                    <p class="text-xs text-muted m-0 mt-1">Jadwal ini berulang otomatis tiap minggu dan meng-generate sesi
                        kalender belajar murid.</p>
                </div>

                @if ($jadwalRutins->count() > 0)
                    <div class="agendaBannerBox rutin">
                        <div class="agendaBannerHeader rutin">
                            <div class="flex-items-center gap-2">
                                <span class="agendaBannerBadge rutin">
                                    Master Pola Rutin
                                </span>
                                <span class="text-xs font-bold" style="color: #059669;">
                                    {{ $jadwalRutins->count() }} Pola Mingguan
                                </span>
                            </div>
                            <div class="agendaBannerDate">
                                Berulang Otomatis Tiap Pekan
                            </div>
                        </div>

                        <div class="mobile-card-list">
                            @foreach ($jadwalRutins as $rutin)
                                @php
                                    $hariSlug = strtolower((string) $rutin->hari);
                                    $rutinMurid = $rutin->murid ?? $rutin->siswa;
                                @endphp
                                <div class="data-mobile-card">
                                    <div class="dmc-header">
                                        <div>
                                            <h3 class="dmc-title">{{ $rutinMurid->nama_murid ?? ($rutinMurid->nama_siswa ?? 'Murid') }}</h3>
                                            <div class="dmc-subtitle">
                                                No. Absen: <strong>{{ $rutinMurid->no_absen ?? '-' }}</strong> ·
                                                {{ $rutinMurid->nama_kelas_lengkap ?? 'Reguler' }}
                                            </div>
                                        </div>
                                        <div class="flex-col gap-1 flex-items-end">
                                            <span class="app-badge badge-hari-{{ $hariSlug }}">
                                                {{ strtoupper((string) $rutin->nama_hari_label) }}
                                            </span>
                                            @if ($rutin->is_active)
                                                <span class="app-badge badge-status-aktif">Aktif Rutin</span>
                                            @else
                                                <span class="app-badge badge-status-nonaktif">Nonaktif</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="dmc-grid">
                                        <div class="dmc-field">
                                            <div class="dmc-label">Jam Belajar KBM</div>
                                            <div class="dmc-value text-primary font-bold">{{ $rutin->jam_masuk_formatted }} -
                                                {{ $rutin->jam_pulang_formatted }} WIB
                                            </div>
                                        </div>

                                        <div class="dmc-field">
                                            <div class="dmc-label">Kategori SK / Durasi</div>
                                            <div class="dmc-value">{{ $rutin->kategoriTutorial->nama_kategori ?? 'Tutorial KBM' }}
                                                ({{ number_format((float) $rutin->durasi_jam, 1) }} Jam)</div>
                                        </div>

                                        <div class="dmc-field">
                                            <div class="dmc-label">Masa Berlaku</div>
                                            <div class="dmc-value text-xs font-semibold">
                                                Mulai: {{ $rutin->berlaku_mulai ? $rutin->berlaku_mulai->format('d/m/Y') : 'Sekarang' }}
                                                @if ($rutin->berlaku_sampai)
                                                    <br>Selesai: {{ $rutin->berlaku_sampai->format('d/m/Y') }}
                                                @else
                                                    <br><span class="text-muted">(Terus berlanjut tanpa batas)</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="dmc-field">
                                            <div class="dmc-label">Sesi Tergenerate</div>
                                            <div class="dmc-value font-bold">{{ $rutin->jadwal_sesis_count }} Sesi Kalender</div>
                                        </div>

                                        @if ($rutin->lokasiPresensi)
                                            <div class="dmc-field full">
                                                <div class="dmc-label">Titik Lokasi Presensi Rutin</div>
                                                <div class="dmc-value d-flex items-center justify-between">
                                                    <span class="d-inline-flex items-center gap-1 text-xs font-semibold text-dark">
                                                        <ion-icon name="location-outline" class="text-danger"></ion-icon>
                                                        {{ $rutin->lokasiPresensi->nama_lokasi }}
                                                        @if($rutin->lokasiPresensi->radius_meter)
                                                            <span
                                                                class="text-muted font-normal">({{ $rutin->lokasiPresensi->radius_meter }}m)</span>
                                                        @endif
                                                    </span>
                                                    @if($rutin->lokasiPresensi->latitude && $rutin->lokasiPresensi->longitude)
                                                        <a href="https://www.google.com/maps?q={{ $rutin->lokasiPresensi->latitude }},{{ $rutin->lokasiPresensi->longitude }}"
                                                            target="_blank" rel="noopener noreferrer"
                                                            class="text-xs text-primary font-bold d-inline-flex items-center gap-1 hover:underline">
                                                            <ion-icon name="navigate-outline"></ion-icon> Peta
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                        @if ($rutin->keterangan)
                                            <div class="dmc-field full">
                                                <div class="dmc-label">Catatan / Kesepakatan</div>
                                                <div class="dmc-value text-xs text-muted">{{ $rutin->keterangan }}</div>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="dmc-footer">
                                        <div class="text-xs text-muted">
                                            Dibuat: {{ $rutin->created_at->translatedFormat('d M Y') }}
                                        </div>
                                        <div class="dmc-actions">
                                            <form action="{{ route('tutor.jadwal.toggleStatusRutin', $rutin) }}" method="POST"
                                                class="d-inline m-0">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="smallBtn btn-table-action"
                                                    title="{{ $rutin->is_active ? 'Pause Pola Rutin' : 'Aktifkan Pola Rutin' }}"
                                                    style="background: var(--card-alt); border: 1px solid var(--border); color: {{ $rutin->is_active ? '#d97706' : '#059669' }};">
                                                    <ion-icon
                                                        name="{{ $rutin->is_active ? 'pause-circle-outline' : 'play-circle-outline' }}"></ion-icon>
                                                    {{ $rutin->is_active ? 'Pause' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            <form action="{{ route('tutor.jadwal.destroyRutin', $rutin) }}" method="POST"
                                                class="d-inline m-0"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus pola jadwal rutin ini? Sesi kalender masa depan yang belum presensi akan dihentikan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="smallBtn delete cursor-pointer btn-table-action"
                                                    title="Hapus Pola Rutin">
                                                    <ion-icon name="trash-outline"></ion-icon> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="emptyAgendaBox">
                        <div class="emptyAgendaIcon rutin">
                            <ion-icon name="repeat-outline"></ion-icon>
                        </div>
                        <div class="emptyAgendaTitle">Belum Ada Master Pola Rutin</div>
                        <div class="emptyAgendaDesc">Anda belum membuat pola jadwal berulang mingguan dengan murid. Pola rutin
                            otomatis men-generate sesi kalender belajar setiap pekannya.</div>
                        <div class="mt-3">
                            <button type="button" onclick="bukaModalJadwalBaru(true)"
                                class="profileBtnPrimary text-xs py-2 px-4 d-inline-flex items-center gap-1"
                                style="background: #059669;">
                                <ion-icon name="add-circle-outline"></ion-icon> Tambah Pola Rutin Sekarang
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @elseif ($activeTab === 'agenda')
            {{-- ══════════════════════════════════════════════════════════════ --}}
            {{-- ── TAB 3: KALENDER AGENDA & PENGUMUMAN RESMI PKBM ── --}}
            {{-- ══════════════════════════════════════════════════════════════ --}}
            <div class="max-w-4xl mx-auto pb-6">
                {{-- ── Kalender Bulanan Agenda ── --}}
                <div class="agendaHeaderCard mb-4">
                    <div class="agendaMonthNav">
                        <a href="{{ route('tutor.jadwal', ['tab' => 'agenda', 'tanggal' => $prevMonthDate]) }}"
                            class="agendaNavBtn" title="Bulan Sebelumnya">
                            <ion-icon name="chevron-back-outline"></ion-icon>
                        </a>
                        <div class="text-center">
                            <h3 class="agendaMonthTitle">{{ $selectedDate->translatedFormat('F Y') }}</h3>
                            <span class="text-xs font-bold text-muted">Kalender Agenda &amp; Sesi KBM</span>
                        </div>
                        <a href="{{ route('tutor.jadwal', ['tab' => 'agenda', 'tanggal' => $nextMonthDate]) }}"
                            class="agendaNavBtn" title="Bulan Berikutnya">
                            <ion-icon name="chevron-forward-outline"></ion-icon>
                        </a>
                    </div>

                    <div class="agendaMonthGrid mb-1">
                        @foreach($dayNames as $dName)
                            <div class="agendaDayNameHeader {{ $dName['sunday'] ? 'sunday' : '' }}">
                                {{ $dName['code'] }}
                            </div>
                        @endforeach
                    </div>

                    <div class="agendaMonthGrid">
                        @for($i = 0; $i < $emptyCellsCount; $i++)
                            <div class="agendaDayCell empty"></div>
                        @endfor

                        @foreach($monthDays as $d)
                            @php
                                $dStr = $d->format('Y-m-d');
                                $isActive = $d->isSameDay($selectedDate);
                                $isCellToday = $d->isToday();
                                $agendaCount = (int) ($agendaMonthCounts[$dStr] ?? 0);
                                $sesiCount = (int) ($monthCounts[$dStr] ?? 0);
                                $hasAgenda = $agendaCount > 0;
                                $hasSesi = $sesiCount > 0;
                                $hasEvent = $hasAgenda || $hasSesi;
                            @endphp
                            <a href="{{ route('tutor.jadwal', ['tab' => 'agenda', 'tanggal' => $dStr]) }}"
                                class="agendaDayCell {{ $isActive ? 'active' : '' }} {{ $isCellToday ? 'today' : '' }} {{ $hasEvent ? 'hasEvent' : '' }}"
                                title="{{ $d->translatedFormat('d F Y') }} ({{ $agendaCount }} Agenda PKBM, {{ $sesiCount }} Sesi Belajar)">
                                <span class="agendaDayNum">{{ $d->day }}</span>
                                @if($hasEvent)
                                    <span class="agendaMultiDotWrap">
                                        @if($hasSesi)
                                            <span class="agendaDotSesi" title="{{ $sesiCount }} Sesi Belajar"></span>
                                        @endif
                                        @if($hasAgenda)
                                            <span class="agendaDotAgenda" title="{{ $agendaCount }} Agenda PKBM"></span>
                                        @endif
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>

                    <div class="agendaCalendarLegend">
                        <div class="agendaLegendItem">
                            <span class="agendaLegendIndicator todayIndicator"></span>
                            <span>Hari Ini</span>
                        </div>
                        <div class="agendaLegendItem">
                            <span class="agendaDotSesi"></span>
                            <span>Sesi Belajar Murid</span>
                        </div>
                        <div class="agendaLegendItem">
                            <span class="agendaDotAgenda"></span>
                            <span>Agenda / Libur PKBM</span>
                        </div>
                        <div class="agendaLegendItem">
                            <span class="agendaLegendIndicator activeIndicator"></span>
                            <span>Tanggal Terpilih</span>
                        </div>
                    </div>
                </div>

                {{-- ── Ringkasan Sesi Mengajar Tutor pada tanggal ini (Jika ada) ── --}}
                @if(isset($sesiHariIni) && $sesiHariIni->count() > 0)
                    <div class="sesiSummaryBox mb-4">
                        <div class="sesiSummaryHeader">
                            <div class="d-flex items-center gap-2">
                                <span class="app-badge badge-reguler">
                                    <ion-icon name="school-outline"></ion-icon> Sesi Belajar Terjadwal
                                </span>
                                <span class="text-xs font-bold text-dark">{{ $sesiHariIni->count() }} Sesi Mengajar Anda</span>
                            </div>
                            <a href="{{ route('tutor.jadwal', ['tab' => 'kalender', 'tanggal' => $selectedDate->toDateString()]) }}"
                                class="text-xs font-bold text-primary d-inline-flex items-center gap-1">
                                Kelola di Kalender Sesi <ion-icon name="arrow-forward-outline"></ion-icon>
                            </a>
                        </div>
                        <div>
                            @foreach($sesiHariIni as $sesi)
                                @php $sesiMurid = $sesi->murid ?? $sesi->siswa; @endphp
                                <div class="sesiSummaryItem">
                                    <div>
                                        <div class="font-bold text-sm text-dark">{{ $sesiMurid->nama_murid ?? ($sesiMurid->nama_siswa ?? 'Murid') }}</div>
                                        <div class="text-xs text-muted">
                                            {{ $sesi->kategoriTutorial->nama_kategori ?? 'Tutorial KBM' }} &bull;
                                            {{ $sesi->durasi_jam }} Jam
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs font-extrabold text-primary">{{ $sesi->jam_rencana_formatted }} WIB</div>
                                        <span
                                            class="app-badge {{ $sesi->status_badge_class }} text-2xs">{{ ucfirst($sesi->status) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- ── Daftar Agenda Resmi PKBM pada Tanggal Terpilih ── --}}
                @php
                    $hasAgendasToday = isset($agendasHariIni) && $agendasHariIni->count() > 0;
                    $isToday = $selectedDate->isToday();
                @endphp
                @if($hasAgendasToday)
                    <div class="agendaBannerBox">
                        <div class="agendaBannerHeader">
                            <div class="flex-items-center gap-2">
                                <span class="agendaBannerBadge {{ $isToday ? 'today' : '' }}">
                                    {{ $isToday ? 'Kegiatan PKBM Hari Ini' : 'Agenda Resmi Terjadwal' }}
                                </span>
                                <span class="text-xs font-bold text-primary">
                                    {{ $agendasHariIni->count() }} Kegiatan
                                </span>
                            </div>
                            <div class="agendaBannerDate">
                                {{ $selectedDate->translatedFormat('l, d F Y') }}
                            </div>
                        </div>

                        <div>
                            @foreach($agendasHariIni as $j)
                                @php
                                    $judul = $j->judul ?? 'Agenda Kegiatan';
                                    $deskripsi = $j->deskripsi ?? null;
                                    $lokasi = $j->lokasi ?? null;
                                @endphp

                                <div class="agendaCardItem {{ $isToday ? 'today' : '' }}">
                                    <h4 class="text-lg font-extrabold text-dark m-0 mb-1">
                                        {{ $judul }}
                                    </h4>

                                    @if($deskripsi)
                                        <div class="text-sm text-muted mb-2">
                                            {{ $deskripsi }}
                                        </div>
                                    @endif

                                    @if($j->lokasiRingkasan())
                                        <div class="agendaMetaRow d-flex items-center justify-between">
                                            <div class="d-flex items-center gap-1 flex-wrap">
                                                <ion-icon name="location-outline" class="text-primary"></ion-icon>
                                                <span><strong class="text-dark">Lokasi:</strong> {{ $j->lokasiRingkasan() }}</span>
                                                @if($j->lokasiPresensi)
                                                    <span class="app-badge badge-layanan-dl text-2xs">Titik Absen:
                                                        {{ $j->lokasiPresensi->nama_lokasi }}</span>
                                                @endif
                                            </div>
                                            @if($j->lokasiPetaUrl())
                                                <a href="{{ $j->lokasiPetaUrl() }}" target="_blank" rel="noopener noreferrer"
                                                    class="text-xs text-primary font-bold d-inline-flex items-center gap-1 hover:underline ml-2">
                                                    <ion-icon name="navigate-outline"></ion-icon> Petunjuk Peta
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="emptyAgendaBox">
                        <div class="emptyAgendaIcon">
                            <ion-icon name="calendar-clear-outline"></ion-icon>
                        </div>
                        <div class="emptyAgendaTitle">Tidak Ada Agenda Resmi PKBM</div>
                        <div class="emptyAgendaDesc">Belum ada agenda sekolah atau pengumuman akademik terjadwal pada
                            <strong>{{ $selectedDate->translatedFormat('l, d F Y') }}</strong>.
                        </div>
                    </div>
                @endif
            </div>
        @else
            {{-- ══════════════════════════════════════════════════════════════ --}}
            {{-- ── TAB 1: KALENDER & DAFTAR SESI AKTUAL ── --}}
            {{-- ══════════════════════════════════════════════════════════════ --}}
            <div class="max-w-4xl mx-auto pb-6">
                {{-- ── Kalender Sesi Bulanan ── --}}
                <div class="agendaHeaderCard mb-4">
                    <div class="agendaMonthNav">
                        <a href="{{ route('tutor.jadwal', ['tab' => 'kalender', 'tanggal' => $prevMonthDate]) }}"
                            class="agendaNavBtn" title="Bulan Sebelumnya">
                            <ion-icon name="chevron-back-outline"></ion-icon>
                        </a>
                        <div class="text-center">
                            <h3 class="agendaMonthTitle">{{ $selectedDate->translatedFormat('F Y') }}</h3>
                            <span class="text-xs font-bold text-muted">Jadwal Sesi Mengajar Tutor</span>
                        </div>
                        <a href="{{ route('tutor.jadwal', ['tab' => 'kalender', 'tanggal' => $nextMonthDate]) }}"
                            class="agendaNavBtn" title="Bulan Berikutnya">
                            <ion-icon name="chevron-forward-outline"></ion-icon>
                        </a>
                    </div>

                    <div class="agendaMonthGrid mb-1">
                        @foreach($dayNames as $dName)
                            <div class="agendaDayNameHeader {{ $dName['sunday'] ? 'sunday' : '' }}">
                                {{ $dName['code'] }}
                            </div>
                        @endforeach
                    </div>

                    <div class="agendaMonthGrid">
                        @for($i = 0; $i < $emptyCellsCount; $i++)
                            <div class="agendaDayCell empty"></div>
                        @endfor

                        @foreach($monthDays as $d)
                            @php
                                $dStr = $d->format('Y-m-d');
                                $isActive = $d->isSameDay($selectedDate);
                                $isCellToday = $d->isToday();
                                $sesiCount = (int) ($monthCounts[$dStr] ?? 0);
                                $agendaCount = (int) ($agendaMonthCounts[$dStr] ?? 0);
                                $hasSesi = $sesiCount > 0;
                                $hasAgenda = $agendaCount > 0;
                                $hasEvent = $hasSesi || $hasAgenda;
                            @endphp
                            <a href="{{ route('tutor.jadwal', ['tanggal' => $dStr, 'tab' => 'kalender']) }}"
                                class="agendaDayCell {{ $isActive ? 'active' : '' }} {{ $isCellToday ? 'today' : '' }} {{ $hasEvent ? 'hasEvent' : '' }}"
                                title="{{ $d->translatedFormat('d F Y') }} ({{ $sesiCount }} Sesi Belajar, {{ $agendaCount }} Agenda PKBM)">
                                <span class="agendaDayNum">{{ $d->day }}</span>
                                @if($hasEvent)
                                    <span class="agendaMultiDotWrap">
                                        @if($hasSesi)
                                            <span class="agendaDotSesi" title="{{ $sesiCount }} Sesi Belajar"></span>
                                        @endif
                                        @if($hasAgenda)
                                            <span class="agendaDotAgenda" title="{{ $agendaCount }} Agenda PKBM"></span>
                                        @endif
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>

                    <!-- Legenda Kalender Terpadu -->
                    <div class="agendaCalendarLegend">
                        <div class="agendaLegendItem">
                            <span class="agendaLegendIndicator todayIndicator"></span>
                            <span>Hari Ini</span>
                        </div>
                        <div class="agendaLegendItem">
                            <span class="agendaDotSesi"></span>
                            <span>Sesi Belajar Murid</span>
                        </div>
                        <div class="agendaLegendItem">
                            <span class="agendaDotAgenda"></span>
                            <span>Agenda / Libur PKBM</span>
                        </div>
                        <div class="agendaLegendItem">
                            <span class="agendaLegendIndicator activeIndicator"></span>
                            <span>Tanggal Terpilih</span>
                        </div>
                    </div>
                </div>

                {{-- ── Banner Integrasi Agenda PKBM Hari Ini (Jika Ada) ── --}}
                @if(isset($agendasHariIni) && $agendasHariIni->count() > 0)
                    <div class="agendaNoticeBox mb-4">
                        <div class="agendaNoticeHeader">
                            <div class="d-flex items-center gap-2">
                                <span class="agendaNoticeBadge">
                                    <ion-icon name="megaphone-outline"></ion-icon> Agenda / Pengumuman PKBM
                                </span>
                                <span class="text-xs font-bold text-dark">{{ $agendasHariIni->count() }} Kegiatan pada
                                    {{ $selectedDate->translatedFormat('d M Y') }}</span>
                            </div>
                            <a href="{{ route('tutor.jadwal', ['tab' => 'agenda', 'tanggal' => $selectedDate->toDateString()]) }}"
                                class="text-xs font-bold text-primary d-inline-flex items-center gap-1">
                                Lihat di Agenda <ion-icon name="arrow-forward-outline"></ion-icon>
                            </a>
                        </div>
                        @foreach($agendasHariIni as $agenda)
                            <div class="agendaNoticeItem">
                                <div class="agendaNoticeTitle">{{ $agenda->judul ?? 'Agenda Sekolah' }}</div>
                                @if($agenda->deskripsi)
                                    <div class="agendaNoticeDesc">{{ $agenda->deskripsi }}</div>
                                @endif
                                @if($agenda->lokasiRingkasan())
                                    <div class="agendaNoticeLocation d-flex items-center justify-between flex-wrap gap-1">
                                        <div class="d-flex items-center gap-1">
                                            <ion-icon name="location-outline"></ion-icon>
                                            <span>{{ $agenda->lokasiRingkasan() }}</span>
                                            @if($agenda->lokasiPresensi)
                                                <span class="app-badge badge-layanan-dl text-2xs ml-1">Titik Absen:
                                                    {{ $agenda->lokasiPresensi->nama_lokasi }}</span>
                                            @endif
                                        </div>
                                        @if($agenda->lokasiPetaUrl())
                                            <a href="{{ $agenda->lokasiPetaUrl() }}" target="_blank" rel="noopener noreferrer"
                                                class="text-xs text-primary font-bold d-inline-flex items-center gap-1 hover:underline">
                                                <ion-icon name="navigate-outline"></ion-icon> Buka Peta
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ── Daftar Sesi Pada Tanggal Terpilih ── --}}
                @php
                    $isToday = $selectedDate->isToday();
                    $hasSesiToday = $sesiHariIni->count() > 0;
                @endphp
                @if($hasSesiToday)
                    <div class="agendaBannerBox">
                        <div class="agendaBannerHeader">
                            <div class="flex-items-center gap-2">
                                <span class="agendaBannerBadge {{ $isToday ? 'today' : '' }}">
                                    {{ $isToday ? 'Sesi KBM Hari Ini' : 'Sesi KBM Terjadwal' }}
                                </span>
                                <span class="text-xs font-bold text-primary">
                                    {{ $sesiHariIni->count() }} Sesi Mengajar
                                </span>
                            </div>
                            <div class="agendaBannerDate">
                                {{ $selectedDate->translatedFormat('l, d F Y') }}
                            </div>
                        </div>

                        <div class="mobile-card-list">
                            @foreach($sesiHariIni as $sesi)
                                @php $sesiMurid = $sesi->murid ?? $sesi->siswa; @endphp
                                <div class="data-mobile-card">
                                    <div class="dmc-header">
                                        <div>
                                            <h3 class="dmc-title">{{ $sesiMurid->nama_murid ?? ($sesiMurid->nama_siswa ?? 'Murid') }}</h3>
                                            <div class="dmc-subtitle">
                                                <span
                                                    class="app-badge {{ $sesi->jenis_sesi === 'pengganti' ? 'badge-layanan-dl' : 'badge-layanan-komunitas' }}">
                                                    {{ $sesi->jenis_label }}
                                                </span>
                                                @if($sesi->kategoriTutorial)
                                                    <span class="text-xs text-muted ml-1">&bull;
                                                        {{ $sesi->kategoriTutorial->nama_kategori }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div>
                                            @if($sesi->status === 'selesai')
                                                <span class="app-badge badge-status-aktif">Selesai Presensi</span>
                                            @elseif($sesi->status === 'dibatalkan')
                                                <span class="app-badge badge-status-nonaktif">Dibatalkan</span>
                                            @elseif($sesi->status === 'berlangsung')
                                                <span class="app-badge badge-role-tutor">Sedang KBM</span>
                                            @else
                                                <span class="app-badge badge-reguler">Terjadwal</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="dmc-grid">
                                        <div class="dmc-field">
                                            <div class="dmc-label">Jam Rencana KBM</div>
                                            <div class="dmc-value">
                                                <span class="font-bold text-dark text-sm">{{ $sesi->jam_masuk_formatted }} -
                                                    {{ $sesi->jam_pulang_formatted }} WIB</span>
                                                <span class="text-xs text-muted">({{ $sesi->durasi_jam }} Jam)</span>
                                            </div>
                                        </div>

                                        <div class="dmc-field">
                                            <div class="dmc-label">Kehadiran Murid</div>
                                            <div class="dmc-value">
                                                @if($sesi->status_kehadiran_siswa === 'hadir' || $sesi->status_kehadiran_murid === 'hadir')
                                                    <span class="app-badge badge-status-aktif">Hadir Mandiri</span>
                                                @elseif($sesi->status_kehadiran_siswa === 'izin' || $sesi->status_kehadiran_murid === 'izin')
                                                    <span class="app-badge badge-abk">Izin</span>
                                                @elseif($sesi->status_kehadiran_siswa === 'sakit' || $sesi->status_kehadiran_murid === 'sakit')
                                                    <span class="app-badge badge-status-cuti">Sakit</span>
                                                @else
                                                    <span class="text-xs text-muted">Belum Presensi</span>
                                                @endif
                                            </div>
                                        </div>

                                        @php
                                            $lokasiSesi = $sesi->lokasiPresensi ?? $sesi->jadwalRutin?->lokasiPresensi;
                                        @endphp
                                        @if($lokasiSesi)
                                            <div class="dmc-field full">
                                                <div class="dmc-label">Titik Lokasi Presensi KBM</div>
                                                <div class="dmc-value d-flex items-center justify-between">
                                                    <span class="d-inline-flex items-center gap-1 text-xs font-semibold text-dark">
                                                        <ion-icon name="location-outline" class="text-danger"></ion-icon>
                                                        {{ $lokasiSesi->nama_lokasi }}
                                                        @if($lokasiSesi->radius_meter)
                                                            <span class="text-muted font-normal">({{ $lokasiSesi->radius_meter }}m)</span>
                                                        @endif
                                                    </span>
                                                    @if($lokasiSesi->latitude && $lokasiSesi->longitude)
                                                        <a href="https://www.google.com/maps?q={{ $lokasiSesi->latitude }},{{ $lokasiSesi->longitude }}"
                                                            target="_blank" rel="noopener noreferrer"
                                                            class="text-xs text-primary font-bold d-inline-flex items-center gap-1 hover:underline">
                                                            <ion-icon name="navigate-outline"></ion-icon> Peta
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif

                                        @if($sesi->tanggal_asli)
                                            <div class="dmc-field full">
                                                <div class="dmc-label">Menggantikan Sesi Sebelumnya</div>
                                                <div class="dmc-value">
                                                    <span
                                                        class="font-bold text-primary text-xs">{{ $sesi->tanggal_asli->translatedFormat('l, d F Y') }}</span>
                                                </div>
                                            </div>
                                        @endif

                                        @if($sesi->alasan_penggantian)
                                            <div class="dmc-field full">
                                                <div class="dmc-label">Alasan Reschedule / Penggantian</div>
                                                <div class="dmc-value text-xs text-muted">{{ $sesi->alasan_penggantian }}</div>
                                            </div>
                                        @endif

                                        @if($sesi->catatan)
                                            <div class="dmc-field full">
                                                <div class="dmc-label">Catatan Tambahan</div>
                                                <div class="dmc-value text-xs text-muted">{{ $sesi->catatan }}</div>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="dmc-footer">
                                        <div class="text-xs text-muted">
                                            ID Sesi: #{{ $sesi->id }}
                                        </div>

                                        <div class="dmc-actions">
                                            @if($sesi->status === 'terjadwal')
                                                <a href="{{ route('tutor.presensi', ['jadwal_sesi_id' => $sesi->id]) }}" class="smallBtn btn-action-success text-xs">
                                                    <ion-icon name="camera-outline"></ion-icon> Absen
                                                </a>

                                                <button type="button"
                                                    onclick="bukaModalReschedule({{ $sesi->id }}, '{{ addslashes($sesi->murid?->nama_murid ?? $sesi->siswa?->nama_murid ?? 'Murid') }}', '{{ $sesi->tanggal_rencana->format('Y-m-d') }}', '{{ substr((string) $sesi->jam_masuk_rencana, 0, 5) }}', '{{ substr((string) $sesi->jam_pulang_rencana, 0, 5) }}', '{{ $sesi->lokasi_presensi_id ?? $sesi->jadwalRutin?->lokasi_presensi_id ?? '' }}')"
                                                    class="smallBtn btn-table-action"
                                                    style="background: rgba(37,99,235,0.08); color: #2563eb; border: 1px solid rgba(37,99,235,0.2);">
                                                    <ion-icon name="repeat-outline"></ion-icon> Reschedule
                                                </button>

                                                <form method="POST" action="{{ route('tutor.jadwal.destroy', $sesi) }}"
                                                    data-confirm="Hapus sesi mengajar ini?" data-confirm-title="Hapus Sesi"
                                                    data-confirm-type="danger" data-confirm-btn="Ya, Hapus" class="d-inline m-0">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="smallBtn delete cursor-pointer btn-table-action"
                                                        title="Hapus Sesi">
                                                        <ion-icon name="trash-outline"></ion-icon> Hapus
                                                    </button>
                                                </form>
                                            @elseif($sesi->status === 'dibatalkan')
                                                <span class="text-xs text-danger font-semibold d-flex items-center gap-1">
                                                    <ion-icon name="close-circle-outline"></ion-icon> Dibatalkan:
                                                    {{ $sesi->alasan_penggantian ?: 'Reschedule' }}
                                                </span>
                                            @else
                                                <span class="text-xs text-success font-bold d-flex items-center gap-1">
                                                    <ion-icon name="checkmark-done-circle-outline"></ion-icon> Presensi Selesai
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="emptyAgendaBox">
                        <div class="emptyAgendaIcon">
                            <ion-icon name="school-outline"></ion-icon>
                        </div>
                        <div class="emptyAgendaDesc">Tidak ada agenda sesi belajar mengajar dengan murid pada
                            <strong>{{ $selectedDate->translatedFormat('l, d F Y') }}</strong>.</div>
                        <div class="mt-3">
                            <button type="button" onclick="bukaModalJadwalBaru(false)"
                                class="profileBtnPrimary text-xs py-2 px-4 d-inline-flex items-center gap-1">
                                <ion-icon name="add-circle-outline"></ion-icon> Jadwalkan Sesi Hari Ini
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- ── MODAL 1: BUAT JADWAL BELAJAR BARU (RUTIN ATAU SINGLE) ── --}}
    <div id="modalJadwalBaru" class="navDrawerBackdrop" onclick="if(event.target === this) tutupModalJadwalBaru()">
        <div class="navDrawerSheet navDrawerSheetForm max-w-lg mx-auto" onclick="event.stopPropagation()">
            <div class="navDrawerHandle"></div>

            <div class="navDrawerHeader">
                <div class="navDrawerTitleWrap">
                    <div class="navDrawerSub">Perencanaan KBM • Mandiri Tutor</div>
                    <h3 class="navDrawerTitle" id="modalJadwalTitle">Buat Jadwal Belajar</h3>
                </div>
                <button type="button" class="navDrawerCloseBtn" onclick="tutupModalJadwalBaru()" aria-label="Tutup">
                    <ion-icon name="close-outline"></ion-icon>
                </button>
            </div>

            <form method="POST" action="{{ route('tutor.jadwal.store') }}" id="formTambahJadwal" class="navDrawerForm" onsubmit="return validateMuridSelection(event)">
                @csrf

                <div class="navDrawerScrollBody">
                    @if ($errors->any() && !$errors->has('file_excel'))
                        <div class="mb-3 p-3 rounded-xl bg-danger-subtle border border-danger text-danger text-xs">
                            <div class="font-bold d-flex items-center gap-1 mb-1">
                                <ion-icon name="alert-circle-outline"></ion-icon> Periksa kembali data jadwal berikut:
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Mode Switcher: Rutin vs Single --}}
                    <div class="p-1.5 bg-card-alt rounded-xl border-base mb-3 d-flex gap-1">
                        <label
                            class="cursor-pointer flex-1 text-center py-2 px-2 rounded-lg text-xs font-bold transition-all d-flex items-center justify-center gap-1"
                            id="labelModeRutin" onclick="setScheduleMode(true)">
                            <input type="radio" name="is_recurring" id="radioModeRutin" value="1" class="d-none" {{ old('is_recurring') === '1' ? 'checked' : '' }}>
                            <ion-icon name="repeat-outline"></ion-icon> <span>Rutin Mingguan</span>
                        </label>
                        <label
                            class="cursor-pointer flex-1 text-center py-2 px-2 rounded-lg text-xs font-bold transition-all d-flex items-center justify-center gap-1"
                            id="labelModeSingle" onclick="setScheduleMode(false)">
                            <input type="radio" name="is_recurring" id="radioModeSingle" value="0" class="d-none" {{ old('is_recurring', '0') === '0' ? 'checked' : '' }}>
                            <ion-icon name="calendar-outline"></ion-icon> <span>Sekali Belajar</span>
                        </label>
                    </div>

                    {{-- ── CARD 1: MURID DIAJAR & ROMBEL ── --}}
                    <div class="modal-section-card">
                        <div class="modal-section-header">
                            <ion-icon name="people-outline"></ion-icon>
                            <span>Murid Diajar &amp; Rombel Bimbingan</span>
                        </div>

                        {{-- Multi-Murid & Rombel Picker --}}
                        <div class="form-field-wrapper">
                            <div class="murid-picker-header mb-1">
                                <label class="filterFieldLabel m-0">
                                    Pilih Murid Diajar <span class="text-danger">*</span>
                                    <span class="text-xs text-muted font-normal">(Bisa pilih &gt;1 murid)</span>
                                </label>
                                <span id="selectedMuridCounter" class="murid-picker-badge-counter">
                                    <ion-icon name="people-outline"></ion-icon>
                                    <span id="selectedCountText">0 murid terpilih</span>
                                </span>
                            </div>

                            <div class="murid-picker-toolbar mb-2">
                                @php
                                    $availableJenjang = $siswas->map(fn($s) => $s->jenjang_paket ?? $s->relKelas?->jenjangPaket?->kode)->filter()->unique();
                                @endphp
                                <select id="pickerFilterRombel" class="murid-picker-filter-select" onchange="filterMuridList()">
                                    <option value="all">-- Semua Rombel &amp; Jenjang Bimbingan ({{ $siswas->count() }}) --</option>
                                    @if($availableJenjang->isNotEmpty())
                                        <optgroup label="Kelompok Jenjang">
                                            @if($availableJenjang->contains('paket_a'))
                                                <option value="paket_a">Semua Paket A (Setara SD)</option>
                                            @endif
                                            @if($availableJenjang->contains('paket_b'))
                                                <option value="paket_b">Semua Paket B (Setara SMP)</option>
                                            @endif
                                            @if($availableJenjang->contains('paket_c'))
                                                <option value="paket_c">Semua Paket C (Setara SMA)</option>
                                            @endif
                                            @if($availableJenjang->contains('vokasi'))
                                                <option value="vokasi">Semua Vokasi / Kursus</option>
                                            @endif
                                        </optgroup>
                                    @endif
                                    @if(isset($kelasList) && $kelasList->isNotEmpty())
                                        <optgroup label="Spesifik Rombel / Kelas">
                                            @foreach($kelasList as $k)
                                                <option value="kelas_{{ $k->id }}">{{ $k->nama_kelas }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>

                                <input type="text" id="pickerSearchMurid" class="murid-picker-search"
                                    placeholder="Cari nama / no. absen..." oninput="filterMuridList()">

                                <div class="murid-picker-actions">
                                    <button type="button" class="btn-picker-action" onclick="selectAllVisibleMurid(true)"
                                        title="Pilih semua murid yang sedang tampil di filter ini">
                                        <ion-icon name="checkmark-done-outline"></ion-icon>
                                        <span>Pilih Semua</span>
                                    </button>
                                    <button type="button" class="btn-picker-action btn-picker-clear" onclick="selectAllVisibleMurid(false)"
                                        title="Batalkan pilihan murid terpilih">
                                        <ion-icon name="close-outline"></ion-icon>
                                        <span>Batal</span>
                                    </button>
                                </div>
                            </div>

                            <div class="murid-picker-container" id="muridPickerContainer">
                                @php
                                    $oldSiswaIds = old('siswa_ids', old('siswa_id') ? [old('siswa_id')] : []);
                                    if (!is_array($oldSiswaIds)) {
                                        $oldSiswaIds = [$oldSiswaIds];
                                    }
                                @endphp
                                @forelse($siswas as $s)
                                    @php
                                        $isBimbingan = ($s->tutor_id == $tutor->id);
                                        $jenjangKode = $s->jenjang_paket ?? 'umum';
                                        $namaMurid = $s->nama_murid ?? $s->nama_siswa ?? 'Murid';
                                        $initial = strtoupper(substr($namaMurid, 0, 1));
                                        $isChecked = in_array($s->id, $oldSiswaIds);
                                        $badgeClass = match($jenjangKode) {
                                            'paket_a' => 'badge-paket-a',
                                            'paket_b' => 'badge-paket-b',
                                            'paket_c' => 'badge-paket-c',
                                            default => '',
                                        };
                                    @endphp
                                    <label class="murid-picker-item {{ $isChecked ? 'is-checked' : '' }}"
                                        id="muridItem_{{ $s->id }}"
                                        data-kelas-id="{{ $s->kelas_id }}"
                                        data-kelas-nama="{{ $s->relKelas?->nama_kelas ?? ($s->nama_kelas_lengkap ?? 'Tanpa Rombel') }}"
                                        data-jenjang="{{ $jenjangKode }}"
                                        data-jenjang-nama="{{ $s->jenjang_paket_label }}"
                                        data-is-bimbingan="{{ $isBimbingan ? '1' : '0' }}"
                                        data-nama="{{ strtolower($namaMurid) }}"
                                        data-absen="{{ strtolower((string)$s->no_absen) }}">
                                        <input type="checkbox" name="siswa_ids[]" value="{{ $s->id }}"
                                            class="murid-picker-checkbox"
                                            {{ $isChecked ? 'checked' : '' }}
                                            onchange="onMuridCheckboxChange(this)">
                                        
                                        <div class="murid-picker-avatar">
                                            {{ $initial }}
                                        </div>

                                        <div class="murid-picker-info">
                                            <div class="murid-picker-name">
                                                {{ $namaMurid }}
                                            </div>
                                            <div class="murid-picker-meta">
                                                @if($s->no_absen)
                                                    <span class="murid-picker-badge-rombel">No. {{ $s->no_absen }}</span>
                                                @endif
                                                <span class="murid-picker-badge-rombel {{ $badgeClass }}">
                                                    {{ $s->nama_kelas_lengkap ?? $s->jenjang_paket_label }}
                                                </span>
                                                @if($isBimbingan)
                                                    <span class="murid-picker-badge-bimbingan">Bimbingan Saya</span>
                                                @endif
                                                @if($s->is_abk)
                                                    <span class="murid-picker-badge-rombel" style="background:#fff1f2; color:#be123c; border-color:#fecdd3;">ABK</span>
                                                @endif
                                            </div>
                                        </div>
                                    </label>
                                @empty
                                    <div class="p-4 text-center text-muted text-xs">
                                        <ion-icon name="people-outline" style="font-size: 24px; opacity: 0.6; display: block; margin: 0 auto 6px; color: #d97706;"></ion-icon>
                                        <span>Belum ada murid bimbingan aktif yang ditugaskan kepada Anda. Hubungi Admin/Kepsek untuk pembagian rombel murid.</span>
                                    </div>
                                @endforelse
                            </div>

                            <div id="muridPickerError" class="text-xs text-danger font-semibold mt-1 d-none">
                                <ion-icon name="alert-circle-outline"></ion-icon> Silakan pilih minimal 1 murid untuk dijadwalkan.
                            </div>

                            <div id="muridPickerRombelError" class="mt-2 p-2.5 rounded-xl d-none"
                                style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); color: #dc2626; font-size: 11.5px; font-weight: 600; line-height: 1.4;">
                                <ion-icon name="alert-circle" style="vertical-align: middle; font-size: 15px; margin-right: 2px;"></ion-icon>
                                <span id="muridPickerRombelErrorMsg">Pembuatan jadwal hanya dapat dilakukan untuk murid dalam 1 rombel/kelas yang sama.</span>
                            </div>
                        </div>
                    </div>

                    {{-- ── CARD 2: WAKTU & TANGGAL PEMBELAJARAN ── --}}
                    <div class="modal-section-card">
                        <div class="modal-section-header">
                            <ion-icon name="calendar-outline"></ion-icon>
                            <span>Waktu &amp; Tanggal Pembelajaran</span>
                        </div>

                        {{-- Mode Rutin Mingguan --}}
                        <div id="sectionRutin" class="d-none">
                            <div class="form-field-wrapper mb-3">
                                <label class="filterFieldLabel">Hari Belajar Mingguan <span class="text-danger">*</span></label>
                                <select name="hari" id="modalHari" class="filterSelect">
                                    <option value="senin" {{ old('hari') === 'senin' ? 'selected' : '' }}>Setiap Hari Senin</option>
                                    <option value="selasa" {{ old('hari') === 'selasa' ? 'selected' : '' }}>Setiap Hari Selasa</option>
                                    <option value="rabu" {{ old('hari') === 'rabu' ? 'selected' : '' }}>Setiap Hari Rabu</option>
                                    <option value="kamis" {{ old('hari') === 'kamis' ? 'selected' : '' }}>Setiap Hari Kamis</option>
                                    <option value="jumat" {{ old('hari') === 'jumat' ? 'selected' : '' }}>Setiap Hari Jumat</option>
                                    <option value="sabtu" {{ old('hari') === 'sabtu' ? 'selected' : '' }}>Setiap Hari Sabtu</option>
                                    <option value="minggu" {{ old('hari') === 'minggu' ? 'selected' : '' }}>Setiap Hari Minggu</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2 mb-3">
                                <div class="form-field-wrapper">
                                    <label class="filterFieldLabel">Berlaku Mulai</label>
                                    <input type="date" name="berlaku_mulai" value="{{ old('berlaku_mulai', date('Y-m-d')) }}" class="profileInput">
                                </div>
                                <div class="form-field-wrapper">
                                    <label class="filterFieldLabel">Berlaku Sampai</label>
                                    <input type="date" name="berlaku_sampai" value="{{ old('berlaku_sampai') }}" class="profileInput" placeholder="Pilih batas tanggal">
                                </div>
                            </div>
                        </div>

                        {{-- Mode Single Sesi --}}
                        <div id="sectionSingle">
                            <div class="form-field-wrapper mb-3">
                                <label class="filterFieldLabel">Jenis Sesi <span class="text-danger">*</span></label>
                                <select name="jenis_sesi" id="modalJenisSesi" onchange="toggleTanggalAsli()" class="filterSelect">
                                    <option value="reguler" {{ old('jenis_sesi') === 'reguler' ? 'selected' : '' }}>Sesi Reguler</option>
                                    <option value="pengganti" {{ old('jenis_sesi') === 'pengganti' ? 'selected' : '' }}>Sesi Pengganti (Make-up Class / Reschedule)</option>
                                    <option value="tambahan" {{ old('jenis_sesi') === 'tambahan' ? 'selected' : '' }}>Sesi Tambahan / Pengayaan</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-3">
                                <div class="form-field-wrapper">
                                    <label class="filterFieldLabel">Tanggal Rencana <span class="text-danger">*</span></label>
                                    <input type="date" name="tanggal_rencana" id="modalTanggalRencana"
                                        value="{{ old('tanggal_rencana', $selectedDate->format('Y-m-d')) }}" class="profileInput">
                                </div>

                                <div class="form-field-wrapper d-none" id="boxTanggalAsli">
                                    <label class="filterFieldLabel">Menggantikan Sesi Tanggal</label>
                                    <input type="date" name="tanggal_asli" value="{{ old('tanggal_asli') }}" class="profileInput">
                                    <span class="field-help-text">Tanggal sesi semula yang dilewati.</span>
                                </div>
                            </div>
                        </div>

                        {{-- Jam Belajar (2 Kolom Berdampingan di Mobile) --}}
                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <div class="form-field-wrapper">
                                <label class="filterFieldLabel">Jam Mulai <span class="text-danger">*</span></label>
                                <input type="time" name="jam_masuk" id="modalJamMasukRutin"
                                    value="{{ old('jam_masuk', '10:00') }}" onchange="hitungDurasiUniversal(true)"
                                    class="profileInput d-none">
                                <input type="time" name="jam_masuk_rencana" id="modalJamMasukSingle"
                                    value="{{ old('jam_masuk_rencana', '10:00') }}" onchange="hitungDurasiUniversal(true)"
                                    class="profileInput" required>
                            </div>
                            <div class="form-field-wrapper">
                                <label class="filterFieldLabel">Jam Selesai <span class="text-danger">*</span></label>
                                <input type="time" name="jam_pulang" id="modalJamPulangRutin"
                                    value="{{ old('jam_pulang', '12:00') }}" onchange="hitungDurasiUniversal(false)"
                                    class="profileInput d-none">
                                <input type="time" name="jam_pulang_rencana" id="modalJamPulangSingle"
                                    value="{{ old('jam_pulang_rencana', '12:00') }}" onchange="hitungDurasiUniversal(false)"
                                    class="profileInput" required>
                            </div>
                        </div>

                        {{-- Durasi Jam Ringkas --}}
                        <div class="d-flex items-center justify-between p-2.5 rounded-xl bg-card border-base mb-3 text-xs">
                            <span class="text-muted d-flex items-center gap-1.5 font-semibold">
                                <ion-icon name="time-outline" class="text-primary"></ion-icon> Durasi Pembelajaran:
                            </span>
                            <div class="d-flex items-center gap-1">
                                <input type="number" step="0.25" min="0.5" max="12" name="durasi_jam"
                                    id="modalDurasiUniversal" value="{{ old('durasi_jam', '2.00') }}"
                                    class="text-xs font-bold text-primary text-end border-0 p-0 m-0 bg-transparent" style="width: 48px;" readonly>
                                <span class="font-bold text-primary">Jam</span>
                            </div>
                        </div>

                        {{-- Kategori SK --}}
                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Kategori Tutorial SK <span class="text-xs text-muted font-normal">(Standar Tarif Resmi)</span></label>
                            <select name="kategori_tutorial_id" id="modalKategoriTutorial" onchange="kategoriUniversalChange()" class="filterSelect">
                                <option value="">-- Pilih Kategori SK (Otomatis Atur Jam) --</option>
                                @foreach($kategoriTutorials as $kat)
                                    <option value="{{ $kat->id }}" data-durasi="{{ $kat->durasi_jam }}"
                                        data-nominal="{{ $kat->nominal_honor }}"
                                        data-is-gabungan="{{ $kat->is_gabungan ? '1' : '0' }}"
                                        data-is-flat="{{ $kat->is_flat_pertemuan ? '1' : '0' }}"
                                        {{ (string) old('kategori_tutorial_id') === (string) $kat->id ? 'selected' : '' }}>
                                        {{ $kat->nama_kategori }} ({{ $kat->durasi_jam }} Jam &bull; {{ $kat->formatted_nominal_honor }})
                                    </option>
                                @endforeach
                                <option value="custom" {{ old('kategori_tutorial_id') === 'custom' ? 'selected' : '' }}>-- Durasi Khusus (Belum Diatur SK) --</option>
                            </select>
                        </div>

                        {{-- Alert Callout Interaktif Jika Durasi Non-SK --}}
                        <div id="boxWarningNonSk" class="mt-2.5 p-3 rounded-xl d-none"
                            style="background: rgba(217, 119, 6, 0.08); border: 1px solid rgba(217, 119, 6, 0.25);">
                            <div class="d-flex items-start gap-2">
                                <ion-icon name="alert-circle-outline" style="font-size: 18px; color: #d97706; flex-shrink: 0; margin-top: 1px;"></ion-icon>
                                <div class="text-xs" style="color: var(--text); line-height: 1.4;">
                                    <strong style="color: #d97706;">Durasi Non-SK (<span id="labelDurasiNonSk">0</span> Jam):</strong>
                                    Durasi ini belum terdaftar dalam SK Tarif PKBM. Sesi ini akan ditandai verifikasi honorarium flat default.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ── CARD 3: LOKASI & CATATAN ── --}}
                    <div class="modal-section-card">
                        <div class="modal-section-header">
                            <ion-icon name="location-outline"></ion-icon>
                            <span>Lokasi &amp; Catatan Tambahan</span>
                        </div>

                        <div class="form-field-wrapper mb-3" id="boxAlasanSingle">
                            <label class="filterFieldLabel">Keterangan / Alasan Reschedule</label>
                            <input type="text" name="alasan_penggantian"
                                placeholder="Misal: Permintaan orang tua, persiapan ujian, dsb." class="profileInput">
                        </div>

                        <div class="form-field-wrapper mb-3">
                            <label class="filterFieldLabel">Titik Lokasi Presensi KBM <span class="text-xs text-muted font-normal">(Geofence Absen)</span></label>
                            <select name="lokasi_presensi_id" id="modalLokasiPresensi" class="filterSelect">
                                <option value="">-- Lokasi Default PKBM / Sesuai Murid --</option>
                                @foreach($lokasiPresensis as $lok)
                                    <option value="{{ $lok->id }}" {{ (string) old('lokasi_presensi_id') === (string) $lok->id ? 'selected' : '' }}>
                                        {{ $lok->nama_lokasi }} (Radius: {{ $lok->radius_meter }}m)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Catatan Tambahan (Opsional)</label>
                            <textarea name="catatan" rows="2" placeholder="Catatan materi atau petunjuk KBM..."
                                class="profileInput" style="height: auto;"></textarea>
                        </div>
                    </div>
                </div>

                {{-- ── DOCKED STICKY ACTION FOOTER ── --}}
                <div class="navDrawerStickyFooter">
                    <button type="button" onclick="tutupModalJadwalBaru()" class="btnOutline">Batal</button>
                    <button type="submit" class="profileBtnPrimary flex-1 justify-center">
                        <ion-icon name="checkmark-done-outline"></ion-icon> Simpan Jadwal Belajar
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- ── MODAL 2: RESCHEDULE SESI BELAJAR (OPSI 2) ── --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div id="modalRescheduleSesi" class="navDrawerBackdrop" onclick="if(event.target === this) tutupModalReschedule()">
        <div class="navDrawerSheet navDrawerSheetForm max-w-md mx-auto" onclick="event.stopPropagation()">
            <div class="navDrawerHandle"></div>

            <div class="navDrawerHeader">
                <div class="navDrawerTitleWrap">
                    <div class="navDrawerSub">Pindah Jadwal • Sesi Pengganti</div>
                    <h3 class="navDrawerTitle">Reschedule Sesi KBM</h3>
                </div>
                <button type="button" class="navDrawerCloseBtn" onclick="tutupModalReschedule()" aria-label="Tutup">
                    <ion-icon name="close-outline"></ion-icon>
                </button>
            </div>

            <form id="formReschedule" method="POST" action="" class="navDrawerForm">
                @csrf

                <div class="navDrawerScrollBody">
                    <div class="info-callout-box mb-3">
                        <div class="info-callout-title">
                            <span>Sesi yang Direschedule</span>
                        </div>
                        <div class="info-callout-desc font-bold text-dark" id="rescheduleSesiInfo">
                            -
                        </div>
                        <div class="text-xs text-muted mt-1">
                            Sesi pada tanggal lama akan berstatus <strong>Dibatalkan</strong>, dan sesi pengganti baru akan dicatat pada tanggal/jam baru.
                        </div>
                    </div>

                    {{-- ── WAKTU BARU ── --}}
                    <div class="modal-section-card">
                        <div class="modal-section-header">
                            <ion-icon name="calendar-outline"></ion-icon>
                            <span>Jadwal &amp; Jam Belajar Baru</span>
                        </div>

                        <div class="form-field-wrapper mb-3">
                            <label class="filterFieldLabel">Tanggal Baru Hasil Reschedule <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_baru" id="rescheduleTanggalBaru" class="profileInput" required>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div class="form-field-wrapper">
                                <label class="filterFieldLabel">Jam Mulai Baru <span class="text-danger">*</span></label>
                                <input type="time" name="jam_masuk_baru" id="rescheduleJamMasuk" class="profileInput" required>
                            </div>
                            <div class="form-field-wrapper">
                                <label class="filterFieldLabel">Jam Selesai Baru <span class="text-danger">*</span></label>
                                <input type="time" name="jam_pulang_baru" id="rescheduleJamPulang" class="profileInput" required>
                            </div>
                        </div>
                    </div>

                    {{-- ── LOKASI & ALASAN ── --}}
                    <div class="modal-section-card">
                        <div class="modal-section-header">
                            <ion-icon name="location-outline"></ion-icon>
                            <span>Lokasi &amp; Alasan Reschedule</span>
                        </div>

                        <div class="form-field-wrapper mb-3">
                            <label class="filterFieldLabel">Titik Lokasi Presensi KBM (Opsional)</label>
                            <select name="lokasi_presensi_id" id="rescheduleLokasiPresensi" class="filterSelect">
                                <option value="">-- Tetap Gunakan Titik Semula / Default --</option>
                                @foreach($lokasiPresensis as $lok)
                                    <option value="{{ $lok->id }}">
                                        {{ $lok->nama_lokasi }} (Radius: {{ $lok->radius_meter }}m)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Alasan Pemindahan / Reschedule <span class="text-danger">*</span></label>
                            <textarea name="alasan_penggantian" rows="2"
                                placeholder="Contoh: Murid sedang sakit demam, diganti hari Sabtu..." class="profileInput"
                                style="height: auto;" required></textarea>
                        </div>
                    </div>
                </div>

                {{-- ── DOCKED STICKY ACTION FOOTER ── --}}
                <div class="navDrawerStickyFooter">
                    <button type="button" onclick="tutupModalReschedule()" class="btnOutline">Batal</button>
                    <button type="submit" class="profileBtnPrimary flex-1 justify-center">
                        <ion-icon name="repeat-outline"></ion-icon> Konfirmasi Reschedule
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let isRecurringMode = false;

        function setScheduleMode(isRecurring) {
            isRecurringMode = isRecurring;
            const secRutin = document.getElementById('sectionRutin');
            const secSingle = document.getElementById('sectionSingle');
            const radioRutin = document.getElementById('radioModeRutin');
            const radioSingle = document.getElementById('radioModeSingle');
            const labelRutin = document.getElementById('labelModeRutin');
            const labelSingle = document.getElementById('labelModeSingle');
            const title = document.getElementById('modalJadwalTitle');

            const inMasukRutin = document.getElementById('modalJamMasukRutin');
            const inPulangRutin = document.getElementById('modalJamPulangRutin');
            const inMasukSingle = document.getElementById('modalJamMasukSingle');
            const inPulangSingle = document.getElementById('modalJamPulangSingle');

            if (isRecurring) {
                radioRutin.checked = true;
                radioSingle.checked = false;
                secRutin.classList.remove('d-none');
                secSingle.classList.add('d-none');
                labelRutin.style.background = 'var(--card)';
                labelRutin.style.boxShadow = '0 2px 6px rgba(0,0,0,0.08)';
                labelRutin.style.color = 'var(--primary, #0B5ED7)';
                labelSingle.style.background = 'transparent';
                labelSingle.style.boxShadow = 'none';
                labelSingle.style.color = 'var(--muted)';
                title.textContent = 'Buat Jadwal Rutin Mingguan Murid';

                inMasukRutin.classList.remove('d-none');
                inPulangRutin.classList.remove('d-none');
                inMasukRutin.required = true;
                inPulangRutin.required = true;
                inMasukRutin.disabled = false;
                inPulangRutin.disabled = false;

                inMasukSingle.classList.add('d-none');
                inPulangSingle.classList.add('d-none');
                inMasukSingle.required = false;
                inPulangSingle.required = false;
                inMasukSingle.disabled = true;
                inPulangSingle.disabled = true;

                // Nonaktifkan field child single, aktifkan field child rutin
                secRutin.querySelectorAll('input, select, textarea').forEach(el => el.disabled = false);
                secSingle.querySelectorAll('input, select, textarea').forEach(el => el.disabled = true);
            } else {
                radioSingle.checked = true;
                radioRutin.checked = false;
                secSingle.classList.remove('d-none');
                secRutin.classList.add('d-none');
                labelSingle.style.background = 'var(--card)';
                labelSingle.style.boxShadow = '0 2px 6px rgba(0,0,0,0.08)';
                labelSingle.style.color = 'var(--primary, #0B5ED7)';
                labelRutin.style.background = 'transparent';
                labelRutin.style.boxShadow = 'none';
                labelRutin.style.color = 'var(--muted)';
                title.textContent = 'Buat Jadwal Sesi / Pengganti';

                inMasukSingle.classList.remove('d-none');
                inPulangSingle.classList.remove('d-none');
                inMasukSingle.required = true;
                inPulangSingle.required = true;
                inMasukSingle.disabled = false;
                inPulangSingle.disabled = false;

                inMasukRutin.classList.add('d-none');
                inPulangRutin.classList.add('d-none');
                inMasukRutin.required = false;
                inPulangRutin.required = false;
                inMasukRutin.disabled = true;
                inPulangRutin.disabled = true;

                // Nonaktifkan field child rutin, aktifkan field child single
                secSingle.querySelectorAll('input, select, textarea').forEach(el => el.disabled = false);
                secRutin.querySelectorAll('input, select, textarea').forEach(el => el.disabled = true);
            }

            const boxAlasanSingle = document.getElementById('boxAlasanSingle');
            if (boxAlasanSingle) {
                if (isRecurring) {
                    boxAlasanSingle.classList.add('d-none');
                } else {
                    boxAlasanSingle.classList.remove('d-none');
                }
            }
        }

        function bukaModalJadwalBaru(preferRecurring = false) {
            const modal = document.getElementById('modalJadwalBaru');
            if (modal) {
                setScheduleMode(preferRecurring);
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }

        function tutupModalJadwalBaru() {
            const modal = document.getElementById('modalJadwalBaru');
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        function toggleTanggalAsli() {
            const jenis = document.getElementById('modalJenisSesi').value;
            const box = document.getElementById('boxTanggalAsli');
            if (jenis === 'pengganti') {
                box.classList.remove('d-none');
            } else {
                box.classList.add('d-none');
            }
        }

        const activeSkDurasiList = [
            @foreach($kategoriTutorials as $kat)
                { id: {{ $kat->id }}, durasi: {{ (float) $kat->durasi_jam }} },
            @endforeach
            ];

        function kategoriUniversalChange() {
            const sel = document.getElementById('modalKategoriTutorial');
            const durasiInput = document.getElementById('modalDurasiUniversal');
            const opt = sel.selectedOptions[0];
            const warnBox = document.getElementById('boxWarningNonSk');

            if (opt && opt.dataset && opt.dataset.durasi) {
                const dur = parseFloat(opt.dataset.durasi);
                durasiInput.value = dur.toFixed(2);
                if (warnBox) warnBox.classList.add('d-none');

                // Otomatis hitung Jam Selesai = Jam Mulai + Durasi SK
                let m = isRecurringMode ? document.getElementById('modalJamMasukRutin').value : document.getElementById('modalJamMasukSingle').value;
                if (m) {
                    const [h, min] = m.split(':').map(Number);
                    const totalMenitMulai = h * 60 + min;
                    const totalMenitSelesai = totalMenitMulai + Math.round(dur * 60);
                    const hSelesai = Math.floor((totalMenitSelesai % (24 * 60)) / 60);
                    const minSelesai = totalMenitSelesai % 60;
                    const pStr = String(hSelesai).padStart(2, '0') + ':' + String(minSelesai).padStart(2, '0');
                    if (isRecurringMode) {
                        document.getElementById('modalJamPulangRutin').value = pStr;
                    } else {
                        document.getElementById('modalJamPulangSingle').value = pStr;
                    }
                }
            } else if (sel.value === 'custom') {
                hitungDurasiUniversal(false);
            } else {
                hitungDurasiUniversal(false);
            }
            checkMuridRombelConsistency();
            }

        function hitungDurasiUniversal(isMulaiChanged = false) {
            const selKat = document.getElementById('modalKategoriTutorial');
            const opt = selKat ? selKat.selectedOptions[0] : null;

            // Jika kategori SK tertentu dipilih (bukan custom) dan jam mulai berubah, otomatis sesuaikan jam selesai
            if (isMulaiChanged && opt && opt.dataset && opt.dataset.durasi) {
                kategoriUniversalChange();
                return;
            }

            let m = isRecurringMode ? document.getElementById('modalJamMasukRutin').value : document.getElementById('modalJamMasukSingle').value;
            let p = isRecurringMode ? document.getElementById('modalJamPulangRutin').value : document.getElementById('modalJamPulangSingle').value;
            const d = document.getElementById('modalDurasiUniversal');
            const warnBox = document.getElementById('boxWarningNonSk');
            const labelDurasi = document.getElementById('labelDurasiNonSk');

            if (m && p) {
                const [h1, m1] = m.split(':').map(Number);
                const [h2, m2] = p.split(':').map(Number);
                let diff = (h2 * 60 + m2) - (h1 * 60 + m1);
                if (diff < 0) diff += 24 * 60;
                const durasiJam = (diff / 60);
                d.value = durasiJam.toFixed(2);

                // Cek apakah durasi ini cocok dengan salah satu kategori SK
                const matchedSk = activeSkDurasiList.find(item => Math.abs(item.durasi - durasiJam) < 0.01);
                if (matchedSk) {
                    if (selKat && selKat.value !== String(matchedSk.id)) {
                        selKat.value = String(matchedSk.id);
                    }
                    if (warnBox) warnBox.classList.add('d-none');
                } else {
                    // Durasi Non-SK
                    if (selKat && selKat.value !== 'custom') {
                        selKat.value = 'custom';
                    }
                    if (warnBox) {
                        warnBox.classList.remove('d-none');
                        if (labelDurasi) labelDurasi.textContent = durasiJam.toFixed(2);
                    }
                }
            }
        }

        function bukaModalReschedule(id, namaSiswa, tanggalRencana, jamMasuk, jamPulang, lokasiPresensiId = '') {
            const modal = document.getElementById('modalRescheduleSesi');
            const form = document.getElementById('formReschedule');
            const info = document.getElementById('rescheduleSesiInfo');
            const inTgl = document.getElementById('rescheduleTanggalBaru');
            const inMasuk = document.getElementById('rescheduleJamMasuk');
            const inPulang = document.getElementById('rescheduleJamPulang');
            const selLokasi = document.getElementById('rescheduleLokasiPresensi');

            if (modal && form) {
                form.action = '/tutor/jadwal/' + id + '/reschedule';
                info.textContent = namaSiswa + ' • Sesi Tanggal: ' + tanggalRencana + ' (' + jamMasuk + ' - ' + jamPulang + ' WIB)';
                inTgl.value = tanggalRencana;
                inMasuk.value = jamMasuk;
                inPulang.value = jamPulang;
                if (selLokasi) {
                    selLokasi.value = lokasiPresensiId || '';
                }

                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }

        function tutupModalReschedule() {
            const modal = document.getElementById('modalRescheduleSesi');
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        // Inisialisasi mode default sesuai old input (jika pernah gagal validasi)
        const initialRecurring = {{ old('is_recurring', '0') === '1' ? 'true' : 'false' }};
        setScheduleMode(initialRecurring);

        // Auto-open modal jika ada error validasi
        @if ($errors->has('file_excel'))
            bukaModalImportJadwal();
        @elseif ($errors->any())
            bukaModalJadwalBaru(initialRecurring);
        @endif

            // Auto-open modal jika diarahkan dari halaman Agenda PKBM dengan parameter open_modal
            const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('open_modal') === '1' || urlParams.get('open_modal') === 'rutin') {
            bukaModalJadwalBaru(urlParams.get('open_modal') === 'rutin');
        }

        // ── Handler Modal Import Excel ──
        function bukaModalImportJadwal() {
            const modal = document.getElementById('importJadwalModal');
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }

        function tutupModalImportJadwal() {
            const modal = document.getElementById('importJadwalModal');
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        // ── Handler Multi-Murid & Rombel Picker ──
        function onMuridCheckboxChange(input) {
            const label = input.closest('.murid-picker-item');
            if (label) {
                if (input.checked) {
                    label.classList.add('is-checked');
                } else {
                    label.classList.remove('is-checked');
                }
            }
            updateMuridCounter();
        }

        function updateMuridCounter() {
            const checkedBoxes = document.querySelectorAll('.murid-picker-checkbox:checked');
            const total = checkedBoxes.length;
            const counterEl = document.getElementById('selectedMuridCounter');
            const textEl = document.getElementById('selectedCountText');
            const errEl = document.getElementById('muridPickerError');

            if (textEl) {
                textEl.textContent = total + ' murid terpilih';
            }
            if (counterEl) {
                if (total > 0) {
                    counterEl.classList.add('has-selected');
                } else {
                    counterEl.classList.remove('has-selected');
                }
            }
            if (errEl && total > 0) {
                errEl.classList.add('d-none');
            }
            checkMuridRombelConsistency();
        }

        function checkMuridRombelConsistency() {
            const checkedBoxes = document.querySelectorAll('.murid-picker-checkbox:checked');
            const rombelErrBox = document.getElementById('muridPickerRombelError');
            const rombelErrMsg = document.getElementById('muridPickerRombelErrorMsg');
            if (!rombelErrBox || !rombelErrMsg) return true;

            if (checkedBoxes.length <= 1) {
                rombelErrBox.classList.add('d-none');
                return true;
            }

            const selKat = document.getElementById('modalKategoriTutorial');
            const optKat = selKat ? selKat.selectedOptions[0] : null;
            const isGabungan = optKat && optKat.dataset && optKat.dataset.isGabungan === '1';
            const isFlat = optKat && optKat.dataset && optKat.dataset.isFlat === '1';

            const jenjangMap = new Map();
            const kelasMap = new Map();

            checkedBoxes.forEach(cb => {
                const item = cb.closest('.murid-picker-item');
                if (!item) return;
                const jKode = item.dataset.jenjang || 'umum';
                const jNama = item.dataset.jenjangNama || jKode;
                const kId = item.dataset.kelasId || 'tanpa_kelas';
                const kNama = item.dataset.kelasNama || 'Tanpa Rombel';
                jenjangMap.set(jKode, jNama);
                kelasMap.set(kId, kNama);
            });

            if (jenjangMap.size > 1) {
                const paketLabels = Array.from(jenjangMap.values()).join(' dan ');
                rombelErrMsg.textContent = 'Pembuatan jadwal bersamaan tidak boleh menggabungkan murid lintas jenjang paket (' + paketLabels + '). Pilih murid dalam jenjang paket yang sama.';
                rombelErrBox.classList.remove('d-none');
                return false;
            }

            if (!isGabungan && !isFlat && kelasMap.size > 1) {
                const rombelLabels = Array.from(kelasMap.values()).join(', ');
                rombelErrMsg.textContent = 'Pembuatan jadwal hanya dapat dilakukan untuk murid dalam 1 rombel/kelas yang sama (ditemukan perbedaan rombel: ' + rombelLabels + '). Pilih murid dari rombel yang sama atau gunakan Kategori SK Sesi Gabungan.';
                rombelErrBox.classList.remove('d-none');
                return false;
            }

            rombelErrBox.classList.add('d-none');
            return true;
        }

        function filterMuridList() {
            const filterEl = document.getElementById('pickerFilterRombel');
            const filterVal = filterEl ? filterEl.value : 'all';
            const searchEl = document.getElementById('pickerSearchMurid');
            const searchVal = searchEl ? (searchEl.value || '').trim().toLowerCase() : '';
            const items = document.querySelectorAll('.murid-picker-item');

            items.forEach(item => {
                const jenjang = item.dataset.jenjang || '';
                const kelasId = item.dataset.kelasId || '';
                const isBimbingan = item.dataset.isBimbingan === '1';
                const nama = item.dataset.nama || '';
                const absen = item.dataset.absen || '';

                // Cek filter rombel
                let matchRombel = false;
                if (filterVal === 'all') {
                    matchRombel = true;
                } else if (filterVal === 'bimbingan_saya') {
                    matchRombel = isBimbingan;
                } else if (filterVal.startsWith('kelas_')) {
                    const targetKelasId = filterVal.replace('kelas_', '');
                    matchRombel = (kelasId === targetKelasId);
                } else {
                    matchRombel = (jenjang === filterVal);
                }

                // Cek filter pencarian
                let matchSearch = true;
                if (searchVal !== '') {
                    matchSearch = nama.includes(searchVal) || absen.includes(searchVal);
                }

                if (matchRombel && matchSearch) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function selectAllVisibleMurid(status) {
            const items = document.querySelectorAll('.murid-picker-item');
            items.forEach(item => {
                if (item.style.display !== 'none') {
                    const cb = item.querySelector('.murid-picker-checkbox');
                    if (cb) {
                        cb.checked = status;
                        if (status) {
                            item.classList.add('is-checked');
                        } else {
                            item.classList.remove('is-checked');
                        }
                    }
                }
            });
            updateMuridCounter();
        }

        function validateMuridSelection(e) {
            const checkedCount = document.querySelectorAll('.murid-picker-checkbox:checked').length;
            const errEl = document.getElementById('muridPickerError');
            if (checkedCount === 0) {
                if (e) {
                    e.preventDefault();
                }
                if (errEl) {
                    errEl.classList.remove('d-none');
                }
                const container = document.getElementById('muridPickerContainer');
                if (container) {
                    container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return false;
            }
            if (errEl) {
                errEl.classList.add('d-none');
            }
            if (!checkMuridRombelConsistency()) {
                if (e) {
                    e.preventDefault();
                }
                const rombelErrBox = document.getElementById('muridPickerRombelError');
                if (rombelErrBox) {
                    rombelErrBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return false;
            }
            return true;
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateMuridCounter();
        });
        updateMuridCounter();
    </script>

    {{-- ── MODAL IMPORT JADWAL SESI EXCEL ── --}}
    <div id="importJadwalModal" class="navDrawerBackdrop" onclick="if(event.target===this) tutupModalImportJadwal()">
        <div class="navDrawerSheet navDrawerSheetForm max-w-md mx-auto" onclick="event.stopPropagation()">
            <div class="navDrawerHandle"></div>

            <div class="navDrawerHeader">
                <div class="navDrawerTitleWrap">
                    <div class="navDrawerSub">Format Spreadsheet • Excel / CSV</div>
                    <h3 class="navDrawerTitle">Import Jadwal Sesi Mengajar</h3>
                </div>
                <button type="button" class="navDrawerCloseBtn" onclick="tutupModalImportJadwal()" aria-label="Tutup">
                    <ion-icon name="close-outline"></ion-icon>
                </button>
            </div>

            <form method="POST" action="{{ route('tutor.jadwal.import') }}" enctype="multipart/form-data" class="navDrawerForm">
                @csrf

                <div class="navDrawerScrollBody">
                    <div class="info-callout-box mb-3">
                        <div class="info-callout-title">
                            <ion-icon name="information-circle-outline"></ion-icon>
                            <span>Informasi Unggah Jadwal Sesi</span>
                        </div>
                        <div class="text-xs text-muted mt-1 leading-relaxed">
                            Unggah berkas jadwal KBM yang diekspor dari sistem lain (untuk satu bulan atau lebih). Sesi yang diimpor otomatis masuk ke kalender, terhubung ke kamera presensi, dan <strong>tetap bisa di-reschedule</strong> kapan saja.
                        </div>
                    </div>

                    <div class="import-template-banner mb-3">
                        <div class="import-template-info">
                            <div class="import-template-icon">
                                <ion-icon name="cloud-download-outline"></ion-icon>
                            </div>
                            <div class="import-template-texts">
                                <div class="import-template-title font-semibold text-xs">Gunakan Template Format Excel</div>
                                <div class="import-template-desc text-xs text-muted">Unduh format resmi untuk memastikan data tanggal, jam, dan murid terbaca tepat.</div>
                            </div>
                        </div>
                        <a href="{{ route('tutor.jadwal.template') }}" class="btn-download-template mt-2 inline-flex items-center gap-1 text-xs"
                            title="Download Template Jadwal Sesi">
                            <ion-icon name="download-outline"></ion-icon> Unduh Template (.xlsx)
                        </a>
                    </div>

                    @if ($errors->has('file_excel'))
                        <div class="mb-3 p-3 rounded-xl bg-danger-subtle border border-danger text-danger text-xs">
                            <div class="font-bold d-flex items-center gap-1 mb-1">
                                <ion-icon name="alert-circle-outline"></ion-icon> Periksa kembali berkas yang diunggah:
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->get('file_excel') as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="modal-section-card mb-3">
                        <div class="modal-section-header">
                            <ion-icon name="document-attach-outline"></ion-icon>
                            <span>Pilih Berkas Spreadsheet</span>
                        </div>

                        <div class="fileUploadBox">
                            <input type="file" name="file_excel" id="jadwalSesiFileInput" accept=".xlsx,.xls,.csv" required
                                onchange="handleExcelFileSelected(this, 'jadwalSesiFileFeedback')">
                            <div class="fileUploadIcon">
                                <ion-icon name="cloud-upload-outline"></ion-icon>
                            </div>
                            <div class="fileUploadText">Pilih atau seret berkas Excel ke sini</div>
                            <div class="fileUploadSubtext">
                                <span class="fileUploadInfoPill"><ion-icon name="document-text-outline"></ion-icon> .XLSX, .XLS, .CSV</span>
                                <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 5 MB</span>
                            </div>
                        </div>
                        <div id="jadwalSesiFileFeedback" class="fileUploadFeedback"></div>
                    </div>

                    <div class="p-3 rounded-xl border border-blue bg-blue-subtle text-xs" style="color: var(--blue);">
                        <div class="d-flex items-center gap-1 font-semibold mb-1">
                            <ion-icon name="information-circle-outline" style="font-size: 16px;"></ion-icon>
                            <span>Petunjuk Fleksibilitas</span>
                        </div>
                        <ul class="m-0 ps-3 leading-relaxed">
                            <li>Jadwal KBM 1 bulan atau lebih akan tercatat dengan status <strong>Terjadwal</strong>.</li>
                            <li>Sesi otomatis muncul di halaman presensi kamera saat tanggal sesi tiba.</li>
                            <li>Jika jadwal berubah, Anda dapat melakukan <strong>Reschedule</strong> langsung dari kalender.</li>
                        </ul>
                    </div>
                </div>

                {{-- ── DOCKED STICKY ACTION FOOTER ── --}}
                <div class="navDrawerStickyFooter">
                    <button type="button" onclick="tutupModalImportJadwal()" class="btnOutline">Batal</button>
                    <button type="submit" class="profileBtnPrimary flex-1 justify-center">
                        <ion-icon name="cloud-upload-outline"></ion-icon> Unggah &amp; Impor Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection