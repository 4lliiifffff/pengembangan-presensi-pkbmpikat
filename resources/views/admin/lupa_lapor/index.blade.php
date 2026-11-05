@extends('layouts.admin')

@section('title', 'Persetujuan Pengajuan Lupa Lapor - Administrator')

@section('content')

    <div class="laporanPageWrapper">
        {{-- ── Header ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="d-flex items-center gap-2 flex-wrap mb-1">
                        <div class="laporanHeaderLabel m-0">VERIFIKASI &amp; PERSETUJUAN ADMINISTRATOR</div>
                        @if($totalPending > 0)
                            <span class="badgeCount danger text-xs">
                                <ion-icon name="alert-circle-outline"></ion-icon>
                                <span>{{ $totalPending }} Menunggu Tindakan</span>
                            </span>
                        @else
                            <span class="badgeCount success text-xs">
                                <ion-icon name="checkmark-done-circle-outline"></ion-icon>
                                <span>Semua Terverifikasi</span>
                            </span>
                        @endif
                    </div>
                    <h1 class="laporanHeaderTitle">Persetujuan Lupa Lapor Presensi</h1>
                    <div class="laporanHeaderSub">Tinjau, verifikasi, dan sahkan permohonan sesi KBM retroaktif Tutor PKBM Pikat</div>
                    <p class="laporanHeaderDesc">
                        Persetujuan otomatis menyinkronkan data jam masuk, jam selesai, durasi KBM, dan penghitungan honorarium SK pada slip gaji tutor.
                    </p>
                </div>
                <div class="laporanHeaderActions">
                    <a href="{{ route('admin.laporan.index', ['tab' => 'perizinan']) }}" class="btnOutline btn-header-action">
                        <ion-icon name="stats-chart-outline"></ion-icon>
                        <span>Audit &amp; Rekap</span>
                    </a>
                    <a href="{{ route('admin.pengajuan-izin') }}" class="profileBtnPrimary btn-header-action">
                        <ion-icon name="medkit-outline"></ion-icon>
                        <span>Izin &amp; Sakit</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ── Summary Stats ── --}}
        <div class="statRow">
            <div class="statCard">
                <div class="statNum blue">{{ $total }}</div>
                <div class="statLabel">Total Pengajuan</div>
            </div>
            <div class="statCard {{ $totalPending > 0 ? 'border-warning' : '' }}">
                <div class="statNum {{ $totalPending > 0 ? 'text-danger' : 'text-warning' }}">{{ $totalPending }}</div>
                <div class="statLabel">Menunggu Verifikasi</div>
            </div>
            <div class="statCard">
                <div class="statNum green">{{ $totalDisetujui }}</div>
                <div class="statLabel">Disetujui</div>
            </div>
            <div class="statCard">
                <div class="statNum red">{{ $totalDitolak }}</div>
                <div class="statLabel">Ditolak</div>
            </div>
        </div>

        {{-- ── Filter Card ── --}}
        <div class="laporanFilterCard">
            <div class="laporanFilterHeaderMobile">
                <div class="filterMobileSummary">
                    <span class="filterMobileIcon"><ion-icon name="filter-outline"></ion-icon></span>
                    <div class="filterMobileTexts">
                        <span class="filterMobileTitle">Parameter &amp; Filter Lupa Lapor</span>
                        <span class="filterMobileSub">{{ request('status') ? 'Status: ' . ucfirst(request('status')) : 'Semua Status' }}</span>
                    </div>
                </div>
                <button type="button" class="btnToggleFilterMobile" aria-expanded="false">
                    <span class="filterToggleText">Buka Filter</span>
                    <ion-icon name="chevron-down-outline" class="filterToggleIcon"></ion-icon>
                </button>
            </div>
            <form method="GET" action="{{ route('admin.lupa-lapor.index') }}" class="laporanFilterFormBody">
                <div class="laporanFilterGrid">
                    <div class="filterField">
                        <label class="filterFieldLabel">Kategori Peran</label>
                        <select name="role" class="filterSelect" onchange="this.form.submit()">
                            <option value="">Semua Peran</option>
                            <option value="tutor" {{ request('role') === 'tutor' ? 'selected' : '' }}>Tutor KBM</option>
                            <option value="magang" {{ request('role') === 'magang' ? 'selected' : '' }}>Mahasiswa Magang</option>
                        </select>
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Status Persetujuan</label>
                        <select name="status" class="filterSelect" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu ({{ $totalPending }})</option>
                            <option value="disetujui" {{ request('status') === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                            <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Tanggal Kegiatan</label>
                        <input type="date" name="tanggal" class="profileInput" value="{{ request('tanggal') }}">
                    </div>

                    <div class="filterField">
                        <label class="filterFieldLabel">Cari Pemohon</label>
                        <input type="text" name="cari" class="profileInput" value="{{ request('cari') }}"
                            placeholder="Ketik nama tutor, murid, atau magang...">
                    </div>

                    <div class="filter-actions-full">
                        <button type="submit" class="btn-filter-primary">
                            <ion-icon name="filter-outline"></ion-icon> Terapkan Filter
                        </button>
                        <a href="{{ route('admin.lupa-lapor.index') }}" class="btn-filter-reset">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        {{-- ── Section Title ── --}}
        <div class="sectionRow flex-between flex-wrap gap-2">
            <h2>Daftar Permohonan Lupa Lapor</h2>
            <span class="badgeCount">{{ $items->total() }} Data</span>
        </div>

        {{-- ── List of Cards ── --}}
        <div class="kllList">
            @forelse($items as $item)
                @php
                    $tgl = \Carbon\Carbon::parse($item->tanggal)->translatedFormat('d M Y');
                    $jMulai = substr((string) $item->jam_mulai, 0, 5);
                    $jSelesai = substr((string) $item->jam_selesai, 0, 5);
                    $isMagang = ($item->role === 'magang') || empty($item->tutor_id);
                    $namaPemohon = $isMagang 
                        ? ($item->user->nama_lengkap ?? 'Peserta Magang')
                        : ($item->tutor->nama_lengkap ?? 'Tutor #' . $item->tutor_id);
                    $itemMurid = $item->murid ?? $item->siswa;
                    $siswaNama = $itemMurid->nama_murid ?? ($itemMurid->nama_siswa ?? ('Murid #' . ($item->murid_id ?? $item->siswa_id)));
                    $status = $item->status ?? 'pending';
                    $initials = strtoupper(substr($namaPemohon, 0, 2));
                @endphp
                <div class="kllCard">
                    {{-- Header Card --}}
                    <div class="kllCardStrip">
                        <div class="d-flex items-center gap-2 min-w-0 flex-1">
                            <div class="tutorAvatar text-sm avatar-icon-36 {{ $isMagang ? 'bg-amber-100 text-amber-800' : '' }}">{{ $initials }}</div>
                            <div class="kllTutorInfo">
                                <div class="d-flex items-center gap-2 flex-wrap">
                                    <span class="kllTutorName">{{ $namaPemohon }}</span>
                                    @if($isMagang)
                                        <span class="badge text-xs font-bold" style="background: rgba(245, 158, 11, 0.15); color: #b45309; border-radius: 6px; padding: 2px 6px;">
                                            Mahasiswa Magang
                                        </span>
                                    @else
                                        <span class="badge text-xs font-bold" style="background: rgba(59, 130, 246, 0.15); color: #1d4ed8; border-radius: 6px; padding: 2px 6px;">
                                            Tutor KBM
                                        </span>
                                    @endif
                                </div>
                                <div class="kllTutorId">
                                    <ion-icon name="calendar-outline"></ion-icon> {{ $tgl }}
                                </div>
                            </div>
                        </div>
                        <div>
                            @if($status === 'disetujui')
                                <span class="badgeStatus disetujui">
                                    <ion-icon name="checkmark-circle-outline"></ion-icon> DISETUJUI
                                </span>
                            @elseif($status === 'ditolak')
                                <span class="badgeStatus ditolak">
                                    <ion-icon name="close-circle-outline"></ion-icon> DITOLAK
                                </span>
                            @else
                                <span class="badgeStatus pending">
                                    <ion-icon name="time-outline"></ion-icon> MENUNGGU
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Body Card --}}
                    <div class="kllCardBody">
                        <div class="kllRow">
                            <div class="kllLeft">
                                @if($isMagang)
                                    <div class="kllSiswaLabel">Asal Instansi / Universitas:</div>
                                    <div class="kllSiswaVal text-dark font-bold">{{ $item->user->magang?->asal_instansi ?: 'Lembaga Mitra PKBM' }}</div>
                                    <div class="kllJamBox">
                                        <span>Jam Piket Magang:</span>
                                        <span class="kllJamChip" style="background: rgba(245, 158, 11, 0.15); color: #b45309;">{{ $jMulai }} - {{ $jSelesai }} WIB</span>
                                    </div>
                                @else
                                    <div class="kllSiswaLabel">Murid yang Diajar:</div>
                                    <div class="kllSiswaVal">{{ $siswaNama }}</div>
                                    <div class="kllJamBox">
                                        <span>Jam Sesi KBM:</span>
                                        <span class="kllJamChip">{{ $jMulai }} - {{ $jSelesai }} WIB</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="kllAlasanWrap">
                            <div class="kllAlasanLbl">Alasan Kendala Lupa Lapor:</div>
                            <div class="kllAlasanTxt">{{ $item->alasan }}</div>

                            @if($item->foto_bukti)
                                <div class="mt-2">
                                    <a href="{{ $item->foto_bukti_url }}" target="_blank" class="btn-dokumen-lampiran" style="height: 32px; min-height: 32px; padding: 0 10px; font-size: 11px; border-radius: 8px;">
                                        <ion-icon name="image-outline"></ion-icon>
                                        <span>Buka Lampiran Bukti Foto</span>
                                    </a>
                                </div>
                            @endif

                            @if($item->catatan_kepsek)
                                <div class="mt-2 text-sm text-primary border-t-dashed pt-1">
                                    <strong>Catatan Respon Verifikasi:</strong> {{ $item->catatan_kepsek }}
                                </div>
                            @endif
                        </div>

                        {{-- Actions --}}
                        <div class="kllActions">
                            @if($status === 'pending')
                                <form method="POST" action="{{ route('admin.lupa-lapor.setujui', $item->id) }}"
                                    class="kllActionForm"
                                    data-confirm="{{ $isMagang ? 'Setujui permohonan lupa lapor magang ini? Jam presensi kerja akan disahkan otomatis.' : 'Setujui permohonan lupa lapor ini sebagai Administrator? Sesi KBM dan presensi mengajar akan otomatis tercatat sah.' }}"
                                    data-confirm-title="Setujui Lupa Lapor" data-confirm-type="success"
                                    data-confirm-btn="Ya, Setujui">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn-kll-success">
                                        <ion-icon name="checkmark-circle-outline"></ion-icon> Setujui
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.lupa-lapor.tolak', $item->id) }}" class="kllActionForm"
                                    data-confirm="Apakah Anda yakin ingin menolak permohonan lupa lapor ini?"
                                    data-confirm-title="Tolak Lupa Lapor" data-confirm-type="danger" data-confirm-btn="Ya, Tolak">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn-kll-danger">
                                        <ion-icon name="close-circle-outline"></ion-icon> Tolak
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('admin.lupa-lapor.destroy', $item->id) }}"
                                class="kllDeleteForm" data-confirm="Hapus permanen arsip pengajuan ini?"
                                data-confirm-title="Hapus Arsip Pengajuan" data-confirm-type="danger"
                                data-confirm-btn="Ya, Hapus">
                                @csrf @method('DELETE')
                                <button type="submit" title="Hapus Data" class="btn-kll-delete">
                                    <ion-icon name="trash-outline"></ion-icon>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state-standard">
                    <ion-icon name="document-text-outline" class="empty-icon"></ion-icon>
                    <div class="empty-title">Tidak Ada Data Pengajuan</div>
                    <div class="empty-desc">
                        {{ request('tanggal') || request('cari') || request('status') ? 'Tidak ada pengajuan yang cocok dengan filter pencarian.' : 'Belum ada pengajuan lupa lapor dari tutor saat ini.' }}
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($items->hasPages())
            <div class="paginatePad">
                {{ $items->withQueryString()->links() }}
            </div>
        @endif
    </div>

@endsection

