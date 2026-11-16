@extends('layouts.kepsek')

@section('title', 'Laporan Presensi & KBM - Kepala Sekolah')

@section('content')

    @php
        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        ];
    @endphp

    <div class="laporanPageWrapper">
        {{-- ── Header ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">LAPORAN OPERASIONAL AKADEMIK</div>
                    <h1 class="laporanHeaderTitle">Laporan Presensi &amp; KBM PKBM Pikat</h1>
                    <div class="laporanHeaderSub">
                        @if(($activeTab ?? 'harian') === 'harian')
                            Hari Operasional: {{ $harianData['tanggalLabel'] ?? '' }}
                        @else
                            Periode: {{ $namaBulan[$bulan] ?? 'Semua' }} {{ $tahun }}
                        @endif
                    </div>
                    <p class="laporanHeaderDesc">Monitoring log kehadiran harian lintas peran (Tutor, Murid, Pegawai, Magang) dan rekap kinerja bulanan tutor.</p>
                </div>
                <div class="laporanHeaderActions">
                    <a href="{{ route('kepsek.payroll.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="btnPayrollShortcut">
                        <ion-icon name="wallet-outline"></ion-icon>
                        <span>Buka Rekapitulasi Payroll ({{ $namaBulan[$bulan] ?? '' }})</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ── Navigasi Tab Laporan Kepala Sekolah ── --}}
        <div class="laporanNavTabsWrapper">
            <div class="laporanNavTabs">
                <a href="{{ route('kepsek.laporan', ['tab' => 'harian']) }}" class="laporanTabBtn {{ ($activeTab ?? 'harian') === 'harian' ? 'active' : '' }}">
                    <ion-icon name="today-outline"></ion-icon>
                    <span>Hari Operasional ({{ $harianData['hariNama'] ?? 'Hari Ini' }})</span>
                    <span class="tabBadge">{{ $harianData['totalSemua'] ?? 0 }}</span>
                </a>
                <a href="{{ route('kepsek.laporan', ['tab' => 'rekap', 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="laporanTabBtn {{ ($activeTab ?? 'harian') !== 'harian' ? 'active' : '' }}">
                    <ion-icon name="bar-chart-outline"></ion-icon>
                    <span>Rekap Bulanan Tutor</span>
                    <span class="tabBadge">{{ $totalTutorAktif }} Tutor</span>
                </a>
            </div>
        </div>

        @if(($activeTab ?? 'harian') === 'harian')
            {{-- ── Quick Role Filter Chips (Hari Operasional) ── --}}
            @php
                $curRoleHarian = request('role_harian', '');
            @endphp
            <div class="filterChipsBar">
                <a href="{{ route('kepsek.laporan', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => null])) }}"
                   class="filterChip {{ empty($curRoleHarian) ? 'active' : '' }}">
                    <ion-icon name="people-outline"></ion-icon>
                    <span>Semua Peran</span>
                    <span class="filterChipBadge">{{ $harianData['totalSemua'] ?? 0 }}</span>
                </a>
                <a href="{{ route('kepsek.laporan', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'tutor'])) }}"
                   class="filterChip {{ $curRoleHarian === 'tutor' ? 'active' : '' }}">
                    <ion-icon name="school-outline"></ion-icon>
                    <span>Tutor KBM</span>
                    <span class="filterChipBadge">{{ $harianData['totalTutor'] ?? 0 }}</span>
                </a>
                <a href="{{ route('kepsek.laporan', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'murid'])) }}"
                   class="filterChip {{ $curRoleHarian === 'murid' ? 'active' : '' }}">
                    <ion-icon name="person-outline"></ion-icon>
                    <span>Murid Mandiri</span>
                    <span class="filterChipBadge">{{ $harianData['totalMurid'] ?? 0 }}</span>
                </a>
                <a href="{{ route('kepsek.laporan', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'pegawai'])) }}"
                   class="filterChip {{ $curRoleHarian === 'pegawai' ? 'active' : '' }}">
                    <ion-icon name="briefcase-outline"></ion-icon>
                    <span>Pegawai &amp; Pimpinan</span>
                    <span class="filterChipBadge">{{ $harianData['totalPegawai'] ?? 0 }}</span>
                </a>
                <a href="{{ route('kepsek.laporan', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'magang'])) }}"
                   class="filterChip {{ $curRoleHarian === 'magang' ? 'active' : '' }}">
                    <ion-icon name="id-card-outline"></ion-icon>
                    <span>Mahasiswa Magang</span>
                    <span class="filterChipBadge">{{ $harianData['totalMagang'] ?? 0 }}</span>
                </a>
            </div>

            {{-- ── Filter Card Hari Operasional ── --}}
            <div class="laporanFilterCard">
                <div class="laporanFilterHeaderMobile">
                    <div class="filterMobileSummary">
                        <span class="filterMobileIcon"><ion-icon name="today-outline"></ion-icon></span>
                        <div class="filterMobileTexts">
                            <span class="filterMobileTitle">Filter Hari Operasional</span>
                            <span class="filterMobileSub">{{ $harianData['tanggalLabel'] ?? '' }}</span>
                        </div>
                    </div>
                    <button type="button" class="btnToggleFilterMobile" id="btnToggleKepsekFilter" aria-expanded="false">
                        <span class="filterToggleText" id="kepsekFilterToggleText">Buka Filter</span>
                        <ion-icon name="chevron-down-outline" class="filterToggleIcon" id="kepsekFilterToggleIcon"></ion-icon>
                    </button>
                </div>
                <form method="GET" action="{{ route('kepsek.laporan') }}" class="laporanFilterFormBody" id="kepsekFilterForm">
                    <input type="hidden" name="tab" value="harian">
                    <div class="laporanFilterGrid">
                        <div class="filterField">
                            <label class="filterFieldLabel">Tanggal Operasional</label>
                            <input type="date" name="tanggal_operasional" value="{{ $harianData['tanggal'] ?? \Carbon\Carbon::now('Asia/Jakarta')->toDateString() }}" class="profileInput" onchange="this.form.submit()">
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Kategori Peran</label>
                            <select name="role_harian" class="filterSelect" onchange="this.form.submit()">
                                <option value="">Semua Peran ({{ $harianData['totalSemua'] ?? 0 }})</option>
                                <option value="tutor" {{ $curRoleHarian === 'tutor' ? 'selected' : '' }}>Tutor KBM ({{ $harianData['totalTutor'] ?? 0 }})</option>
                                <option value="murid" {{ $curRoleHarian === 'murid' ? 'selected' : '' }}>Murid Mandiri ({{ $harianData['totalMurid'] ?? 0 }})</option>
                                <option value="pegawai" {{ $curRoleHarian === 'pegawai' ? 'selected' : '' }}>Pegawai &amp; Pimpinan ({{ $harianData['totalPegawai'] ?? 0 }})</option>
                                <option value="magang" {{ $curRoleHarian === 'magang' ? 'selected' : '' }}>Mahasiswa Magang ({{ $harianData['totalMagang'] ?? 0 }})</option>
                            </select>
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Status Presensi</label>
                            <select name="status_harian" class="filterSelect" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="selesai" {{ request('status_harian') === 'selesai' ? 'selected' : '' }}>Hadir / Selesai</option>
                                <option value="proses" {{ request('status_harian') === 'proses' ? 'selected' : '' }}>Sedang Berjalan / Mengajar</option>
                                <option value="izin" {{ request('status_harian') === 'izin' ? 'selected' : '' }}>Izin / Sakit</option>
                            </select>
                        </div>
                        <div class="filter-actions-full">
                            <button type="submit" class="btn-filter-primary">
                                <ion-icon name="search-outline"></ion-icon> Tampilkan
                            </button>
                            <a href="{{ route('kepsek.laporan.pdf', ['tab' => 'harian', 'tanggal_operasional' => $harianData['tanggal'] ?? '', 'role_harian' => $curRoleHarian, 'status_harian' => request('status_harian')]) }}"
                                class="btn-filter-danger" target="_blank">
                                <ion-icon name="download-outline"></ion-icon> Ekspor PDF Harian
                            </a>
                            <a href="{{ route('kepsek.laporan', ['tab' => 'harian']) }}" class="btn-filter-reset">
                                Hari Ini ({{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd') }})
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            {{-- ── Summary Stats Hari Operasional ── --}}
            <div class="statRow">
                <div class="statCard">
                    <div class="statNum green">{{ $harianData['totalTutor'] ?? 0 }}</div>
                    <div class="statLabel">Tutor KBM Hadir</div>
                </div>
                <div class="statCard">
                    <div class="statNum blue">{{ $harianData['totalMurid'] ?? 0 }}</div>
                    <div class="statLabel">Murid Mandiri</div>
                </div>
                <div class="statCard">
                    <div class="statNum purple">{{ ($harianData['totalPegawai'] ?? 0) + ($harianData['totalMagang'] ?? 0) }}</div>
                    <div class="statLabel">Pegawai &amp; Magang</div>
                </div>
            </div>

            <div class="sectionRow flex-between flex-wrap gap-2">
                <div>
                    <h2>Daftar Pengguna Sudah Presensi — Hari {{ $harianData['hariNama'] ?? '' }}</h2>
                    <div class="text-xs text-muted">
                        Hari Operasional: <b>{{ $harianData['tanggalLabel'] ?? '' }}</b>
                    </div>
                </div>
                <span class="badgeCount">{{ ($harianData['records'] ?? collect())->count() }} Pengguna</span>
            </div>

            {{-- Desktop Table Hari Operasional (Kepsek) --}}
            <div class="table-responsive-desktop">
                <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                    <table class="laporanTable">
                        <thead>
                            <tr>
                                <th class="table-col-num">NO</th>
                                <th>NAMA PENGGUNA</th>
                                <th>PERAN</th>
                                <th>RINCIAN AKTIVITAS / KELAS / INSTANSI</th>
                                <th>MODA &amp; TITIK LOKASI</th>
                                <th>MASUK - PULANG</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($harianData['records'] ?? collect()) as $index => $row)
                                <tr>
                                    <td class="p-3 font-bold text-muted">{{ $index + 1 }}</td>
                                    <td class="font-bold text-dark">{{ $row->nama }}</td>
                                    <td>
                                        <span class="badge text-xs font-bold {{ $row->role_badge_class }}">
                                            {{ $row->role_label }}
                                        </span>
                                    </td>
                                    <td class="font-semibold text-dark">{{ $row->sub_info }}</td>
                                    <td>
                                        <div class="font-semibold text-dark">{{ $row->moda_info }}</div>
                                        <div class="text-xs text-muted">{{ $row->titik_nama }}</div>
                                    </td>
                                    <td class="white-space-nowrap font-bold">
                                        <span class="text-success">{{ $row->jam_masuk }}</span> &bull; <span class="text-primary">{{ $row->jam_pulang }}</span>
                                    </td>
                                    <td>
                                        <span class="badge text-xs font-bold {{ $row->status_badge_class }}">
                                            {{ $row->status_label }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="today-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Presensi Hari {{ $harianData['hariNama'] ?? 'Ini' }}</div>
                                            <div class="tableEmptyDesc">Belum ada pengguna yang tercatat melakukan presensi pada {{ $harianData['tanggalLabel'] ?? 'hari ini' }}.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Card List Hari Operasional (Kepsek) --}}
            <div class="mobile-card-list">
                @forelse(($harianData['records'] ?? collect()) as $row)
                    <div class="data-mobile-card">
                        <div class="dmc-header">
                            <div>
                                <h3 class="dmc-title">{{ $row->nama }}</h3>
                                <div class="dmc-subtitle">{{ $row->sub_info }}</div>
                            </div>
                            <span class="badge text-xs font-bold {{ $row->role_badge_class }}">
                                {{ $row->role_label }}
                            </span>
                        </div>
                        <div class="dmc-grid">
                            <div class="dmc-field">
                                <div class="dmc-label">Masuk &bull; Pulang</div>
                                <div class="dmc-value font-bold">
                                    <span class="text-success">{{ $row->jam_masuk }}</span> &bull; <span class="text-primary">{{ $row->jam_pulang }}</span>
                                </div>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Status &amp; Lokasi</div>
                                <div class="dmc-value">
                                    <span class="badge text-xs font-bold {{ $row->status_badge_class }}">
                                        {{ $row->status_label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap"><ion-icon name="today-outline"></ion-icon></div>
                        <div class="tableEmptyTitle">Belum Ada Presensi Hari {{ $harianData['hariNama'] ?? 'Ini' }}</div>
                        <div class="tableEmptyDesc">Belum ada rekaman kehadiran pada {{ $harianData['tanggalLabel'] ?? 'hari ini' }}.</div>
                    </div>
                @endforelse
            </div>
        @else
        {{-- Quick Filter Chips Bar --}}
        @php
            $currentMonth = \Carbon\Carbon::now('Asia/Jakarta')->month;
            $currentYear = \Carbon\Carbon::now('Asia/Jakarta')->year;
            $prev1 = \Carbon\Carbon::now('Asia/Jakarta')->subMonth();
            $prev2 = \Carbon\Carbon::now('Asia/Jakarta')->subMonths(2);
        @endphp
        <div class="filterChipsBar">
            <a href="{{ route('kepsek.laporan', array_merge(request()->except(['bulan', 'tahun']), ['tab' => 'rekap', 'bulan' => $currentMonth, 'tahun' => $currentYear])) }}"
               class="filterChip {{ ($bulan == $currentMonth && $tahun == $currentYear) ? 'active' : '' }}">
                <ion-icon name="calendar-outline"></ion-icon>
                <span>Bulan Ini ({{ $namaBulan[$currentMonth] ?? '' }})</span>
            </a>
            <a href="{{ route('kepsek.laporan', array_merge(request()->except(['bulan', 'tahun']), ['tab' => 'rekap', 'bulan' => $prev1->month, 'tahun' => $prev1->year])) }}"
               class="filterChip {{ ($bulan == $prev1->month && $tahun == $prev1->year) ? 'active' : '' }}">
                <ion-icon name="time-outline"></ion-icon>
                <span>Bulan Lalu ({{ $namaBulan[$prev1->month] ?? '' }})</span>
            </a>
            <a href="{{ route('kepsek.laporan', array_merge(request()->except(['bulan', 'tahun']), ['tab' => 'rekap', 'bulan' => $prev2->month, 'tahun' => $prev2->year])) }}"
               class="filterChip {{ ($bulan == $prev2->month && $tahun == $prev2->year) ? 'active' : '' }}">
                <ion-icon name="calendar-number-outline"></ion-icon>
                <span>{{ $namaBulan[$prev2->month] ?? '' }} {{ $prev2->year }}</span>
            </a>
        </div>

        {{-- ── Filter Card ── --}}
        <div class="laporanFilterCard">
            <div class="laporanFilterHeaderMobile">
                <div class="filterMobileSummary">
                    <span class="filterMobileIcon"><ion-icon name="filter-outline"></ion-icon></span>
                    <div class="filterMobileTexts">
                        <span class="filterMobileTitle">Parameter &amp; Filter Laporan</span>
                        <span class="filterMobileSub">{{ $namaBulan[$bulan] ?? 'Semua' }} {{ $tahun }}</span>
                    </div>
                </div>
                <button type="button" class="btnToggleFilterMobile" id="btnToggleKepsekFilter" aria-expanded="false">
                    <span class="filterToggleText" id="kepsekFilterToggleText">Buka Filter</span>
                    <ion-icon name="chevron-down-outline" class="filterToggleIcon" id="kepsekFilterToggleIcon"></ion-icon>
                </button>
            </div>
            <form method="GET" action="{{ route('kepsek.laporan') }}" class="laporanFilterFormBody" id="kepsekFilterForm">
                <input type="hidden" name="tab" value="rekap">
                <div class="laporanFilterGrid">
                    <div class="filterField">
                        <label class="filterFieldLabel">Bulan</label>
                        <select name="bulan" class="filterSelect" aria-label="Pilih Bulan">
                            @foreach($namaBulan as $num => $label)
                                <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Tahun</label>
                        <select name="tahun" class="filterSelect" aria-label="Pilih Tahun">
                            @foreach($tahunOptions as $y)
                                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Tutor</label>
                        <select name="tutor_id" class="filterSelect" aria-label="Pilih Tutor">
                            <option value="">Semua Tutor</option>
                            @foreach($allTutors as $t_item)
                                <option value="{{ $t_item->id }}" {{ $tutorId == $t_item->id ? 'selected' : '' }}>
                                    {{ $t_item->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Murid</label>
                        <select name="siswa_id" class="filterSelect" aria-label="Pilih Murid">
                            <option value="">Semua Murid</option>
                            @foreach($allSiswas as $s_item)
                                <option value="{{ $s_item->id }}" {{ $siswaId == $s_item->id ? 'selected' : '' }}>
                                    {{ $s_item->nama_murid ?? $s_item->nama_siswa }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-actions-full">
                        <button type="submit" class="btn-filter-primary">
                            <ion-icon name="search-outline"></ion-icon> Filter Data
                        </button>
                        @if($rekapTutor->count() > 0)
                            <a href="{{ route('kepsek.laporan.pdf', ['bulan' => $bulan, 'tahun' => $tahun, 'tutor_id' => $tutorId, 'siswa_id' => $siswaId]) }}"
                                class="btn-filter-danger" target="_blank">
                                <ion-icon name="download-outline"></ion-icon> Ekspor PDF
                            </a>
                        @endif
                        <a href="{{ route('kepsek.laporan', ['tab' => 'rekap']) }}" class="btn-filter-reset">
                            Reset
                        </a>

                        @php
                            $hasActiveKepsekFilters = request()->filled('tutor_id') || request()->filled('siswa_id') || ($bulan != $currentMonth || $tahun != $currentYear);
                        @endphp
                        @if($hasActiveKepsekFilters)
                            <div class="activeFilterWrap">
                                <span class="activeFilterLead"><ion-icon name="funnel-outline"></ion-icon> Filter Aktif:</span>
                                <span class="activeFilterTag">Periode: {{ $namaBulan[$bulan] ?? '' }} {{ $tahun }}</span>
                                @if(request()->filled('tutor_id'))
                                    @php $selTut = $allTutors->firstWhere('id', request('tutor_id')); @endphp
                                    @if($selTut)
                                        <span class="activeFilterTag">Tutor: {{ $selTut->nama_lengkap }}</span>
                                    @endif
                                @endif
                                @if(request()->filled('siswa_id'))
                                    @php $selSis = $allSiswas->firstWhere('id', request('siswa_id')); @endphp
                                    @if($selSis)
                                        <span class="activeFilterTag">Murid: {{ $selSis->nama_murid ?? $selSis->nama_siswa }}</span>
                                    @endif
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        {{-- ── Summary Stats ── --}}
        <div class="statRow">
            <div class="statCard">
                <div class="statNum blue">{{ $totalHadir }}</div>
                <div class="statLabel">Total Sesi Hadir</div>
            </div>
            <div class="statCard">
                <div class="statNum purple">{{ $totalSesi }}</div>
                <div class="statLabel">Total Sesi Terjadwal</div>
            </div>
            <div class="statCard">
                <div class="statNum green">{{ $totalTutorAktif }}</div>
                <div class="statLabel">Tutor Aktif Mengajar</div>
            </div>
        </div>

        {{-- ── Rekapitulasi Per Tutor ── --}}
        <div class="sectionRow">
            <h2>Rekapitulasi Kinerja Tutor</h2>
            <span class="badgeCount">{{ $totalTutorAktif }} Tutor Aktif</span>
        </div>

        <div class="tutorList">
            @forelse($rekapTutor as $rekap)
                @php
                    $pct = $rekap['pct_hadir'];
                    $fillClass = $pct >= 80 ? 'high' : ($pct >= 50 ? 'mid' : 'low');
                    $tutor = $rekap['tutor'];
                    $initials = strtoupper(substr($tutor->nama_lengkap ?? 'TU', 0, 2));
                @endphp
                <div class="tutorCard">
                    <div class="tutorCardTop">
                        <div class="tutorAvatarGroup">
                            <div class="tutorAvatar">{{ $initials }}</div>
                            <div class="tutorInfo">
                                <div class="tutorName">{{ $tutor->nama_lengkap }}</div>
                                <div class="tutorJabatan">{{ $tutor->jabatan ?: 'Tutor PKBM' }}</div>
                            </div>
                        </div>
                        <div class="tutorJamBox">
                            <div class="tutorJamNum">
                                {{ $rekap['jam_mengajar'] > 0 ? $rekap['jam_mengajar'] . ' Jam' : $rekap['hadir'] . ' Kali' }}</div>
                            <div class="tutorJamLabel">{{ $rekap['jam_mengajar'] > 0 ? 'Total Mengajar' : 'Total Hadir' }}</div>
                        </div>
                    </div>

                    <div class="progressRow">
                        <div class="progressMeta">
                            <span class="progressLabel">Tingkat Kehadiran ({{ $rekap['hadir'] }}/{{ $rekap['total_sesi'] }}
                                Sesi)</span>
                            <span class="progressVal">{{ $pct }}%</span>
                        </div>
                        <div class="progressTrack">
                            <div class="progressFill {{ $fillClass }}" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state-standard">
                    <ion-icon name="document-text-outline" class="empty-icon"></ion-icon>
                    <div class="empty-title">Belum Ada Rekapitulasi</div>
                    <div class="empty-desc">Tidak ada data presensi atau sesi KBM untuk filter periode yang dipilih.</div>
                </div>
            @endforelse
        </div>

        {{-- ── Unduh PDF ── --}}
        @if($rekapTutor->count() > 0)
            <div class="ctaArea">
                <a href="{{ route('kepsek.laporan.pdf', ['bulan' => $bulan, 'tahun' => $tahun, 'tutor_id' => $tutorId, 'siswa_id' => $siswaId]) }}"
                    class="ctaBtn" id="btnUnduhPdf" target="_blank">
                    <ion-icon name="download-outline"></ion-icon>
                    UNDUH DOKUMEN LAPORAN LENGKAP (PDF)
                </a>
            </div>
        @endif
        @endif
    </div>


@endsection