@extends('layouts.admin')

@section('title', 'Pusat Laporan & Rekapitulasi Presensi Terpadu - Admin')

@section('content')

    <div class="laporanPageWrapper">
        {{-- ── Header Laporan ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">PUSAT REKAPITULASI &amp; AUDIT OPERASIONAL</div>
                    <div class="laporanHeaderTitle">Pusat Laporan Presensi Terpadu PKBM Pikat</div>
                    <div class="laporanHeaderSub">
                        Periode: <b>{{ \Carbon\Carbon::parse($inputStartDate)->translatedFormat('d F Y') }}</b> s/d
                        <b>{{ \Carbon\Carbon::parse($inputEndDate)->translatedFormat('d F Y') }}</b>
                    </div>
                    <p class="laporanHeaderDesc">
                        Monitoring terintegrasi kehadiran 4 entitas: Tutor (KBM &amp; Honor SK), Presensi Mandiri Murid, Pegawai &amp; Manajemen, Mahasiswa Magang (PKL), Log Perizinan, serta Buku Induk Presensi Bulanan.
                    </p>
                </div>
                <div class="laporanHeaderActions">
                    <a href="{{ route('admin.payroll.index') }}" class="btnPayrollShortcut">
                        <ion-icon name="wallet-outline"></ion-icon>
                        <span>Rekap Payroll &amp; SK</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ── Summary Analytics KPI Cards ── --}}
        <div class="statRow">
            <div class="statCard">
                <div class="statNum green">{{ $tutorData['totalHadir'] }}</div>
                <div class="statLabel">Sesi KBM Tutor Hadir</div>
                <div class="statSub">{{ $tutorData['totalJamKbm'] }} Jam Efektif KBM</div>
            </div>
            <div class="statCard">
                <div class="statNum blue">{{ ($muridData ?? $siswaData)['totalHadir'] }}</div>
                <div class="statLabel">Presensi Murid Hadir</div>
                <div class="statSub">{{ ($muridData ?? $siswaData)['totalTerlambat'] }} Terlambat Masuk</div>
            </div>
            <div class="statCard">
                <div class="statNum purple">{{ $pegawaiData['totalHadir'] + $magangData['totalHadir'] }}</div>
                <div class="statLabel">Pegawai &amp; Magang Hadir</div>
                <div class="statSub">{{ $pegawaiData['totalPresensi'] }} Staf &bull; {{ $magangData['totalPresensi'] }} PKL</div>
            </div>
            <div class="statCard">
                <div class="statNum red">{{ $perizinanData['totalIzinSakit'] + $perizinanData['totalLupaLapor'] + ($perizinanData['totalManualIzin'] ?? 0) }}</div>
                <div class="statLabel">Izin / Lupa Lapor</div>
                <div class="statSub">{{ $perizinanData['totalPending'] }} Menunggu Approval</div>
            </div>
        </div>

        {{-- ── Navigasi 7 Tab Multi-Entitas & Hari Operasional (Data-First di Atas) ── --}}
        <div class="laporanNavTabsWrapper">
            <div class="laporanNavTabs">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'harian']) }}" class="laporanTabBtn {{ $activeTab === 'harian' ? 'active' : '' }}">
                    <ion-icon name="today-outline"></ion-icon>
                    <span>Hari Operasional ({{ $harianData['hariNama'] ?? 'Hari Ini' }})</span>
                    <span class="tabBadge">{{ $harianData['totalSemua'] ?? 0 }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'tutor']) }}" class="laporanTabBtn {{ $activeTab === 'tutor' ? 'active' : '' }}">
                    <ion-icon name="school-outline"></ion-icon>
                    <span>Presensi Tutor</span>
                    <span class="tabBadge">{{ $tutorData['totalSesi'] }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'murid']) }}" class="laporanTabBtn {{ in_array($activeTab, ['murid', 'siswa']) ? 'active' : '' }}">
                    <ion-icon name="person-outline"></ion-icon>
                    <span>Presensi Mandiri Murid</span>
                    <span class="tabBadge">{{ ($muridData ?? $siswaData)['totalPresensi'] }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'pegawai']) }}" class="laporanTabBtn {{ $activeTab === 'pegawai' ? 'active' : '' }}">
                    <ion-icon name="briefcase-outline"></ion-icon>
                    <span>Pegawai &amp; Pimpinan</span>
                    <span class="tabBadge">{{ $pegawaiData['totalPresensi'] }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'magang']) }}" class="laporanTabBtn {{ $activeTab === 'magang' ? 'active' : '' }}">
                    <ion-icon name="id-card-outline"></ion-icon>
                    <span>Mahasiswa Magang</span>
                    <span class="tabBadge">{{ $magangData['totalPresensi'] }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'perizinan']) }}" class="laporanTabBtn {{ $activeTab === 'perizinan' ? 'active' : '' }}">
                    <ion-icon name="document-text-outline"></ion-icon>
                    <span>Perizinan &amp; Lupa Lapor</span>
                    <span class="tabBadge">{{ $perizinanData['totalIzinSakit'] + $perizinanData['totalLupaLapor'] + ($perizinanData['totalManualIzin'] ?? 0) }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'matriks']) }}" class="laporanTabBtn {{ $activeTab === 'matriks' ? 'active' : '' }}">
                    <ion-icon name="grid-outline"></ion-icon>
                    <span>Matriks Buku Induk (1–31)</span>
                    <span class="tabBadge">{{ $matriksData['totalSiswa'] }} Murid</span>
                </a>
            </div>
        </div>

        {{-- ── Panel Grafik Analisis Kontekstual (Collapsible, Default Tertutup agar Fokus Data) ── --}}
        @php
            $chartSubtitle = match (true) {
                $activeTab === 'tutor' => 'Tren Sesi KBM & Komposisi Moda Belajar',
                in_array($activeTab, ['murid', 'siswa', 'matriks']) => 'Tren Presensi Murid Mandiri & Komposisi Status',
                in_array($activeTab, ['pegawai', 'magang']) => 'Tren Kehadiran Pegawai/Magang & Komposisi Status',
                $activeTab === 'perizinan' => 'Status Verifikasi Perizinan & Komposisi Kehadiran',
                default => 'Komposisi Status 4 Entitas & Tren Kehadiran Tutor',
            };
        @endphp
        <div class="laporanAnalyticsCollapse" id="laporanChartsPanel">
            <div class="laporanAnalyticsToggleBar">
                <div class="laporanAnalyticsMeta">
                    <span class="laporanAnalyticsIcon">
                        <ion-icon name="bar-chart-outline"></ion-icon>
                    </span>
                    <div class="laporanAnalyticsTexts">
                        <div class="laporanAnalyticsTitle">Grafik Analisis Kehadiran</div>
                        <div class="laporanAnalyticsSub">{{ $chartSubtitle }}</div>
                    </div>
                </div>
                <button type="button" id="btnToggleLaporanCharts" class="laporanAnalyticsToggleBtn" aria-expanded="false" aria-controls="laporanChartsBody">
                    <ion-icon name="stats-chart-outline"></ion-icon>
                    <span id="laporanChartsToggleText">Tampilkan Grafik</span>
                    <ion-icon name="chevron-down-outline" id="laporanChartsToggleIcon"></ion-icon>
                </button>
            </div>

            <div id="laporanChartsBody" class="laporanAnalyticsBody" hidden>
                <div class="chartContainer laporanChartsGridContextual">
                    @if($activeTab === 'tutor')
                        <div class="chartCard">
                            <div class="chartTitle">Tren Kehadiran Tutor (Sesi KBM)</div>
                            <div class="chartWrapper"><canvas id="tutorTrendChart"></canvas></div>
                        </div>
                        <div class="chartCard">
                            <div class="chartTitle">Komposisi Moda Belajar KBM</div>
                            <div class="chartWrapper" style="position: relative;"><canvas id="modaChart"></canvas></div>
                        </div>
                    @elseif(in_array($activeTab, ['murid', 'siswa', 'matriks']))
                        <div class="chartCard">
                            <div class="chartTitle">Tren Presensi Murid Mandiri</div>
                            <div class="chartWrapper"><canvas id="muridTrendChart"></canvas></div>
                        </div>
                        <div class="chartCard">
                            <div class="chartTitle">Komposisi Status Kehadiran (4 Entitas)</div>
                            <div class="chartWrapper" style="position: relative;"><canvas id="statusChart"></canvas></div>
                        </div>
                    @elseif(in_array($activeTab, ['pegawai', 'magang']))
                        <div class="chartCard">
                            <div class="chartTitle">Tren Kehadiran Pegawai &amp; Magang</div>
                            <div class="chartWrapper"><canvas id="pegawaiTrendChart"></canvas></div>
                        </div>
                        <div class="chartCard">
                            <div class="chartTitle">Komposisi Status Kehadiran (4 Entitas)</div>
                            <div class="chartWrapper" style="position: relative;"><canvas id="statusChart"></canvas></div>
                        </div>
                    @elseif($activeTab === 'perizinan')
                        <div class="chartCard">
                            <div class="chartTitle">Status Verifikasi Perizinan</div>
                            <div class="chartWrapper" style="position: relative;"><canvas id="verifChart"></canvas></div>
                        </div>
                        <div class="chartCard">
                            <div class="chartTitle">Komposisi Status Kehadiran (4 Entitas)</div>
                            <div class="chartWrapper" style="position: relative;"><canvas id="statusChart"></canvas></div>
                        </div>
                    @else
                        <div class="chartCard">
                            <div class="chartTitle">Komposisi Status Kehadiran (4 Entitas)</div>
                            <div class="chartWrapper" style="position: relative;"><canvas id="statusChart"></canvas></div>
                        </div>
                        <div class="chartCard">
                            <div class="chartTitle">Tren Kehadiran Tutor (Sesi KBM)</div>
                            <div class="chartWrapper"><canvas id="tutorTrendChart"></canvas></div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @php
            $todayStr = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
            $startOfMonthStr = \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();
            $last7DaysStr = \Carbon\Carbon::now('Asia/Jakarta')->subDays(6)->toDateString();
            $startOfLastMonthStr = \Carbon\Carbon::now('Asia/Jakarta')->subMonth()->startOfMonth()->toDateString();
            $endOfLastMonthStr = \Carbon\Carbon::now('Asia/Jakarta')->subMonth()->endOfMonth()->toDateString();

            $isBulanIni = ($inputStartDate === $startOfMonthStr && $inputEndDate === $todayStr);
            $isHariIni = ($inputStartDate === $todayStr && $inputEndDate === $todayStr);
            $is7Hari = ($inputStartDate === $last7DaysStr && $inputEndDate === $todayStr);
            $isBulanLalu = ($inputStartDate === $startOfLastMonthStr && $inputEndDate === $endOfLastMonthStr);
        @endphp

        {{-- ── Quick Filter Chips Bar (Standardized) ── --}}
        @if($activeTab === 'harian')
            <div class="filterChipsBar">
                @php
                    $curRoleHarian = $filters['role_harian'] ?? '';
                @endphp
                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => null])) }}"
                   class="filterChip {{ empty($curRoleHarian) ? 'active' : '' }}">
                    <ion-icon name="people-outline"></ion-icon>
                    <span>Semua Peran</span>
                    <span class="filterChipBadge">{{ $harianData['totalSemua'] ?? 0 }}</span>
                </a>
                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'tutor'])) }}"
                   class="filterChip {{ $curRoleHarian === 'tutor' ? 'active' : '' }}">
                    <ion-icon name="school-outline"></ion-icon>
                    <span>Tutor KBM</span>
                    <span class="filterChipBadge">{{ $harianData['totalTutor'] ?? 0 }}</span>
                </a>
                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'murid'])) }}"
                   class="filterChip {{ $curRoleHarian === 'murid' ? 'active' : '' }}">
                    <ion-icon name="person-outline"></ion-icon>
                    <span>Murid Mandiri</span>
                    <span class="filterChipBadge">{{ $harianData['totalMurid'] ?? 0 }}</span>
                </a>
                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'pegawai'])) }}"
                   class="filterChip {{ $curRoleHarian === 'pegawai' ? 'active' : '' }}">
                    <ion-icon name="briefcase-outline"></ion-icon>
                    <span>Pegawai &amp; Pimpinan</span>
                    <span class="filterChipBadge">{{ $harianData['totalPegawai'] ?? 0 }}</span>
                </a>
                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['tab' => 'harian', 'role_harian' => 'magang'])) }}"
                   class="filterChip {{ $curRoleHarian === 'magang' ? 'active' : '' }}">
                    <ion-icon name="id-card-outline"></ion-icon>
                    <span>Mahasiswa Magang</span>
                    <span class="filterChipBadge">{{ $harianData['totalMagang'] ?? 0 }}</span>
                </a>
            </div>
        @elseif($activeTab === 'matriks')
            <div class="filterChipsBar">
                @php
                    $nowC = \Carbon\Carbon::now('Asia/Jakarta');
                    $lastMonthC = \Carbon\Carbon::now('Asia/Jakarta')->subMonth();
                    $twoMonthC = \Carbon\Carbon::now('Asia/Jakarta')->subMonths(2);
                @endphp
                <a href="{{ route('admin.laporan.index', ['tab' => 'matriks', 'bulan' => $nowC->month, 'tahun' => $nowC->year, 'jenjang_paket_id' => request('jenjang_paket_id'), 'kelas_id' => request('kelas_id')]) }}"
                   class="filterChip {{ ($inputBulan == $nowC->month && $inputTahun == $nowC->year) ? 'active' : '' }}">
                    <ion-icon name="calendar-outline"></ion-icon>
                    <span>Bulan Ini ({{ $nowC->translatedFormat('F') }})</span>
                    <span class="filterChipBadge">{{ $matriksData['totalSiswa'] }}</span>
                </a>
                <a href="{{ route('admin.laporan.index', ['tab' => 'matriks', 'bulan' => $lastMonthC->month, 'tahun' => $lastMonthC->year, 'jenjang_paket_id' => request('jenjang_paket_id'), 'kelas_id' => request('kelas_id')]) }}"
                   class="filterChip {{ ($inputBulan == $lastMonthC->month && $inputTahun == $lastMonthC->year) ? 'active' : '' }}">
                    <ion-icon name="time-outline"></ion-icon>
                    <span>{{ $lastMonthC->translatedFormat('F Y') }}</span>
                </a>
                <a href="{{ route('admin.laporan.index', ['tab' => 'matriks', 'bulan' => $twoMonthC->month, 'tahun' => $twoMonthC->year, 'jenjang_paket_id' => request('jenjang_paket_id'), 'kelas_id' => request('kelas_id')]) }}"
                   class="filterChip {{ ($inputBulan == $twoMonthC->month && $inputTahun == $twoMonthC->year) ? 'active' : '' }}">
                    <ion-icon name="archive-outline"></ion-icon>
                    <span>{{ $twoMonthC->translatedFormat('F Y') }}</span>
                </a>
            </div>
        @else
            <div class="filterChipsBar">
                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['start_date' => $startOfMonthStr, 'end_date' => $todayStr])) }}"
                   class="filterChip {{ $isBulanIni ? 'active' : '' }}">
                    <ion-icon name="calendar-outline"></ion-icon>
                    <span>Bulan Ini</span>
                    <span class="filterChipBadge">{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('M') }}</span>
                </a>

                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['start_date' => $last7DaysStr, 'end_date' => $todayStr])) }}"
                   class="filterChip {{ $is7Hari ? 'active' : '' }}">
                    <ion-icon name="time-outline"></ion-icon>
                    <span>7 Hari Terakhir</span>
                </a>

                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['start_date' => $todayStr, 'end_date' => $todayStr])) }}"
                   class="filterChip {{ $isHariIni ? 'active' : '' }}">
                    <ion-icon name="today-outline"></ion-icon>
                    <span>Hari Ini</span>
                </a>

                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), ['start_date' => $startOfLastMonthStr, 'end_date' => $endOfLastMonthStr])) }}"
                   class="filterChip {{ $isBulanLalu ? 'active' : '' }}">
                    <ion-icon name="archive-outline"></ion-icon>
                    <span>Bulan Lalu</span>
                </a>
            </div>
        @endif

        {{-- ── Filter Card Dinamis ── --}}
        <div class="laporanFilterCard">
            <div class="laporanFilterHeaderMobile">
                <div class="filterMobileSummary">
                    <span class="filterMobileIcon"><ion-icon name="filter-outline"></ion-icon></span>
                    <div class="filterMobileTexts">
                        <span class="filterMobileTitle">Parameter &amp; Filter Laporan</span>
                        <span class="filterMobileSub">
                            @if($activeTab === 'harian')
                                {{ $harianData['tanggalLabel'] ?? 'Hari Operasional Ini' }}
                            @elseif($activeTab === 'matriks')
                                {{ \Carbon\Carbon::create(null, $inputBulan, 1)->translatedFormat('F') }} {{ $inputTahun }}
                            @else
                                {{ \Carbon\Carbon::parse($inputStartDate)->format('d/m/y') }} s/d {{ \Carbon\Carbon::parse($inputEndDate)->format('d/m/y') }}
                            @endif
                        </span>
                    </div>
                </div>
                <button type="button" class="btnToggleFilterMobile" id="btnToggleFilterMobile" aria-expanded="false">
                    <span class="filterToggleText" id="filterToggleText">Buka Filter</span>
                    <ion-icon name="chevron-down-outline" class="filterToggleIcon" id="filterToggleIcon"></ion-icon>
                </button>
            </div>
            <form method="GET" action="{{ route('admin.laporan.index') }}" id="laporanFilterForm" class="laporanFilterFormBody">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                
                @if($activeTab === 'harian')
                    <div class="laporanFilterGrid">
                        <div class="filterField">
                            <label class="filterFieldLabel">Tanggal Operasional</label>
                            <input type="date" name="tanggal_operasional" value="{{ $harianData['tanggal'] ?? $todayStr }}" class="profileInput" onchange="document.getElementById('laporanFilterForm').submit()">
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Kategori Peran Pengguna</label>
                            <select name="role_harian" class="filterSelect" onchange="document.getElementById('laporanFilterForm').submit()">
                                <option value="">Semua Peran ({{ $harianData['totalSemua'] ?? 0 }})</option>
                                <option value="tutor" {{ ($filters['role_harian'] ?? '') === 'tutor' ? 'selected' : '' }}>Tutor KBM ({{ $harianData['totalTutor'] ?? 0 }})</option>
                                <option value="murid" {{ ($filters['role_harian'] ?? '') === 'murid' ? 'selected' : '' }}>Murid Mandiri ({{ $harianData['totalMurid'] ?? 0 }})</option>
                                <option value="pegawai" {{ ($filters['role_harian'] ?? '') === 'pegawai' ? 'selected' : '' }}>Pegawai &amp; Pimpinan ({{ $harianData['totalPegawai'] ?? 0 }})</option>
                                <option value="magang" {{ ($filters['role_harian'] ?? '') === 'magang' ? 'selected' : '' }}>Mahasiswa Magang ({{ $harianData['totalMagang'] ?? 0 }})</option>
                            </select>
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Status Presensi</label>
                            <select name="status_harian" class="filterSelect" onchange="document.getElementById('laporanFilterForm').submit()">
                                <option value="">Semua Status</option>
                                <option value="selesai" {{ ($filters['status_harian'] ?? '') === 'selesai' ? 'selected' : '' }}>Hadir / Selesai</option>
                                <option value="proses" {{ ($filters['status_harian'] ?? '') === 'proses' ? 'selected' : '' }}>Sedang Berjalan / Mengajar</option>
                                <option value="izin" {{ ($filters['status_harian'] ?? '') === 'izin' ? 'selected' : '' }}>Izin / Sakit</option>
                            </select>
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Titik Lokasi Geofence</label>
                            <select name="lokasi_presensi_id" class="filterSelect" onchange="document.getElementById('laporanFilterForm').submit()">
                                <option value="">Semua Titik Lokasi</option>
                                @foreach ($lokasiPresensis as $lok)
                                    <option value="{{ $lok->id }}" {{ ($filters['lokasi_presensi_id'] ?? '') == $lok->id ? 'selected' : '' }}>
                                        {{ $lok->nama_lokasi }} ({{ $lok->radius_meter }}m)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-actions-full">
                            <button type="submit" class="btn-filter-primary">
                                <ion-icon name="filter-outline"></ion-icon> Tampilkan Hari Operasional
                            </button>
                            <button type="submit" formtarget="_blank" formaction="{{ route('admin.laporan.exportPdf') }}" class="btn-filter-danger">
                                <ion-icon name="document-text-outline"></ion-icon> Cetak PDF Harian
                            </button>
                            <a href="{{ route('admin.laporan.index', ['tab' => 'harian']) }}" class="btn-filter-reset">Hari Ini ({{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd') }})</a>
                        </div>
                    </div>
                @elseif($activeTab === 'matriks')
                    <div class="laporanFilterGrid">
                        <div class="filterField">
                            <label class="filterFieldLabel">Bulan</label>
                            <select name="bulan" class="filterSelect" onchange="document.getElementById('laporanFilterForm').submit()">
                                @for ($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" {{ $inputBulan == $m ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Tahun</label>
                            <select name="tahun" class="filterSelect" onchange="document.getElementById('laporanFilterForm').submit()">
                                @for ($y = Carbon\Carbon::now('Asia/Jakarta')->year - 2; $y <= Carbon\Carbon::now('Asia/Jakarta')->year + 1; $y++)
                                    <option value="{{ $y }}" {{ $inputTahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Jenjang / Program Paket</label>
                            <select name="jenjang_paket_id" class="filterSelect">
                                <option value="">Semua Jenjang</option>
                                @foreach ($jenjangPakets as $jp)
                                    <option value="{{ $jp->id }}" {{ ($filters['jenjang_paket_id'] ?? '') == $jp->id ? 'selected' : '' }}>
                                        {{ $jp->nama_jenjang }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filterField">
                            <label class="filterFieldLabel">Kelas / Rombel</label>
                            <select name="kelas_id" class="filterSelect">
                                <option value="">Semua Kelas</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}" {{ ($filters['kelas_id'] ?? '') == $k->id ? 'selected' : '' }}>
                                        {{ $k->nama_kelas }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-actions-full">
                            <button type="submit" class="btn-filter-primary">
                                <ion-icon name="filter-outline"></ion-icon> Terapkan Filter Matriks
                            </button>
                            <button type="submit" formtarget="_blank" formaction="{{ route('admin.laporan.exportPdf') }}" class="btn-filter-danger">
                                <ion-icon name="document-text-outline"></ion-icon> Cetak Ledger PDF
                            </button>
                            <a href="{{ route('admin.laporan.index', ['tab' => 'matriks']) }}" class="btn-filter-reset">Reset</a>

                            @if(request()->filled('jenjang_paket_id') || request()->filled('kelas_id') || $inputBulan != \Carbon\Carbon::now('Asia/Jakarta')->month || $inputTahun != \Carbon\Carbon::now('Asia/Jakarta')->year)
                                <div class="activeFilterWrap">
                                    <span class="activeFilterLead"><ion-icon name="funnel-outline"></ion-icon> Filter Aktif:</span>
                                    <span class="activeFilterTag">Periode: {{ \Carbon\Carbon::create(null, $inputBulan, 1)->translatedFormat('F') }} {{ $inputTahun }}</span>
                                    @if(request()->filled('jenjang_paket_id'))
                                        @php $selJp = $jenjangPakets->firstWhere('id', request('jenjang_paket_id')); @endphp
                                        @if($selJp)
                                            <span class="activeFilterTag">Jenjang: {{ $selJp->nama_jenjang }}</span>
                                        @endif
                                    @endif
                                    @if(request()->filled('kelas_id'))
                                        @php $selK = $kelasList->firstWhere('id', request('kelas_id')); @endphp
                                        @if($selK)
                                            <span class="activeFilterTag">Kelas: {{ $selK->nama_kelas }}</span>
                                        @endif
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="laporanFilterGrid">
                        <div class="filterField">
                            <label class="filterFieldLabel">Dari Tanggal</label>
                            <input type="date" name="start_date" value="{{ $inputStartDate }}" class="profileInput">
                        </div>

                        <div class="filterField">
                            <label class="filterFieldLabel">Sampai Tanggal</label>
                            <input type="date" name="end_date" value="{{ $inputEndDate }}" class="profileInput">
                        </div>

                        @if($activeTab === 'perizinan')
                            <div class="filterField">
                                <label class="filterFieldLabel">Peran Pemohon</label>
                                <select name="role" class="filterSelect">
                                    <option value="">Semua Peran</option>
                                    <option value="tutor" {{ ($filters['role'] ?? '') == 'tutor' ? 'selected' : '' }}>Tutor</option>
                                    <option value="magang" {{ ($filters['role'] ?? '') == 'magang' ? 'selected' : '' }}>Peserta Magang</option>
                                </select>
                            </div>
                        @endif

                        @if($activeTab === 'tutor' || $activeTab === 'perizinan')
                            <div class="filterField">
                                <label class="filterFieldLabel">Tutor</label>
                                <select name="tutor_id" class="filterSelect">
                                    <option value="">Semua Tutor</option>
                                    @foreach ($tutors as $tutor)
                                        <option value="{{ $tutor->id }}" {{ ($filters['tutor_id'] ?? '') == $tutor->id ? 'selected' : '' }}>
                                            {{ $tutor->nama_lengkap }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if($activeTab === 'tutor' || in_array($activeTab, ['murid', 'siswa']))
                            <div class="filterField">
                                <label class="filterFieldLabel">Murid</label>
                                <select name="murid_id" class="filterSelect">
                                    <option value="">Semua Murid</option>
                                    @foreach (($murids ?? $siswas) as $murid)
                                        <option value="{{ $murid->id }}" {{ (($filters['murid_id'] ?? ($filters['siswa_id'] ?? '')) == $murid->id) ? 'selected' : '' }}>
                                            {{ $murid->nama_murid ?? $murid->nama_siswa }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if($activeTab === 'tutor')
                            <div class="filterField">
                                <label class="filterFieldLabel">Moda Pembelajaran</label>
                                <select name="moda_pembelajaran" class="filterSelect">
                                    <option value="">Semua Moda</option>
                                    <option value="sekolah" {{ ($filters['moda_pembelajaran'] ?? '') == 'sekolah' ? 'selected' : '' }}>Tatap Muka di Sekolah</option>
                                    <option value="kunjungan_rumah" {{ ($filters['moda_pembelajaran'] ?? '') == 'kunjungan_rumah' ? 'selected' : '' }}>Kunjungan Rumah (Home Visit)</option>
                                    <option value="online" {{ ($filters['moda_pembelajaran'] ?? '') == 'online' ? 'selected' : '' }}>Distance Learning / Online</option>
                                </select>
                            </div>
                        @endif

                        @if($activeTab === 'pegawai')
                            <div class="filterField">
                                <label class="filterFieldLabel">Peran / Jabatan</label>
                                <select name="role" class="filterSelect">
                                    <option value="">Semua Peran</option>
                                    <option value="admin" {{ ($filters['role'] ?? '') == 'admin' ? 'selected' : '' }}>Administrator</option>
                                    <option value="kepala_sekolah" {{ ($filters['role'] ?? '') == 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                                    <option value="karyawan" {{ ($filters['role'] ?? '') == 'karyawan' ? 'selected' : '' }}>Staf / Karyawan</option>
                                </select>
                            </div>
                        @endif

                        @if($activeTab === 'magang')
                            <div class="filterField">
                                <label class="filterFieldLabel">Peserta Magang</label>
                                <select name="user_id" class="filterSelect">
                                    <option value="">Semua Peserta Magang</option>
                                    @foreach ($magangUsers as $mu)
                                        <option value="{{ $mu->id }}" {{ ($filters['user_id'] ?? '') == $mu->id ? 'selected' : '' }}>
                                            {{ $mu->nama_lengkap }} ({{ $mu->magang?->asal_instansi ?? 'PKL' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="filterField">
                            <label class="filterFieldLabel">Titik Lokasi Geofence</label>
                            <select name="lokasi_presensi_id" class="filterSelect">
                                <option value="">Semua Titik Lokasi</option>
                                @foreach ($lokasiPresensis as $lok)
                                    <option value="{{ $lok->id }}" {{ ($filters['lokasi_presensi_id'] ?? '') == $lok->id ? 'selected' : '' }}>
                                        {{ $lok->nama_lokasi }} ({{ $lok->radius_meter }}m)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filterField">
                            <label class="filterFieldLabel">Status Presensi</label>
                            <select name="status" class="filterSelect">
                                <option value="">Semua Status</option>
                                <option value="hadir" {{ ($filters['status'] ?? '') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                                <option value="proses" {{ ($filters['status'] ?? '') == 'proses' ? 'selected' : '' }}>Sedang Berjalan</option>
                                <option value="izin" {{ ($filters['status'] ?? '') == 'izin' ? 'selected' : '' }}>Izin</option>
                                <option value="sakit" {{ ($filters['status'] ?? '') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                                <option value="alpha" {{ ($filters['status'] ?? '') == 'alpha' ? 'selected' : '' }}>Alpha / Tidak Hadir</option>
                            </select>
                        </div>

                        <div class="filter-actions-full">
                            <button type="submit" class="btn-filter-primary">
                                <ion-icon name="filter-outline"></ion-icon> Filter Data Presensi
                            </button>
                            <button type="submit" formtarget="_blank" formaction="{{ route('admin.laporan.exportExcel') }}" class="btn-filter-success">
                                <ion-icon name="document-outline"></ion-icon> Excel
                            </button>
                            <button type="submit" formtarget="_blank" formaction="{{ route('admin.laporan.exportPdf') }}" class="btn-filter-danger">
                                <ion-icon name="document-text-outline"></ion-icon> Cetak PDF
                            </button>
                            <button type="button" onclick="document.getElementById('importPresensiModal').style.display='flex'" class="btn-filter-info">
                                <ion-icon name="cloud-upload-outline"></ion-icon> Import Log
                            </button>
                            <a href="{{ route('admin.laporan.index', ['tab' => $activeTab]) }}" class="btn-filter-reset">Reset</a>

                            @php
                                $hasActiveGeneralFilters = request()->filled('tutor_id')
                                    || request()->filled('murid_id')
                                    || request()->filled('siswa_id')
                                    || request()->filled('moda_pembelajaran')
                                    || request()->filled('role')
                                    || request()->filled('user_id')
                                    || request()->filled('lokasi_presensi_id')
                                    || request()->filled('status')
                                    || request()->filled('start_date')
                                    || request()->filled('end_date');
                            @endphp
                            @if($hasActiveGeneralFilters)
                                <div class="activeFilterWrap">
                                    <span class="activeFilterLead"><ion-icon name="funnel-outline"></ion-icon> Filter Aktif:</span>
                                    <span class="activeFilterTag">Periode: {{ \Carbon\Carbon::parse($inputStartDate)->translatedFormat('d M Y') }} &mdash; {{ \Carbon\Carbon::parse($inputEndDate)->translatedFormat('d M Y') }}</span>
                                    @if(request()->filled('tutor_id'))
                                        @php $selTut = $tutors->firstWhere('id', request('tutor_id')); @endphp
                                        @if($selTut)
                                            <span class="activeFilterTag">Tutor: {{ $selTut->nama_lengkap }}</span>
                                        @endif
                                    @endif
                                    @if(request()->filled('murid_id') || request()->filled('siswa_id'))
                                        @php
                                            $mId = request('murid_id', request('siswa_id'));
                                            $allM = ($murids ?? ($siswas ?? collect()));
                                            $selMur = $allM->firstWhere('id', $mId);
                                        @endphp
                                        @if($selMur)
                                            <span class="activeFilterTag">Murid: {{ $selMur->nama_murid ?? $selMur->nama_siswa }}</span>
                                        @endif
                                    @endif
                                    @if(request()->filled('moda_pembelajaran'))
                                        <span class="activeFilterTag">Moda: {{ ucfirst(str_replace('_', ' ', request('moda_pembelajaran'))) }}</span>
                                    @endif
                                    @if(request()->filled('role'))
                                        <span class="activeFilterTag">Peran: {{ ucfirst(str_replace('_', ' ', request('role'))) }}</span>
                                    @endif
                                    @if(request()->filled('user_id'))
                                        @php
                                            $selUser = ($magangUsers ?? collect())->firstWhere('id', request('user_id'));
                                        @endphp
                                        @if($selUser)
                                            <span class="activeFilterTag">Peserta: {{ $selUser->nama_lengkap }}</span>
                                        @endif
                                    @endif
                                    @if(request()->filled('lokasi_presensi_id'))
                                        @php $selLok = $lokasiPresensis->firstWhere('id', request('lokasi_presensi_id')); @endphp
                                        @if($selLok)
                                            <span class="activeFilterTag">Lokasi: {{ $selLok->nama_lokasi }}</span>
                                        @endif
                                    @endif
                                    @if(request()->filled('status'))
                                        <span class="activeFilterTag tag-warning">Status: {{ ucfirst(request('status')) }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </form>
        </div>

        {{-- ── MODAL IMPOR PRESENSI RETROAKTIF ── --}}
        <div id="importPresensiModal" class="app-modal-backdrop" onclick="if(event.target===this) this.style.display='none'">
            <div class="app-modal-card">
                <div class="app-modal-header">
                    <div class="app-modal-header-left">
                        <div class="app-modal-badge-icon">
                            <ion-icon name="cloud-upload-outline"></ion-icon>
                        </div>
                        <div>
                            <h3 class="app-modal-title m-0">Impor Rekapan Presensi Manual</h3>
                            <div class="text-xs text-muted">Format Spreadsheet Excel / CSV</div>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('importPresensiModal').style.display='none'" class="app-modal-close" title="Tutup">&times;</button>
                </div>
                <p class="app-modal-desc">
                    Unggah berkas spreadsheet Excel/CSV untuk menyinkronkan rekapan data presensi fisik atau kegiatan offline luar jaringan secara massal.
                </p>
                <div class="import-template-banner">
                    <div class="import-template-info">
                        <div class="import-template-icon">
                            <ion-icon name="cloud-download-outline"></ion-icon>
                        </div>
                        <div class="import-template-texts">
                            <div class="import-template-title">Belum memiliki template?</div>
                            <div class="import-template-desc">Gunakan format resmi agar rekapan terbaca akurat.</div>
                        </div>
                    </div>
                    <a href="{{ route('admin.laporan.downloadTemplate') }}" class="btn-download-template" title="Download Template Presensi">
                        <ion-icon name="download-outline"></ion-icon> Unduh Template (.xlsx)
                    </a>
                </div>
                <form method="POST" action="{{ route('admin.laporan.importExcel') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-field-wrapper mb-3">
                        <label class="form-field-label">Pilih Berkas Rekap Presensi:</label>
                        <div class="fileUploadBox">
                            <input type="file" name="file_excel" id="laporanFileInput" accept=".xlsx,.xls,.csv" required onchange="handleExcelFileSelected(this, 'laporanFileFeedback')">
                            <div class="fileUploadIcon">
                                <ion-icon name="cloud-upload-outline"></ion-icon>
                            </div>
                            <div class="fileUploadText">Pilih atau seret berkas ke sini</div>
                            <div class="fileUploadSubtext">
                                <span class="fileUploadInfoPill"><ion-icon name="document-text-outline"></ion-icon> .XLSX, .XLS, .CSV</span>
                                <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 5 MB</span>
                            </div>
                        </div>
                        <div id="laporanFileFeedback" class="fileUploadFeedback"></div>
                    </div>
                    <div class="app-modal-footer">
                        <button type="button" onclick="document.getElementById('importPresensiModal').style.display='none'" class="btnOutline w-auto">Batal</button>
                        <button type="submit" class="profileBtnPrimary w-auto">
                            <ion-icon name="cloud-upload-outline"></ion-icon> Unggah &amp; Impor Presensi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- ── TAB 0: PRESENSI HARI OPERASIONAL (LINTAS PERAN) ── --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'harian')
            <div class="sectionRow flex-between flex-wrap gap-2">
                <div>
                    <h2>Daftar Pengguna Sudah Presensi — Hari {{ $harianData['hariNama'] ?? '' }}</h2>
                    <div class="text-xs text-muted">
                        Hari Operasional: <b>{{ $harianData['tanggalLabel'] ?? '' }}</b>
                        @if($harianData['isToday'] ?? false)
                            &bull; <span class="text-success font-bold">Update Otomatis Hari Ini</span>
                        @endif
                    </div>
                </div>
                <div class="d-flex items-center gap-2 flex-wrap">
                    <span class="badgeCount">{{ ($harianData['records'] ?? collect())->count() }} Pengguna Presensi</span>
                </div>
            </div>

            {{-- Ringkasan Per Peran Hari Operasional --}}
            <div class="statRow mb-4">
                <div class="statCard">
                    <div class="statNum green">{{ $harianData['totalTutor'] ?? 0 }}</div>
                    <div class="statLabel">Tutor KBM</div>
                    <div class="statSub">Sesi Mengajar Hari {{ $harianData['hariNama'] ?? '' }}</div>
                </div>
                <div class="statCard">
                    <div class="statNum blue">{{ $harianData['totalMurid'] ?? 0 }}</div>
                    <div class="statLabel">Murid Mandiri</div>
                    <div class="statSub">Check-In Kehadiran Belajar</div>
                </div>
                <div class="statCard">
                    <div class="statNum purple">{{ $harianData['totalPegawai'] ?? 0 }}</div>
                    <div class="statLabel">Pegawai &amp; Pimpinan</div>
                    <div class="statSub">Admin, Kepsek &amp; Staf</div>
                </div>
                <div class="statCard">
                    <div class="statNum red">{{ $harianData['totalMagang'] ?? 0 }}</div>
                    <div class="statLabel">Mahasiswa Magang</div>
                    <div class="statSub">Peserta PKL Bertugas</div>
                </div>
            </div>

            {{-- Desktop Table Hari Operasional --}}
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
                                <th>FOTO BUKTI</th>
                                <th class="text-center">LOKASI GPS</th>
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
                                    <td>
                                        <div class="font-semibold text-dark">{{ $row->sub_info }}</div>
                                    </td>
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
                                    <td>
                                        <div class="fotoStack">
                                            @if ($row->foto_masuk_url)
                                                <img src="{{ $row->foto_masuk_url }}" class="fotoThumbnail cursor-pointer" title="Foto Masuk" onclick="openPhotoModal('{{ $row->foto_masuk_url }}', 'Foto Masuk - {{ addslashes($row->nama) }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada foto masuk">M -</div>
                                            @endif
                                            @if ($row->foto_pulang_url)
                                                <img src="{{ $row->foto_pulang_url }}" class="fotoThumbnail cursor-pointer" title="Foto Pulang" onclick="openPhotoModal('{{ $row->foto_pulang_url }}', 'Foto Pulang - {{ addslashes($row->nama) }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada foto pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="fotoStack justify-center">
                                            @if ($row->lokasi_masuk)
                                                <button type="button" class="mapBtn mapBtnMasuk" title="Lihat Lokasi Masuk (Check-In)" onclick="openMapModal('{{ $row->lokasi_masuk }}', 'Lokasi Masuk - {{ addslashes($row->nama) }}', '{{ addslashes($row->moda_info) }}', '{{ addslashes($row->titik_nama) }}', '{{ $row->titik_lat }}', '{{ $row->titik_lng }}', '{{ $row->titik_radius }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>M</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada lokasi masuk">M -</div>
                                            @endif
                                            @if ($row->lokasi_pulang)
                                                <button type="button" class="mapBtn mapBtnPulang" title="Lihat Lokasi Pulang (Check-Out)" onclick="openMapModal('{{ $row->lokasi_pulang }}', 'Lokasi Pulang - {{ addslashes($row->nama) }}', '{{ addslashes($row->moda_info) }}', '{{ addslashes($row->titik_nama) }}', '{{ $row->titik_lat }}', '{{ $row->titik_lng }}', '{{ $row->titik_radius }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>P</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada lokasi pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="today-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Presensi pada Hari {{ $harianData['hariNama'] ?? 'Ini' }}</div>
                                            <div class="tableEmptyDesc">Belum ada pengguna (Tutor, Murid, Pegawai, atau Magang) yang tercatat melakukan presensi pada {{ $harianData['tanggalLabel'] ?? 'hari ini' }}.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards Hari Operasional --}}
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
                                <div class="dmc-label">Status Kehadiran</div>
                                <div class="dmc-value">
                                    <span class="badge text-xs font-bold {{ $row->status_badge_class }}">
                                        {{ $row->status_label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="dmc-footer">
                            <div class="d-flex items-center gap-1">
                                <span class="dmc-label mb-0">Foto:</span>
                                <div class="fotoStack">
                                    @if ($row->foto_masuk_url)
                                        <img src="{{ $row->foto_masuk_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $row->foto_masuk_url }}', 'Foto Masuk - {{ addslashes($row->nama) }}')">
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($row->foto_pulang_url)
                                        <img src="{{ $row->foto_pulang_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $row->foto_pulang_url }}', 'Foto Pulang - {{ addslashes($row->nama) }}')">
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex items-center gap-1">
                                <span class="dmc-label mb-0">GPS:</span>
                                <div class="fotoStack">
                                    @if ($row->lokasi_masuk)
                                        <button type="button" class="mapBtn mapBtnMasuk" title="Lokasi Masuk" onclick="openMapModal('{{ $row->lokasi_masuk }}', 'Lokasi Masuk - {{ addslashes($row->nama) }}', '{{ addslashes($row->moda_info) }}', '{{ addslashes($row->titik_nama) }}', '{{ $row->titik_lat }}', '{{ $row->titik_lng }}', '{{ $row->titik_radius }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>M</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($row->lokasi_pulang)
                                        <button type="button" class="mapBtn mapBtnPulang" title="Lokasi Pulang" onclick="openMapModal('{{ $row->lokasi_pulang }}', 'Lokasi Pulang - {{ addslashes($row->nama) }}', '{{ addslashes($row->moda_info) }}', '{{ addslashes($row->titik_nama) }}', '{{ $row->titik_lat }}', '{{ $row->titik_lng }}', '{{ $row->titik_radius }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>P</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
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
        @endif

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- ── TAB 1: PRESENSI TUTOR & KBM ── --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'tutor')
            <div class="sectionRow flex-between flex-wrap gap-2">
                <h2>Log Aktivitas Presensi Tutor &amp; KBM</h2>
                <span class="badgeCount">{{ $tutorData['records']->count() }} Sesi Terdata</span>
            </div>

            {{-- Desktop Table --}}
            <div class="table-responsive-desktop">
                <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                    <table class="laporanTable">
                        <thead>
                            <tr>
                                <th class="table-col-num">NO</th>
                                <th>TANGGAL</th>
                                <th>TUTOR</th>
                                <th>MURID &amp; KELAS</th>
                                <th>MODA</th>
                                <th>MASUK - SELESAI</th>
                                <th>DURASI</th>
                                <th>HONOR SK</th>
                                <th>FOTO BUKTI</th>
                                <th class="text-center">LOKASI GPS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tutorData['records'] as $index => $presensi)
                                @php
                                    $tutorName = $presensi->tutor->nama_lengkap ?? 'Tutor';
                                    $muridObj = $presensi->murid ?? $presensi->siswa;
                                    $muridName = $muridObj->nama_murid ?? ($muridObj->nama_siswa ?? '-');
                                    $kelasName = $muridObj->relKelas->nama_kelas ?? '-';
                                    $tgl = \Carbon\Carbon::parse($presensi->tgl_presensi)->format('d/m/y');
                                    $jamMasuk = $presensi->jam_mulai ? \Carbon\Carbon::parse($presensi->jam_mulai)->format('H:i') : '-';
                                    $jamSelesai = $presensi->jam_selesai ? \Carbon\Carbon::parse($presensi->jam_selesai)->format('H:i') : '-';
                                    $lokasiMulai = ($presensi->lokasi_mulai && $presensi->lokasi_mulai !== '-') ? $presensi->lokasi_mulai : null;
                                    $lokasiSelesai = ($presensi->lokasi_selesai && $presensi->lokasi_selesai !== '-') ? $presensi->lokasi_selesai : null;
                                    $durasiMenit = ($presensi->jam_mulai && $presensi->jam_selesai) 
                                        ? \Carbon\Carbon::parse($presensi->jam_mulai)->diffInMinutes(\Carbon\Carbon::parse($presensi->jam_selesai)) 
                                        : 0;
                                @endphp
                                <tr>
                                    <td class="p-3 font-bold text-muted">{{ $index + 1 }}</td>
                                    <td class="font-bold white-space-nowrap">{{ $tgl }}</td>
                                    <td class="font-semibold text-dark">{{ $tutorName }}</td>
                                    <td>
                                        <div class="font-semibold text-dark">{{ $muridName }}</div>
                                        <div class="text-xs text-muted">{{ $kelasName }}</div>
                                    </td>
                                    <td>
                                        <span class="badge text-xs font-bold {{ $presensi->moda_pembelajaran === 'online' ? 'bg-info-light text-info' : ($presensi->moda_pembelajaran === 'kunjungan_rumah' ? 'bg-warning-light text-warning' : 'bg-success-light text-success') }}">
                                            {{ $presensi->moda_label ?? 'Tatap Muka' }}
                                        </span>
                                    </td>
                                    <td class="white-space-nowrap font-bold">
                                        <span class="text-success">{{ $jamMasuk }}</span> &bull; <span class="text-primary">{{ $jamSelesai }}</span>
                                    </td>
                                    <td class="font-semibold">{{ $durasiMenit > 0 ? round($durasiMenit/60, 1) . ' Jam' : '-' }}</td>
                                    <td class="font-bold text-dark font-mono text-xs">
                                        {{ $presensi->nominal_honor_snapshot ? 'Rp. ' . number_format($presensi->nominal_honor_snapshot, 0, ',', '.') : '-' }}
                                    </td>
                                    <td>
                                        <div class="fotoStack">
                                            @if ($presensi->foto_mulai)
                                                <img src="{{ $presensi->foto_mulai_url }}" class="fotoThumbnail cursor-pointer" title="Foto Masuk" onclick="openPhotoModal('{{ $presensi->foto_mulai_url }}', 'Foto Masuk - {{ $tutorName }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada foto masuk">M -</div>
                                            @endif
                                            @if ($presensi->foto_selesai)
                                                <img src="{{ $presensi->foto_selesai_url }}" class="fotoThumbnail cursor-pointer" title="Foto Pulang" onclick="openPhotoModal('{{ $presensi->foto_selesai_url }}', 'Foto Pulang - {{ $tutorName }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada foto pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $titikLok = $presensi->lokasiPresensi;
                                            $tNama = $titikLok?->nama_lokasi ?? '';
                                            $tLat = $titikLok?->latitude ?? '';
                                            $tLng = $titikLok?->longitude ?? '';
                                            $tRad = $titikLok?->radius_meter ?? '';
                                        @endphp
                                        <div class="fotoStack justify-center">
                                            @if ($lokasiMulai)
                                                <button type="button" class="mapBtn mapBtnMasuk" title="Lihat Lokasi Masuk (Check-In)" onclick="openMapModal('{{ $lokasiMulai }}', 'Lokasi Masuk - {{ addslashes($tutorName) }}', '{{ $presensi->moda_label ?? 'Tatap Muka' }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>M</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada lokasi masuk">M -</div>
                                            @endif
                                            @if ($lokasiSelesai)
                                                <button type="button" class="mapBtn mapBtnPulang" title="Lihat Lokasi Pulang (Check-Out)" onclick="openMapModal('{{ $lokasiSelesai }}', 'Lokasi Pulang - {{ addslashes($tutorName) }}', '{{ $presensi->moda_label ?? 'Tatap Muka' }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>P</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada lokasi pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="calendar-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Rekap Presensi Tutor</div>
                                            <div class="tableEmptyDesc">Tidak ada catatan kegiatan mengajar pada filter yang dipilih.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards --}}
            <div class="mobile-card-list">
                @forelse($tutorData['records'] as $index => $presensi)
                    @php
                        $tutorName = $presensi->tutor->nama_lengkap ?? 'Tutor';
                        $muridObj = $presensi->murid ?? $presensi->siswa;
                        $muridName = $muridObj->nama_murid ?? ($muridObj->nama_siswa ?? '-');
                        $tgl = \Carbon\Carbon::parse($presensi->tgl_presensi)->format('d/m/Y');
                        $jamMasuk = $presensi->jam_mulai ? \Carbon\Carbon::parse($presensi->jam_mulai)->format('H:i') : '-';
                        $jamSelesai = $presensi->jam_selesai ? \Carbon\Carbon::parse($presensi->jam_selesai)->format('H:i') : '-';
                        $lokasiMulai = ($presensi->lokasi_mulai && $presensi->lokasi_mulai !== '-') ? $presensi->lokasi_mulai : null;
                        $lokasiSelesai = ($presensi->lokasi_selesai && $presensi->lokasi_selesai !== '-') ? $presensi->lokasi_selesai : null;
                        $titikLok = $presensi->lokasiPresensi;
                        $tNama = $titikLok?->nama_lokasi ?? '';
                        $tLat = $titikLok?->latitude ?? '';
                        $tLng = $titikLok?->longitude ?? '';
                        $tRad = $titikLok?->radius_meter ?? '';
                    @endphp
                    <div class="data-mobile-card">
                        <div class="dmc-header">
                            <div>
                                <h3 class="dmc-title">{{ $tutorName }}</h3>
                                <div class="dmc-subtitle">{{ $tgl }} &bull; Murid: <b class="text-dark">{{ $muridName }}</b></div>
                            </div>
                            <span class="badge text-xs {{ $presensi->moda_pembelajaran === 'online' ? 'bg-info-light text-info' : 'bg-success-light text-success' }}">
                                {{ $presensi->moda_label ?? 'Tatap Muka' }}
                            </span>
                        </div>
                        <div class="dmc-grid">
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Masuk</div>
                                <div class="dmc-value text-success">{{ $jamMasuk }}</div>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Selesai</div>
                                <div class="dmc-value text-primary">{{ $jamSelesai }}</div>
                            </div>
                        </div>
                        <div class="dmc-footer">
                            <div class="d-flex items-center gap-1">
                                <span class="dmc-label mb-0">Foto:</span>
                                <div class="fotoStack">
                                    @if ($presensi->foto_mulai)
                                        <img src="{{ $presensi->foto_mulai_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $presensi->foto_mulai_url }}', 'Foto Masuk - {{ $tutorName }}')">
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($presensi->foto_selesai)
                                        <img src="{{ $presensi->foto_selesai_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $presensi->foto_selesai_url }}', 'Foto Pulang - {{ $tutorName }}')">
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex items-center gap-1">
                                <span class="dmc-label mb-0">GPS:</span>
                                <div class="fotoStack">
                                    @if ($lokasiMulai)
                                        <button type="button" class="mapBtn mapBtnMasuk" title="Lokasi Masuk" onclick="openMapModal('{{ $lokasiMulai }}', 'Lokasi Masuk - {{ addslashes($tutorName) }}', '{{ $presensi->moda_label ?? 'Tatap Muka' }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>M</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($lokasiSelesai)
                                        <button type="button" class="mapBtn mapBtnPulang" title="Lokasi Pulang" onclick="openMapModal('{{ $lokasiSelesai }}', 'Lokasi Pulang - {{ addslashes($tutorName) }}', '{{ $presensi->moda_label ?? 'Tatap Muka' }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>P</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap"><ion-icon name="calendar-outline"></ion-icon></div>
                        <div class="tableEmptyTitle">Belum Ada Rekap Presensi Tutor</div>
                    </div>
                @endforelse
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- ── TAB 2: PRESENSI MANDIRI MURID ── --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'murid' || $activeTab === 'siswa')
            <div class="sectionRow flex-between flex-wrap gap-2">
                <h2>Log Presensi Mandiri Murid</h2>
                <span class="badgeCount">{{ ($muridData ?? $siswaData)['records']->count() }} Rekaman Murid</span>
            </div>

            {{-- Desktop Table --}}
            <div class="table-responsive-desktop">
                <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                    <table class="laporanTable">
                        <thead>
                            <tr>
                                <th class="table-col-num">NO</th>
                                <th>TANGGAL</th>
                                <th>NAMA MURID</th>
                                <th>KELAS / JENJANG</th>
                                <th>JAM CHECK-IN</th>
                                <th>STATUS</th>
                                <th>FOTO SELFIE</th>
                                <th class="text-center">LOKASI GPS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($siswaData['records'] as $index => $ps)
                                @php
                                    $sMurid = $ps->murid ?? $ps->siswa;
                                    $sName = $sMurid->nama_murid ?? ($sMurid->nama_siswa ?? '-');
                                    $sKelas = $sMurid->relKelas->nama_kelas ?? '-';
                                    $sJenjang = $sMurid->jenjang_paket_label ?? '-';
                                    $tgl = \Carbon\Carbon::parse($ps->tgl_presensi)->format('d/m/Y');
                                    $jamMasuk = $ps->jam_masuk ? \Carbon\Carbon::parse($ps->jam_masuk)->format('H:i') : '-';
                                    $lokasi = $ps->lokasi_masuk ?? '-';
                                @endphp
                                <tr>
                                    <td class="p-3 font-bold text-muted">{{ $index + 1 }}</td>
                                    <td class="font-bold white-space-nowrap">{{ $tgl }}</td>
                                    <td class="font-semibold text-dark">{{ $sName }}</td>
                                    <td>
                                        <div class="font-semibold text-dark">{{ $sKelas }}</div>
                                        <div class="text-xs text-muted">{{ $sJenjang }}</div>
                                    </td>
                                    <td class="font-bold text-success">{{ $jamMasuk }}</td>
                                    <td>
                                        <span class="badge text-xs font-bold {{ $ps->status === 'hadir' ? ($ps->isTerlambat() ? 'bg-warning-light text-warning' : 'bg-success-light text-success') : 'bg-danger-light text-danger' }}">
                                            {{ $ps->status_label }} {{ $ps->isTerlambat() ? '(+'.$ps->menit_keterlambatan.' mnt)' : '' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($ps->foto_masuk)
                                            <img src="{{ $ps->foto_masuk_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $ps->foto_masuk_url }}', 'Presensi Murid - {{ $sName }}')">
                                        @else
                                            <div class="fotoPlaceholder">M -</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($lokasi !== '-')
                                            @php
                                                $titikLok = $ps->lokasiPresensi;
                                                $tNama = $titikLok?->nama_lokasi ?? '';
                                                $tLat = $titikLok?->latitude ?? '';
                                                $tLng = $titikLok?->longitude ?? '';
                                                $tRad = $titikLok?->radius_meter ?? '';
                                            @endphp
                                            <button type="button" class="mapBtn mapBtnMasuk" title="Lihat Lokasi Check-In" onclick="openMapModal('{{ $lokasi }}', 'Lokasi Check-In - {{ addslashes($sName) }}', 'Presensi Murid Mandiri', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                                <ion-icon name="location-outline"></ion-icon><span>M</span>
                                            </button>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="person-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Presensi Mandiri Murid</div>
                                            <div class="tableEmptyDesc">Tidak ada log presensi murid pada filter tanggal yang dipilih.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards --}}
            <div class="mobile-card-list">
                @forelse($siswaData['records'] as $index => $ps)
                    @php
                        $sMurid = $ps->murid ?? $ps->siswa;
                        $sName = $sMurid->nama_murid ?? ($sMurid->nama_siswa ?? '-');
                        $sKelas = $sMurid->relKelas->nama_kelas ?? '-';
                        $tgl = \Carbon\Carbon::parse($ps->tgl_presensi)->format('d/m/Y');
                        $jamMasuk = $ps->jam_masuk ? \Carbon\Carbon::parse($ps->jam_masuk)->format('H:i') : '-';
                        $lokasi = ($ps->lokasi_masuk && $ps->lokasi_masuk !== '-') ? $ps->lokasi_masuk : null;
                        $titikLok = $ps->lokasiPresensi;
                        $tNama = $titikLok?->nama_lokasi ?? '';
                        $tLat = $titikLok?->latitude ?? '';
                        $tLng = $titikLok?->longitude ?? '';
                        $tRad = $titikLok?->radius_meter ?? '';
                    @endphp
                    <div class="data-mobile-card">
                        <div class="dmc-header">
                            <div>
                                <h3 class="dmc-title">{{ $sName }}</h3>
                                <div class="dmc-subtitle">{{ $tgl }} &bull; {{ $sKelas }}</div>
                            </div>
                            <span class="badge text-xs {{ $ps->status === 'hadir' ? 'bg-success-light text-success' : 'bg-danger-light text-danger' }}">
                                {{ $ps->status_label }}
                            </span>
                        </div>
                        <div class="dmc-grid">
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Check-In</div>
                                <div class="dmc-value text-success">{{ $jamMasuk }}</div>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Foto &amp; Lokasi GPS</div>
                                <div class="fotoStack">
                                    @if ($ps->foto_masuk)
                                        <img src="{{ $ps->foto_masuk_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $ps->foto_masuk_url }}', 'Presensi Murid - {{ $sName }}')">
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($lokasi)
                                        <button type="button" class="mapBtn mapBtnMasuk" title="Lihat Lokasi Check-In" onclick="openMapModal('{{ $lokasi }}', 'Lokasi Check-In - {{ addslashes($sName) }}', 'Presensi Murid Mandiri', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>M</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap"><ion-icon name="person-outline"></ion-icon></div>
                        <div class="tableEmptyTitle">Belum Ada Presensi Murid</div>
                    </div>
                @endforelse
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- ── TAB 3: PRESENSI PEGAWAI & PIMPINAN ── --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'pegawai')
            <div class="sectionRow flex-between flex-wrap gap-2">
                <h2>Presensi Karyawan, Admin &amp; Kepala Sekolah</h2>
                <span class="badgeCount">{{ $pegawaiData['records']->count() }} Rekaman</span>
            </div>

            <div class="table-responsive-desktop">
                <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                    <table class="laporanTable">
                        <thead>
                            <tr>
                                <th class="table-col-num">NO</th>
                                <th>TANGGAL</th>
                                <th>NAMA PEGAWAI</th>
                                <th>ROLE / JABATAN</th>
                                <th>JAM MASUK</th>
                                <th>JAM PULANG</th>
                                <th>FOTO</th>
                                <th class="text-center">LOKASI GPS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pegawaiData['records'] as $index => $kp)
                                @php
                                    $kpTgl = \Carbon\Carbon::parse($kp->tgl_presensi)->format('d/m/Y');
                                    $kpJamMasuk = $kp->jam_mulai ? \Carbon\Carbon::parse($kp->jam_mulai)->format('H:i') : '-';
                                    $kpJamSelesai = $kp->jam_selesai ? \Carbon\Carbon::parse($kp->jam_selesai)->format('H:i') : '-';
                                    $kpName = $kp->user->nama_lengkap ?? '-';
                                    $kpRole = ucfirst($kp->user->role ?? '-');
                                    $lokasiMulai = ($kp->lokasi_mulai && $kp->lokasi_mulai !== '-') ? $kp->lokasi_mulai : null;
                                    $lokasiSelesai = ($kp->lokasi_selesai && $kp->lokasi_selesai !== '-') ? $kp->lokasi_selesai : null;
                                @endphp
                                <tr>
                                    <td class="p-3 font-bold text-muted">{{ $index + 1 }}</td>
                                    <td class="font-bold white-space-nowrap">{{ $kpTgl }}</td>
                                    <td class="font-semibold text-dark">{{ $kpName }}</td>
                                    <td>
                                        <span class="badge text-xs font-bold {{ $kp->user->role === 'admin' ? 'bg-primary-light text-primary' : ($kp->user->role === 'kepala_sekolah' ? 'bg-success-light text-success' : 'bg-muted-light text-muted') }}">
                                            {{ $kpRole }}
                                        </span>
                                    </td>
                                    <td class="font-bold text-success">{{ $kpJamMasuk }}</td>
                                    <td class="font-bold text-primary">{{ $kpJamSelesai }}</td>
                                    <td>
                                        <div class="fotoStack">
                                            @if ($kp->foto_mulai)
                                                <img src="{{ $kp->foto_mulai_url }}" class="fotoThumbnail cursor-pointer" title="Foto Masuk" onclick="openPhotoModal('{{ $kp->foto_mulai_url }}', 'Foto Masuk - {{ $kpName }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada foto masuk">M -</div>
                                            @endif
                                            @if ($kp->foto_selesai)
                                                <img src="{{ $kp->foto_selesai_url }}" class="fotoThumbnail cursor-pointer" title="Foto Pulang" onclick="openPhotoModal('{{ $kp->foto_selesai_url }}', 'Foto Pulang - {{ $kpName }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada foto pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $titikLok = $kp->lokasiPresensi;
                                            $tNama = $titikLok?->nama_lokasi ?? '';
                                            $tLat = $titikLok?->latitude ?? '';
                                            $tLng = $titikLok?->longitude ?? '';
                                            $tRad = $titikLok?->radius_meter ?? '';
                                        @endphp
                                        <div class="fotoStack justify-center">
                                            @if ($lokasiMulai)
                                                <button type="button" class="mapBtn mapBtnMasuk" title="Lihat Lokasi Masuk (Check-In)" onclick="openMapModal('{{ $lokasiMulai }}', 'Lokasi Masuk - {{ addslashes($kpName) }}', 'Staf / {{ $kpRole }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>M</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada lokasi masuk">M -</div>
                                            @endif
                                            @if ($lokasiSelesai)
                                                <button type="button" class="mapBtn mapBtnPulang" title="Lihat Lokasi Pulang (Check-Out)" onclick="openMapModal('{{ $lokasiSelesai }}', 'Lokasi Pulang - {{ addslashes($kpName) }}', 'Staf / {{ $kpRole }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>P</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada lokasi pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="briefcase-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Presensi Pegawai</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards Pegawai --}}
            <div class="mobile-card-list">
                @forelse($pegawaiData['records'] as $index => $kp)
                    @php
                        $kpTgl = \Carbon\Carbon::parse($kp->tgl_presensi)->format('d/m/Y');
                        $kpJamMasuk = $kp->jam_mulai ? \Carbon\Carbon::parse($kp->jam_mulai)->format('H:i') : '-';
                        $kpJamSelesai = $kp->jam_selesai ? \Carbon\Carbon::parse($kp->jam_selesai)->format('H:i') : '-';
                        $kpName = $kp->user->nama_lengkap ?? '-';
                        $kpRole = ucfirst($kp->user->role ?? '-');
                        $lokasiMulai = ($kp->lokasi_mulai && $kp->lokasi_mulai !== '-') ? $kp->lokasi_mulai : null;
                        $lokasiSelesai = ($kp->lokasi_selesai && $kp->lokasi_selesai !== '-') ? $kp->lokasi_selesai : null;
                        $titikLok = $kp->lokasiPresensi;
                        $tNama = $titikLok?->nama_lokasi ?? '';
                        $tLat = $titikLok?->latitude ?? '';
                        $tLng = $titikLok?->longitude ?? '';
                        $tRad = $titikLok?->radius_meter ?? '';
                    @endphp
                    <div class="data-mobile-card">
                        <div class="dmc-header">
                            <div>
                                <h3 class="dmc-title">{{ $kpName }}</h3>
                                <div class="dmc-subtitle">{{ $kpTgl }} &bull; Jabatan: <b class="text-dark">{{ $kpRole }}</b></div>
                            </div>
                            <span class="badge text-xs font-bold {{ $kp->user->role === 'admin' ? 'bg-primary-light text-primary' : ($kp->user->role === 'kepala_sekolah' ? 'bg-success-light text-success' : 'bg-muted-light text-muted') }}">
                                {{ $kpRole }}
                            </span>
                        </div>
                        <div class="dmc-grid">
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Masuk</div>
                                <div class="dmc-value text-success font-bold">{{ $kpJamMasuk }}</div>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Pulang</div>
                                <div class="dmc-value text-primary font-bold">{{ $kpJamSelesai }}</div>
                            </div>
                        </div>
                        <div class="dmc-footer">
                            <div class="d-flex items-center gap-2">
                                <span class="dmc-label mb-0">Foto:</span>
                                <div class="fotoStack">
                                    @if ($kp->foto_mulai)
                                        <img src="{{ $kp->foto_mulai_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $kp->foto_mulai_url }}', 'Foto Masuk - {{ $kpName }}')">
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($kp->foto_selesai)
                                        <img src="{{ $kp->foto_selesai_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $kp->foto_selesai_url }}', 'Foto Pulang - {{ $kpName }}')">
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex items-center gap-1">
                                <span class="dmc-label mb-0">GPS:</span>
                                <div class="fotoStack">
                                    @if ($lokasiMulai)
                                        <button type="button" class="mapBtn mapBtnMasuk" title="Lokasi Masuk" onclick="openMapModal('{{ $lokasiMulai }}', 'Lokasi Masuk - {{ addslashes($kpName) }}', 'Staf / {{ $kpRole }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>M</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($lokasiSelesai)
                                        <button type="button" class="mapBtn mapBtnPulang" title="Lokasi Pulang" onclick="openMapModal('{{ $lokasiSelesai }}', 'Lokasi Pulang - {{ addslashes($kpName) }}', 'Staf / {{ $kpRole }}', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>P</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap"><ion-icon name="briefcase-outline"></ion-icon></div>
                        <div class="tableEmptyTitle">Belum Ada Presensi Pegawai</div>
                        <div class="tableEmptyDesc">Tidak ada rekaman presensi pegawai pada filter yang dipilih.</div>
                    </div>
                @endforelse
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- ── TAB 4: MAHASISWA MAGANG (PKL) ── --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'magang')
            <div class="sectionRow flex-between flex-wrap gap-2">
                <h2>Log Presensi Mahasiswa Magang &amp; Siswa PKL</h2>
                <div class="d-flex items-center gap-2">
                    <span class="badgeCount">{{ $magangData['records']->count() }} Rekaman</span>
                    <span class="badge text-xs bg-success-light text-success font-bold px-3 py-1 rounded-pill">
                        Total {{ $magangData['totalJamKerja'] }} Jam Kerja
                    </span>
                </div>
            </div>

            <div class="table-responsive-desktop">
                <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                    <table class="laporanTable">
                        <thead>
                            <tr>
                                <th class="table-col-num">NO</th>
                                <th>TANGGAL</th>
                                <th>NAMA MAHASISWA</th>
                                <th>ASAL INSTANSI</th>
                                <th>JAM MASUK</th>
                                <th>JAM PULANG</th>
                                <th>DURASI</th>
                                <th>FOTO</th>
                                <th class="text-center">LOKASI GPS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($magangData['records'] as $index => $mp)
                                @php
                                    $mpTgl = \Carbon\Carbon::parse($mp->tgl_presensi)->format('d/m/Y');
                                    $mpJamMasuk = $mp->jam_mulai ? \Carbon\Carbon::parse($mp->jam_mulai)->format('H:i') : '-';
                                    $mpJamSelesai = $mp->jam_selesai ? \Carbon\Carbon::parse($mp->jam_selesai)->format('H:i') : '-';
                                    $mpName = $mp->user->nama_lengkap ?? '-';
                                    $mpInstansi = $mp->user->magang?->asal_instansi ?? 'Magang PKBM';
                                    $lokasiMulai = ($mp->lokasi_mulai && $mp->lokasi_mulai !== '-') ? $mp->lokasi_mulai : null;
                                    $lokasiSelesai = ($mp->lokasi_selesai && $mp->lokasi_selesai !== '-') ? $mp->lokasi_selesai : null;
                                    $durasiMenit = ($mp->jam_mulai && $mp->jam_selesai) 
                                        ? \Carbon\Carbon::parse($mp->jam_mulai)->diffInMinutes(\Carbon\Carbon::parse($mp->jam_selesai)) 
                                        : 0;
                                @endphp
                                <tr>
                                    <td class="p-3 font-bold text-muted">{{ $index + 1 }}</td>
                                    <td class="font-bold white-space-nowrap">{{ $mpTgl }}</td>
                                    <td class="font-semibold text-dark">{{ $mpName }}</td>
                                    <td class="text-muted text-xs font-semibold">{{ $mpInstansi }}</td>
                                    <td class="font-bold text-success">{{ $mpJamMasuk }}</td>
                                    <td class="font-bold text-primary">{{ $mpJamSelesai }}</td>
                                    <td class="font-bold text-dark">{{ $durasiMenit > 0 ? round($durasiMenit/60, 1) . ' Jam' : '-' }}</td>
                                    <td>
                                        <div class="fotoStack">
                                            @if ($mp->foto_mulai)
                                                <img src="{{ $mp->foto_mulai_url }}" class="fotoThumbnail cursor-pointer" title="Foto Masuk" onclick="openPhotoModal('{{ $mp->foto_mulai_url }}', 'Foto Masuk - {{ $mpName }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada foto masuk">M -</div>
                                            @endif
                                            @if ($mp->foto_selesai)
                                                <img src="{{ $mp->foto_selesai_url }}" class="fotoThumbnail cursor-pointer" title="Foto Pulang" onclick="openPhotoModal('{{ $mp->foto_selesai_url }}', 'Foto Pulang - {{ $mpName }}')">
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada foto pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $titikLok = $mp->lokasiPresensi;
                                            $tNama = $titikLok?->nama_lokasi ?? '';
                                            $tLat = $titikLok?->latitude ?? '';
                                            $tLng = $titikLok?->longitude ?? '';
                                            $tRad = $titikLok?->radius_meter ?? '';
                                        @endphp
                                        <div class="fotoStack justify-center">
                                            @if ($lokasiMulai)
                                                <button type="button" class="mapBtn mapBtnMasuk" title="Lihat Lokasi Masuk (Check-In)" onclick="openMapModal('{{ $lokasiMulai }}', 'Lokasi Masuk - {{ addslashes($mpName) }}', 'Mahasiswa Magang', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>M</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Tidak ada lokasi masuk">M -</div>
                                            @endif
                                            @if ($lokasiSelesai)
                                                <button type="button" class="mapBtn mapBtnPulang" title="Lihat Lokasi Pulang (Check-Out)" onclick="openMapModal('{{ $lokasiSelesai }}', 'Lokasi Pulang - {{ addslashes($mpName) }}', 'Mahasiswa Magang', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                                    <ion-icon name="location-outline"></ion-icon><span>P</span>
                                                </button>
                                            @else
                                                <div class="fotoPlaceholder" title="Belum ada lokasi pulang">P -</div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="id-card-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Presensi Mahasiswa Magang</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards Magang --}}
            <div class="mobile-card-list">
                @forelse($magangData['records'] as $index => $mp)
                    @php
                        $mpTgl = \Carbon\Carbon::parse($mp->tgl_presensi)->format('d/m/Y');
                        $mpJamMasuk = $mp->jam_mulai ? \Carbon\Carbon::parse($mp->jam_mulai)->format('H:i') : '-';
                        $mpJamSelesai = $mp->jam_selesai ? \Carbon\Carbon::parse($mp->jam_selesai)->format('H:i') : '-';
                        $mpName = $mp->user->nama_lengkap ?? '-';
                        $mpInstansi = $mp->user->magang?->asal_instansi ?? 'Magang PKBM';
                        $lokasiMulai = ($mp->lokasi_mulai && $mp->lokasi_mulai !== '-') ? $mp->lokasi_mulai : null;
                        $lokasiSelesai = ($mp->lokasi_selesai && $mp->lokasi_selesai !== '-') ? $mp->lokasi_selesai : null;
                        $titikLok = $mp->lokasiPresensi;
                        $tNama = $titikLok?->nama_lokasi ?? '';
                        $tLat = $titikLok?->latitude ?? '';
                        $tLng = $titikLok?->longitude ?? '';
                        $tRad = $titikLok?->radius_meter ?? '';
                        $durasiMenit = ($mp->jam_mulai && $mp->jam_selesai) 
                            ? \Carbon\Carbon::parse($mp->jam_mulai)->diffInMinutes(\Carbon\Carbon::parse($mp->jam_selesai)) 
                            : 0;
                    @endphp
                    <div class="data-mobile-card">
                        <div class="dmc-header">
                            <div>
                                <h3 class="dmc-title">{{ $mpName }}</h3>
                                <div class="dmc-subtitle">{{ $mpTgl }} &bull; Instansi: <b class="text-dark">{{ $mpInstansi }}</b></div>
                            </div>
                            <span class="badge text-xs bg-success-light text-success font-bold px-2 py-1 rounded-pill">
                                {{ $durasiMenit > 0 ? round($durasiMenit/60, 1) . ' Jam' : '-' }}
                            </span>
                        </div>
                        <div class="dmc-grid">
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Masuk</div>
                                <div class="dmc-value text-success font-bold">{{ $mpJamMasuk }}</div>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Pulang</div>
                                <div class="dmc-value text-primary font-bold">{{ $mpJamSelesai }}</div>
                            </div>
                        </div>
                        <div class="dmc-footer">
                            <div class="d-flex items-center gap-2">
                                <span class="dmc-label mb-0">Foto:</span>
                                <div class="fotoStack">
                                    @if ($mp->foto_mulai)
                                        <img src="{{ $mp->foto_mulai_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $mp->foto_mulai_url }}', 'Foto Masuk - {{ $mpName }}')">
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($mp->foto_selesai)
                                        <img src="{{ $mp->foto_selesai_url }}" class="fotoThumbnail cursor-pointer" onclick="openPhotoModal('{{ $mp->foto_selesai_url }}', 'Foto Pulang - {{ $mpName }}')">
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex items-center gap-1">
                                <span class="dmc-label mb-0">GPS:</span>
                                <div class="fotoStack">
                                    @if ($lokasiMulai)
                                        <button type="button" class="mapBtn mapBtnMasuk" title="Lokasi Masuk" onclick="openMapModal('{{ $lokasiMulai }}', 'Lokasi Masuk - {{ addslashes($mpName) }}', 'Mahasiswa Magang', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>M</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">M -</div>
                                    @endif
                                    @if ($lokasiSelesai)
                                        <button type="button" class="mapBtn mapBtnPulang" title="Lokasi Pulang" onclick="openMapModal('{{ $lokasiSelesai }}', 'Lokasi Pulang - {{ addslashes($mpName) }}', 'Mahasiswa Magang', '{{ addslashes($tNama) }}', '{{ $tLat }}', '{{ $tLng }}', '{{ $tRad }}')">
                                            <ion-icon name="location-outline"></ion-icon><span>P</span>
                                        </button>
                                    @else
                                        <div class="fotoPlaceholder">P -</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap"><ion-icon name="id-card-outline"></ion-icon></div>
                        <div class="tableEmptyTitle">Belum Ada Presensi Mahasiswa Magang</div>
                        <div class="tableEmptyDesc">Tidak ada rekaman presensi magang pada filter yang dipilih.</div>
                    </div>
                @endforelse
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- ── TAB 5: PERIZINAN & LUPA LAPOR ── --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'perizinan')
            {{-- 1. Pengajuan Izin & Sakit (Tutor & Magang) --}}
            <div class="sectionRow flex-between flex-wrap gap-2">
                <h2>Pengajuan Izin &amp; Sakit (Tutor &amp; Magang)</h2>
                <span class="badgeCount">{{ $perizinanData['totalIzinSakit'] }} Permohonan</span>
            </div>

            {{-- Desktop Table --}}
            <div class="table-responsive-desktop">
                <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                    <table class="laporanTable">
                        <thead>
                            <tr>
                                <th class="table-col-num">NO</th>
                                <th>PEMOHON (TUTOR / MAGANG)</th>
                                <th>JENIS</th>
                                <th>PERIODE IZIN</th>
                                <th>DURASI</th>
                                <th>ALASAN &amp; KETERANGAN</th>
                                <th>BUKTI / SURAT DOKTER</th>
                                <th class="text-center">STATUS VERIFIKASI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($perizinanData['izinRecords'] as $idx => $iz)
                                @php
                                    $isMagangIz = $iz->is_magang ?? (($iz->role === 'magang') || empty($iz->tutor_id));
                                    $pemohonIz = $isMagangIz
                                        ? ($iz->user?->nama_lengkap ?? 'Peserta Magang')
                                        : ($iz->tutor?->nama_lengkap ?? $iz->user?->nama_lengkap ?? '-');
                                    $instansiIz = $isMagangIz ? ($iz->user?->magang?->asal_instansi ?: 'Mitra PKBM') : null;
                                    $tglMulai = \Carbon\Carbon::parse($iz->tgl_mulai);
                                    $tglSelesai = \Carbon\Carbon::parse($iz->tgl_selesai);
                                    $durasiHari = $tglMulai->diffInDays($tglSelesai) + 1;
                                    $statusBadge = match($iz->status) {
                                        'disetujui', 'approved' => 'bg-success-light text-success',
                                        'ditolak', 'rejected' => 'bg-danger-light text-danger',
                                        default => 'bg-warning-light text-warning',
                                    };
                                @endphp
                                <tr>
                                    <td class="p-3 font-bold text-muted">{{ $idx + 1 }}</td>
                                    <td class="font-semibold text-dark">
                                        <div class="d-flex items-center gap-1.5 flex-wrap">
                                            <span>{{ $pemohonIz }}</span>
                                            @if($isMagangIz)
                                                <span class="badge text-xs" style="background: rgba(245, 158, 11, 0.15); color: #b45309; padding: 2px 5px; border-radius: 4px;">Magang</span>
                                            @endif
                                        </div>
                                        @if($instansiIz)
                                            <div class="text-xs text-muted mt-0.5">{{ $instansiIz }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge text-xs font-bold {{ $iz->jenis === 'sakit' ? 'bg-danger-light text-danger' : 'bg-warning-light text-warning' }}">
                                            {{ $iz->jenis_label }}
                                        </span>
                                    </td>
                                    <td class="font-bold white-space-nowrap">
                                        {{ $tglMulai->format('d/m/Y') }} &mdash; {{ $tglSelesai->format('d/m/Y') }}
                                    </td>
                                    <td class="font-semibold text-dark">{{ $durasiHari }} Hari</td>
                                    <td class="text-xs text-dark" style="max-width: 260px;">{{ $iz->alasan }}</td>
                                    <td>
                                        @if($iz->dokumen_url)
                                            <a href="{{ $iz->dokumen_url }}" target="_blank" class="btn-dokumen-lampiran" style="height: 32px; min-height: 32px; padding: 0 12px; font-size: 11.5px; border-radius: 8px;">
                                                <ion-icon name="document-attach-outline"></ion-icon>
                                                <span>Buka Dokumen</span>
                                            </a>
                                        @else
                                            <span class="text-muted text-xs font-medium">Tanpa Lampiran</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex items-center justify-center gap-1.5 flex-wrap">
                                            <span class="badge text-xs font-bold {{ $statusBadge }}">
                                                {{ ucfirst($iz->status) }}
                                            </span>
                                            @if($iz->status === 'pending')
                                                <form method="POST" action="{{ route('admin.pengajuan-izin.setujui', $iz->id) }}" class="d-inline"
                                                    data-confirm="Setujui permohonan izin/sakit ini sebagai Administrator?"
                                                    data-confirm-title="Setujui Izin" data-confirm-type="success" data-confirm-btn="Ya, Setujui">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btnNavMaps text-xs py-1 px-2.5" style="background: #10b981; min-height: 28px; height: 28px; border-radius: 6px;" title="Setujui Permohonan">
                                                        <ion-icon name="checkmark-outline"></ion-icon> Setujui
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.pengajuan-izin.tolak', $iz->id) }}" class="d-inline"
                                                    data-confirm="Tolak permohonan izin/sakit ini?"
                                                    data-confirm-title="Tolak Izin" data-confirm-type="danger" data-confirm-btn="Ya, Tolak">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btnNavMaps text-xs py-1 px-2.5" style="background: #ef4444; min-height: 28px; height: 28px; border-radius: 6px;" title="Tolak Permohonan">
                                                        <ion-icon name="close-outline"></ion-icon> Tolak
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="medkit-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Pengajuan Izin / Sakit</div>
                                            <div class="tableEmptyDesc">Tidak ada data permohonan izin atau surat sakit pada periode yang dipilih.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards Izin & Sakit --}}
            <div class="mobile-card-list">
                @forelse($perizinanData['izinRecords'] as $idx => $iz)
                    @php
                        $isMagangIz = $iz->is_magang ?? (($iz->role === 'magang') || empty($iz->tutor_id));
                        $pemohonIz = $isMagangIz
                            ? ($iz->user?->nama_lengkap ?? 'Peserta Magang')
                            : ($iz->tutor?->nama_lengkap ?? $iz->user?->nama_lengkap ?? '-');
                        $tglMulai = \Carbon\Carbon::parse($iz->tgl_mulai);
                        $tglSelesai = \Carbon\Carbon::parse($iz->tgl_selesai);
                        $durasiHari = $tglMulai->diffInDays($tglSelesai) + 1;
                        $statusBadge = match($iz->status) {
                            'disetujui', 'approved' => 'bg-success-light text-success',
                            'ditolak', 'rejected' => 'bg-danger-light text-danger',
                            default => 'bg-warning-light text-warning',
                        };
                    @endphp
                    <div class="data-mobile-card">
                        <div class="dmc-header">
                            <div>
                                <div class="d-flex items-center gap-1.5 flex-wrap">
                                    <h3 class="dmc-title m-0">{{ $pemohonIz }}</h3>
                                    @if($isMagangIz)
                                        <span class="badge text-xs" style="background: rgba(245, 158, 11, 0.15); color: #b45309; padding: 2px 5px; border-radius: 4px;">Magang</span>
                                    @endif
                                </div>
                                <div class="dmc-subtitle">{{ $tglMulai->format('d/m/Y') }} &mdash; {{ $tglSelesai->format('d/m/Y') }} ({{ $durasiHari }} Hari)</div>
                            </div>
                            <span class="badge text-xs font-bold {{ $statusBadge }}">
                                {{ ucfirst($iz->status) }}
                            </span>
                        </div>
                        <div class="dmc-grid mb-2">
                            <div class="dmc-field">
                                <div class="dmc-label">Jenis Permohonan</div>
                                <span class="badge text-xs font-bold {{ $iz->jenis === 'sakit' ? 'bg-danger-light text-danger' : 'bg-warning-light text-warning' }}">
                                    {{ $iz->jenis_label }}
                                </span>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Lampiran Bukti</div>
                                @if($iz->dokumen_url)
                                    <a href="{{ $iz->dokumen_url }}" target="_blank" class="btn-dokumen-lampiran" style="height: 32px; min-height: 32px; padding: 0 10px; font-size: 11px; border-radius: 8px;">
                                        <ion-icon name="document-attach-outline"></ion-icon>
                                        <span>Buka Surat</span>
                                    </a>
                                @else
                                    <span class="text-muted text-xs">-</span>
                                @endif
                            </div>
                        </div>
                        <div class="dmc-field">
                            <div class="dmc-label">Alasan</div>
                            <div class="text-xs text-dark" style="background: var(--card-alt, #f8fafc); padding: 8px 10px; border-radius: 8px; border: 1px solid var(--border);">{{ $iz->alasan }}</div>
                        </div>
                        @if($iz->status === 'pending')
                            <div class="d-flex items-center gap-2 mt-2 pt-2 border-t border-border">
                                <form method="POST" action="{{ route('admin.pengajuan-izin.setujui', $iz->id) }}" class="flex-1"
                                    data-confirm="Setujui permohonan izin/sakit ini sebagai Administrator?"
                                    data-confirm-title="Setujui Izin" data-confirm-type="success" data-confirm-btn="Ya, Setujui">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="profileBtnPrimary text-xs py-1.5 w-full justify-center" style="background: #10b981; border-color: #10b981;">
                                        <ion-icon name="checkmark-outline"></ion-icon> Setujui
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.pengajuan-izin.tolak', $iz->id) }}" class="flex-1"
                                    data-confirm="Tolak permohonan izin/sakit ini?"
                                    data-confirm-title="Tolak Izin" data-confirm-type="danger" data-confirm-btn="Ya, Tolak">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btnOutlineDanger text-xs py-1.5 w-full justify-center">
                                        <ion-icon name="close-outline"></ion-icon> Tolak
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap"><ion-icon name="medkit-outline"></ion-icon></div>
                        <div class="tableEmptyTitle">Belum Ada Pengajuan Izin / Sakit</div>
                        <div class="tableEmptyDesc">Tidak ada data permohonan izin atau surat sakit pada periode yang dipilih.</div>
                    </div>
                @endforelse
            </div>

            @if(($perizinanData['totalManualIzin'] ?? 0) > 0)
                {{-- Input Izin Manual Admin (/admin/izin) --}}
                <div class="sectionRow flex-between flex-wrap gap-2 mt-4">
                    <h2>Input Izin Manual Admin (/admin/izin)</h2>
                    <span class="badgeCount">{{ $perizinanData['totalManualIzin'] }} Catatan</span>
                </div>

                <div class="table-responsive-desktop">
                    <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                        <table class="laporanTable">
                            <thead>
                                <tr>
                                    <th class="table-col-num">NO</th>
                                    <th>TUTOR</th>
                                    <th>TANGGAL</th>
                                    <th>STATUS</th>
                                    <th>MURID TERDAMPAK</th>
                                    <th>KETERANGAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($perizinanData['manualIzinRecords'] as $idx => $mi)
                                    <tr>
                                        <td class="p-3 font-bold text-muted">{{ $idx + 1 }}</td>
                                        <td class="font-semibold text-dark">{{ $mi->tutor_nama }}</td>
                                        <td class="font-bold white-space-nowrap">{{ \Carbon\Carbon::parse($mi->tgl_presensi)->format('d/m/Y') }}</td>
                                        <td>
                                            <span class="badge text-xs font-bold {{ $mi->status === 'sakit' ? 'bg-danger-light text-danger' : 'bg-warning-light text-warning' }}">
                                                {{ ucfirst($mi->status) }} (Manual)
                                            </span>
                                        </td>
                                        <td class="text-xs text-dark">{{ $mi->daftar_murid ?: '-' }} ({{ $mi->jumlah_murid }} Murid)</td>
                                        <td class="text-xs text-muted">{{ $mi->keterangan }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mobile-card-list mb-4">
                    @foreach($perizinanData['manualIzinRecords'] as $idx => $mi)
                        <div class="data-mobile-card">
                            <div class="dmc-header">
                                <div>
                                    <h3 class="dmc-title">{{ $mi->tutor_nama }}</h3>
                                    <div class="dmc-subtitle">{{ \Carbon\Carbon::parse($mi->tgl_presensi)->format('d/m/Y') }} • {{ $mi->jumlah_murid }} Murid</div>
                                </div>
                                <span class="badge text-xs font-bold bg-success-light text-success">{{ ucfirst($mi->status) }} Manual</span>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Murid &amp; Keterangan</div>
                                <div class="text-xs text-dark">{{ $mi->daftar_murid ?: '-' }} — {{ $mi->keterangan }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- 2. Pengajuan Lupa Lapor (Tutor & Magang) --}}
            <div class="sectionRow flex-between flex-wrap gap-2 mt-4">
                <h2>Pengajuan Lupa Lapor (Tutor &amp; Magang)</h2>
                <span class="badgeCount">{{ $perizinanData['totalLupaLapor'] }} Pengajuan</span>
            </div>

            {{-- Desktop Table --}}
            <div class="table-responsive-desktop">
                <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                    <table class="laporanTable">
                        <thead>
                            <tr>
                                <th class="table-col-num">NO</th>
                                <th>PEMOHON (TUTOR / MAGANG)</th>
                                <th>KETERANGAN / MURID</th>
                                <th>TANGGAL KEGIATAN</th>
                                <th>JAM SESI</th>
                                <th>ALASAN KOREKSI</th>
                                <th class="text-center">STATUS PERSETUJUAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($perizinanData['lupaRecords'] as $idx => $lp)
                                @php
                                    $isMagang = ($lp->role === 'magang') || empty($lp->tutor_id);
                                    $pemohonNama = $isMagang ? ($lp->user->nama_lengkap ?? 'Peserta Magang') : ($lp->tutor->nama_lengkap ?? '-');
                                    $lpMurid = $lp->murid ?? $lp->siswa;
                                    $keteranganItem = $isMagang ? ('Piket Magang: ' . ($lp->user->magang?->asal_instansi ?: 'Mitra PKBM')) : ($lpMurid->nama_murid ?? ($lpMurid->nama_siswa ?? '-'));
                                    $statusBadge = match($lp->status) {
                                        'disetujui' => 'bg-success-light text-success',
                                        'ditolak' => 'bg-danger-light text-danger',
                                        default => 'bg-warning-light text-warning',
                                    };
                                @endphp
                                <tr>
                                    <td class="p-3 font-bold text-muted">{{ $idx + 1 }}</td>
                                    <td class="font-semibold text-dark">
                                        <div class="d-flex items-center gap-1.5 flex-wrap">
                                            <span>{{ $pemohonNama }}</span>
                                            @if($isMagang)
                                                <span class="badge text-xs" style="background: rgba(245, 158, 11, 0.15); color: #b45309; padding: 2px 5px; border-radius: 4px;">Magang</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="font-semibold text-dark">{{ $keteranganItem }}</td>
                                    <td class="font-bold white-space-nowrap">{{ \Carbon\Carbon::parse($lp->tanggal)->format('d/m/Y') }}</td>
                                    <td class="font-bold text-success">{{ substr((string) $lp->jam_mulai, 0, 5) }} - {{ substr((string) $lp->jam_selesai, 0, 5) }}</td>
                                    <td class="text-xs text-dark" style="max-width: 300px;">
                                        {{ $lp->alasan }}
                                        @if($lp->foto_bukti)
                                            <div class="mt-1">
                                                <a href="{{ $lp->foto_bukti_url }}" target="_blank" class="btn-dokumen-lampiran" style="height: 24px; min-height: 24px; font-size: 10px; padding: 0 6px;">
                                                    <ion-icon name="image-outline"></ion-icon> Foto Bukti
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex items-center justify-center gap-1.5 flex-wrap">
                                            <span class="badge text-xs font-bold {{ $statusBadge }}">
                                                {{ ucfirst($lp->status) }}
                                            </span>
                                            @if($lp->status === 'pending')
                                                <form method="POST" action="{{ route('admin.lupa-lapor.setujui', $lp->id) }}" class="d-inline"
                                                    data-confirm="{{ $isMagang ? 'Setujui permohonan lupa lapor magang ini? Jam presensi kerja akan disahkan otomatis.' : 'Setujui permohonan lupa lapor sesi ini sebagai Administrator? Sesi KBM akan otomatis tercatat sah.' }}"
                                                    data-confirm-title="Setujui Lupa Lapor" data-confirm-type="success" data-confirm-btn="Ya, Setujui">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btnNavMaps text-xs py-1 px-2.5" style="background: #10b981; min-height: 28px; height: 28px; border-radius: 6px;" title="Setujui Lupa Lapor">
                                                        <ion-icon name="checkmark-outline"></ion-icon> Setujui
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.lupa-lapor.tolak', $lp->id) }}" class="d-inline"
                                                    data-confirm="Tolak permohonan lupa lapor ini?"
                                                    data-confirm-title="Tolak Lupa Lapor" data-confirm-type="danger" data-confirm-btn="Ya, Tolak">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btnNavMaps text-xs py-1 px-2.5" style="background: #ef4444; min-height: 28px; height: 28px; border-radius: 6px;" title="Tolak Lupa Lapor">
                                                        <ion-icon name="close-outline"></ion-icon> Tolak
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="table-empty-cell">
                                        <div class="tableEmptyState">
                                            <div class="tableEmptyIconWrap"><ion-icon name="time-outline"></ion-icon></div>
                                            <div class="tableEmptyTitle">Belum Ada Pengajuan Lupa Lapor</div>
                                            <div class="tableEmptyDesc">Tidak ada data pengajuan lupa lapor retroaktif pada periode yang dipilih.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards Lupa Lapor --}}
            <div class="mobile-card-list">
                @forelse($perizinanData['lupaRecords'] as $idx => $lp)
                    @php
                        $isMagang = ($lp->role === 'magang') || empty($lp->tutor_id);
                        $pemohonNama = $isMagang ? ($lp->user->nama_lengkap ?? 'Peserta Magang') : ($lp->tutor->nama_lengkap ?? '-');
                        $lpMurid = $lp->murid ?? $lp->siswa;
                        $keteranganItem = $isMagang ? ('Piket Magang: ' . ($lp->user->magang?->asal_instansi ?: 'Mitra PKBM')) : ('Murid: ' . ($lpMurid->nama_murid ?? ($lpMurid->nama_siswa ?? '-')));
                        $statusBadge = match($lp->status) {
                            'disetujui' => 'bg-success-light text-success',
                            'ditolak' => 'bg-danger-light text-danger',
                            default => 'bg-warning-light text-warning',
                        };
                    @endphp
                    <div class="data-mobile-card">
                        <div class="dmc-header">
                            <div>
                                <h3 class="dmc-title">{{ $pemohonNama }}</h3>
                                <div class="dmc-subtitle"><b class="text-dark">{{ $keteranganItem }}</b></div>
                            </div>
                            <span class="badge text-xs font-bold {{ $statusBadge }}">
                                {{ ucfirst($lp->status) }}
                            </span>
                        </div>
                        <div class="dmc-grid mb-2">
                            <div class="dmc-field">
                                <div class="dmc-label">Tanggal Mengajar</div>
                                <div class="dmc-value font-bold">{{ \Carbon\Carbon::parse($lp->tanggal)->format('d/m/Y') }}</div>
                            </div>
                            <div class="dmc-field">
                                <div class="dmc-label">Jam Sesi</div>
                                <div class="dmc-value text-success font-bold">{{ $lp->jam_mulai }} - {{ $lp->jam_selesai }}</div>
                            </div>
                        </div>
                        <div class="dmc-field">
                            <div class="dmc-label">Alasan Koreksi</div>
                            <div class="text-xs text-dark" style="background: var(--card-alt, #f8fafc); padding: 8px 10px; border-radius: 8px; border: 1px solid var(--border);">{{ $lp->alasan }}</div>
                        </div>
                        @if($lp->status === 'pending')
                            <div class="d-flex items-center gap-2 mt-2 pt-2 border-t border-border">
                                <form method="POST" action="{{ route('admin.lupa-lapor.setujui', $lp->id) }}" class="flex-1"
                                    data-confirm="Setujui permohonan lupa lapor sesi ini sebagai Administrator? Sesi KBM akan otomatis tercatat sah."
                                    data-confirm-title="Setujui Lupa Lapor" data-confirm-type="success" data-confirm-btn="Ya, Setujui">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="profileBtnPrimary text-xs py-1.5 w-full justify-center" style="background: #10b981; border-color: #10b981;">
                                        <ion-icon name="checkmark-outline"></ion-icon> Setujui
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.lupa-lapor.tolak', $lp->id) }}" class="flex-1"
                                    data-confirm="Tolak permohonan lupa lapor ini?"
                                    data-confirm-title="Tolak Lupa Lapor" data-confirm-type="danger" data-confirm-btn="Ya, Tolak">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btnOutlineDanger text-xs py-1.5 w-full justify-center">
                                        <ion-icon name="close-outline"></ion-icon> Tolak
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap"><ion-icon name="time-outline"></ion-icon></div>
                        <div class="tableEmptyTitle">Belum Ada Pengajuan Lupa Lapor</div>
                        <div class="tableEmptyDesc">Tidak ada data pengajuan lupa lapor retroaktif pada periode yang dipilih.</div>
                    </div>
                @endforelse
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- ── TAB 6: MATRIKS BUKU INDUK PRESENSI (1–31) ── --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'matriks')
            <div class="sectionRow flex-between flex-wrap gap-2">
                <div>
                    <h2>Buku Induk Presensi Bulanan (Ledger Dapodik / Akreditasi)</h2>
                    <div class="text-xs text-muted">
                        Bulan: <b>{{ \Carbon\Carbon::create(null, $inputBulan, 1)->translatedFormat('F') }} {{ $inputTahun }}</b> &bull; Total: <b>{{ $matriksData['totalSiswa'] }} Murid Aktif</b>
                    </div>
                </div>
                <div class="d-flex items-center gap-2">
                    <span class="badge text-xs bg-success-light text-success font-bold px-2 py-1">H: Hadir</span>
                    <span class="badge text-xs bg-warning-light text-warning font-bold px-2 py-1">I: Izin</span>
                    <span class="badge text-xs bg-info-light text-info font-bold px-2 py-1">S: Sakit</span>
                    <span class="badge text-xs bg-danger-light text-danger font-bold px-2 py-1">A: Alpa</span>
            </div>

            {{-- Swipe Guide Hint untuk Mobile --}}
            <div class="matriksSwipeHint">
                <ion-icon name="swap-horizontal-outline"></ion-icon>
                <span>Geser tabel ke samping untuk melihat seluruh tanggal 1 s/d {{ $matriksData['daysInMonth'] }}</span>
            </div>

            <div class="tableContainer m-0 mb-4 rounded-xl border-base overflow-x-auto" style="max-width: 100%;">
                <table class="laporanTable table-matriks-ledger" style="font-size: 11px;">
                    <thead>
                        <tr>
                            <th class="p-2 w-8 text-center sticky-col-1">NO</th>
                            <th class="p-2 sticky-col-2" style="min-width: 160px;">NAMA MURID</th>
                            <th class="p-2" style="min-width: 110px;">KELAS</th>
                            @for($d = 1; $d <= $matriksData['daysInMonth']; $d++)
                                @php
                                    $dayCarbon = \Carbon\Carbon::createFromDate($inputTahun, $inputBulan, $d);
                                    $isSunday = ($dayCarbon->dayOfWeek === \Carbon\Carbon::SUNDAY);
                                @endphp
                                <th class="p-1 text-center {{ $isSunday ? 'bg-danger-subtle text-danger' : '' }}" style="width: 24px; min-width: 24px;">
                                    <div>{{ $d }}</div>
                                    <div style="font-size: 8px; font-weight: normal;">{{ $dayCarbon->isoFormat('dd') }}</div>
                                </th>
                            @endfor
                            <th class="p-1 text-center bg-success-light text-success font-bold">H</th>
                            <th class="p-1 text-center bg-warning-light text-warning font-bold">I</th>
                            <th class="p-1 text-center bg-info-light text-info font-bold">S</th>
                            <th class="p-1 text-center bg-danger-light text-danger font-bold">A</th>
                            <th class="p-2 text-center" style="min-width: 60px;">KEAKTIFAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($matriksData['matrix'] as $index => $row)
                            @php
                                $murid = $row['murid'] ?? $row['siswa'];
                                $kelas = $murid->relKelas->nama_kelas ?? '-';
                            @endphp
                            <tr>
                                <td class="p-2 font-bold text-muted text-center sticky-col-1">{{ $index + 1 }}</td>
                                <td class="p-2 font-bold text-dark sticky-col-2 white-space-nowrap">{{ $murid->nama_murid ?? $murid->nama_siswa }}</td>
                                <td class="p-2 text-muted white-space-nowrap">{{ $kelas }}</td>
                                @foreach($row['days'] as $dNum => $dayInfo)
                                    @php
                                        $st = $dayInfo['status'];
                                        $cellClass = match($st) {
                                            'H' => 'bg-success-light text-success font-bold',
                                            'I' => 'bg-warning-light text-warning font-bold',
                                            'S' => 'bg-info-light text-info font-bold',
                                            'A' => 'bg-danger-light text-danger font-bold',
                                            'L' => 'bg-danger-subtle text-danger',
                                            default => 'text-muted'
                                        };
                                    @endphp
                                    <td class="p-1 text-center {{ $cellClass }}" style="width: 24px; font-size: 10px;">
                                        {{ $st }}
                                    </td>
                                @endforeach
                                <td class="p-1 text-center font-bold text-success">{{ $row['hadir'] }}</td>
                                <td class="p-1 text-center font-bold text-warning">{{ $row['izin'] }}</td>
                                <td class="p-1 text-center font-bold text-info">{{ $row['sakit'] }}</td>
                                <td class="p-1 text-center font-bold text-danger">{{ $row['alpha'] }}</td>
                                <td class="p-2 text-center font-bold {{ $row['keaktifan'] >= 80 ? 'text-success' : ($row['keaktifan'] >= 50 ? 'text-warning' : 'text-danger') }}">
                                    {{ $row['keaktifan'] }}%
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 4 + $matriksData['daysInMonth'] + 5 }}" class="text-center p-6 text-muted">
                                    Tidak ada data murid aktif yang cocok dengan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        {{-- ── Modal Foto ── --}}
        <div class="modal-overlay" id="photoModal" onclick="if(event.target===this)closeModal('photoModal')">
            <div class="modal-box">
                <div class="modal-header">
                    <span id="photoModalTitle">Foto Presensi</span>
                    <button class="modal-close" onclick="closeModal('photoModal')">&times;</button>
                </div>
                <div class="modal-body">
                    <img id="photoModalImg" src="" alt="Foto presensi">
                </div>
            </div>
        </div>

        {{-- ── Modal Maps (Leaflet Interactive GIS) ── --}}
        <div class="modal-overlay" id="mapModal" onclick="if(event.target===this)closeModal('mapModal')">
            <div class="modal-box modal-box-map">
                <div class="modal-header-map">
                    <div class="modal-header-info">
                        <div class="modal-header-badge">VERIFIKASI GEOFENCE &amp; LOKASI</div>
                        <h3 id="mapModalTitle" class="modal-map-title">Verifikasi Lokasi Presensi</h3>
                        <div id="mapModalSub" class="modal-map-subtitle">Memuat koordinat GPS...</div>
                    </div>
                    <button type="button" class="modal-close" onclick="closeModal('mapModal')" aria-label="Tutup">&times;</button>
                </div>
                <div class="modal-body-map">
                    <div id="mapModalBadge" class="map-geofence-alert d-none"></div>
                    <div class="map-modal-frame-wrapper">
                        <div id="adminMapContainer" class="map-modal-leaflet"></div>
                    </div>
                    <div class="map-modal-info-grid">
                        <div class="map-modal-info-item">
                            <span class="map-info-lbl">Koordinat GPS Presensi</span>
                            <span id="mapModalCoords" class="map-info-val font-mono">-</span>
                        </div>
                        <div class="map-modal-info-item">
                            <span class="map-info-lbl">Pusat Titik &amp; Batas Radius</span>
                            <span id="mapModalTargetInfo" class="map-info-val">-</span>
                        </div>
                        <div class="map-modal-info-item full-width">
                            <div class="d-flex justify-between items-center flex-wrap gap-2">
                                <div class="text-xs text-muted">
                                    Jarak ke Titik Pusat: <strong id="mapModalDistance" class="text-dark">-</strong>
                                </div>
                                <a id="btnAdminGoogleMaps" href="#" target="_blank" class="btnNavMaps">
                                    <ion-icon name="open-outline"></ion-icon> Buka Google Maps
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Scripts & Charts Initialization ── --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chartsPanel = document.getElementById('laporanChartsPanel');
            const chartsBody = document.getElementById('laporanChartsBody');
            const toggleBtn = document.getElementById('btnToggleLaporanCharts');
            const toggleText = document.getElementById('laporanChartsToggleText');
            const toggleIcon = document.getElementById('laporanChartsToggleIcon');
            const STORAGE_KEY = 'pikat_laporan_charts_open';
            let chartsInitialized = false;

            function initLaporanChartsOnce() {
                if (chartsInitialized) return;
                chartsInitialized = true;

                const chartEmptyHtml = '<div class="tableEmptyState" style="padding: 28px 12px;">'
                    + '<div class="tableEmptyIconWrap"><ion-icon name="bar-chart-outline"></ion-icon></div>'
                    + '<div class="tableEmptyTitle">Belum Ada Data Presensi</div>'
                    + '<div class="tableEmptyDesc">Tidak ada aktivitas presensi pada rentang tanggal filter yang dipilih.</div>'
                    + '</div>';

            // Helper: chart tren harian per entitas (auto-swap line -> stacked bar >30 hari)
            function initTrendChart(canvasId, datasets) {
                const ctx = document.getElementById(canvasId);
                if (!ctx) return;
                const labels = {!! json_encode($chartLabels) !!};

                const hasData = datasets.some(function (ds) {
                    return ds.data.some(function (v) { return v > 0; });
                });
                if (!hasData) {
                    ctx.closest('.chartWrapper').innerHTML = chartEmptyHtml;
                    return;
                }

                const useStackedBar = labels.length > 30;
                datasets.forEach(function (ds) {
                    Object.assign(ds, {
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: labels.length > 30 ? 0 : 3
                    }, useStackedBar ? { fill: false, borderWidth: 1 } : {});
                });

                new Chart(ctx.getContext('2d'), {
                    type: useStackedBar ? 'bar' : 'line',
                    data: { labels: labels, datasets: datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: { boxWidth: 12, font: { size: 11 } }
                            }
                        },
                        scales: {
                            x: {
                                stacked: useStackedBar,
                                ticks: {
                                    maxRotation: useStackedBar ? 45 : 0,
                                    autoSkip: true,
                                    maxTicksLimit: useStackedBar ? 12 : 20,
                                    font: { size: 10 }
                                }
                            },
                            y: {
                                stacked: useStackedBar,
                                beginAtZero: true,
                                ticks: { precision: 0 }
                            }
                        }
                    }
                });
            }

            // 1. Tren Kehadiran Tutor (Sesi KBM)
            initTrendChart('tutorTrendChart', [
                {
                    label: 'Sesi Hadir',
                    data: {!! json_encode($chartDataHadir) !!},
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.1)'
                },
                {
                    label: 'Izin / Sakit',
                    data: {!! json_encode($chartDataIzin) !!},
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)'
                }
            ]);

            // 2. Tren Presensi Murid Mandiri
            initTrendChart('muridTrendChart', [
                {
                    label: 'Presensi Hadir',
                    data: {!! json_encode($chartDataMurid ?? []) !!},
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2, 132, 199, 0.1)'
                }
            ]);

            // 3. Tren Kehadiran Pegawai & Magang
            initTrendChart('pegawaiTrendChart', [
                {
                    label: 'Pegawai',
                    data: {!! json_encode($chartDataPegawai ?? []) !!},
                    borderColor: '#8b5cf6',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)'
                },
                {
                    label: 'Magang (PKL)',
                    data: {!! json_encode($chartDataMagang ?? []) !!},
                    borderColor: '#ec4899',
                    backgroundColor: 'rgba(236, 72, 153, 0.1)'
                }
            ]);

            // 2. Donut Chart: Moda Pembelajaran
            const modaCtx = document.getElementById('modaChart');
            if (modaCtx) {
                const modaLabels = {!! json_encode($modaLabels) !!};
                const modaData = {!! json_encode($modaData) !!};

                if (modaData.some(function (v) { return v > 0; })) {
                    new Chart(modaCtx.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: modaLabels,
                            datasets: [{
                                data: modaData,
                                backgroundColor: ['#10b981', '#f59e0b', '#0284c7'],
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' }
                            }
                        }
                    });
                } else {
                    modaCtx.closest('.chartWrapper').innerHTML = chartEmptyHtml;
                }
            }

            // 3. Donut Chart: Komposisi Status Kehadiran Gabungan 4 Entitas
            const statusCtx = document.getElementById('statusChart');
            if (statusCtx) {
                const statusLabels = ['Hadir', 'Sedang Berjalan', 'Izin', 'Sakit', 'Alpha'];
                const statusData = [
                    {{ $statusComposition['hadir'] }},
                    {{ $statusComposition['proses'] }},
                    {{ $statusComposition['izin'] }},
                    {{ $statusComposition['sakit'] }},
                    {{ $statusComposition['alpha'] }}
                ];

                if (statusData.some(function (v) { return v > 0; })) {
                    new Chart(statusCtx.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: statusLabels,
                            datasets: [{
                                data: statusData,
                                backgroundColor: ['#10b981', '#0284c7', '#f59e0b', '#8b5cf6', '#ef4444'],
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '58%',
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { boxWidth: 12, font: { size: 11 }, usePointStyle: true }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function (ctx) {
                                            const total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                                            const pct = total > 0 ? Math.round((ctx.parsed / total) * 100) : 0;
                                            return ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                                        }
                                    }
                                }
                            }
                        }
                    });
                } else {
                    statusCtx.closest('.chartWrapper').innerHTML = chartEmptyHtml;
                }
            }

            // 4. Donut Chart: Status Verifikasi Perizinan (Hanya Tab Perizinan)
            const verifCtx = document.getElementById('verifChart');
            if (verifCtx) {
                const verifLabels = ['Menunggu Verifikasi', 'Disetujui', 'Ditolak'];
                const verifData = [
                    {{ $perizinanData['totalPending'] }},
                    {{ $perizinanData['totalDisetujui'] }},
                    {{ $perizinanData['totalDitolak'] }}
                ];

                if (verifData.some(function (v) { return v > 0; })) {
                    new Chart(verifCtx.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: verifLabels,
                            datasets: [{
                                data: verifData,
                                backgroundColor: ['#f59e0b', '#10b981', '#ef4444'],
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '58%',
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { boxWidth: 12, font: { size: 11 }, usePointStyle: true }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function (ctx) {
                                            const total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                                            const pct = total > 0 ? Math.round((ctx.parsed / total) * 100) : 0;
                                            return ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                                        }
                                    }
                                }
                            }
                        }
                    });
                } else {
                    verifCtx.closest('.chartWrapper').innerHTML = chartEmptyHtml;
                }
            }
            } // end initLaporanChartsOnce

            function setChartsPanelOpen(isOpen, persist) {
                if (!chartsBody || !toggleBtn) return;
                chartsBody.hidden = !isOpen;
                chartsPanel?.classList.toggle('is-open', isOpen);
                toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (toggleText) toggleText.textContent = isOpen ? 'Sembunyikan Grafik' : 'Tampilkan Grafik';
                if (toggleIcon) toggleIcon.setAttribute('name', isOpen ? 'chevron-up-outline' : 'chevron-down-outline');
                if (isOpen) {
                    requestAnimationFrame(() => initLaporanChartsOnce());
                }
                if (persist) {
                    try { localStorage.setItem(STORAGE_KEY, isOpen ? '1' : '0'); } catch (_) {}
                }
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    setChartsPanelOpen(chartsBody.hidden, true);
                });
            }

            // Default tertutup agar halaman langsung fokus pada data presensi;
            // buka otomatis hanya jika pengguna sebelumnya memilih membukanya.
            let savedOpen = false;
            try { savedOpen = localStorage.getItem(STORAGE_KEY) === '1'; } catch (_) {}
            setChartsPanelOpen(savedOpen, false);
        });

        // Map Constants

        const SEKOLAH_LAT = {{ config('lokasi.sekolah_lat', -6.9308526) }};
        const SEKOLAH_LNG = {{ config('lokasi.sekolah_lng', 107.6074633) }};
        const SEKOLAH_RADIUS = {{ config('lokasi.radius_meter', 100) }};
        const SEKOLAH_NAMA = @json(config('lokasi.sekolah_nama', 'PKBM Pikat'));

        let adminLeafletMap = null;
        let adminSekolahMarker = null;
        let adminPresensiMarker = null;
        let adminGeofenceCircle = null;
        let adminMeasureLine = null;

        function calcHaversine(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function openPhotoModal(src, title) {
            document.getElementById('photoModalImg').src = src;
            document.getElementById('photoModalTitle').textContent = title;
            document.getElementById('photoModal').classList.add('active');
        }

        function openMapModal(lokasi, nama, moda, titikNama, tLat, tLng, tRad) {
            var parts = (lokasi || '').split(',');
            if (parts.length < 2) {
                alert('Format koordinat lokasi tidak valid: ' + lokasi);
                return;
            }

            var lat = parseFloat(parts[0].trim());
            var lng = parseFloat(parts[1].trim());

            if (isNaN(lat) || isNaN(lng)) {
                alert('Koordinat GPS tidak valid.');
                return;
            }

            var targetLat = tLat ? parseFloat(tLat) : SEKOLAH_LAT;
            var targetLng = tLng ? parseFloat(tLng) : SEKOLAH_LNG;
            var targetRadius = tRad ? parseInt(tRad) : SEKOLAH_RADIUS;
            var targetNama = titikNama || SEKOLAH_NAMA;

            document.getElementById('mapModalTitle').textContent = 'Lokasi Presensi: ' + (nama || 'Presensi');
            document.getElementById('mapModalSub').textContent = 'Titik Absen: ' + targetNama + (moda ? ' • ' + moda : '');
            document.getElementById('mapModalCoords').textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
            document.getElementById('mapModalTargetInfo').textContent = targetNama + ' (' + targetRadius + ' m)';
            document.getElementById('btnAdminGoogleMaps').href = 'https://www.google.com/maps?q=' + lat + ',' + lng;

            document.getElementById('mapModal').classList.add('active');

            setTimeout(function () {
                initAdminMap(lat, lng, nama, moda, targetLat, targetLng, targetRadius, targetNama);
            }, 50);
        }

        function initAdminMap(lat, lng, nama, moda, targetLat, targetLng, targetRadius, targetNama) {
            var container = document.getElementById('adminMapContainer');
            if (!container) return;

            if (typeof window.L === 'undefined') {
                setTimeout(function () {
                    initAdminMap(lat, lng, nama, moda, targetLat, targetLng, targetRadius, targetNama);
                }, 100);
                return;
            }

            var dist = calcHaversine(lat, lng, targetLat, targetLng);
            var distFormatted = dist.toFixed(1);
            var isWithin = dist <= targetRadius;

            var distEl = document.getElementById('mapModalDistance');
            if (distEl) distEl.textContent = distFormatted + ' Meter';

            var badge = document.getElementById('mapModalBadge');
            if (badge) {
                badge.classList.remove('d-none', 'within', 'outside', 'unrestricted');
                var isUnrestricted = (moda && (moda.toLowerCase().includes('online') || moda.toLowerCase().includes('home visit')));

                if (isUnrestricted) {
                    badge.classList.add('unrestricted');
                    badge.innerHTML = '<ion-icon name="information-circle-outline"></ion-icon> <span><b>Moda ' + moda + '</b> (Bebas Radius Geofence &bull; Jarak: ' + distFormatted + ' m)</span>';
                } else if (isWithin) {
                    badge.classList.add('within');
                    badge.innerHTML = '<ion-icon name="checkmark-circle-outline"></ion-icon> <span><b>Di Dalam Radius</b> (' + distFormatted + ' m &bull; Batas: ' + targetRadius + ' m)</span>';
                } else {
                    badge.classList.add('outside');
                    badge.innerHTML = '<ion-icon name="alert-circle-outline"></ion-icon> <span><b>Di Luar Radius</b> (' + distFormatted + ' m &bull; Batas: ' + targetRadius + ' m)</span>';
                }
            }

            var targetPin = L.divIcon({
                className: 'custom-leaflet-marker',
                html: '<div style="background:#ef4444;width:24px;height:24px;border-radius:50%;border:3px solid #ffffff;box-shadow:0 2px 8px rgba(0,0,0,0.35);"></div>',
                iconSize: [24, 24],
                iconAnchor: [12, 12]
            });

            var userPin = L.divIcon({
                className: 'custom-leaflet-marker',
                html: '<div style="background:#0284c7;width:24px;height:24px;border-radius:50%;border:3px solid #ffffff;box-shadow:0 2px 8px rgba(0,0,0,0.35);"></div>',
                iconSize: [24, 24],
                iconAnchor: [12, 12]
            });

            if (!adminLeafletMap) {
                adminLeafletMap = L.map('adminMapContainer', { zoomControl: true, scrollWheelZoom: false }).setView([targetLat, targetLng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(adminLeafletMap);

                adminSekolahMarker = L.marker([targetLat, targetLng], { icon: targetPin }).addTo(adminLeafletMap);
                adminSekolahMarker.bindPopup('<b>' + targetNama + '</b><br>Pusat Geofence (' + targetRadius + ' m)');

                adminGeofenceCircle = L.circle([targetLat, targetLng], {
                    color: '#0284c7', fillColor: '#38bdf8', fillOpacity: 0.2, radius: targetRadius
                }).addTo(adminLeafletMap);
            } else {
                adminSekolahMarker.setLatLng([targetLat, targetLng]);
                adminGeofenceCircle.setLatLng([targetLat, targetLng]).setRadius(targetRadius);
            }

            if (adminPresensiMarker) {
                adminPresensiMarker.setLatLng([lat, lng]);
            } else {
                adminPresensiMarker = L.marker([lat, lng], { icon: userPin }).addTo(adminLeafletMap);
            }

            if (adminMeasureLine) {
                adminMeasureLine.setLatLngs([[lat, lng], [targetLat, targetLng]]);
            } else {
                adminMeasureLine = L.polyline([[lat, lng], [targetLat, targetLng]], {
                    color: isWithin ? '#10b981' : '#ef4444', weight: 3, dashArray: '6, 6'
                }).addTo(adminLeafletMap);
            }

            var bounds = L.latLngBounds([[targetLat, targetLng], [lat, lng]]);
            adminLeafletMap.fitBounds(bounds, { padding: [40, 40] });
            setTimeout(() => { if (adminLeafletMap) adminLeafletMap.invalidateSize(); }, 100);
        }


        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
            if (id === 'photoModal') document.getElementById('photoModalImg').src = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModal('photoModal');
                closeModal('mapModal');
            }
        });
    </script>
@endsection