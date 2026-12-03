@extends('layouts.presensi')

@section('title', 'Slip Gaji Digital - PKBM Pikat')

@php
    $user = auth()->user();
    $displayName = (string) (($user->nama_lengkap ?? $user->name) ?? 'Tutor');
@endphp

@push('topbar')
    @include('layouts.components.navigasi_atas', [
        'titleName' => 'Slip Gaji Digital',
        'subTitle' => $displayName . ' • Honorarium Sesi',
        'dashRoute' => route('tutor.dashboard'),
        'backRoute' => route('tutor.dashboard'),
    ])
@endpush

@section('content')

    <div class="tutor-payroll-container">

        {{-- ── Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">HONORARIUM &amp; PENGGAJIAN</div>
                    <h1 class="laporanHeaderTitle">Slip Gaji Digital Tutor</h1>
                    <div class="laporanHeaderSub">Periode: {{ strtoupper($payroll['periode_label']) }}</div>
                    <p class="laporanHeaderDesc">Rincian honorarium mengajar terverifikasi, akumulasi jam KBM, dan
                        pengunduhan berkas slip resmi.</p>
                </div>
                <div class="laporanHeaderActions">
                    @if($isPublished ?? false)
                        <a href="{{ route('tutor.payroll.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                            class="profileBtnPrimary btn-action-primary" target="_blank">
                            <ion-icon name="download-outline"></ion-icon> Cetak Slip PDF
                        </a>
                    @else
                        <span class="app-badge badge-reguler">Belum diverifikasi</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Filter Month & Year ── --}}
        <form method="GET" action="{{ route('tutor.payroll.index') }}" class="filter-box">
            <div class="flex-1 min-w-120">
                <select name="bulan" onchange="this.form.submit()"
                    class="formControl w-full text-md rounded-md font-semibold px-3 py-2">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex-1 min-w-100">
                <select name="tahun" onchange="this.form.submit()"
                    class="formControl w-full text-md rounded-md font-semibold px-3 py-2">
                    @foreach($tahunOptions as $y)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            @if($isPublished ?? false)
                <div>
                    <a href="{{ route('tutor.payroll.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="profileBtnPrimary btn-action-primary" target="_blank">
                        <ion-icon name="download-outline" class="icon-sm"></ion-icon> Cetak PDF
                    </a>
                </div>
            @endif
        </form>

        {{-- ── Hero Take Home Pay Card ── --}}
        <div class="hero-slip-card">
            <div class="hero-slip-badge">
                PERIODE {{ strtoupper($payroll['periode_label']) }}
            </div>
            <div class="hero-slip-amount">
                {{ $payroll['formatted_total_honor_bersih'] ?? $payroll['formatted_total_honor'] }}
            </div>
            @if(isset($payroll['subtotal_lembur']) && $payroll['subtotal_lembur'] > 0)
                <div style="font-size: 0.85rem; opacity: 0.9; margin-top: -6px; margin-bottom: 12px;">
                    KBM: {{ $payroll['formatted_subtotal_kbm'] }} &bull; Lembur/Rapat: {{ $payroll['formatted_subtotal_lembur'] }}
                </div>
            @endif

            <div class="hero-metrics-grid">
                <div class="hm-item">
                    <div class="val">{{ $payroll['total_jam'] }} Jam</div>
                    <div class="lbl">Total Mengajar</div>
                </div>
                <div class="hm-item">
                    <div class="val">{{ $payroll['total_sesi_hadir'] }} Sesi</div>
                    <div class="lbl">Hadir Valid</div>
                </div>
                <div class="hm-item">
                    <div class="val">{{ $payroll['total_izin_sakit'] }} Hari</div>
                    <div class="lbl">Izin / Sakit</div>
                </div>
            </div>
        </div>

        {{-- ── Rincian Per Murid ── --}}
        <div class="section-card">
            <h4 class="section-card-title">
                <ion-icon name="school-outline" class="text-primary"></ion-icon>
                Rincian Honorarium Per Murid
            </h4>

            @forelse($payroll['murid_summary'] ?? ($payroll['siswa_summary'] ?? []) as $s)
                <div class="student-item-row">
                    <div>
                        <div class="sir-name d-flex items-center gap-1">
                            <span>{{ $s['nama_murid'] ?? ($s['nama_siswa'] ?? 'Murid') }}</span>
                            @if($s['is_abk'] ?? false)
                                <span class="app-badge badge-abk">ABK</span>
                            @endif
                        </div>
                        <div class="sir-sub">
                            {{ $s['total_sesi'] }} pertemuan ({{ $s['total_jam'] }} jam mengajar)
                            @if(!empty($s['is_flat_pertemuan']))
                                • <span class="text-primary font-semibold">{{ $s['is_abk_label'] ?? 'Flat Pertemuan' }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="sir-price">
                        {{ $s['formatted_subtotal'] }}
                    </div>
                </div>
            @empty
                <div class="tableEmptyCard">
                    <div class="tableEmptyIconWrap emerald">
                        <ion-icon name="wallet-outline" class="tableEmptyIcon"></ion-icon>
                    </div>
                    <div class="tableEmptyTitle">Belum Ada Rincian Honorarium</div>
                    <div class="tableEmptyDesc">Belum ada rincian jam mengajar tervalidasi pada bulan ini.</div>
                </div>
            @endforelse
        </div>

        {{-- ── Rincian Lembur & Rapat ── --}}
        @if(count($payroll['lembur_items'] ?? []) > 0)
            <div class="section-card">
                <h4 class="section-card-title">
                    <ion-icon name="briefcase-outline" class="text-indigo-600"></ion-icon>
                    Rincian Lembur &amp; Rapat Terverifikasi
                </h4>

                @foreach($payroll['lembur_items'] as $lembur)
                    @php
                        $lmbTgl = is_array($lembur) ? ($lembur['tgl_presensi'] ?? null) : ($lembur->tgl_presensi ?? null);
                        $lmbJudul = is_array($lembur) ? ($lembur['judul_kegiatan'] ?? ($lembur['catatan'] ?? 'Lembur / Rapat')) : ($lembur->kegiatanLembur?->judul_kegiatan ?? ($lembur->catatan_kegiatan ?? 'Lembur / Rapat'));
                        $lmbKategori = is_array($lembur) ? ($lembur['kategori_nama'] ?? 'Lembur Mandiri') : ($lembur->kegiatanLembur?->kategoriLembur?->nama_kategori ?? 'Lembur Mandiri');
                        $lmbJamMasuk = is_array($lembur) ? ($lembur['jam_masuk'] ?? null) : ($lembur->jam_masuk ?? null);
                        $lmbJamKeluar = is_array($lembur) ? ($lembur['jam_keluar'] ?? null) : ($lembur->jam_keluar ?? null);
                        $lmbJamText = $lmbJamMasuk ? (substr((string) $lmbJamMasuk, 0, 5) . ($lmbJamKeluar ? ' - ' . substr((string) $lmbJamKeluar, 0, 5) : '')) : '1 Sesi';
                        $lmbNominal = is_array($lembur) ? ($lembur['nominal'] ?? 0) : ($lembur->nominal_honor_sesi ?? 0);
                    @endphp
                    <div class="session-item-row">
                        <div>
                            <div class="d-flex items-center gap-1">
                                <strong class="text-dark">{{ $lmbJudul }}</strong>
                            </div>
                            <span class="text-xs text-muted d-block mt-1">
                                {{ $lmbTgl ? \Carbon\Carbon::parse($lmbTgl)->translatedFormat('d M Y') : '-' }} •
                                {{ $lmbJamText }}
                            </span>
                            <span class="text-xs font-bold text-indigo-600">
                                {{ $lmbKategori }}
                            </span>
                        </div>
                        <div class="text-right">
                            <div class="font-extrabold text-success text-md">Rp. {{ number_format((float) $lmbNominal, 0, ',', '.') }}</div>
                            <span class="app-badge badge-reguler">Flat / Sesi</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- ── Log Ringkas Sesi Mengajar ── --}}
        @if(count($payroll['session_rows'] ?? []) > 0)
            <div class="section-card">
                <h4 class="section-card-title">
                    <ion-icon name="time-outline" class="text-success"></ion-icon>
                    Riwayat Sesi Mengajar
                </h4>

                @foreach($payroll['session_rows'] as $row)
                    <div class="session-item-row">
                        <div>
                            <div class="d-flex items-center gap-1">
                                <strong class="text-dark">{{ $row['nama_murid'] ?? ($row['nama_siswa'] ?? 'Murid') }}</strong>
                                @if($row['is_abk'] ?? false)
                                    <span class="app-badge badge-abk">ABK</span>
                                @endif
                            </div>
                            <span class="text-xs text-muted d-block mt-1">
                                {{ \Carbon\Carbon::parse($row['tgl_presensi'])->translatedFormat('d M Y') }} •
                                {{ $row['jam_mulai'] }} - {{ $row['jam_selesai'] }} ({{ $row['durasi_jam'] }} J)
                            </span>
                            <span class="text-xs font-bold text-primary">
                                {{ $row['kategori_nama'] ?? 'Tutorial Komunitas' }}
                            </span>
                        </div>
                        <div class="text-right">
                            <div class="font-extrabold text-success text-md">{{ $row['formatted_subtotal'] }}</div>
                            <span class="app-badge badge-reguler">
                                {{ $row['moda_label'] }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
@endsection