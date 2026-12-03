@extends(auth()->user()->role === 'kepala_sekolah' ? 'layouts.kepsek' : 'layouts.admin')

@php
    $rolePrefix = auth()->user()->role === 'kepala_sekolah' ? 'kepsek' : 'admin';
@endphp

@section('title', 'Rekapitulasi Payroll & Honorarium - ' . ($rolePrefix === 'kepsek' ? 'Kepala Sekolah' : 'Admin'))

@section('content')
    @php
        $periodStatus = $period?->status ?? 'belum_dibuat';
        $isPublishedPeriod = $periodStatus === 'published';
    @endphp
    <div class="payroll-container">
        {{-- ── Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">LAPORAN KEUANGAN &amp; PAYROLL</div>
                    <h1 class="laporanHeaderTitle">Rekapitulasi Penggajian &amp; Honorarium Tutor</h1>
                    <div class="laporanHeaderSub">Periode:
                        {{ strtoupper(\Carbon\Carbon::create()->month($bulan)->translatedFormat('F') . ' ' . $tahun) }}
                    </div>
                    <p class="laporanHeaderDesc">Kalkulasi honorarium mengajar terverifikasi berbasis Master Tarif SK,
                        durasi sesi KBM, dan anggaran bulanan lembaga.</p>

                    @php
                        $payrollFlowSteps = [
                            'belum_dibuat' => 'Belum Dibuat',
                            'draft' => 'Draft',
                            'review' => 'Review',
                            'terverifikasi' => 'Terverifikasi',
                            'locked' => 'Disetujui KS',
                            'published' => 'Dipublikasikan',
                        ];
                        $currentFlowIndex = array_search($periodStatus, array_keys($payrollFlowSteps), true);
                    @endphp
                    <div class="payrollFlowSteps" role="status" aria-label="Status alur periode payroll">
                        @foreach($payrollFlowSteps as $st => $lbl)
                            <span class="payrollFlowChip {{ $periodStatus === $st ? 'is-active' : ($currentFlowIndex !== false && array_search($st, array_keys($payrollFlowSteps), true) < $currentFlowIndex ? 'is-done' : '') }}">
                                <ion-icon name="{{ $periodStatus === $st ? 'radio-button-on-outline' : ($currentFlowIndex !== false && array_search($st, array_keys($payrollFlowSteps), true) < $currentFlowIndex ? 'checkmark-outline' : 'ellipse-outline') }}"></ion-icon>
                                {{ $lbl }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="laporanHeaderActions header-actions-group">
                    <a href="{{ $rolePrefix === 'admin' ? route('admin.laporan.index') : route('kepsek.laporan', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="profileBtnPrimary btn-action-info btn-header-action">
                        <ion-icon name="bar-chart-outline"></ion-icon> Log Presensi KBM
                    </a>
                    <a href="{{ route($rolePrefix . '.payroll.rekap-excel', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="profileBtnPrimary btn-action-success btn-header-action">
                        <ion-icon name="document-outline"></ion-icon> Export Excel
                    </a>
                    <a href="{{ route($rolePrefix . '.payroll.rekap-pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="profileBtnPrimary btn-action-success btn-header-action">
                        <ion-icon name="document-text-outline"></ion-icon> Export PDF
                    </a>
                    @if($rolePrefix === 'admin')
                        <a href="{{ route('admin.kategori-tutorial.index') }}" class="profileBtnPrimary btn-action-purple btn-header-action">
                            <ion-icon name="options-outline"></ion-icon> Master Tarif SK
                        </a>

                        @if(in_array($periodStatus, ['belum_dibuat', 'draft', 'review'], true))
                            <form method="POST" action="{{ route('admin.payroll.period.draft') }}" class="payroll-action-form">
                                @csrf
                                <input type="hidden" name="bulan" value="{{ $bulan }}">
                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                <button type="submit" class="profileBtnPrimary btn-action-primary btn-header-action">
                                    <ion-icon name="create-outline"></ion-icon> {{ $period ? 'Perbarui Draft' : 'Buat Draft Periode' }}
                                </button>
                            </form>
                        @endif

                        @if(in_array($periodStatus, ['draft', 'review'], true))
                            <form method="POST" action="{{ route('admin.payroll.period.verify') }}" class="payroll-action-form">
                                @csrf
                                <input type="hidden" name="bulan" value="{{ $bulan }}">
                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                <button type="submit" class="profileBtnPrimary btn-action-primary btn-header-action">
                                    <ion-icon name="checkmark-done-outline"></ion-icon> Verifikasi Periode
                                </button>
                            </form>
                        @endif

                        @if($periodStatus === 'locked')
                            <form method="POST" action="{{ route('admin.payroll.period.publish') }}" class="payroll-action-form">
                                @csrf
                                <input type="hidden" name="bulan" value="{{ $bulan }}">
                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                <button type="submit" class="profileBtnPrimary btn-action-success btn-header-action">
                                    <ion-icon name="megaphone-outline"></ion-icon> Publikasikan Slip
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('admin.payroll.broadcast-notifikasi') }}"
                            data-confirm="Kirim notifikasi pengumuman slip gaji periode ini ke seluruh perangkat tutor yang terdaftar?"
                            data-confirm-title="Broadcast Slip Gaji" data-confirm-type="info"
                            data-confirm-btn="Ya, Kirim Notifikasi" class="payroll-action-form">
                            @csrf
                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <button type="submit"
                                class="profileBtnPrimary btn-action-purple-light btn-header-action"
                                @if(! $isPublishedPeriod) disabled title="Periode harus dipublikasikan (published) terlebih dahulu sebelum broadcast slip gaji" @endif>
                                <ion-icon name="notifications-outline"></ion-icon> Umumkan ke Tutor
                            </button>
                        </form>
                    @elseif($rolePrefix === 'kepsek' && $periodStatus === 'terverifikasi')
                        <form method="POST" action="{{ route('kepsek.payroll.period.lock') }}" class="payroll-action-form">
                            @csrf
                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <button type="submit" class="profileBtnPrimary btn-action-success btn-header-action">
                                <ion-icon name="lock-closed-outline"></ion-icon> Setujui &amp; Kunci Periode
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Filter Bar ── --}}
        <div class="laporanFilterCard">
            <div class="laporanFilterHeaderMobile">
                <div class="filterMobileSummary">
                    <span class="filterMobileIcon"><ion-icon name="filter-outline"></ion-icon></span>
                    <div class="filterMobileTexts">
                        <span class="filterMobileTitle">Parameter &amp; Filter Penggajian</span>
                        <span class="filterMobileSub">{{ \Carbon\Carbon::create()->month($bulan)->translatedFormat('F') }} {{ $tahun }}</span>
                    </div>
                </div>
                <button type="button" class="btnToggleFilterMobile" aria-expanded="false">
                    <span class="filterToggleText">Buka Filter</span>
                    <ion-icon name="chevron-down-outline" class="filterToggleIcon"></ion-icon>
                </button>
            </div>
            <form method="GET" action="{{ route($rolePrefix . '.payroll.index') }}" class="filter-form laporanFilterFormBody">
                <div class="filter-group">
                    <label class="filter-label">Bulan Penggajian:</label>
                    <select name="bulan" class="filter-select" onchange="this.form.submit()">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label class="filter-label">Tahun Anggaran:</label>
                    <select name="tahun" class="filter-select" onchange="this.form.submit()">
                        @foreach($tahunOptions as $y)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-actions-full">
                    <button type="submit" class="btn-filter-primary">
                        <ion-icon name="filter-outline"></ion-icon> Terapkan Filter
                    </button>
                </div>
            </form>
        </div>

        {{-- ── KPI Summary Cards ── --}}
        <div class="kpi-grid">
            <div class="kpi-card emerald">
                <div class="kpi-top">
                    <div class="kpi-label">Total Anggaran Honorarium</div>
                    <div class="kpi-icon-wrap">
                        <ion-icon name="wallet-outline"></ion-icon>
                    </div>
                </div>
                <div>
                    <div class="kpi-val">{{ $summary['formatted_total_anggaran'] }}</div>
                    <div class="kpi-sub">Periode {{ $summary['periode_label'] }}</div>
                </div>
            </div>

            <div class="kpi-card blue">
                <div class="kpi-top">
                    <div class="kpi-label">Total Jam Mengajar</div>
                    <div class="kpi-icon-wrap">
                        <ion-icon name="time-outline"></ion-icon>
                    </div>
                </div>
                <div>
                    <div class="kpi-val">{{ $summary['total_jam_global'] }} Jam</div>
                    <div class="kpi-sub">{{ $summary['total_sesi_global'] }} Total Sesi Terverifikasi</div>
                </div>
            </div>

            <div class="kpi-card amber">
                <div class="kpi-top">
                    <div class="kpi-label">Penerima Honor Bulanan</div>
                    <div class="kpi-icon-wrap">
                        <ion-icon name="people-outline"></ion-icon>
                    </div>
                </div>
                <div>
                    <div class="kpi-val">{{ $summary['total_tutor'] }} Tutor &bull; {{ count($summary['pegawai_payrolls']) }} Staf</div>
                    <div class="kpi-sub">Tutor KBM &amp; Pegawai Operasional PKBM</div>
                </div>
            </div>
        </div>

        @php
            $activeTab = request()->get('tab', 'tutor');
        @endphp

        <div class="payroll-tab-nav-wrap mb-4">
            <div class="payroll-tab-nav">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'tutor']) }}" class="laporanTabBtn {{ $activeTab === 'tutor' ? 'active' : '' }}">
                    <ion-icon name="school-outline"></ion-icon>
                    <span class="tab-label-text">
                        <span class="tab-label-desktop">Honor Mengajar Tutor (KBM)</span>
                        <span class="tab-label-mobile">Honor Tutor (KBM)</span>
                    </span>
                    <span class="tabBadge">{{ count($summary['payrolls']) }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'pegawai']) }}" class="laporanTabBtn {{ $activeTab === 'pegawai' ? 'active' : '' }}">
                    <ion-icon name="briefcase-outline"></ion-icon>
                    <span class="tab-label-text">
                        <span class="tab-label-desktop">Honor Pegawai (Admin &amp; Kepsek)</span>
                        <span class="tab-label-mobile">Honor Pegawai</span>
                    </span>
                    <span class="tabBadge">{{ count($summary['pegawai_payrolls']) }}</span>
                </a>
            </div>
        </div>

        @if($activeTab === 'tutor')
        {{-- ── Table & Card Container Tutor ── --}}
        <div class="table-container">
            <div class="table-header-bar-pegawai">
                <div class="table-header-left">
                    <div class="table-header-title">
                        <ion-icon name="list-outline" class="text-primary"></ion-icon>
                        <span>Daftar Honorarium Tutor - Periode {{ $summary['periode_label'] }}</span>
                    </div>
                    <span class="badge-chip jam pegawai-count-badge">
                        <ion-icon name="people-outline"></ion-icon>
                        <span>{{ count($summary['payrolls']) }} Tutor</span>
                    </span>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="table-responsive-desktop overflow-x-auto">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th class="text-center w-10">No</th>
                            <th>Nama Tutor &amp; Identitas</th>
                            <th class="text-center">Sesi Hadir</th>
                            <th class="text-center">Izin / Sakit</th>
                            <th class="text-center">Total Jam</th>
                            <th class="text-right">Total Honorarium</th>
                            <th class="text-right min-w-140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summary['payrolls'] as $idx => $p)
                            <tr>
                                <td class="text-center text-muted font-bold">{{ $idx + 1 }}</td>
                                <td>
                                    <strong class="text-dark d-block text-md">{{ $p['tutor']->nama_lengkap }}</strong>
                                    <span class="text-xs text-muted">NIK: {{ $p['tutor']->nik }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge-chip hadir">{{ $p['total_sesi_hadir'] }} sesi</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge-chip izin">{{ $p['total_izin_sakit'] }} hari</span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $startDateMonth = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
                                        $endDateMonth = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();
                                        $logPresensiUrl = $rolePrefix === 'admin'
                                            ? route('admin.laporan.index', ['tutor_id' => $p['tutor']->id, 'start_date' => $startDateMonth, 'end_date' => $endDateMonth])
                                            : route('kepsek.laporan', ['tutor_id' => $p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]);
                                    @endphp
                                    <a href="{{ $logPresensiUrl }}" class="badge-chip jam"
                                        title="Klik untuk membuka log presensi tutor ini di Laporan">
                                        {{ $p['total_jam'] }} Jam <ion-icon name="open-outline"></ion-icon>
                                    </a>
                                </td>
                                <td class="text-right font-extrabold text-success text-md">
                                    {{ $p['formatted_total_honor_bersih'] ?? $p['formatted_total_honor'] }}
                                </td>
                                <td class="text-right">
                                    <div class="d-flex gap-1 justify-end">
                                        <a href="{{ route($rolePrefix . '.payroll.show', [$p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                            class="smallBtn edit btn-table-action" title="Lihat rincian per murid">
                                            <ion-icon name="eye-outline"></ion-icon> Detail
                                        </a>
                                        <a href="{{ route($rolePrefix . '.payroll.export-simpikat-json', [$p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                            class="smallBtn btn-table-action" title="Unduh Berkas JSON Siap Impor ke SIMPIKAT">
                                            <ion-icon name="sync-outline" class="text-indigo"></ion-icon> SIMPIKAT
                                        </a>
                                        <a href="{{ route($rolePrefix . '.payroll.slip-pdf', [$p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                            class="smallBtn btn-emerald-sm btn-table-action" title="Unduh Slip Gaji PDF">
                                            <ion-icon name="download-outline"></ion-icon> Slip
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="table-empty-cell">
                                    <div class="tableEmptyState">
                                        <div class="tableEmptyIconWrap emerald">
                                            <ion-icon name="wallet-outline" class="tableEmptyIcon"></ion-icon>
                                        </div>
                                        <div class="tableEmptyTitle">Belum Ada Data Honorarium</div>
                                        <div class="tableEmptyDesc">Belum ada rekaman presensi atau perhitungan honorarium untuk
                                             periode ini.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards List --}}
            <div class="mobile-payroll-list">
                @forelse($summary['payrolls'] as $idx => $p)
                    @php
                        $startDateMonth = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
                        $endDateMonth = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();
                        $logPresensiUrl = $rolePrefix === 'admin'
                            ? route('admin.laporan.index', ['tutor_id' => $p['tutor']->id, 'start_date' => $startDateMonth, 'end_date' => $endDateMonth])
                            : route('kepsek.laporan', ['tutor_id' => $p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]);
                    @endphp
                    <div class="payroll-mobile-card">
                        <div class="pmc-header">
                            <div>
                                <h4 class="pmc-name">{{ $p['tutor']->nama_lengkap }}</h4>
                                <div class="pmc-nik">NIK: {{ $p['tutor']->nik }}</div>
                            </div>
                            <span class="text-xs font-bold text-muted">#{{ $idx + 1 }}</span>
                        </div>

                        <div class="pmc-stats">
                            <div class="pmc-stat-item">
                                <div class="val text-success">{{ $p['total_sesi_hadir'] }}</div>
                                <div class="lbl">Hadir</div>
                            </div>
                            <div class="pmc-stat-item">
                                <div class="val text-muted">{{ $p['total_izin_sakit'] }}</div>
                                <div class="lbl">Izin/Sakit</div>
                            </div>
                            <div class="pmc-stat-item">
                                <a href="{{ $logPresensiUrl }}" class="text-no-decor" title="Lihat log presensi">
                                    <div class="val d-flex items-center justify-center gap-1 text-primary">
                                        {{ $p['total_jam'] }} J <ion-icon name="open-outline" class="text-xs"></ion-icon>
                                    </div>
                                    <div class="lbl text-primary">Jam</div>
                                </a>
                            </div>
                        </div>

                        <div class="pmc-footer">
                            <div>
                                <div class="pmc-honor-label">Take-Home Pay</div>
                                <div class="pmc-honor-val">{{ $p['formatted_total_honor_bersih'] ?? $p['formatted_total_honor'] }}</div>
                            </div>
                            <div class="pmc-actions">
                                <a href="{{ route($rolePrefix . '.payroll.show', [$p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                    class="smallBtn edit btn-table-action">
                                    <ion-icon name="eye-outline"></ion-icon> Rincian
                                </a>
                                <a href="{{ route($rolePrefix . '.payroll.export-simpikat-json', [$p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                    class="smallBtn btn-table-action" title="Unduh Berkas JSON Siap Impor ke SIMPIKAT">
                                    <ion-icon name="sync-outline"></ion-icon> SIMPIKAT
                                </a>
                                <a href="{{ route($rolePrefix . '.payroll.slip-pdf', [$p['tutor']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                    class="smallBtn btn-emerald-sm btn-table-action">
                                    <ion-icon name="download-outline"></ion-icon> Slip
                                </a>
                            </div>
                        </div>
                    </div>

                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap emerald">
                            <ion-icon name="wallet-outline" class="tableEmptyIcon"></ion-icon>
                        </div>
                        <div class="tableEmptyTitle">Belum Ada Data Honorarium</div>
                        <div class="tableEmptyDesc">Belum ada rekaman presensi atau perhitungan honorarium untuk periode ini.
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
        @else
        {{-- ── Table & Card Container Pegawai ── --}}
        <div class="table-container">
            <div class="table-header-bar-pegawai">
                <div class="table-header-left">
                    <div class="table-header-title">
                        <ion-icon name="briefcase-outline" class="text-indigo-600"></ion-icon>
                        <span>Daftar Honor Pegawai &amp; Pimpinan - Periode {{ $summary['periode_label'] }}</span>
                    </div>
                    <span class="badge-chip jam pegawai-count-badge">
                        <ion-icon name="people-outline"></ion-icon>
                        <span>{{ count($summary['pegawai_payrolls']) }} Pegawai</span>
                    </span>
                </div>
                <div class="table-header-actions simpikat-pegawai-actions">
                    <a href="{{ route($rolePrefix . '.payroll.export-simpikat-pegawai-json', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="btn-simpikat btn-simpikat-json" title="Unduh Berkas JSON Kas Pegawai Siap Impor ke SIMPIKAT">
                        <ion-icon name="sync-outline"></ion-icon>
                        <span>SIMPIKAT JSON</span>
                    </a>
                    <a href="{{ route($rolePrefix . '.payroll.export-simpikat-pegawai-csv', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="btn-simpikat btn-simpikat-csv" title="Unduh Berkas CSV Kas Pegawai Siap Impor ke SIMPIKAT">
                        <ion-icon name="document-text-outline"></ion-icon>
                        <span>SIMPIKAT CSV</span>
                    </a>
                </div>
            </div>

            {{-- Desktop Table Pegawai --}}
            <div class="table-responsive-desktop overflow-x-auto">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th class="text-center w-10">No</th>
                            <th>Nama Pegawai &amp; Peran</th>
                            <th class="text-center">Hari Hadir Sah</th>
                            <th class="text-right">Tarif / Hari</th>
                            <th class="text-right">Subtotal Kehadiran</th>
                            <th class="text-center">Lembur &amp; Rapat</th>
                            <th class="text-right">Total Honor Bersih</th>
                            <th class="text-right min-w-100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summary['pegawai_payrolls'] as $idx => $peg)
                            <tr>
                                <td class="text-center text-muted font-bold">{{ $idx + 1 }}</td>
                                <td>
                                    <strong class="text-dark d-block text-md">{{ $peg['user']->nama_lengkap ?? $peg['user']->name }}</strong>
                                    <span class="text-xs font-semibold text-indigo-600 uppercase">{{ $peg['role_label'] }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge-chip hadir">{{ $peg['total_hari_hadir'] }} hari</span>
                                </td>
                                <td class="text-right font-medium text-slate-600">
                                    Rp. {{ number_format($peg['tarif_harian'] ?? ($peg['honor_harian_rate'] ?? 25000), 0, ',', '.') }}
                                </td>
                                <td class="text-right font-semibold text-slate-800">
                                    {{ $peg['formatted_subtotal_kehadiran'] }}
                                </td>
                                <td class="text-center">
                                    <span class="badge-chip jam">{{ $peg['total_sesi_lembur'] }} sesi</span>
                                    @if($peg['subtotal_lembur'] > 0)
                                        <div class="text-[11px] text-emerald-600 font-semibold mt-0.5">
                                            + {{ $peg['formatted_subtotal_lembur'] }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-right font-extrabold text-success text-md">
                                    {{ $peg['formatted_total_honor_bersih'] }}
                                </td>
                                <td class="text-right">
                                    <a href="{{ route($rolePrefix . '.payroll.pegawai-slip-pdf', [$peg['user']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                        class="smallBtn btn-emerald-sm btn-table-action" title="Unduh Slip Gaji PDF Pegawai">
                                        <ion-icon name="download-outline"></ion-icon> Slip PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="table-empty-cell">
                                    <div class="tableEmptyState">
                                        <div class="tableEmptyIconWrap emerald">
                                            <ion-icon name="wallet-outline" class="tableEmptyIcon"></ion-icon>
                                        </div>
                                        <div class="tableEmptyTitle">Belum Ada Data Pegawai</div>
                                        <div class="tableEmptyDesc">Tidak ada pegawai dengan peran Admin atau Kepala Sekolah.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards List Pegawai --}}
            <div class="mobile-payroll-list">
                @forelse($summary['pegawai_payrolls'] as $idx => $peg)
                    <div class="payroll-mobile-card">
                        <div class="pmc-header">
                            <div>
                                <h4 class="pmc-name">{{ $peg['user']->nama_lengkap ?? $peg['user']->name }}</h4>
                                <div class="pmc-nik text-indigo-600 font-semibold uppercase">{{ $peg['role_label'] }}</div>
                            </div>
                            <span class="text-xs font-bold text-muted">#{{ $idx + 1 }}</span>
                        </div>

                        <div class="pmc-stats">
                            <div class="pmc-stat-item">
                                <div class="val text-success">{{ $peg['total_hari_hadir'] }} Hari</div>
                                <div class="lbl">Hadir Sah</div>
                            </div>
                            <div class="pmc-stat-item">
                                <div class="val text-slate-700">Rp. {{ number_format($peg['tarif_harian'] ?? ($peg['honor_harian_rate'] ?? 25000), 0, ',', '.') }}</div>
                                <div class="lbl">Tarif/Hari</div>
                            </div>
                            <div class="pmc-stat-item">
                                <div class="val text-indigo-600">{{ $peg['total_sesi_lembur'] }} Sesi</div>
                                <div class="lbl">Lembur/Rapat</div>
                            </div>
                        </div>

                        <div class="pmc-footer">
                            <div>
                                <div class="pmc-honor-label">Take-Home Pay</div>
                                <div class="pmc-honor-val">{{ $peg['formatted_total_honor_bersih'] }}</div>
                            </div>
                            <div class="pmc-actions">
                                <a href="{{ route($rolePrefix . '.payroll.pegawai-slip-pdf', [$peg['user']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                    class="smallBtn btn-emerald-sm btn-table-action">
                                    <ion-icon name="download-outline"></ion-icon> Slip PDF
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="tableEmptyCard">
                        <div class="tableEmptyIconWrap emerald">
                            <ion-icon name="wallet-outline" class="tableEmptyIcon"></ion-icon>
                        </div>
                        <div class="tableEmptyTitle">Belum Ada Data Pegawai</div>
                        <div class="tableEmptyDesc">Tidak ada pegawai dengan peran Admin atau Kepala Sekolah.</div>
                    </div>
                @endforelse
            </div>
        </div>
        @endif
    </div>
@endsection