@extends('layouts.admin')

@section('title', 'Monitoring Presensi Magang & PKL')

@section('content')

    <div class="laporanPageWrapper">
        {{-- ── Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">LOG AKTIVITAS MAGANG</div>
                    <h1 class="laporanHeaderTitle">Monitoring Presensi Magang &amp; PKL</h1>
                    <div class="laporanHeaderSub">Rekapitulasi log absensi masuk, pulang, dan jam kerja peserta magang</div>
                    <p class="laporanHeaderDesc">Pantau riwayat presensi harian, verifikasi radius lokasi GPS &amp; bukti
                        foto selfie, serta unduh rekap PDF resmi.</p>
                </div>
                <div class="laporanHeaderActions header-actions-group">
                    <a href="{{ route('admin.magang.exportPdf', request()->all()) }}"
                        class="profileBtnPrimary btn-action-danger btn-header-action">
                        <ion-icon name="document-text-outline"></ion-icon> <span>Export PDF</span>
                    </a>
                    <a href="{{ route('admin.magang.index') }}" class="btnOutline btn-header-action">
                        <ion-icon name="people-outline"></ion-icon> <span>Data Magang</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ── Quick Stats Grid ── --}}
        <div class="account-stats-grid">
            <div class="account-stat-card">
                <div class="account-stat-icon blue">
                    <ion-icon name="calendar-outline"></ion-icon>
                </div>
                <div class="account-stat-content">
                    <div class="account-stat-label">Total Log Presensi</div>
                    <div class="account-stat-value">{{ $totalPresensi }}</div>
                    <div class="account-stat-sub">Sesi Presensi Tercatat</div>
                </div>
            </div>

            <div class="account-stat-card">
                <div class="account-stat-icon emerald">
                    <ion-icon name="checkmark-done-circle-outline"></ion-icon>
                </div>
                <div class="account-stat-content">
                    <div class="account-stat-label">Hadir Lengkap</div>
                    <div class="account-stat-value">{{ $totalHadirLengkap }}</div>
                    <div class="account-stat-sub">Absen Masuk &amp; Pulang Selesai</div>
                </div>
            </div>

            <div class="account-stat-card">
                <div class="account-stat-icon orange">
                    <ion-icon name="time-outline"></ion-icon>
                </div>
                <div class="account-stat-content">
                    <div class="account-stat-label">Sedang Berlangsung</div>
                    <div class="account-stat-value">{{ $totalSedangProses }}</div>
                    <div class="account-stat-sub">Belum Absen Pulang</div>
                </div>
            </div>
        </div>

        {{-- ── Filter Card ── --}}
        <div class="laporanFilterCard">
            <div class="laporanFilterHeaderMobile">
                <div class="filterMobileSummary">
                    <span class="filterMobileIcon"><ion-icon name="filter-outline"></ion-icon></span>
                    <div class="filterMobileTexts">
                        <span class="filterMobileTitle">Parameter &amp; Filter Log Magang</span>
                        <span class="filterMobileSub">{{ \Carbon\Carbon::parse($startDateStr)->translatedFormat('d M') }} &mdash; {{ \Carbon\Carbon::parse($endDateStr)->translatedFormat('d M Y') }}</span>
                    </div>
                </div>
                <button type="button" class="btnToggleFilterMobile" aria-expanded="false">
                    <span class="filterToggleText">Buka Filter</span>
                    <ion-icon name="chevron-down-outline" class="filterToggleIcon"></ion-icon>
                </button>
            </div>
            <form method="GET" action="{{ route('admin.magang.presensi') }}" class="laporanFilterFormBody">
                <div class="laporanFilterGrid">
                    <div class="filterField">
                        <label class="filterFieldLabel">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ $startDateStr }}" class="profileInput text-md">
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ $endDateStr }}" class="profileInput text-md">
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Peserta Magang</label>
                        <select name="user_id" class="filterSelect">
                            <option value="">Semua Peserta Magang</option>
                            @foreach($allMagangUsers as $u)
                                <option value="{{ $u->id }}" {{ $magangUserId == $u->id ? 'selected' : '' }}>
                                    {{ $u->nama_lengkap ?? $u->name }} ({{ $u->magang?->asal_instansi ?: $u->nik }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Status Kehadiran</label>
                        <select name="status" class="filterSelect">
                            <option value="">Semua Status Log</option>
                            <option value="hadir" {{ $statusFilter === 'hadir' ? 'selected' : '' }}>Hadir Lengkap</option>
                            <option value="proses" {{ $statusFilter === 'proses' ? 'selected' : '' }}>Sedang Berlangsung
                            </option>
                        </select>
                    </div>

                    <div class="filter-actions-full">
                        <button type="submit" class="btn-filter-primary">
                            <ion-icon name="filter-outline"></ion-icon> Terapkan Filter
                        </button>
                        <a href="{{ route('admin.magang.presensi') }}" class="btn-filter-reset">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        {{-- ── Section Title & Filter Chips ── --}}
        <div class="sectionRow">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h2 class="m-0 font-bold">Log Presensi Harian</h2>
                <span class="app-badge badge-role-magang">
                    Periode: {{ \Carbon\Carbon::parse($startDateStr)->translatedFormat('d M Y') }} -
                    {{ \Carbon\Carbon::parse($endDateStr)->translatedFormat('d M Y') }}
                </span>
                @if(!empty($statusFilter))
                    <span class="app-badge {{ $statusFilter === 'hadir' ? 'badge-status-aktif' : 'badge-status-cuti' }}">
                        Status: {{ $statusFilter === 'hadir' ? 'Hadir Lengkap' : 'Sedang Berlangsung' }}
                    </span>
                @endif
            </div>
            <span class="badgeCount">{{ $presensis->total() }} Log Ditemukan</span>
        </div>

        {{-- ── Data Table Container (Desktop) ── --}}
        <div class="table-responsive-desktop">
            <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                <table class="laporanTable">
                    <thead>
                        <tr>
                            <th class="table-col-num">NO</th>
                            <th>TANGGAL &amp; HARI</th>
                            <th>PESERTA MAGANG</th>
                            <th>ABSEN MASUK</th>
                            <th>ABSEN PULANG</th>
                            <th>DURASI KERJA</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($presensis as $index => $p)
                            @php
                                $u = $p->user;
                                $tgl = \Carbon\Carbon::parse($p->tgl_presensi)->translatedFormat('d M Y');
                                $hari = \Carbon\Carbon::parse($p->tgl_presensi)->translatedFormat('l');
                                $masuk = $p->jam_mulai ? substr((string) $p->jam_mulai, 0, 5) : '-';
                                $pulang = $p->jam_selesai ? substr((string) $p->jam_selesai, 0, 5) : '-';
                                $displayName = $u->nama_lengkap ?? ($u->name ?? 'Magang');
                                $avatarUrl = $u->foto ? (str_starts_with($u->foto, 'uploads/') ? asset($u->foto) : asset('storage/' . $u->foto)) : null;

                                $durasi = '-';
                                if ($p->jam_mulai && $p->jam_selesai) {
                                    try {
                                        $dtMulai = \Carbon\Carbon::parse($p->tgl_presensi . ' ' . $p->jam_mulai);
                                        $dtSelesai = \Carbon\Carbon::parse($p->tgl_presensi . ' ' . $p->jam_selesai);
                                        $diffMin = $dtMulai->diffInMinutes($dtSelesai);
                                        $durasi = floor($diffMin / 60) . 'j ' . ($diffMin % 60) . 'm';
                                    } catch (\Throwable) {
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="table-col-num">
                                    {{ $presensis->firstItem() + $index }}
                                </td>
                                <td>
                                    <div class="font-bold text-sm text-dark">{{ $tgl }}</div>
                                    <div class="text-xs text-muted">{{ $hari }}</div>
                                </td>
                                <td>
                                    <div class="table-user-cell">
                                        @if($avatarUrl)
                                            <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="table-user-avatar">
                                        @else
                                            <div class="table-user-avatar-placeholder">
                                                {{ strtoupper(substr($displayName, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="table-user-info">
                                            <div class="table-user-name">{{ $displayName }}</div>
                                            <div class="text-xs text-muted">{{ $u->magang?->asal_instansi ?: '-' }}</div>
                                            @if($p->lokasiPresensi)
                                                <div class="text-xs text-primary font-bold mt-1 d-flex items-center gap-1">
                                                    <ion-icon name="location-outline"></ion-icon>
                                                    {{ $p->lokasiPresensi->nama_lokasi }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-bold text-sm text-primary">{{ $masuk }} WIB</div>
                                    <div class="d-flex items-center gap-2 flex-wrap mt-1">
                                        @if($p->foto_mulai)
                                            <a href="javascript:void(0)"
                                                onclick="openPreviewModal('{{ $p->foto_mulai_url }}', 'Foto Masuk: {{ $displayName }}')"
                                                class="table-phone-link">
                                                <ion-icon name="image-outline"></ion-icon>
                                                <span>Foto Masuk</span>
                                            </a>
                                        @endif
                                        @if($p->lokasi_mulai && $p->lokasi_mulai !== '-')
                                            <a href="https://www.google.com/maps?q={{ urlencode(trim($p->lokasi_mulai)) }}"
                                                target="_blank" rel="noopener"
                                                title="Koordinat Masuk: {{ $p->lokasi_mulai }}"
                                                class="table-phone-link text-success">
                                                <ion-icon name="location-outline"></ion-icon>
                                                <span>GPS Masuk</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="font-bold text-sm {{ $p->jam_selesai ? 'text-success' : 'text-muted' }}">
                                        {{ $pulang }} {{ $p->jam_selesai ? 'WIB' : '' }}
                                    </div>
                                    <div class="d-flex items-center gap-2 flex-wrap mt-1">
                                        @if($p->foto_selesai)
                                            <a href="javascript:void(0)"
                                                onclick="openPreviewModal('{{ $p->foto_selesai_url }}', 'Foto Pulang: {{ $displayName }}')"
                                                class="table-phone-link text-success">
                                                <ion-icon name="image-outline"></ion-icon>
                                                <span>Foto Pulang</span>
                                            </a>
                                        @endif
                                        @if($p->lokasi_selesai && $p->lokasi_selesai !== '-')
                                            <a href="https://www.google.com/maps?q={{ urlencode(trim($p->lokasi_selesai)) }}"
                                                target="_blank" rel="noopener"
                                                title="Koordinat Pulang: {{ $p->lokasi_selesai }}"
                                                class="table-phone-link text-primary">
                                                <ion-icon name="location-outline"></ion-icon>
                                                <span>GPS Pulang</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="font-bold text-sm text-dark">{{ $durasi }}</div>
                                </td>
                                <td>
                                    <div class="d-flex items-center gap-1.5 flex-wrap">
                                        @if($p->jam_selesai)
                                            <span class="app-badge badge-status-aktif">
                                                <ion-icon name="checkmark-circle-outline"></ion-icon> Hadir Lengkap
                                            </span>
                                        @else
                                            <span class="app-badge badge-status-cuti">
                                                <ion-icon name="time-outline"></ion-icon> Belum Pulang
                                            </span>
                                            <button type="button"
                                                onclick="bukaModalKoreksiPulang('{{ $p->id }}', '{{ addslashes($displayName) }}', '{{ $tgl }}', '{{ $masuk }}')"
                                                class="profileBtnPrimary btn-action-info text-xs rounded-md"
                                                style="height: 28px !important; min-height: 28px !important; padding: 0 10px !important; font-size: 11px !important; width: auto !important;"
                                                title="Koreksi Jam Pulang Magang">
                                                <ion-icon name="create-outline"></ion-icon> <span>Koreksi Pulang</span>
                                            </button>
                                        @endif

                                        @if($p->is_wfh)
                                            <span class="app-badge" style="background: rgba(37, 99, 235, 0.12); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.3);" title="{{ $p->catatan_wfh ?: 'Work From Home' }}">
                                                <ion-icon name="home-outline"></ion-icon> WFH
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="table-empty-cell">
                                    <div class="tableEmptyState">
                                        <div class="tableEmptyIconWrap">
                                            <ion-icon name="calendar-outline" class="tableEmptyIcon"></ion-icon>
                                        </div>
                                        <div class="tableEmptyTitle">Belum Ada Riwayat Presensi</div>
                                        <div class="tableEmptyDesc">Tidak ada riwayat presensi magang pada periode filter ini.
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Mobile Cards List (Layar HP / Tablet) ── --}}
        <div class="mobile-card-list">
            @forelse($presensis as $p)
                @php
                    $u = $p->user;
                    $tgl = \Carbon\Carbon::parse($p->tgl_presensi)->translatedFormat('d M Y');
                    $hari = \Carbon\Carbon::parse($p->tgl_presensi)->translatedFormat('l');
                    $masuk = $p->jam_mulai ? substr((string) $p->jam_mulai, 0, 5) : '-';
                    $pulang = $p->jam_selesai ? substr((string) $p->jam_selesai, 0, 5) : '-';
                    $displayName = $u->nama_lengkap ?? ($u->name ?? 'Magang');
                    $avatarUrl = $u->foto ? (str_starts_with($u->foto, 'uploads/') ? asset($u->foto) : asset('storage/' . $u->foto)) : null;

                    $durasi = '-';
                    if ($p->jam_mulai && $p->jam_selesai) {
                        try {
                            $dtMulai = \Carbon\Carbon::parse($p->tgl_presensi . ' ' . $p->jam_mulai);
                            $dtSelesai = \Carbon\Carbon::parse($p->tgl_presensi . ' ' . $p->jam_selesai);
                            $diffMin = $dtMulai->diffInMinutes($dtSelesai);
                            $durasi = floor($diffMin / 60) . 'j ' . ($diffMin % 60) . 'm';
                        } catch (\Throwable) {
                        }
                    }
                @endphp
                <div class="data-mobile-card">
                    <div class="dmc-header">
                        <div class="dmc-user-info">
                            @if($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="dmc-avatar">
                            @else
                                <div class="dmc-avatar-placeholder">
                                    {{ strtoupper(substr($displayName, 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <h3 class="dmc-title">{{ $displayName }}</h3>
                                <div class="dmc-subtitle">{{ $hari }}, {{ $tgl }}</div>
                                @if($p->lokasiPresensi)
                                    <div class="text-xs text-primary font-bold mt-1 d-flex items-center gap-1">
                                        <ion-icon name="location-outline"></ion-icon> {{ $p->lokasiPresensi->nama_lokasi }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="d-flex items-center gap-1.5 flex-wrap">
                            @if($p->jam_selesai)
                                <span class="app-badge badge-status-aktif">Hadir Lengkap</span>
                            @else
                                <span class="app-badge badge-status-cuti">Berlangsung</span>
                            @endif

                            @if($p->is_wfh)
                                <span class="app-badge" style="background: rgba(37, 99, 235, 0.12); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.3);">
                                    WFH
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="dmc-grid">
                        <div class="dmc-field">
                            <div class="dmc-label">Jam Masuk</div>
                            <div class="dmc-value text-primary font-bold">{{ $masuk }} WIB</div>
                            <div class="d-flex items-center gap-2 flex-wrap mt-1">
                                @if($p->foto_mulai)
                                    <a href="javascript:void(0)"
                                        onclick="openPreviewModal('{{ $p->foto_mulai_url }}', 'Foto Masuk: {{ $displayName }}')"
                                        class="table-phone-link">
                                        <ion-icon name="image-outline"></ion-icon>
                                        <span>Foto Masuk</span>
                                    </a>
                                @endif
                                @if($p->lokasi_mulai && $p->lokasi_mulai !== '-')
                                    <a href="https://www.google.com/maps?q={{ urlencode(trim($p->lokasi_mulai)) }}"
                                        target="_blank" rel="noopener"
                                        class="table-phone-link text-success">
                                        <ion-icon name="location-outline"></ion-icon>
                                        <span>GPS Masuk</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="dmc-field">
                            <div class="dmc-label">Jam Pulang</div>
                            <div class="dmc-value font-bold {{ $p->jam_selesai ? 'text-success' : 'text-muted' }}">
                                {{ $pulang }} {{ $p->jam_selesai ? 'WIB' : '' }}
                            </div>
                            <div class="d-flex items-center gap-2 flex-wrap mt-1">
                                @if($p->foto_selesai)
                                    <a href="javascript:void(0)"
                                        onclick="openPreviewModal('{{ $p->foto_selesai_url }}', 'Foto Pulang: {{ $displayName }}')"
                                        class="table-phone-link text-success">
                                        <ion-icon name="image-outline"></ion-icon>
                                        <span>Foto Pulang</span>
                                    </a>
                                @endif
                                @if($p->lokasi_selesai && $p->lokasi_selesai !== '-')
                                    <a href="https://www.google.com/maps?q={{ urlencode(trim($p->lokasi_selesai)) }}"
                                        target="_blank" rel="noopener"
                                        class="table-phone-link text-primary">
                                        <ion-icon name="location-outline"></ion-icon>
                                        <span>GPS Pulang</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="dmc-field">
                            <div class="dmc-label">Total Durasi</div>
                            <div class="dmc-value font-bold text-dark">{{ $durasi }}</div>
                        </div>

                        <div class="dmc-field">
                            <div class="dmc-label">Asal Instansi</div>
                            <div class="dmc-value text-xs text-muted">{{ $u->magang?->asal_instansi ?: '-' }}</div>
                        </div>

                        @if(!$p->jam_selesai)
                            <div class="dmc-field w-full mt-2 pt-2 border-t border-border" style="grid-column: 1 / -1;">
                                <button type="button"
                                    onclick="bukaModalKoreksiPulang('{{ $p->id }}', '{{ addslashes($displayName) }}', '{{ $tgl }}', '{{ $masuk }}')"
                                    class="profileBtnPrimary btn-action-info text-xs py-2 w-full justify-center">
                                    <ion-icon name="create-outline"></ion-icon> <span>Koreksi Jam Pulang Admin</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="tableEmptyCard">
                    <div class="tableEmptyIconWrap">
                        <ion-icon name="calendar-outline" class="tableEmptyIcon"></ion-icon>
                    </div>
                    <div class="tableEmptyTitle">Belum Ada Riwayat Presensi</div>
                    <div class="tableEmptyDesc">Tidak ada riwayat presensi magang pada periode filter ini.</div>
                </div>
            @endforelse
        </div>

        @if(method_exists($presensis, 'links'))
            <div class="paginatePad py-4">
                {{ $presensis->links() }}
            </div>
        @endif

        {{-- Photo Preview Modal --}}
        <div id="photoPreviewModal" class="app-modal-backdrop">
            <div class="app-modal-card p-0 overflow-hidden max-w-md">
                <div class="app-modal-header p-3 mb-0">
                    <h4 id="previewModalTitle" class="app-modal-title text-md">Foto Presensi</h4>
                    <button type="button" onclick="closePreviewModal()" class="app-modal-close">&times;</button>
                </div>
                <div class="p-4 text-center bg-dark">
                    <img id="previewModalImg" src="" alt="Foto Presensi"
                        class="rounded-lg object-contain modal-preview-img">
                </div>
            </div>
        </div>

        {{-- Modal Koreksi Jam Pulang Magang --}}
        <div id="modalKoreksiPulang" class="app-modal-backdrop" style="display: none; align-items: center; justify-content: center; z-index: 9999;">
            <div class="app-modal-card p-0 overflow-hidden max-w-md w-full" style="background: var(--card, #ffffff); border-radius: 16px; border: 1px solid var(--border, #cbd5e1); box-shadow: 0 20px 40px rgba(0,0,0,0.25);">
                <div class="app-modal-header p-3.5 mb-0" style="background: var(--card-alt, #f8fafc); border-bottom: 1px solid var(--border, #cbd5e1); display: flex; align-items: center; justify-content: space-between;">
                    <h4 class="app-modal-title text-md font-bold m-0 d-flex items-center gap-2" style="color: var(--text, #0f172a);">
                        <ion-icon name="time-outline" style="color: #0284c7; font-size: 20px;"></ion-icon>
                        <span>Koreksi Jam Pulang Magang</span>
                    </h4>
                    <button type="button" onclick="tutupModalKoreksiPulang()" class="app-modal-close" style="font-size: 22px; cursor: pointer; background: none; border: none; color: var(--muted, #64748b);">&times;</button>
                </div>
                <form id="formKoreksiPulang" method="POST" action="" style="padding: 20px;">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <div class="text-xs text-muted mb-1">Peserta Magang:</div>
                        <div id="modalNamaMagang" class="font-bold text-sm text-dark"></div>
                        <div id="modalInfoPresensi" class="text-xs text-primary font-bold mt-0.5"></div>
                    </div>

                    <div class="mb-3">
                        <label class="block text-xs font-bold text-dark mb-1.5">
                            Jam Selesai Pulang <span class="text-danger">*</span>
                        </label>
                        <input type="time" name="jam_selesai" id="modalJamSelesai" class="profileInput w-full" required value="17:00">
                        <div class="text-xs text-muted mt-1">Format 24 jam (contoh: 17:00 WIB).</div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-xs font-bold text-dark mb-1.5">
                            Catatan / Keterangan Koreksi <span class="text-xs text-muted font-normal">(Opsional)</span>
                        </label>
                        <input type="text" name="catatan" class="profileInput w-full" placeholder="Contoh: Terlewat checkout, konfirmasi via WA...">
                    </div>

                    <div class="d-flex items-center gap-2 justify-end pt-2 border-t border-border">
                        <button type="button" onclick="tutupModalKoreksiPulang()" class="btnOutline" style="height: 38px; padding: 0 16px;">Batal</button>
                        <button type="submit" class="profileBtnPrimary" style="height: 38px; width: auto !important; padding: 0 18px;">
                            <ion-icon name="checkmark-circle-outline"></ion-icon> <span>Sahkan Jam Pulang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function bukaModalKoreksiPulang(id, nama, tgl, masuk) {
                const url = "{{ url('/admin/magang/presensi') }}/" + id + "/koreksi";
                document.getElementById('formKoreksiPulang').action = url;
                document.getElementById('modalNamaMagang').innerText = nama;
                document.getElementById('modalInfoPresensi').innerText = tgl + " • Jam Masuk: " + masuk + " WIB";
                const modal = document.getElementById('modalKoreksiPulang');
                modal.style.display = 'flex';
            }

            function tutupModalKoreksiPulang() {
                const modal = document.getElementById('modalKoreksiPulang');
                modal.style.display = 'none';
            }

            document.getElementById('modalKoreksiPulang')?.addEventListener('click', function (e) {
                if (e.target === this) {
                    tutupModalKoreksiPulang();
                }
            });

            function openPreviewModal(imgUrl, title) {
                document.getElementById('previewModalImg').src = imgUrl;
                document.getElementById('previewModalTitle').innerText = title || 'Foto Presensi';
                const modal = document.getElementById('photoPreviewModal');
                modal.style.display = 'flex';
            }

            function closePreviewModal() {
                const modal = document.getElementById('photoPreviewModal');
                modal.style.display = 'none';
            }

            document.getElementById('photoPreviewModal')?.addEventListener('click', function (e) {
                if (e.target === this) {
                    closePreviewModal();
                }
            });
        </script>
    </div>

@endsection