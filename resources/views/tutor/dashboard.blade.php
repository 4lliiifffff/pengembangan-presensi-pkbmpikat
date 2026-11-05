@extends('layouts.presensi')

@section('title', 'Dashboard Tutor')

@php
    $user = auth()->user();
    $displayName = (string) ($user->nama_lengkap ?? ($user->name ?? 'Tutor'));
    $subTitle = $user?->role ? ucfirst(str_replace('_', ' ', (string) $user->role)) : 'Tutor';
    $initial = strtoupper(substr($displayName, 0, 1));
@endphp

@push('topbar')
    @include('layouts.components.navigasi_atas', [
        'titleName' => $displayName,
        'subTitle' => $subTitle,
    ])
@endpush

@section('content')
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="laporanHeaderLabel">PORTAL AKADEMIK TUTOR</div>
                <h1 class="laporanHeaderTitle">Dashboard Tutor</h1>
                <div class="laporanHeaderSub">Selamat datang kembali, {{ $displayName }}!</div>
                <p class="laporanHeaderDesc">Kelola agenda mengajar, lakukan presensi KBM harian, dan pantau rekapitulasi
                    honorarium.</p>
            </div>
            <div class="laporanHeaderActions">
                <div class="badgeDate">
                    <ion-icon name="calendar-outline"></ion-icon>
                    <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── PERINGATAN LUPA LAPOR (SESI LAMPAU TANPA CHECKOUT) ── --}}
    @if (isset($unclosedPastSession) && $unclosedPastSession && $unclosedPastCount > 0)
        @php
            $tglUnclosed = \Carbon\Carbon::parse($unclosedPastSession->tgl_presensi, 'Asia/Jakarta');
            $jamMulaiUnclosed = substr((string) $unclosedPastSession->jam_mulai, 0, 5);
            $unclosedMuridObj = $unclosedPastSession->murid ?? $unclosedPastSession->siswa;
            $siswaUnclosed = $unclosedMuridObj->nama_murid ?? ($unclosedMuridObj->nama_siswa ?? 'Murid');
        @endphp
        <div class="dashboardBannerWrapper">
            <div id="bannerUnclosedPastDashboard" class="statusBanner bannerUnclosedPast">
                <div class="statusIcon warn">
                    <ion-icon name="alert-circle"></ion-icon>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="bannerTitleRow">
                        <div class="statusTitle">
                            ⚠️ Perlu Pengajuan Lupa Lapor ({{ $unclosedPastCount }} Sesi Terlewat)
                        </div>
                        @if ($pendingLupaLaporCount > 0)
                            <span class="badge badgePendingLupa">
                                <ion-icon name="time-outline" class="align-middle"></ion-icon> {{ $pendingLupaLaporCount }} Menunggu Persetujuan
                            </span>
                        @endif
                    </div>
                    <div class="statusSub">
                        Sesi KBM bersama <strong>{{ $siswaUnclosed }}</strong> pada <strong>{{ $tglUnclosed->translatedFormat('l, d F Y') }}</strong> (Mulai: {{ $jamMulaiUnclosed }} WIB) belum tercatat selesai (<em>checkout</em>). Sesi ini <strong>belum masuk perhitungan honorarium SK</strong> hingga Anda mengajukan Lupa Lapor dan disetujui Kepala Sekolah.
                    </div>
                    <div class="statusBannerActions">
                        <a href="{{ route('tutor.lupa-lapor', ['tanggal' => $unclosedPastSession->tgl_presensi, 'siswa_id' => $unclosedPastSession->murid_id ?? $unclosedPastSession->siswa_id, 'jam_mulai' => $jamMulaiUnclosed]) }}"
                            class="profileBtnPrimary btnBannerActionPrimary tutorAlert" style="font-weight: 700; color: #ffffff !important;">
                            <ion-icon name="paper-plane-outline"></ion-icon> <span>Ajukan Lupa Lapor (Data Terisi Otomatis)</span>
                        </a>
                        <a href="{{ route('tutor.lupa-lapor') }}" class="btnOutline btnBannerActionOutline">
                            <span>Lihat Semua Pengajuan</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Prompt Otomatis Presensi Terlewat Tutor --}}
        <div id="modalAutoPromptUnclosedTutor" class="app-modal-backdrop" style="display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px;">
            <div class="app-modal-card p-0 overflow-hidden max-w-md w-full" style="background: var(--card, #ffffff); border-radius: 20px; border: 1px solid rgba(245, 158, 11, 0.4); box-shadow: 0 24px 48px rgba(0,0,0,0.25);">
                <div class="p-4" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.14) 0%, rgba(217, 119, 6, 0.08) 100%); border-bottom: 1px solid rgba(245, 158, 11, 0.25); display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(245, 158, 11, 0.22); color: #b45309; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">
                        <ion-icon name="time-outline"></ion-icon>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-bold text-uppercase" style="color: #b45309; letter-spacing: 0.5px;">Pemberitahuan Otomatis</div>
                        <h4 class="font-extrabold text-base m-0" style="color: #92400e;">Sesi KBM Belum Selesai</h4>
                    </div>
                    <button type="button" onclick="tutupAutoPromptUnclosedTutor()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #92400e; padding: 4px;">&times;</button>
                </div>
                <div class="p-4">
                    <p class="text-sm text-dark mb-3" style="line-height: 1.6;">
                        Halo <strong>{{ $user->nama_lengkap ?? 'Tutor' }}</strong>, sesi KBM bersama <strong>{{ $siswaUnclosed }}</strong> pada
                        <strong>{{ $tglUnclosed->translatedFormat('l, d F Y') }}</strong> (Mulai: {{ $jamMulaiUnclosed }} WIB) belum tercatat selesai (<em>checkout</em>).
                    </p>
                    <div class="p-3 rounded-xl mb-4" style="background: rgba(37, 99, 235, 0.08); border: 1px solid rgba(37, 99, 235, 0.2); color: #1e40af; font-size: 12px; line-height: 1.5;">
                        <div class="d-flex items-center gap-1.5 font-bold mb-1">
                            <ion-icon name="sparkles-outline" style="font-size: 16px; color: #2563eb;"></ion-icon>
                            <span>Navigasi Otomatis &amp; Data Terisi</span>
                        </div>
                        Klik tombol di bawah untuk langsung menuju formulir Lupa Lapor dengan data murid, tanggal, dan jam mulai yang sudah terisi otomatis.
                    </div>
                    <div class="d-flex flex-col gap-2">
                        <a href="{{ route('tutor.lupa-lapor', ['tanggal' => $unclosedPastSession->tgl_presensi, 'siswa_id' => $unclosedPastSession->murid_id ?? $unclosedPastSession->siswa_id, 'jam_mulai' => $jamMulaiUnclosed]) }}"
                            class="profileBtnPrimary w-full justify-center text-sm py-2.5"
                            style="background: #d97706; border-color: #d97706; font-weight: 700; color: #ffffff !important; box-shadow: 0 4px 14px rgba(217, 119, 6, 0.35); text-decoration: none;">
                            <ion-icon name="paper-plane-outline"></ion-icon> <span>Selesaikan Lupa Lapor Sesi Ini</span>
                        </a>
                        <button type="button" onclick="tutupAutoPromptUnclosedTutor()" class="btnOutline w-full justify-center text-xs py-2">
                            Nanti Saja (Tetap di Dashboard)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="dashboardGrid">
        {{-- ── KOLOM KIRI: WAKTU & STATUS PRESENSI HARI INI ── --}}
        <div class="dashboardCol">
            {{-- ── JAM REALTIME ── --}}
            <div class="clockCard">
                <div class="clockLabel">WAKTU SAAT INI</div>
                <div class="clockTime" id="clockTime">{{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i:s') }}</div>
                <div class="clockTz">Waktu Indonesia Barat (WIB)</div>
            </div>

            {{-- ── STATUS PRESENSI HARI INI ── --}}
            @php
                $statusClass = match ($todayStatus) {
                    'proses' => 'proses',
                    'selesai' => 'selesai',
                    default => 'belum',
                };
                $statusIcon = match ($todayStatus) {
                    'proses' => 'time-outline',
                    'selesai' => 'checkmark-circle-outline',
                    default => 'radio-button-off-outline',
                };
                $statusText = match ($todayStatus) {
                    'proses' => 'Sedang Berlangsung',
                    'selesai' => 'Selesai Hari Ini',
                    default => 'Belum Mulai Sesi',
                };
                $jamMasukToday = $todayPresensi?->jam_mulai ? substr((string) $todayPresensi->jam_mulai, 0, 5) : '-';
                $jamPulangToday = $todayPresensi?->jam_selesai ? substr((string) $todayPresensi->jam_selesai, 0, 5) : '-';
            @endphp

            <div class="todayCard {{ $statusClass }}">
                <div class="todayIcon {{ $statusClass }}">
                    <ion-icon name="{{ $statusIcon }}"></ion-icon>
                </div>
                <div class="todayBody">
                    <div class="todayStatusLabel {{ $statusClass }}">{{ $statusText }}</div>
                    <div class="todayTimeRow">
                        <div class="todayTimeChip">
                            <span class="todayTimeVal">{{ $jamMasukToday }}</span>
                            <span class="todayTimeLbl">Jam Mulai</span>
                        </div>
                        <div class="todayTimeChip">
                            <span class="todayTimeVal">{{ $jamPulangToday }}</span>
                            <span class="todayTimeLbl">Jam Selesai</span>
                        </div>
                    </div>
                    @if ($todayStatus === 'proses')
                        <div class="todayCountdown">
                            <ion-icon name="timer-outline"></ion-icon>
                            @if ($sisaDetikPulang > 0)
                                @php
                                    $mSisa = (int) floor($sisaDetikPulang / 60);
                                    $sSisa = (int) ($sisaDetikPulang % 60);
                                    $labelCountdown = sprintf('%02d:%02d', $mSisa, $sSisa);
                                @endphp
                                Selesai dalam: <strong id="dashCountdown">{{ $labelCountdown }}</strong>
                            @else
                                <span class="text-success font-bold">Sudah bisa presensi selesai</span>
                            @endif
                        </div>
                    @endif
                </div>
                @if ($todayStatus !== 'selesai')
                    <a href="{{ route('tutor.presensi') }}"
                        class="todayAbsenBtn {{ $todayStatus === 'proses' ? 'btnSelesai' : '' }}">
                        <ion-icon name="{{ $todayStatus === 'proses' ? 'log-out-outline' : 'log-in-outline' }}"></ion-icon>
                        <span>{{ $todayStatus === 'proses' ? 'Selesai' : 'Mulai' }}</span>
                    </a>
                @endif
            </div>

            {{-- ── ESTIMASI HONORARIUM BULAN BERJALAN ── --}}
            @if ($payrollPreview)
                <div class="tutorPayrollCard">
                    <div class="tutorPayrollHead">
                        <span class="tutorPayrollLabel">ESTIMASI HONORARIUM (BULAN INI)</span>
                        <ion-icon name="wallet-outline" class="text-success text-lg"></ion-icon>
                    </div>
                    <div class="tutorPayrollAmount">{{ $payrollPreview['formatted_total_honor'] ?? 'Rp 0' }}</div>
                    <div class="tutorPayrollMeta">
                        <span><ion-icon name="time-outline" class="align-middle"></ion-icon> {{ $payrollPreview['total_jam'] ?? 0 }} Jam Terakumulasi</span>
                        <span>•</span>
                        <span><ion-icon name="checkmark-done-circle-outline" class="align-middle"></ion-icon> {{ $payrollPreview['total_sesi_hadir'] ?? 0 }} Sesi Terlaksana</span>
                    </div>
                    <a href="{{ route('tutor.payroll.index') }}" class="tutorPayrollLink">
                        <span>Buka Rincian Slip Gaji Digital</span>
                        <ion-icon name="arrow-forward-outline"></ion-icon>
                    </a>
                </div>
            @endif
        </div>

        {{-- ── KOLOM KANAN: JADWAL SESI HARI INI, AKSI CEPAT & RIWAYAT ── --}}
        <div class="dashboardCol">
            {{-- ── JADWAL SESI KBM HARI INI ── --}}
            <div class="cardBox">
                <div class="cardHeadRow">
                    <h2>
                        <ion-icon name="calendar-outline" class="text-primary"></ion-icon>
                        <span>Jadwal KBM Saya Hari Ini</span>
                        @if($todaySessions->isNotEmpty())
                            <span class="badgeCount">{{ $todaySessions->count() }} Sesi</span>
                        @endif
                    </h2>
                    <a href="{{ route('tutor.jadwal.index') }}" class="mutedLink">Kalender ›</a>
                </div>

                <div class="tutorSessionList">
                    @forelse($todaySessions as $sesi)
                        @php
                            $siswaObj = $sesi->murid ?? ($sesi->siswa ?? null);
                            $siswaName = $sesi->nama_murid_display ?? ($siswaObj->nama_lengkap ?? ($siswaObj->nama_murid ?? ($siswaObj->nama_siswa ?? 'Murid PKBM')));
                            $rawJamMulai = $sesi->jam_masuk_rencana ?? ($sesi->jam_mulai_rencana ?? ($sesi->jam_mulai ?? null));
                            $rawJamSelesai = $sesi->jam_pulang_rencana ?? ($sesi->jam_selesai_rencana ?? ($sesi->jam_selesai ?? null));
                            $jamMulaiRencana = $rawJamMulai ? substr((string) $rawJamMulai, 0, 5) : '-';
                            $jamSelesaiRencana = $rawJamSelesai ? substr((string) $rawJamSelesai, 0, 5) : '-';
                            $isDone = $sesi->is_done ?? ($sesi->status === 'selesai' || ($sesi->presensi && $sesi->presensi->foto_selesai));
                            $isInProgress = $sesi->is_in_progress ?? (!$isDone && $sesi->presensi && $sesi->presensi->foto_mulai);
                            $jenjangLabel = $sesi->jenjang_label ?? ($siswaObj?->relKelas?->nama_kelas ?? ($siswaObj?->masterJenjang?->nama_jenjang ?? ($siswaObj?->jenjang_paket_label ?? 'Bimbingan KBM')));
                            $lokasiLabel = $sesi->lokasiPresensi?->nama_lokasi ?? 'Lokasi Terdaftar';
                            $kategoriLabel = $sesi->kategoriTutorial?->nama_kategori ?? null;
                            $jumlahMurid = $sesi->jumlah_murid ?? (isset($sesi->sesi_ids) ? count($sesi->sesi_ids) : 1);
                        @endphp
                        <div class="tutorSessionItem {{ $isDone ? 'done' : '' }}">
                            <div class="tutorSessionLeft">
                                <div class="tutorSessionTimeBox">
                                    <div class="tutorSessionTimeStart">{{ $jamMulaiRencana }}</div>
                                    <div class="tutorSessionTimeEnd">{{ $jamSelesaiRencana }}</div>
                                </div>
                                <div class="tutorSessionInfo">
                                    <div class="tutorSessionHeaderRow">
                                        <div class="tutorSessionStudent" title="{{ $siswaName }}">{{ $siswaName }}</div>
                                        @if($jumlahMurid > 1)
                                            <span class="badgeMuridCount" title="{{ $jumlahMurid }} Murid terdaftar dalam sesi ini">
                                                <ion-icon name="people-outline"></ion-icon> {{ $jumlahMurid }} Murid
                                            </span>
                                        @endif
                                    </div>
                                    <div class="tutorSessionMeta">
                                        <span class="sessionChip sessionChipJenjang" title="Jenjang / Kelas: {{ $jenjangLabel }}">
                                            <ion-icon name="school-outline"></ion-icon>
                                            <span class="chipText">{{ $jenjangLabel }}</span>
                                        </span>
                                        @if($kategoriLabel)
                                            <span class="sessionChip sessionChipKategori" title="Layanan: {{ $kategoriLabel }}{{ !empty($sesi->is_flat_pertemuan) ? ' (Flat Pertemuan)' : '' }}">
                                                <ion-icon name="book-outline"></ion-icon>
                                                <span class="chipText">{{ $kategoriLabel }}{{ !empty($sesi->is_flat_pertemuan) ? ' (Flat)' : '' }}</span>
                                            </span>
                                        @endif
                                        <span class="sessionChip sessionChipLokasi" title="Lokasi: {{ $lokasiLabel }}">
                                            <ion-icon name="location-outline"></ion-icon>
                                            <span class="chipText">{{ $lokasiLabel }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="tutorSessionAction">
                                @if($isDone)
                                    <span class="pill hadir text-xs">
                                        <ion-icon name="checkmark-circle-outline"></ion-icon> Selesai
                                    </span>
                                @elseif($isInProgress)
                                    <span class="pill proses text-xs">
                                        <ion-icon name="pulse-outline"></ion-icon> Berlangsung
                                    </span>
                                @else
                                    <a href="{{ route('tutor.presensi', ['jadwal_sesi_id' => $sesi->id]) }}" class="btnPresensiCepat masuk" style="padding: 5px 12px; font-size: 11px;">
                                        <ion-icon name="camera-outline"></ion-icon> Absen
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="tableEmptyState p-3">
                            <div class="tableEmptyIconWrap" style="width: 36px; height: 36px; font-size: 18px; margin-bottom: 6px;">
                                <ion-icon name="calendar-clear-outline" class="tableEmptyIcon"></ion-icon>
                            </div>
                            <div class="tableEmptyTitle" style="font-size: 12.5px;">Tidak Ada Jadwal KBM Terjadwal Hari Ini</div>
                            <div class="tableEmptyDesc" style="font-size: 11px;">
                                Anda tetap dapat melakukan <strong>Presensi Fleksibel</strong> jika menyelenggarakan bimbingan mandiri.
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ── AKSI CEPAT ── --}}
            <div class="cardBox">
                <div class="cardHeadRow">
                    <h2>
                        <ion-icon name="flash-outline" class="text-primary"></ion-icon>
                        <span>Aksi Cepat</span>
                    </h2>
                </div>

                @php
                    $adminWaNumber = \App\Models\User::getAdminWaContact();
                @endphp
                <div class="quickGrid">
                    <a href="https://wa.me/{{ $adminWaNumber }}" target="_blank" rel="noopener noreferrer" class="quickCard"
                        aria-label="Pengajuan Izin">
                        <div class="quickIcon warn">
                            <ion-icon name="alert-circle-outline"></ion-icon>
                        </div>
                        <div class="quickLabel">Izin via WA</div>
                    </a>
                    <a href="{{ route('tutor.lupa-lapor') }}" class="quickCard" aria-label="Lupa Lapor" style="position: relative;">
                        @if (isset($unclosedPastCount) && $unclosedPastCount > 0)
                            <span class="badgeAlertPulse"
                                style="position: absolute; top: -5px; right: -5px; background: #dc2626; color: #ffffff; font-size: 10.5px; font-weight: 800; border-radius: 999px; min-width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; padding: 0 5px; box-shadow: 0 2px 6px rgba(220, 38, 38, 0.4); z-index: 2;"
                                title="{{ $unclosedPastCount }} sesi perlu pengajuan lupa lapor">
                                {{ $unclosedPastCount }}
                            </span>
                        @elseif (isset($pendingLupaLaporCount) && $pendingLupaLaporCount > 0)
                            <span class="badgeAlertPulse"
                                style="position: absolute; top: -5px; right: -5px; background: #0284c7; color: #ffffff; font-size: 10.5px; font-weight: 800; border-radius: 999px; min-width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; padding: 0 5px; box-shadow: 0 2px 6px rgba(2, 132, 199, 0.4); z-index: 2;"
                                title="{{ $pendingLupaLaporCount }} pengajuan sedang ditinjau">
                                {{ $pendingLupaLaporCount }}
                            </span>
                        @endif
                        <div class="quickIcon text-warning bg-warning-light">
                            <ion-icon name="document-text-outline"></ion-icon>
                        </div>
                        <div class="quickLabel">Lupa Lapor</div>
                    </a>
                    <a href="{{ route('tutor.presensi') }}" aria-label="Presensi Bimbingan" class="quickCard grid-span-2">
                        <div class="quickIcon success">
                            <ion-icon
                                name="{{ $todayStatus === 'proses' ? 'log-out-outline' : 'log-in-outline' }}"></ion-icon>
                        </div>
                        <div class="quickLabel">
                            @if ($todayStatus === 'proses')
                                Presensi Selesai Bimbingan
                            @else
                                Presensi Mulai Bimbingan
                            @endif
                        </div>
                    </a>
                </div>
            </div>

            {{-- ── RIWAYAT TERBARU ── --}}
            <div class="cardBox">
                <div class="cardHeadRow">
                    <h2>
                        <ion-icon name="time-outline" class="text-primary"></ion-icon>
                        <span>Riwayat Terbaru</span>
                    </h2>
                    @if (Route::has('tutor.riwayat'))
                        <a href="{{ route('tutor.riwayat') }}" class="mutedLink">Lihat Semua &rsaquo;</a>
                    @endif
                </div>

                <div class="recentWrap">
                    @forelse($recentPresensi as $p)
                        @php
                            $siswaLabel = $p->siswa_label_group ?? ($p->murid?->nama_murid ?? ($p->siswa?->nama_murid ?? ($p->siswa?->nama_siswa ?? 'Murid #' . ($p->murid_id ?? $p->siswa_id))));
                            $hari = \Carbon\Carbon::parse($p->tgl_presensi)->locale('id')->translatedFormat('l, d F Y');
                            $jamMulai = $p->jam_mulai ? substr((string) $p->jam_mulai, 0, 5) : '-';
                            $jamSelesai = $p->jam_selesai ? substr((string) $p->jam_selesai, 0, 5) : '-';
                            if ($p->foto_mulai && $p->foto_selesai) {
                                $timeLine = $jamMulai . ' – ' . $jamSelesai . ' • ' . $siswaLabel;
                            } elseif ($p->foto_mulai) {
                                $timeLine = 'Masuk • ' . $jamMulai . ' • ' . $siswaLabel;
                            } else {
                                $timeLine = $siswaLabel;
                            }
                            $st = strtoupper((string) ($p->status ?? 'pending'));
                            $pillClass = 'pillSmall';
                            if ($p->foto_mulai && $p->foto_selesai) {
                                $pillClass .= ' pillOk';
                                $st = 'HADIR';
                            } elseif ($p->foto_mulai && !$p->foto_selesai) {
                                $pillClass .= ' pillPending';
                                $st = 'PROSES';
                            } elseif ($st === 'ALPHA') {
                                $pillClass .= ' pillAlpha';
                            } else {
                                $pillClass .= ' pillMuted';
                            }
                        @endphp
                        <div class="recentItem">
                            <div class="recentLeft">
                                <div class="recentCheck {{ ($p->foto_mulai && !$p->foto_selesai) ? 'pending' : '' }}">
                                    <ion-icon name="{{ $p->foto_mulai ? 'checkmark' : 'ellipse-outline' }}"
                                        class="text-md"></ion-icon>
                                </div>
                                <div class="recentMeta">
                                    <div class="recentDay">{{ $hari }}</div>
                                    <div class="recentTime">{{ $timeLine }}</div>
                                </div>
                            </div>
                            <div class="{{ $pillClass }}">{{ $st }}</div>
                        </div>
                    @empty
                        <div class="tableEmptyState p-4">
                            <div class="tableEmptyIconWrap"
                                style="width: 44px; height: 44px; font-size: 20px; margin-bottom: 8px;">
                                <ion-icon name="time-outline" class="tableEmptyIcon"></ion-icon>
                            </div>
                            <div class="tableEmptyTitle" style="font-size: 13.5px;">Belum Ada Aktivitas Presensi</div>
                            <div class="tableEmptyDesc" style="font-size: 11.5px;">Aktivitas mengajar Anda hari ini akan tampil
                                di sini.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // ── Live clock ──
            function updateLiveClock() {
                const clockEl = document.getElementById('clockTime');
                if (!clockEl) return;
                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                clockEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    updateLiveClock();
                    setInterval(updateLiveClock, 1000);
                });
            } else {
                updateLiveClock();
                setInterval(updateLiveClock, 1000);
            }

            // ── Countdown sisa waktu absen pulang (hanya jika status proses) ──
            @if ($todayStatus === 'proses' && $sisaDetikPulang > 0)
                (function () {
                    const cdEl = document.getElementById('dashCountdown');
                    if (!cdEl) return;
                    let sisa = Math.floor({{ (int) $sisaDetikPulang }});
                    const pad = n => String(n).padStart(2, '0');
                    const fmt = s => pad(Math.floor(s / 60)) + ':' + pad(Math.floor(s % 60));
                    const iv = setInterval(() => {
                        sisa--;
                        if (sisa <= 0) {
                            clearInterval(iv);
                            // Reload agar badge & pesan berubah real-time
                            window.location.reload();
                            return;
                        }
                        cdEl.textContent = fmt(sisa);
                    }, 1000);
                })();
            @endif
        })();

        @if(isset($unclosedPastSession) && $unclosedPastSession && $unclosedPastCount > 0)
            document.addEventListener('DOMContentLoaded', function () {
                const promptKey = 'dismiss_unclosed_prompt_tutor_{{ $unclosedPastSession->id }}';
                if (!sessionStorage.getItem(promptKey)) {
                    const promptModal = document.getElementById('modalAutoPromptUnclosedTutor');
                    if (promptModal) {
                        promptModal.style.display = 'flex';
                    }
                }
            });

            function tutupAutoPromptUnclosedTutor() {
                const promptKey = 'dismiss_unclosed_prompt_tutor_{{ $unclosedPastSession->id }}';
                sessionStorage.setItem(promptKey, 'dismissed');
                const promptModal = document.getElementById('modalAutoPromptUnclosedTutor');
                if (promptModal) {
                    promptModal.style.display = 'none';
                }
            }
        @endif
    </script>
@endsection