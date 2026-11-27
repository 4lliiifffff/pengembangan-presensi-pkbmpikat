@extends(auth()->user()->role === 'kepala_sekolah' ? 'layouts.kepsek' : 'layouts.admin')

@php
    $rolePrefix = auth()->user()->role === 'kepala_sekolah' ? 'kepsek' : 'admin';
@endphp

@section('title', 'Manajemen Lembur & Rapat - ' . ($rolePrefix === 'kepsek' ? 'Kepala Sekolah' : 'Admin'))

@section('content')
<div class="laporanPageWrapper">
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="d-flex items-center gap-2 flex-wrap mb-1">
                    <div class="laporanHeaderLabel m-0">MODUL LEMBUR &amp; RAPAT MULTI-PERAN</div>
                    @if($pendingCount > 0)
                        <span class="badgeCount danger text-xs">
                            <ion-icon name="alert-circle-outline"></ion-icon>
                            <span>{{ $pendingCount }} Menunggu Verifikasi</span>
                        </span>
                    @else
                        <span class="badgeCount success text-xs">
                            <ion-icon name="checkmark-done-circle-outline"></ion-icon>
                            <span>Semua Terverifikasi</span>
                        </span>
                    @endif
                </div>
                <h1 class="laporanHeaderTitle">Agenda Kegiatan, Rapat &amp; Lembur Tugas</h1>
                <div class="laporanHeaderSub">Periode:
                    {{ strtoupper(\Carbon\Carbon::create()->month($bulan)->translatedFormat('F') . ' ' . $tahun) }}
                </div>
                <p class="laporanHeaderDesc">Pencatatan rapat dinas/dewan guru, penugasan lembur, dan kegiatan kepanitiaan berbasis kompensasi flat per sesi untuk Admin, Kepala Sekolah, dan Tutor.</p>
            </div>
            <div class="laporanHeaderActions">
                <a href="{{ route($rolePrefix . '.lembur.rapat.create') }}" class="profileBtnPrimary btn-header-action" title="Jadwalkan Rapat Bersama">
                    <ion-icon name="calendar-outline"></ion-icon>
                    <span>Jadwalkan Rapat</span>
                </a>
                <a href="{{ route($rolePrefix . '.lembur.kategori.index') }}" class="btnOutline btn-header-action" title="Master Tarif Kegiatan">
                    <ion-icon name="pricetags-outline"></ion-icon>
                    <span>Master Tarif Kegiatan</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ── Notifikasi Flash ── --}}
    @if(session('success'))
        <div class="alert alert-success d-flex items-center gap-2 mb-3">
            <ion-icon name="checkmark-circle-outline" class="text-lg"></ion-icon>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger d-flex items-center gap-2 mb-3">
            <ion-icon name="alert-circle-outline" class="text-lg"></ion-icon>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    {{-- ── KPI Summary Cards ── --}}
    <div class="kpi-grid mb-4">
        <div class="kpi-card blue">
            <div class="kpi-top">
                <div class="kpi-label">Agenda Kegiatan &amp; Rapat</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="calendar-number-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val">{{ $totalKegiatan }} Agenda</div>
                <div class="kpi-sub">Bulan {{ \Carbon\Carbon::create()->month($bulan)->translatedFormat('F') }} {{ $tahun }}</div>
            </div>
        </div>

        {{-- <div class="kpi-card amber {{ $pendingCount > 0 ? 'amber' : '' }}"> --}}
        <div class="kpi-card amber">
            <div class="kpi-top">
                <div class="kpi-label">Menunggu Tindakan</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="time-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val {{ $pendingCount > 0 ? 'text-amber-600' : '' }}">{{ $pendingCount }} Pengajuan</div>
                <div class="kpi-sub">{{ $pendingCount > 0 ? 'Perlu verifikasi admin/kepsek' : 'Semua klaim selesai diperiksa' }}</div>
            </div>
        </div>

        <div class="kpi-card emerald">
            <div class="kpi-top">
                <div class="kpi-label">Presensi Sesi Disetujui</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="checkmark-done-circle-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val text-success">{{ $totalDisetujui }} Kehadiran</div>
                <div class="kpi-sub">Presensi terverifikasi valid</div>
            </div>
        </div>

        <div class="kpi-card purple">
            <div class="kpi-top">
                <div class="kpi-label">Total Realisasi Kompensasi</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="wallet-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val">Rp {{ number_format($totalHonorDisetujui, 0, ',', '.') }}</div>
                <div class="kpi-sub">Kompensasi lembur &amp; rapat disetujui</div>
            </div>
        </div>
    </div>

    {{-- ── Filter Periode & Parameter (Konsisten dengan Seluruh Modul) ── --}}
    <div class="laporanFilterCard mb-4">
        <div class="laporanFilterHeaderMobile">
            <div class="filterMobileSummary">
                <span class="filterMobileIcon"><ion-icon name="filter-outline"></ion-icon></span>
                <div class="filterMobileTexts">
                    <span class="filterMobileTitle">Parameter &amp; Filter Lembur</span>
                    <span class="filterMobileSub">{{ \Carbon\Carbon::create()->month($bulan)->translatedFormat('F') }} {{ $tahun }}{{ request('kategori_id') ? ' · Kategori: ' . ($kategoriList->firstWhere('id', request('kategori_id'))->nama_kategori ?? '') : '' }}{{ request('cari') ? ' · Cari: ' . request('cari') : '' }}</span>
                </div>
            </div>
            <button type="button" class="btnToggleFilterMobile" aria-expanded="false">
                <span class="filterToggleText">Buka Filter</span>
                <ion-icon name="chevron-down-outline" class="filterToggleIcon"></ion-icon>
            </button>
        </div>
        <form method="GET" action="{{ route($rolePrefix . '.lembur.index') }}" class="laporanFilterFormBody">
            <div class="laporanFilterGrid">
                <div class="filterField">
                    <label class="filterFieldLabel">Bulan Lembur</label>
                    <select name="bulan" class="filterSelect" onchange="this.form.submit()">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="filterField">
                    <label class="filterFieldLabel">Tahun Anggaran</label>
                    <select name="tahun" class="filterSelect" onchange="this.form.submit()">
                        @foreach($tahunOptions as $y)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filterField">
                    <label class="filterFieldLabel">Kategori Kegiatan</label>
                    <select name="kategori_id" class="filterSelect" onchange="this.form.submit()">
                        <option value="">Semua Kategori ({{ $kategoriList->count() }})</option>
                        @foreach($kategoriList as $kat)
                            <option value="{{ $kat->id }}" {{ request('kategori_id') == $kat->id ? 'selected' : '' }}>
                                {{ $kat->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filterField">
                    <label class="filterFieldLabel">Pencarian Judul / Catatan</label>
                    <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama kegiatan..." class="profileInput text-md">
                </div>

                <div class="filter-actions-full">
                    <button type="submit" class="btn-filter-primary">
                        <ion-icon name="filter-outline"></ion-icon> Terapkan Filter
                    </button>
                    <a href="{{ route($rolePrefix . '.lembur.index') }}" class="btn-filter-reset">
                        Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- ── Seksi 1: Pengajuan Lembur / Mandiri Menunggu Persetujuan ── --}}
    <div class="content-box mb-4">
        <div class="content-box-header">
            <div class="d-flex items-center gap-2">
                <ion-icon name="time-outline" class="text-amber-500 text-lg"></ion-icon>
                <span>Pengajuan Lembur Menunggu Persetujuan</span>
                <span class="badgeCount {{ $pendingLemburs->count() > 0 ? 'danger' : '' }} text-xs">
                    {{ $pendingLemburs->count() }}
                </span>
            </div>
            @if($pendingLemburs->count() > 0)
                <span class="text-xs text-muted">Perlu tindakan verifikasi</span>
            @endif
        </div>

        @if($pendingLemburs->isEmpty())
            <div class="tableEmptyState py-5">
                <div class="tableEmptyIconWrap emerald">
                    <ion-icon name="checkmark-done-circle-outline" class="tableEmptyIcon"></ion-icon>
                </div>
                <div class="tableEmptyTitle">Semua Pengajuan Telah Diverifikasi</div>
                <div class="tableEmptyDesc">Tidak ada pengajuan lembur yang menunggu persetujuan saat ini.</div>
            </div>
        @else
            {{-- Desktop View Table --}}
            <div class="table-responsive-desktop overflow-x-auto">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">No</th>
                            <th>Tanggal Presensi</th>
                            <th>Pegawai / Tutor</th>
                            <th>Kegiatan / Alasan Lembur</th>
                            <th>Jam Kerja Lembur</th>
                            <th class="text-right">Kompensasi Sesi</th>
                            <th class="text-center min-w-160">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingLemburs as $idx => $pLmb)
                            <tr>
                                <td class="text-center font-bold text-muted">{{ $idx + 1 }}</td>
                                <td class="font-semibold text-dark">
                                    <div class="d-flex items-center gap-1.5">
                                        <ion-icon name="calendar-outline" class="text-primary"></ion-icon>
                                        <span>{{ \Carbon\Carbon::parse($pLmb->tgl_presensi)->translatedFormat('d M Y') }}</span>
                                    </div>
                                </td>
                                <td>
                                    <strong class="text-dark d-block text-md">{{ $pLmb->user?->nama_lengkap }}</strong>
                                    <span class="badge-chip {{ $pLmb->user?->role === 'tutor' ? 'jam' : 'izin' }} mt-1">
                                        {{ strtoupper($pLmb->user?->role) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="text-dark font-medium">{{ $pLmb->catatan_kegiatan ?: '-' }}</div>
                                    @if($pLmb->kegiatanLembur)
                                        <span class="text-xs text-muted d-block mt-0.5">
                                            Agenda: {{ $pLmb->kegiatanLembur->judul_kegiatan }}
                                        </span>
                                    @endif
                                    @if($pLmb->foto_bukti)
                                        <a href="{{ asset('storage/' . $pLmb->foto_bukti) }}" target="_blank" class="badge-chip hadir mt-1 d-inline-flex items-center gap-1 text-xs">
                                            <ion-icon name="image-outline"></ion-icon> Lihat Foto Bukti
                                        </a>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-chip hadir">
                                        <ion-icon name="time-outline"></ion-icon>
                                        {{ $pLmb->jam_masuk ? substr($pLmb->jam_masuk, 0, 5) : '-' }} s/d {{ $pLmb->jam_keluar ? substr($pLmb->jam_keluar, 0, 5) : '-' }}
                                    </span>
                                </td>
                                <td class="text-right font-extrabold text-success text-md">
                                    Rp {{ number_format($pLmb->nominal_honor_sesi, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <div class="d-flex gap-1.5 justify-center">
                                        <form method="POST" action="{{ route($rolePrefix . '.lembur.verifikasi', $pLmb->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="disetujui">
                                            <button type="submit" class="smallBtn btn-emerald-sm btn-table-action" title="Setujui Pengajuan Lembur">
                                                <ion-icon name="checkmark-outline"></ion-icon> Setujui
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route($rolePrefix . '.lembur.verifikasi', $pLmb->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="ditolak">
                                            <button type="submit" class="smallBtn delete btn-table-action" title="Tolak Pengajuan Lembur">
                                                <ion-icon name="close-outline"></ion-icon> Tolak
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards View for Pending Lembur --}}
            <div class="mobile-card-list p-3">
                @foreach($pendingLemburs as $idx => $pLmb)
                    <div class="payroll-mobile-card">
                        <div class="pmc-header">
                            <div>
                                <h4 class="pmc-name">{{ $pLmb->user?->nama_lengkap }}</h4>
                                <div class="d-flex items-center gap-1.5 mt-1">
                                    <span class="badge-chip {{ $pLmb->user?->role === 'tutor' ? 'jam' : 'izin' }}">
                                        {{ strtoupper($pLmb->user?->role) }}
                                    </span>
                                    <span class="text-xs text-muted font-semibold">
                                        <ion-icon name="calendar-outline"></ion-icon>
                                        {{ \Carbon\Carbon::parse($pLmb->tgl_presensi)->translatedFormat('d M Y') }}
                                    </span>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-muted">#{{ $idx + 1 }}</span>
                        </div>

                        <div class="mb-2 text-sm">
                            <div class="text-xs font-bold text-muted uppercase">Alasan / Catatan:</div>
                            <div class="text-dark font-medium mt-0.5">{{ $pLmb->catatan_kegiatan ?: '-' }}</div>
                            @if($pLmb->kegiatanLembur)
                                <div class="text-xs text-muted mt-0.5">Agenda: {{ $pLmb->kegiatanLembur->judul_kegiatan }}</div>
                            @endif
                        </div>

                        <div class="pmc-stats">
                            <div class="pmc-stat-item">
                                <div class="val">{{ $pLmb->jam_masuk ? substr($pLmb->jam_masuk, 0, 5) : '-' }}</div>
                                <div class="lbl">Masuk</div>
                            </div>
                            <div class="pmc-stat-item">
                                <div class="val">{{ $pLmb->jam_keluar ? substr($pLmb->jam_keluar, 0, 5) : '-' }}</div>
                                <div class="lbl">Keluar</div>
                            </div>
                            <div class="pmc-stat-item">
                                <div class="val text-success">Rp {{ number_format($pLmb->nominal_honor_sesi, 0, ',', '.') }}</div>
                                <div class="lbl">Kompensasi</div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-3 pt-2 border-t border-dashed">
                            <form method="POST" action="{{ route($rolePrefix . '.lembur.verifikasi', $pLmb->id) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="disetujui">
                                <button type="submit" class="profileBtnPrimary btn-action-success w-full justify-center text-xs py-2">
                                    <ion-icon name="checkmark-circle-outline"></ion-icon> Setujui
                                </button>
                            </form>
                            <form method="POST" action="{{ route($rolePrefix . '.lembur.verifikasi', $pLmb->id) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="ditolak">
                                <button type="submit" class="btnOutline btn-action-danger w-full justify-center text-xs py-2">
                                    <ion-icon name="close-circle-outline"></ion-icon> Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ── Seksi 2: Agenda Rapat & Kegiatan Terjadwal Periode Ini ── --}}
    <div class="content-box">
        <div class="content-box-header">
            <div class="d-flex items-center gap-2">
                <ion-icon name="calendar-number-outline" class="text-primary text-lg"></ion-icon>
                <span>Agenda Rapat &amp; Kegiatan Bersama</span>
                <span class="badgeCount text-xs">{{ $kegiatans->total() }}</span>
            </div>
            <a href="{{ route($rolePrefix . '.lembur.rapat.create') }}" class="smallBtn btn-emerald-sm">
                <ion-icon name="add-circle-outline"></ion-icon> Buat Agenda
            </a>
        </div>

        @if($kegiatans->isEmpty())
            <div class="tableEmptyState py-5">
                <div class="tableEmptyIconWrap blue">
                    <ion-icon name="calendar-outline" class="tableEmptyIcon"></ion-icon>
                </div>
                <div class="tableEmptyTitle">Belum Ada Agenda Terjadwal</div>
                <div class="tableEmptyDesc">Belum ada agenda rapat atau kegiatan bersama yang dijadwalkan pada bulan ini.</div>
                <a href="{{ route($rolePrefix . '.lembur.rapat.create') }}" class="profileBtnPrimary mt-3">
                    <ion-icon name="add-circle-outline"></ion-icon> Buat Agenda Pertama
                </a>
            </div>
        @else
            {{-- Desktop View Table --}}
            <div class="table-responsive-desktop overflow-x-auto">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">No</th>
                            <th>Tanggal &amp; Waktu</th>
                            <th>Judul Kegiatan &amp; Penyelenggara</th>
                            <th>Kategori</th>
                            <th class="text-right">Honor per Sesi</th>
                            <th class="text-center">Peserta Hadir</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($kegiatans as $idx => $kgt)
                            <tr>
                                <td class="text-center font-bold text-muted">{{ $kegiatans->firstItem() + $idx }}</td>
                                <td>
                                    <strong class="text-dark d-block">
                                        <ion-icon name="calendar-outline" class="text-primary"></ion-icon>
                                        {{ \Carbon\Carbon::parse($kgt->tgl_kegiatan)->translatedFormat('d M Y') }}
                                    </strong>
                                    <span class="text-xs text-muted d-block mt-0.5">
                                        <ion-icon name="time-outline"></ion-icon>
                                        {{ $kgt->jam_mulai ? substr($kgt->jam_mulai, 0, 5) : '00:00' }} - {{ $kgt->jam_selesai ? substr($kgt->jam_selesai, 0, 5) : 'Selesai' }}
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block text-md">{{ $kgt->judul_kegiatan }}</strong>
                                    <span class="text-xs text-muted">
                                        Penyelenggara: <strong>{{ $kgt->penyelenggara?->nama_lengkap ?: 'Admin' }}</strong>
                                    </span>
                                    @if($kgt->deskripsi)
                                        <p class="text-xs text-muted mt-1 mb-0">{{ Str::limit($kgt->deskripsi, 70) }}</p>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-chip jam">
                                        {{ $kgt->kategoriLembur?->nama_kategori ?: 'Umum' }}
                                    </span>
                                </td>
                                <td class="text-right font-extrabold text-success text-md">
                                    Rp {{ number_format($kgt->nominal_per_sesi, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @php
                                        $hadirCount = $kgt->presensiLemburs->where('status_verifikasi', 'disetujui')->count();
                                        $totalPeserta = $kgt->presensiLemburs->count();
                                    @endphp
                                    <span class="badge-chip hadir">
                                        <ion-icon name="people-outline"></ion-icon>
                                        {{ $hadirCount }} / {{ $totalPeserta }} Orang
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge-chip {{ $kgt->status === 'selesai' ? 'hadir' : ($kgt->status === 'dibatalkan' ? 'izin' : 'jam') }} uppercase">
                                        {{ $kgt->status }}
                                    </span>
                                    @if($kgt->status !== 'dibatalkan')
                                        <form method="POST" action="{{ route($rolePrefix . '.lembur.rapat.batalkan', $kgt->id) }}" class="mt-1" onsubmit="return confirm('Batalkan agenda rapat ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="smallBtn delete text-xs py-0.5 px-2" title="Batalkan Agenda Rapat">
                                                <ion-icon name="ban-outline"></ion-icon> Batalkan
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards View for Kegiatan --}}
            <div class="mobile-card-list p-3">
                @foreach($kegiatans as $idx => $kgt)
                    @php
                        $hadirCount = $kgt->presensiLemburs->where('status_verifikasi', 'disetujui')->count();
                        $totalPeserta = $kgt->presensiLemburs->count();
                    @endphp
                    <div class="payroll-mobile-card">
                        <div class="pmc-header">
                            <div>
                                <h4 class="pmc-name">{{ $kgt->judul_kegiatan }}</h4>
                                <div class="text-xs text-muted mt-0.5">
                                    Oleh: {{ $kgt->penyelenggara?->nama_lengkap ?: 'Admin' }}
                                </div>
                            </div>
                            <span class="badge-chip {{ $kgt->status === 'selesai' ? 'hadir' : ($kgt->status === 'dibatalkan' ? 'izin' : 'jam') }} uppercase text-xs">
                                {{ $kgt->status }}
                            </span>
                        </div>

                        <div class="d-flex items-center gap-2 my-2 flex-wrap text-xs">
                            <span class="badge-chip jam">
                                <ion-icon name="pricetag-outline"></ion-icon>
                                {{ $kgt->kategoriLembur?->nama_kategori ?: 'Umum' }}
                            </span>
                            <span class="text-muted font-semibold">
                                <ion-icon name="calendar-outline"></ion-icon>
                                {{ \Carbon\Carbon::parse($kgt->tgl_kegiatan)->translatedFormat('d M Y') }}
                            </span>
                            <span class="text-muted">
                                <ion-icon name="time-outline"></ion-icon>
                                {{ $kgt->jam_mulai ? substr($kgt->jam_mulai, 0, 5) : '00:00' }} - {{ $kgt->jam_selesai ? substr($kgt->jam_selesai, 0, 5) : 'Selesai' }}
                            </span>
                        </div>

                        @if($kgt->deskripsi)
                            <p class="text-xs text-muted mb-2 line-clamp-2">{{ $kgt->deskripsi }}</p>
                        @endif

                        <div class="pmc-footer">
                            <div>
                                <div class="pmc-honor-label">Honor Sesi</div>
                                <div class="pmc-honor-val">Rp {{ number_format($kgt->nominal_per_sesi, 0, ',', '.') }}</div>
                            </div>
                            <div class="d-flex items-center gap-1">
                                <span class="badge-chip hadir">
                                    <ion-icon name="people-outline"></ion-icon> {{ $hadirCount }}/{{ $totalPeserta }} Hadir
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-3">
                {{ $kegiatans->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
