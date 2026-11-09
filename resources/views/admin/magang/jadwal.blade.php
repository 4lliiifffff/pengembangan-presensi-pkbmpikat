@extends('layouts.admin')

@section('title', 'Kelola Jadwal & WFH Magang')

@section('content')
    @php
        $detail = $magang->magang;
        $displayName = $magang->nama_lengkap ?? $magang->name;
        $instansi = $detail->asal_instansi ?? '-';
        $nimNisn = $detail->nim_nisn ?? $magang->nik;
        $jurusan = $detail->jurusan ?? '-';
        $avatarUrl = $magang->foto_url;
        $totalPenugasan = $totalWfh + $totalWfo;
    @endphp

    <div class="laporanPageWrapper">
        {{-- ── 1. Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">PENJADWALAN &amp; MODA KERJA</div>
                    <h1 class="laporanHeaderTitle">Jadwal &amp; Penugasan WFH: {{ $displayName }}</h1>
                    <div class="laporanHeaderSub">Atur jadwal kerja harian, tetapkan tanggal Work From Home (WFH bebas radius), atau kembalikan ke Work From Office (WFO)</div>
                    <p class="laporanHeaderDesc">Konfigurasi fleksibilitas lokasi absensi khusus untuk peserta magang. Ketika status WFH aktif pada tanggal berjalan, batasan radius lokasi otomatis dibebaskan dan dicatat pada log rekap kehadiran.</p>
                </div>
                <div class="laporanHeaderActions header-actions-group">
                    <a href="{{ route('admin.magang.edit', $magang->id) }}" class="btnOutline btn-header-action" title="Edit Profil Magang">
                        <ion-icon name="create-outline"></ion-icon> <span>Edit Data</span>
                    </a>
                    <a href="{{ route('admin.magang.index') }}" class="btnOutline btn-header-action" title="Kembali ke Daftar Peserta Magang">
                        <ion-icon name="arrow-back-outline"></ion-icon> <span>Kembali ke Daftar</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ── 2. Strip Profil Peserta Magang ── --}}
        <div class="tableContainer m-0 mb-4 p-4 rounded-xl border-base" style="background: var(--card);">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="table-user-cell" style="gap: 14px;">
                    @if($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="table-user-avatar" style="width: 52px; height: 52px; border-radius: 14px; object-fit: cover;">
                    @else
                        <div class="table-user-avatar-placeholder" style="width: 52px; height: 52px; border-radius: 14px; font-size: 20px; font-weight: 700;">
                            {{ strtoupper(substr($displayName, 0, 1)) }}
                        </div>
                    @endif
                    <div class="table-user-info">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h2 class="table-user-name m-0" style="font-size: 16px; font-weight: 700;">{{ $displayName }}</h2>
                            <span class="app-badge badge-role-magang">Magang / PKL</span>
                            @if($magang->is_active)
                                <span class="app-badge badge-status-aktif">Aktif</span>
                            @else
                                <span class="app-badge badge-status-nonaktif">Nonaktif</span>
                            @endif
                        </div>
                        <div class="text-xs text-muted mt-1 d-flex flex-wrap align-items-center gap-x-2 gap-y-1">
                            <span><ion-icon name="business-outline" style="vertical-align: -1px;"></ion-icon> {{ $instansi }}</span>
                            <span>&bull;</span>
                            <span>Jurusan: <strong>{{ $jurusan }}</strong></span>
                            <span>&bull;</span>
                            <span class="font-mono">NIM/NISN: {{ $nimNisn }}</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if($magang->no_hp)
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $magang->no_hp) }}" target="_blank" class="smallBtn btn-action-info btn-table-action" style="padding: 6px 12px; font-size: 12px;">
                            <ion-icon name="logo-whatsapp"></ion-icon> WhatsApp
                        </a>
                    @endif
                    <a href="{{ route('admin.magang.presensi', ['user_id' => $magang->id]) }}" class="smallBtn btn-table-action" style="padding: 6px 12px; font-size: 12px; background: rgba(14, 165, 233, 0.1); color: #0284c7; border: 1px solid rgba(14, 165, 233, 0.25);">
                        <ion-icon name="calendar-outline"></ion-icon> Log Presensi
                    </a>
                </div>
            </div>
        </div>

        {{-- ── 3. Quick Stats Grid ── --}}
        <div class="account-stats-grid mb-4">
            <div class="account-stat-card">
                <div class="account-stat-icon blue">
                    <ion-icon name="home-outline"></ion-icon>
                </div>
                <div class="account-stat-content">
                    <div class="account-stat-label">Total Jadwal WFH</div>
                    <div class="account-stat-value">{{ $totalWfh }}</div>
                    <div class="account-stat-sub">Hari Bebas Radius Lokasi</div>
                </div>
            </div>

            <div class="account-stat-card">
                <div class="account-stat-icon emerald">
                    <ion-icon name="business-outline"></ion-icon>
                </div>
                <div class="account-stat-content">
                    <div class="account-stat-label">Total Jadwal WFO</div>
                    <div class="account-stat-value">{{ $totalWfo }}</div>
                    <div class="account-stat-sub">Hari Wajib Radius Sekolah</div>
                </div>
            </div>

            <div class="account-stat-card">
                <div class="account-stat-icon teal">
                    <ion-icon name="calendar-outline"></ion-icon>
                </div>
                <div class="account-stat-content">
                    <div class="account-stat-label">Total Penugasan Khusus</div>
                    <div class="account-stat-value">{{ $totalPenugasan }}</div>
                    <div class="account-stat-sub">Jadwal Tanggal Ditetapkan</div>
                </div>
            </div>
        </div>

        {{-- ── 4. Notice Informasi WFH ── --}}
        <div class="mb-4 p-4 rounded-xl border-base bg-card-alt d-flex align-items-start gap-3">
            <div class="text-primary text-xl mt-0.5">
                <ion-icon name="information-circle-outline"></ion-icon>
            </div>
            <div class="text-sm">
                <div class="font-bold text-dark">Informasi Penugasan Work From Home (WFH):</div>
                <div class="text-muted mt-1 leading-relaxed">
                    Peserta magang dengan status <strong>WFH pada tanggal hari ini</strong> diizinkan melakukan presensi masuk &amp; pulang dari rumah/luar kantor tanpa diblokir oleh toleransi radius geofence. <strong>Swafoto kamera depan dan koordinat GPS riil tetap direkam secara akurat</strong> sebagai bukti otentik kehadiran untuk audit lembaga.
                </div>
            </div>
        </div>

        {{-- ── 5. Form Tetapkan Jadwal Baru / WFH ── --}}
        <div class="tableContainer m-0 mb-4 p-4 rounded-xl border-base" style="background: var(--card);">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="account-stat-icon blue" style="width: 34px; height: 34px; border-radius: 10px; font-size: 18px; margin: 0;">
                    <ion-icon name="add-circle-outline"></ion-icon>
                </div>
                <div>
                    <h3 class="m-0 font-bold text-base text-dark">Tetapkan Penugasan Jadwal &amp; Status WFH</h3>
                    <div class="text-xs text-muted">Pilih tanggal tunggal atau rentang tanggal untuk menetapkan moda kerja magang.</div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.magang.jadwal.store', $magang->id) }}" class="mt-3">
                @csrf

                <div class="laporanFilterGrid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 14px;">
                    {{-- Tanggal Mulai --}}
                    <div class="filterField">
                        <label class="filterFieldLabel" for="tanggal_mulai">
                            Tanggal Mulai <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" required
                               value="{{ old('tanggal_mulai', date('Y-m-d')) }}"
                               class="profileInput w-full text-md">
                    </div>

                    {{-- Tanggal Selesai (Opsional jika multi-hari) --}}
                    <div class="filterField">
                        <label class="filterFieldLabel" for="tanggal_selesai">
                            Tanggal Selesai <span class="text-muted font-normal">(Opsional / Rentang)</span>
                        </label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai"
                               value="{{ old('tanggal_selesai') }}"
                               placeholder="Kosongkan jika hanya 1 hari"
                               class="profileInput w-full text-md">
                    </div>

                    {{-- Pilihan Moda Kerja --}}
                    <div class="filterField">
                        <label class="filterFieldLabel" for="moda_kerja">
                            Moda Kerja <span class="text-danger">*</span>
                        </label>
                        <select name="moda_kerja" id="moda_kerja" required class="filterSelect w-full">
                            <option value="wfh" {{ old('moda_kerja', 'wfh') === 'wfh' ? 'selected' : '' }}>
                                WFH (Work From Home - Bebas Radius)
                            </option>
                            <option value="wfo" {{ old('moda_kerja') === 'wfo' ? 'selected' : '' }}>
                                WFO (Work From Office - Wajib Radius)
                            </option>
                        </select>
                    </div>

                    {{-- Pilihan Shift Kerja (Opsional) --}}
                    <div class="filterField">
                        <label class="filterFieldLabel" for="jadwal_kerja_id">
                            Shift Kerja <span class="text-muted font-normal">(Opsional)</span>
                        </label>
                        <select name="jadwal_kerja_id" id="jadwal_kerja_id" class="filterSelect w-full">
                            <option value="">-- Shift Reguler / Fleksibel --</option>
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->id }}" {{ old('jadwal_kerja_id') == $shift->id ? 'selected' : '' }}>
                                    {{ $shift->nama_shift }} ({{ $shift->jam_masuk_formatted }} - {{ $shift->jam_pulang_formatted }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Keterangan / Tugas WFH --}}
                <div class="filterField mb-3">
                    <label class="filterFieldLabel" for="keterangan">
                        Keterangan Penugasan / Alasan WFH <span class="text-muted font-normal">(Maks. 255 karakter)</span>
                    </label>
                    <input type="text" name="keterangan" id="keterangan" maxlength="255"
                           value="{{ old('keterangan') }}"
                           placeholder="Contoh: Penugasan mandiri penyusunan modul &amp; riset lapangan"
                           class="profileInput w-full text-md">
                </div>

                <div class="d-flex justify-content-end align-items-center gap-2 pt-2">
                    <button type="submit" class="profileBtnPrimary btn-header-action" style="padding: 10px 20px; font-weight: 600;">
                        <ion-icon name="save-outline"></ion-icon> <span>Simpan Penugasan Jadwal</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- ── 6. Section Title & Filter Chips ── --}}
        <div class="sectionRow">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h2 class="m-0 font-bold">Riwayat Jadwal &amp; Status WFH</h2>
                @if(request('moda'))
                    <span class="app-badge {{ request('moda') === 'wfh' ? 'badge-role-siswa' : 'badge-status-aktif' }}">
                        Moda: {{ strtoupper(request('moda')) }}
                    </span>
                @endif
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="{{ route('admin.magang.jadwal.index', $magang->id) }}" class="m-0">
                    <select name="moda" onchange="this.form.submit()" class="filterSelect text-xs py-1 px-3">
                        <option value="">Semua Moda ({{ $jadwals->total() }})</option>
                        <option value="wfh" {{ request('moda') === 'wfh' ? 'selected' : '' }}>Hanya WFH ({{ $totalWfh }})</option>
                        <option value="wfo" {{ request('moda') === 'wfo' ? 'selected' : '' }}>Hanya WFO ({{ $totalWfo }})</option>
                    </select>
                </form>
                <span class="badgeCount">{{ $jadwals->total() }} Hari</span>
            </div>
        </div>

        {{-- ── 7. Data Table Container (Desktop View) ── --}}
        <div class="table-responsive-desktop">
            <div class="tableContainer m-0 mb-4 rounded-xl border-base">
                <table class="laporanTable">
                    <thead>
                        <tr>
                            <th class="table-col-num">NO</th>
                            <th>TANGGAL PENUGASAN</th>
                            <th>MODA KERJA</th>
                            <th>SHIFT KERJA</th>
                            <th>KETERANGAN PENUGASAN</th>
                            <th>DITETAPKAN OLEH</th>
                            <th class="text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jadwals as $index => $jadwal)
                            <tr>
                                <td class="table-col-num">
                                    {{ $jadwals->firstItem() + $index }}
                                </td>
                                <td>
                                    <div class="font-bold text-sm text-dark">
                                        {{ $jadwal->tanggal ? $jadwal->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') : '-' }}
                                    </div>
                                    @if ($jadwal->tanggal && $jadwal->tanggal->isToday())
                                        <span class="app-badge badge-role-siswa" style="font-size: 10.5px; padding: 2px 8px; margin-top: 2px;">
                                            <ion-icon name="radio-button-on-outline"></ion-icon> Hari Ini
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if ($jadwal->isWfh())
                                        <span class="app-badge" style="background: rgba(37, 99, 235, 0.12); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.3); font-weight: 700;">
                                            <ion-icon name="home-outline"></ion-icon> WFH (Bebas Radius)
                                        </span>
                                    @else
                                        <span class="app-badge badge-status-aktif" style="font-weight: 700;">
                                            <ion-icon name="business-outline"></ion-icon> WFO (Radius Sekolah)
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-xs font-semibold text-dark">
                                        {{ $jadwal->jadwalKerja?->nama_shift ?? 'Reguler / Fleksibel' }}
                                    </div>
                                    @if($jadwal->jadwalKerja)
                                        <div class="text-xs text-muted">
                                            {{ $jadwal->jadwalKerja->jam_masuk_formatted }} - {{ $jadwal->jadwalKerja->jam_pulang_formatted }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-xs" style="max-width: 280px; line-height: 1.4;">
                                        {{ $jadwal->keterangan ?: '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="text-xs font-semibold text-dark">
                                        {{ $jadwal->creator?->nama_lengkap ?? 'Administrator' }}
                                    </div>
                                    <div class="text-xs text-muted">
                                        {{ $jadwal->created_at ? $jadwal->created_at->format('d/m/Y H:i') : '' }}
                                    </div>
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.magang.jadwal.destroy', $jadwal->id) }}"
                                          data-confirm="Hapus penugasan jadwal tanggal {{ $jadwal->tanggal ? $jadwal->tanggal->format('d/m/Y') : '' }}?"
                                          data-confirm-title="Hapus Penugasan Jadwal" data-confirm-type="danger" data-confirm-btn="Ya, Hapus"
                                          class="d-inline m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="smallBtn delete btn-table-action" title="Hapus Penugasan Jadwal Ini">
                                            <ion-icon name="trash-outline"></ion-icon> <span>Hapus</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="table-empty-cell">
                                    <div class="tableEmptyState">
                                        <div class="tableEmptyIconWrap indigo">
                                            <ion-icon name="calendar-clear-outline" class="tableEmptyIcon"></ion-icon>
                                        </div>
                                        <div class="tableEmptyTitle">Belum Ada Jadwal Khusus Ditetapkan</div>
                                        <div class="tableEmptyDesc">Peserta magang saat ini mengikuti kebijakan default Work From Office (wajib dalam radius sekolah).</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── 8. Mobile Cards List (Layar HP & Tablet) ── --}}
        <div class="mobile-card-list">
            @forelse ($jadwals as $jadwal)
                <div class="data-mobile-card">
                    <div class="dmc-header">
                        <div class="dmc-user-info">
                            <div class="dmc-avatar-placeholder" style="width: 40px; height: 40px; font-size: 14px; background: rgba(37, 99, 235, 0.1); color: #2563eb;">
                                <ion-icon name="calendar-outline" style="font-size: 20px;"></ion-icon>
                            </div>
                            <div>
                                <h3 class="dmc-title">
                                    {{ $jadwal->tanggal ? $jadwal->tanggal->locale('id')->isoFormat('D MMMM Y') : '-' }}
                                </h3>
                                <div class="dmc-subtitle">
                                    {{ $jadwal->tanggal ? $jadwal->tanggal->locale('id')->isoFormat('dddd') : '' }}
                                </div>
                            </div>
                        </div>

                        <div class="dmc-badges">
                            @if ($jadwal->tanggal && $jadwal->tanggal->isToday())
                                <span class="app-badge badge-role-siswa">Hari Ini</span>
                            @endif
                            @if ($jadwal->isWfh())
                                <span class="app-badge" style="background: rgba(37, 99, 235, 0.12); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.3); font-weight: 700;">
                                    <ion-icon name="home-outline"></ion-icon> WFH
                                </span>
                            @else
                                <span class="app-badge badge-status-aktif" style="font-weight: 700;">
                                    <ion-icon name="business-outline"></ion-icon> WFO
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="dmc-grid">
                        <div class="dmc-field">
                            <div class="dmc-label">Shift Kerja</div>
                            <div class="dmc-value text-xs font-semibold text-dark">
                                {{ $jadwal->jadwalKerja?->nama_shift ?? 'Reguler / Fleksibel' }}
                            </div>
                        </div>

                        <div class="dmc-field">
                            <div class="dmc-label">Ditetapkan Oleh</div>
                            <div class="dmc-value text-xs text-muted">
                                {{ $jadwal->creator?->nama_lengkap ?? 'Administrator' }}
                            </div>
                        </div>

                        @if ($jadwal->keterangan)
                            <div class="dmc-field" style="grid-column: span 2;">
                                <div class="dmc-label">Keterangan / Catatan Tugas</div>
                                <div class="dmc-value text-xs text-dark" style="background: rgba(0,0,0,0.03); padding: 8px 10px; border-radius: 8px;">
                                    {{ $jadwal->keterangan }}
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="dmc-footer">
                        <div class="dmc-actions" style="width: 100%;">
                            <form method="POST" action="{{ route('admin.magang.jadwal.destroy', $jadwal->id) }}"
                                  data-confirm="Hapus penugasan jadwal tanggal {{ $jadwal->tanggal ? $jadwal->tanggal->format('d/m/Y') : '' }}?"
                                  data-confirm-title="Hapus Penugasan Jadwal" data-confirm-type="danger" data-confirm-btn="Ya, Hapus"
                                  class="w-full m-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="smallBtn delete w-full justify-content-center" style="height: 38px; font-size: 12px;">
                                    <ion-icon name="trash-outline"></ion-icon> <span>Hapus Jadwal Ini</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="tableEmptyCard">
                    <div class="tableEmptyIconWrap indigo">
                        <ion-icon name="calendar-clear-outline" class="tableEmptyIcon"></ion-icon>
                    </div>
                    <div class="tableEmptyTitle">Belum Ada Jadwal Khusus Ditetapkan</div>
                    <div class="tableEmptyDesc">Peserta magang saat ini mengikuti kebijakan default Work From Office (wajib dalam radius sekolah).</div>
                </div>
            @endforelse
        </div>

        {{-- ── 9. Pagination ── --}}
        @if ($jadwals->hasPages())
            <div class="paginatePad py-4">
                {{ $jadwals->links() }}
            </div>
        @endif
    </div>
@endsection
