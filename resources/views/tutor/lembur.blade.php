@extends('layouts.presensi')

@section('title', 'Lembur & Rapat - Smart Presensi PKBM')

@php
    $user = auth()->user();
    $displayName = (string) (($user->nama_lengkap ?? $user->name) ?? 'Tutor');
@endphp

@push('topbar')
    @include('layouts.components.navigasi_atas', [
        'titleName' => 'Lembur & Rapat',
        'subTitle' => $displayName . ' • Presensi & Kegiatan',
        'dashRoute' => route('tutor.dashboard'),
        'backRoute' => route('tutor.dashboard'),
    ])
@endpush

@section('content')
<div class="pengajuanPage">

    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="d-flex items-center gap-2 flex-wrap mb-1">
                    <div class="laporanHeaderLabel m-0">HONORARIUM &amp; KEGIATAN TAMBAHAN</div>
                    @if($pendingCount > 0)
                        <span class="badgeCount danger text-xs">
                            <ion-icon name="time-outline"></ion-icon>
                            <span>{{ $pendingCount }} Menunggu Verifikasi</span>
                        </span>
                    @else
                        <span class="badgeCount success text-xs">
                            <ion-icon name="checkmark-done-circle-outline"></ion-icon>
                            <span>Semua Terverifikasi</span>
                        </span>
                    @endif
                </div>
                <h1 class="laporanHeaderTitle">Lembur &amp; Rapat Dewan Guru</h1>
                <div class="laporanHeaderSub">Presensi kehadiran rapat resmi &amp; pengajuan tugas kegiatan sekolah</div>
                <p class="laporanHeaderDesc">Check-in kehadiran rapat dinas/guru dan ajukan kegiatan lembur non-KBM berbasis kompensasi flat per sesi.</p>
            </div>
            <div class="laporanHeaderActions">
                <div class="badgeDate">
                    <ion-icon name="calendar-outline"></ion-icon>
                    <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Notifikasi Flash ── --}}
    @if(session('success'))
        <div class="alert alert-success d-flex items-center gap-2 mb-3">
            <ion-icon name="checkmark-circle-outline" class="text-xl flex-shrink-0 text-success"></ion-icon>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger d-flex items-center gap-2 mb-3">
            <ion-icon name="alert-circle-outline" class="text-xl flex-shrink-0 text-danger"></ion-icon>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    {{-- ── KPI Summary Cards ── --}}
    <div class="kpi-grid mb-4">
        <div class="kpi-card blue">
            <div class="kpi-top">
                <div class="kpi-label">Agenda Rapat Mendatang</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="calendar-number-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val">{{ $agendaRapats->count() }} Agenda</div>
                <div class="kpi-sub">Rapat dinas &amp; guru</div>
            </div>
        </div>

        {{-- <div class="kpi-card {{ $pendingCount > 0 ? 'amber' : '' }}"> --}}
        <div class="kpi-card amber">
            <div class="kpi-top">
                <div class="kpi-label">Menunggu Verifikasi</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="time-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val {{ $pendingCount > 0 ? 'text-amber-600' : '' }}">{{ $pendingCount }} Pengajuan</div>
                <div class="kpi-sub">{{ $pendingCount > 0 ? 'Sedang ditinjau pimpinan' : 'Tidak ada antrean' }}</div>
            </div>
        </div>

        <div class="kpi-card emerald">
            <div class="kpi-top">
                <div class="kpi-label">Total Sesi Disetujui</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="checkmark-done-circle-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val text-success">{{ $totalSesiDisetujui }} Sesi</div>
                <div class="kpi-sub">Presensi terverifikasi valid</div>
            </div>
        </div>

        <div class="kpi-card purple">
            <div class="kpi-top">
                <div class="kpi-label">Akumulasi Kompensasi</div>
                <div class="kpi-icon-wrap">
                    <ion-icon name="wallet-outline"></ion-icon>
                </div>
            </div>
            <div>
                <div class="kpi-val">Rp {{ number_format($totalHonorLembur, 0, ',', '.') }}</div>
                <div class="kpi-sub">Total honor sesi diterima</div>
            </div>
        </div>
    </div>

    {{-- ── Tab Bar Navigasi Responsif ── --}}
    <div class="tabBar mb-4">
        <button type="button" class="tabBtn active" id="tabBtnAgenda" onclick="switchLemburTab('agenda', this)">
            <ion-icon name="people-outline"></ion-icon>
            <span>Agenda Rapat ({{ $agendaRapats->count() }})</span>
        </button>
        <button type="button" class="tabBtn" id="tabBtnForm" onclick="switchLemburTab('form', this)">
            <ion-icon name="add-circle-outline"></ion-icon>
            <span>Ajukan Lembur</span>
        </button>
        <button type="button" class="tabBtn" id="tabBtnRiwayat" onclick="switchLemburTab('riwayat', this)">
            <ion-icon name="time-outline"></ion-icon>
            <span>Riwayat Lembur ({{ $riwayats->total() }})</span>
        </button>
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         PANEL 1: AGENDA RAPAT TERJADWAL
         ══════════════════════════════════════════════════════════════ --}}
    <div class="tabPanel active" id="panel-agenda">
        @if($agendaRapats->isEmpty())
            <div class="content-box">
                <div class="tableEmptyState py-5">
                    <div class="tableEmptyIconWrap blue">
                        <ion-icon name="calendar-outline" class="tableEmptyIcon"></ion-icon>
                    </div>
                    <div class="tableEmptyTitle">Tidak Ada Agenda Rapat Terjadwal</div>
                    <div class="tableEmptyDesc">Agenda rapat baru dari pimpinan sekolah akan tampil di sini saat dijadwalkan.</div>
                </div>
            </div>
        @else
            <div class="d-flex flex-col gap-3">
                @foreach($agendaRapats as $rapat)
                    @php
                        $myPresensi = $rapat->presensiLemburs->first();
                    @endphp
                    <div class="content-box p-4 mb-0">
                        <div class="agenda-rapat-row flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="agenda-rapat-info flex-1 min-w-0">
                                <div class="d-flex items-center gap-2 flex-wrap mb-1.5">
                                    <span class="badge-chip jam">
                                        <ion-icon name="pricetag-outline"></ion-icon>
                                        {{ $rapat->kategoriLembur->nama_kategori ?? 'Rapat' }}
                                    </span>
                                    <span class="badge-chip hadir font-bold">
                                        Rp {{ number_format($rapat->nominal_per_sesi, 0, ',', '.') }} / sesi
                                    </span>
                                    <span class="badge-chip {{ $rapat->status === 'selesai' ? 'hadir' : ($rapat->status === 'dibatalkan' ? 'danger' : 'jam') }} uppercase text-xs">
                                        {{ $rapat->status }}
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-dark m-0">{{ $rapat->judul_kegiatan }}</h3>
                                <p class="text-xs text-muted mt-1 mb-2">{{ $rapat->deskripsi ?: 'Tidak ada catatan agenda tambahan.' }}</p>

                                <div class="d-flex items-center gap-3 flex-wrap text-xs text-muted">
                                    <span class="d-flex items-center gap-1">
                                        <ion-icon name="calendar-outline" class="text-primary"></ion-icon>
                                        {{ \Carbon\Carbon::parse($rapat->tgl_kegiatan)->translatedFormat('l, d F Y') }}
                                    </span>
                                    <span class="d-flex items-center gap-1">
                                        <ion-icon name="time-outline" class="text-primary"></ion-icon>
                                        {{ $rapat->jam_mulai ? substr((string) $rapat->jam_mulai, 0, 5) : 'Fleksibel' }} {{ $rapat->jam_selesai ? '- ' . substr((string) $rapat->jam_selesai, 0, 5) : ($rapat->jam_mulai ? 'WIB' : '') }}
                                    </span>
                                    <span class="d-flex items-center gap-1">
                                        <ion-icon name="person-outline" class="text-primary"></ion-icon>
                                        Penyelenggara: {{ $rapat->penyelenggara?->nama_lengkap ?: 'Admin PKBM' }}
                                    </span>
                                </div>
                            </div>

                            <div class="agenda-rapat-action w-full sm:w-auto shrink-0">
                                @if($myPresensi && $myPresensi->status_verifikasi === 'disetujui')
                                    <div class="badge-chip hadir agenda-rapat-badge py-2 px-3 text-xs font-bold w-full sm:w-auto justify-center">
                                        <ion-icon name="checkmark-done-circle" class="text-base"></ion-icon>
                                        <span>Hadir ({{ $myPresensi->jam_masuk ? substr((string) $myPresensi->jam_masuk, 0, 5) : 'Terverifikasi' }})</span>
                                    </div>
                                @else
                                    <button type="button" onclick="toggleCheckinForm('checkin-form-{{ $rapat->id }}')" class="profileBtnPrimary btn-action-primary agenda-rapat-btn w-full sm:w-auto justify-center py-2.5 px-4 text-xs">
                                        <ion-icon name="camera-outline"></ion-icon>
                                        <span>Check-in Kehadiran</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Collapse Form Check-in --}}
                        @if(!($myPresensi && $myPresensi->status_verifikasi === 'disetujui'))
                            <div id="checkin-form-{{ $rapat->id }}" class="hidden mt-3 pt-3 border-t border-dashed">
                                <form method="POST" action="{{ route('tutor.lembur.checkin', $rapat->id) }}" enctype="multipart/form-data">
                                    @csrf
                                    <div class="font-bold text-xs text-dark mb-2 d-flex items-center gap-1">
                                        <ion-icon name="shield-checkmark-outline" class="text-primary"></ion-icon>
                                        <span>Konfirmasi Kehadiran Rapat</span>
                                    </div>

                                    <div class="form-grid-responsive mb-3">
                                        <div class="form-field-wrapper form-grid-full">
                                            <label class="filterFieldLabel">Foto Bukti Kehadiran <span class="text-xs text-muted font-normal">(Opsional)</span></label>
                                            <div class="fileUploadBox">
                                                <input type="file" name="foto_bukti" id="bukti_rapat_{{ $rapat->id }}" accept="image/*" onchange="handleFileSelected(this, 'feedback_rapat_{{ $rapat->id }}', 3)">
                                                <div class="fileUploadIcon">
                                                    <ion-icon name="camera-outline"></ion-icon>
                                                </div>
                                                <div class="fileUploadText">Pilih foto atau ambil gambar dokumentasi</div>
                                                <div class="fileUploadSubtext">
                                                    <span class="fileUploadInfoPill"><ion-icon name="image-outline"></ion-icon> JPG, PNG, WEBP</span>
                                                    <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 3 MB</span>
                                                </div>
                                            </div>
                                            <div id="feedback_rapat_{{ $rapat->id }}" class="fileUploadFeedback"></div>
                                        </div>

                                        <div class="form-field-wrapper form-grid-full">
                                            <label class="filterFieldLabel">Catatan Tambahan <span class="text-xs text-muted font-normal">(Opsional)</span></label>
                                            <input type="text" name="catatan" placeholder="Contoh: Mengikuti sesi rapat dinas hingga selesai..." class="profileInput text-md">
                                        </div>
                                    </div>

                                    <div class="d-flex justify-end gap-2">
                                        <button type="button" onclick="toggleCheckinForm('checkin-form-{{ $rapat->id }}')" class="btnOutline text-xs py-1.5 px-3">
                                            Batal
                                        </button>
                                        <button type="submit" class="profileBtnPrimary btn-action-success text-xs py-1.5 px-4">
                                            <ion-icon name="checkmark-outline"></ion-icon> Kirim Check-in
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         PANEL 2: FORM PENGAJUAN LEMBUR MANDIRI
         ══════════════════════════════════════════════════════════════ --}}
    <div class="tabPanel" id="panel-form">
        <div class="content-box">
            <div class="content-box-header">
                <div class="d-flex items-center gap-2">
                    <ion-icon name="add-circle-outline" class="text-primary text-lg"></ion-icon>
                    <span>Formulir Pengajuan Lembur / Kegiatan Tambahan</span>
                </div>
            </div>

            <div class="p-4">
                @if($errors->any())
                    <div class="alert alert-danger d-flex items-center gap-2 mb-4">
                        <ion-icon name="alert-circle-outline" class="text-xl flex-shrink-0"></ion-icon>
                        <div>
                            <strong class="d-block mb-1">Periksa isian formulir:</strong>
                            <ul class="mb-0 pl-4 text-xs">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('tutor.lembur.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-grid-responsive">
                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Kategori Kegiatan <span class="text-danger">*</span></label>
                            <select name="kategori_lembur_id" required class="filterSelect">
                                <option value="">-- Pilih Kategori Lembur --</option>
                                @foreach($kategoris as $kat)
                                    <option value="{{ $kat->id }}" {{ old('kategori_lembur_id') == $kat->id ? 'selected' : '' }}>
                                        {{ $kat->nama_kategori }} (Tarif: Rp {{ number_format($kat->nominal_default, 0, ',', '.') }}/sesi)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Nama / Judul Kegiatan</label>
                            <input type="text" name="judul_kegiatan" value="{{ old('judul_kegiatan') }}" placeholder="Contoh: Piket Persiapan Asesmen Nasional" class="profileInput text-md">
                        </div>

                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Tanggal Kegiatan <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_presensi" value="{{ old('tgl_presensi', date('Y-m-d')) }}" required class="profileInput text-md">
                        </div>

                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Waktu Pelaksanaan (Jam Masuk &amp; Jam Selesai)</label>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="time" name="jam_masuk" value="{{ old('jam_masuk', '08:00') }}" class="profileInput text-md">
                                <input type="time" name="jam_keluar" value="{{ old('jam_keluar', '12:00') }}" class="profileInput text-md">
                            </div>
                        </div>

                        <div class="form-field-wrapper form-grid-full">
                            <label class="filterFieldLabel">Catatan / Uraian Tugas <span class="text-danger">*</span></label>
                            <textarea name="catatan_kegiatan" rows="3" required placeholder="Deskripsikan pekerjaan atau tugas yang dilaksanakan selama lembur..." class="profileInput text-md">{{ old('catatan_kegiatan') }}</textarea>
                        </div>

                        <div class="form-field-wrapper form-grid-full">
                            <label class="filterFieldLabel">Foto Bukti / Dokumentasi Kegiatan <span class="text-xs text-muted font-normal">(Opsional)</span></label>
                            <div class="fileUploadBox">
                                <input type="file" name="foto_bukti" id="foto_bukti_mandiri" accept="image/*" onchange="handleFileSelected(this, 'lemburMandiriFeedback', 3)">
                                <div class="fileUploadIcon">
                                    <ion-icon name="cloud-upload-outline"></ion-icon>
                                </div>
                                <div class="fileUploadText">Pilih atau foto berkas dokumentasi kegiatan</div>
                                <div class="fileUploadSubtext">
                                    <span class="fileUploadInfoPill"><ion-icon name="image-outline"></ion-icon> JPG, PNG, WEBP</span>
                                    <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 3 MB</span>
                                </div>
                            </div>
                            <div id="lemburMandiriFeedback" class="fileUploadFeedback"></div>
                        </div>
                    </div>

                    <div class="form-action-footer">
                        <button type="reset" class="btnOutline">
                            <ion-icon name="refresh-outline"></ion-icon> Reset Form
                        </button>
                        <button type="submit" class="profileBtnPrimary">
                            <ion-icon name="send-outline"></ion-icon> Kirim Pengajuan Lembur
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         PANEL 3: RIWAYAT PRESENSI LEMBUR SAYA (RESPONSIF DUAL-VIEW)
         ══════════════════════════════════════════════════════════════ --}}
    <div class="tabPanel" id="panel-riwayat">
        <div class="content-box">
            <div class="content-box-header">
                <div class="d-flex items-center gap-2">
                    <ion-icon name="time-outline" class="text-primary text-lg"></ion-icon>
                    <span>Riwayat Presensi Lembur &amp; Rapat Saya</span>
                    <span class="badgeCount text-xs">{{ $riwayats->total() }}</span>
                </div>
            </div>

            @if($riwayats->isEmpty())
                <div class="tableEmptyState py-5">
                    <div class="tableEmptyIconWrap blue">
                        <ion-icon name="folder-open-outline" class="tableEmptyIcon"></ion-icon>
                    </div>
                    <div class="tableEmptyTitle">Belum Ada Riwayat Presensi Lembur</div>
                    <div class="tableEmptyDesc">Belum ada pengajuan lembur atau kehadiran rapat yang tercatat.</div>
                    <button type="button" onclick="switchLemburTab('form', document.getElementById('tabBtnForm'))" class="profileBtnPrimary mt-3">
                        <ion-icon name="add-circle-outline"></ion-icon> Ajukan Kegiatan Baru
                    </button>
                </div>
            @else
                {{-- ── Desktop View Table (> 768px) ── --}}
                <div class="table-responsive-desktop overflow-x-auto">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th class="w-10 text-center">No</th>
                                <th>Tanggal</th>
                                <th>Kategori &amp; Uraian Kegiatan</th>
                                <th>Jam Pelaksanaan</th>
                                <th class="text-right">Honor Sesi</th>
                                <th class="text-center">Status Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($riwayats as $idx => $r)
                                <tr>
                                    <td class="text-center font-bold text-muted">{{ $riwayats->firstItem() + $idx }}</td>
                                    <td>
                                        <div class="d-flex items-center gap-1.5 font-semibold text-dark">
                                            <ion-icon name="calendar-outline" class="text-primary"></ion-icon>
                                            <span>{{ \Carbon\Carbon::parse($r->tgl_presensi)->translatedFormat('d M Y') }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block text-md">
                                            {{ $r->kegiatanLembur->judul_kegiatan ?? $r->catatan_kegiatan }}
                                        </strong>
                                        <div class="d-flex items-center gap-1.5 mt-1">
                                            <span class="badge-chip jam">
                                                {{ $r->kegiatanLembur->kategoriLembur->nama_kategori ?? 'Lembur Mandiri' }}
                                            </span>
                                            @if($r->foto_bukti)
                                                <a href="{{ asset('storage/' . $r->foto_bukti) }}" target="_blank" class="badge-chip hadir" title="Lihat Foto Bukti">
                                                    <ion-icon name="image-outline"></ion-icon> Bukti
                                                </a>
                                            @endif
                                        </div>
                                        @if($r->catatan_verifikator)
                                            <div class="text-xs text-amber-700 bg-amber-50 p-1.5 rounded mt-1.5 border border-amber-200">
                                                <ion-icon name="information-circle-outline"></ion-icon>
                                                <strong>Catatan Pimpinan:</strong> {{ $r->catatan_verifikator }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge-chip hadir">
                                            <ion-icon name="time-outline"></ion-icon>
                                            {{ $r->jam_masuk ? substr($r->jam_masuk, 0, 5) : '-' }} {{ $r->jam_keluar ? '- ' . substr($r->jam_keluar, 0, 5) : 'WIB' }}
                                        </span>
                                    </td>
                                    <td class="text-right font-extrabold text-success text-md">
                                        Rp {{ number_format($r->nominal_honor_sesi, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        @if($r->status_verifikasi === 'disetujui')
                                            <span class="badge-chip hadir">
                                                <ion-icon name="checkmark-circle-outline"></ion-icon> Disetujui
                                            </span>
                                        @elseif($r->status_verifikasi === 'ditolak')
                                            <span class="badge-chip danger">
                                                <ion-icon name="close-circle-outline"></ion-icon> Ditolak
                                            </span>
                                        @else
                                            <span class="badge-chip warning">
                                                <ion-icon name="time-outline"></ion-icon> Menunggu
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- ── Mobile View Cards (<= 768px, Menggantikan Tabel) ── --}}
                <div class="mobile-card-list p-3">
                    @foreach($riwayats as $idx => $r)
                        <div class="payroll-mobile-card">
                            <div class="pmc-header">
                                <div class="flex-1 pr-2">
                                    <h4 class="pmc-name">{{ $r->kegiatanLembur->judul_kegiatan ?? $r->catatan_kegiatan }}</h4>
                                    <div class="text-xs text-muted mt-0.5">
                                        {{ $r->kegiatanLembur->kategoriLembur->nama_kategori ?? 'Lembur Mandiri' }}
                                    </div>
                                </div>
                                <div>
                                    @if($r->status_verifikasi === 'disetujui')
                                        <span class="badge-chip hadir text-xs">
                                            <ion-icon name="checkmark-circle-outline"></ion-icon> Disetujui
                                        </span>
                                    @elseif($r->status_verifikasi === 'ditolak')
                                        <span class="badge-chip danger text-xs">
                                            <ion-icon name="close-circle-outline"></ion-icon> Ditolak
                                        </span>
                                    @else
                                        <span class="badge-chip warning text-xs">
                                            <ion-icon name="time-outline"></ion-icon> Menunggu
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="d-flex items-center gap-2 my-2 flex-wrap text-xs">
                                <span class="text-muted font-semibold">
                                    <ion-icon name="calendar-outline" class="text-primary"></ion-icon>
                                    {{ \Carbon\Carbon::parse($r->tgl_presensi)->translatedFormat('d M Y') }}
                                </span>
                                <span class="text-muted">
                                    <ion-icon name="time-outline" class="text-primary"></ion-icon>
                                    {{ $r->jam_masuk ? substr($r->jam_masuk, 0, 5) : '-' }} {{ $r->jam_keluar ? '- ' . substr($r->jam_keluar, 0, 5) : 'WIB' }}
                                </span>
                                @if($r->foto_bukti)
                                    <a href="{{ asset('storage/' . $r->foto_bukti) }}" target="_blank" class="badge-chip hadir py-0.5 px-1.5 text-xs">
                                        <ion-icon name="image-outline"></ion-icon> Bukti Foto
                                    </a>
                                @endif
                            </div>

                            @if($r->catatan_kegiatan && isset($r->kegiatanLembur))
                                <div class="text-xs text-muted mb-2">
                                    <strong>Uraian:</strong> {{ $r->catatan_kegiatan }}
                                </div>
                            @endif

                            @if($r->catatan_verifikator)
                                <div class="text-xs text-amber-700 bg-amber-50 p-2 rounded mb-2 border border-amber-200">
                                    <strong>Catatan Pimpinan:</strong> {{ $r->catatan_verifikator }}
                                </div>
                            @endif

                            <div class="pmc-footer">
                                <div>
                                    <div class="pmc-honor-label">Honor Sesi</div>
                                    <div class="pmc-honor-val">Rp {{ number_format($r->nominal_honor_sesi, 0, ',', '.') }}</div>
                                </div>
                                <div class="text-xs text-muted">
                                    #{{ $riwayats->firstItem() + $idx }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($riwayats->hasPages())
                    <div class="p-3 border-t border-border">
                        {{ $riwayats->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function switchLemburTab(tabName, btn) {
        document.querySelectorAll('.tabBtn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tabPanel').forEach(p => p.classList.remove('active'));

        if (btn) btn.classList.add('active');
        const panel = document.getElementById('panel-' + tabName);
        if (panel) {
            panel.classList.add('active');
        }
    }

    function toggleCheckinForm(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.toggle('hidden');
        }
    }

    // Auto active tab based on query param ?tab=
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab && ['agenda', 'form', 'riwayat'].includes(tab)) {
            const btn = document.getElementById('tabBtn' + tab.charAt(0).toUpperCase() + tab.slice(1));
            if (btn) switchLemburTab(tab, btn);
        }
    });
</script>
@endpush
