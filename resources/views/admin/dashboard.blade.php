@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@php
    $user = auth()->user();
    $displayName = (string) ($user->nama_lengkap ?? ($user->name ?? 'Administrator'));
@endphp



@section('content')
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="laporanHeaderLabel">PANEL KONTROL ADMINISTRATOR</div>
                <h1 class="laporanHeaderTitle">Dashboard Admin</h1>
                <div class="laporanHeaderSub">Selamat datang kembali, {{ $displayName }}!</div>
                <p class="laporanHeaderDesc">Ringkasan aktivitas operasional lembaga, rekapitulasi presensi bimbingan &amp; tutor, serta verifikasi pengajuan izin.</p>
            </div>
            <div class="laporanHeaderActions">
                <div class="badgeDate">
                    <ion-icon name="calendar-outline"></ion-icon>
                    <span>{{ \Carbon\Carbon::parse($today)->translatedFormat('d M Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Banner Notifikasi Aksi Tertunda (Pending Action) ── --}}
    @if (($counts['pending_total'] ?? 0) > 0)
        <div class="pendingActionBanner">
            <div class="pendingActionLeft">
                <div class="pendingActionIcon">
                    <ion-icon name="notifications-outline"></ion-icon>
                </div>
                <div>
                    <div class="pendingActionTitle">Terdapat {{ $counts['pending_total'] }} Pengajuan Menunggu Tindakan</div>
                    <div class="pendingActionSub">
                        {{ $counts['pending_izin'] }} Pengajuan Izin/Sakit
                        @if($counts['pending_lupa_lapor'] > 0)
                            • {{ $counts['pending_lupa_lapor'] }} Lupa Lapor
                        @endif
                        menunggu verifikasi untuk sinkronisasi presensi.
                    </div>
                </div>
            </div>
            <div class="pendingActionActions">
                @if(($counts['pending_izin'] ?? 0) > 0)
                    <a href="{{ route('admin.izin.index') }}" class="pendingActionBtn">
                        <span>Izin &amp; Sakit ({{ $counts['pending_izin'] }})</span>
                        <ion-icon name="arrow-forward-outline"></ion-icon>
                    </a>
                @endif
                @if(($counts['pending_lupa_lapor'] ?? 0) > 0)
                    <a href="{{ route('admin.lupa-lapor.index') }}" class="pendingActionBtn">
                        <span>Lupa Lapor ({{ $counts['pending_lupa_lapor'] }})</span>
                        <ion-icon name="arrow-forward-outline"></ion-icon>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- ── WAKTU SAAT INI & STATUS PRESENSI HARI INI ── --}}
    @php
        $todayStatus = $todayStatus ?? 'belum';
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
            'proses' => 'Sedang Berlangsung (Sesi Kerja Aktif)',
            'selesai' => 'Selesai Hari Ini (Sudah Pulang)',
            default => 'Belum Mulai Sesi',
        };
        $jamMasukToday = $todayPresensi?->jam_mulai ? substr((string) $todayPresensi->jam_mulai, 0, 5) : '-';
        $jamPulangToday = $todayPresensi?->jam_selesai ? substr((string) $todayPresensi->jam_selesai, 0, 5) : '-';
    @endphp

    <div class="presensiPersonalRow">
        {{-- JAM REALTIME --}}
        <div class="clockCard">
            <div class="clockLabel">WAKTU SAAT INI</div>
            <div class="clockTime" id="clockTime">{{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i:s') }}</div>
            <div class="clockTz">Waktu Indonesia Barat (WIB)</div>
        </div>

        {{-- STATUS PRESENSI HARI INI --}}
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
            </div>
            <div class="todayAction">
                @if ($todayStatus === 'belum')
                    <a href="{{ route('admin.presensi') }}" class="btnPresensiCepat masuk">
                        <ion-icon name="camera-outline"></ion-icon>
                        <span>Presensi Masuk</span>
                    </a>
                @elseif ($todayStatus === 'proses')
                    <a href="{{ route('admin.presensi') }}" class="btnPresensiCepat pulang">
                        <ion-icon name="log-out-outline"></ion-icon>
                        <span>Presensi Pulang</span>
                    </a>
                @else
                    <div class="badgeDone">
                        <ion-icon name="checkmark-done-circle-outline"></ion-icon>
                        <span>Presensi Selesai</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Summary KPI Cards (5 Kolom Terpadu) ── --}}
    <div class="summaryGrid summaryGrid-5">
        {{-- 1. Total Sesi KBM Hari Ini --}}
        <a href="{{ route('admin.jadwal-sesi-kbm.index', ['tab' => 'sesi', 'tanggal' => $today]) }}" class="summaryCard text-decoration-none">
            <div class="summaryTop">
                <div class="summaryIcon sesi">
                    <ion-icon name="calendar-outline"></ion-icon>
                </div>
                <div class="summaryLabel">SESI KBM HARI INI</div>
            </div>
            <div class="summaryCount">{{ $counts['total_sesi'] ?? 0 }}</div>
            <div class="summarySub">Sesi bimbingan terjadwal</div>
            <ion-icon class="summaryBigIcon" name="calendar-outline"></ion-icon>
        </a>

        {{-- 2. Sesi Selesai (Hadir) --}}
        <a href="{{ route('admin.laporan.index', ['start_date' => $today, 'end_date' => $today]) }}" class="summaryCard text-decoration-none">
            <div class="summaryTop">
                <div class="summaryIcon hadir">
                    <ion-icon name="checkmark-circle-outline"></ion-icon>
                </div>
                <div class="summaryLabel">SESI SELESAI</div>
            </div>
            <div class="summaryCount">{{ $counts['hadir'] ?? 0 }}</div>
            <div class="summarySub">Presensi KBM terlaksana</div>
            <ion-icon class="summaryBigIcon" name="checkmark-circle-outline"></ion-icon>
        </a>

        {{-- 3. Izin / Sakit tercatat hari ini --}}
        <a href="{{ route('admin.laporan.index', ['start_date' => $today, 'end_date' => $today, 'status' => 'izin']) }}" class="summaryCard text-decoration-none">
            <div class="summaryTop">
                <div class="summaryIcon izin">
                    <ion-icon name="time-outline"></ion-icon>
                </div>
                <div class="summaryLabel">IZIN / SAKIT HARI INI</div>
            </div>
            <div class="summaryCount">{{ $counts['izin'] ?? 0 }}</div>
            <div class="summarySub">Presensi berstatus izin</div>
            <ion-icon class="summaryBigIcon" name="document-text-outline"></ion-icon>
        </a>

        {{-- 4. Pengajuan Izin/Sakit menunggu verifikasi --}}
        <a href="{{ route('admin.izin.index') }}" class="summaryCard text-decoration-none {{ ($counts['pending_izin'] ?? 0) > 0 ? 'border-danger' : '' }}">
            <div class="summaryTop">
                <div class="summaryIcon pending">
                    <ion-icon name="medkit-outline"></ion-icon>
                </div>
                <div class="summaryLabel">IZIN MENUNGGU</div>
            </div>
            <div class="summaryCount" style="{{ ($counts['pending_izin'] ?? 0) > 0 ? 'color: #e11d48;' : '' }}">{{ $counts['pending_izin'] ?? 0 }}</div>
            <div class="summarySub">Verifikasi izin &amp; sakit</div>
            <ion-icon class="summaryBigIcon" name="alert-circle-outline"></ion-icon>
        </a>

        {{-- 5. Lupa Lapor menunggu verifikasi --}}
        <a href="{{ route('admin.lupa-lapor.index') }}" class="summaryCard text-decoration-none {{ ($counts['pending_lupa_lapor'] ?? 0) > 0 ? 'border-danger' : '' }}">
            <div class="summaryTop">
                <div class="summaryIcon pending">
                    <ion-icon name="time-outline"></ion-icon>
                </div>
                <div class="summaryLabel">LUPA LAPOR MENUNGGU</div>
            </div>
            <div class="summaryCount" style="{{ ($counts['pending_lupa_lapor'] ?? 0) > 0 ? 'color: #e11d48;' : '' }}">{{ $counts['pending_lupa_lapor'] ?? 0 }}</div>
            <div class="summarySub">Koreksi presensi retroaktif</div>
            <ion-icon class="summaryBigIcon" name="alert-circle-outline"></ion-icon>
        </a>
    </div>

    {{-- ── Pintasan Menu Cepat Admin ── --}}
    <div class="adminQuickSection">
        <div class="sectionCaps">
            <span class="sectionCapTitle">Pintasan Menu Admin</span>
        </div>
        <div class="adminQuickGrid">
            <a href="{{ route('admin.presensi') }}" class="adminQuickItem">
                <div class="adminQuickIcon blue">
                    <ion-icon name="camera-outline"></ion-icon>
                </div>
                <div class="adminQuickText">
                    <span class="adminQuickTitle">Presensi Saya</span>
                    <span class="adminQuickSub">Bebas Radius</span>
                </div>
            </a>
            <a href="{{ route('admin.karyawan.index') }}" class="adminQuickItem">
                <div class="adminQuickIcon indigo">
                    <ion-icon name="people-outline"></ion-icon>
                </div>
                <div class="adminQuickText">
                    <span class="adminQuickTitle">Kelola Akun</span>
                    <span class="adminQuickSub">Tutor &amp; Siswa</span>
                </div>
            </a>
            <a href="{{ route('admin.jadwal-sesi-kbm.index', ['tab' => 'rutin']) }}" class="adminQuickItem">
                <div class="adminQuickIcon amber">
                    <ion-icon name="repeat-outline"></ion-icon>
                </div>
                <div class="adminQuickText">
                    <span class="adminQuickTitle">Pola Rutin KBM</span>
                    <span class="adminQuickSub">Master Bimbingan Murid</span>
                </div>
            </a>
            <a href="{{ route('admin.laporan.index') }}" class="adminQuickItem">
                <div class="adminQuickIcon emerald">
                    <ion-icon name="document-text-outline"></ion-icon>
                </div>
                <div class="adminQuickText">
                    <span class="adminQuickTitle">Rekap Laporan</span>
                    <span class="adminQuickSub">Detail Presensi</span>
                </div>
            </a>
        </div>
    </div>

    {{-- ── Dashboard Grid ── --}}
    <div class="dashboardGrid">
        <div class="dashboardCol">
            {{-- Statistik Mingguan --}}
            <div class="cardBox">
                <div class="cardHeadRow">
                    <h2>
                        <ion-icon name="bar-chart-outline" class="text-primary"></ion-icon>
                        <span>Statistik Mingguan</span>
                    </h2>
                    <span class="badgeDate text-xs px-2 py-1">7 Hari Terakhir</span>
                </div>

                <div class="barChart">
                    @foreach ($weekly['days'] ?? [] as $day)
                        @php
                            $count = (int) ($day['count'] ?? 0);
                            $maxVal = (int) ($weekly['max'] ?? 1);

                            $calculatedHeight = $maxVal > 0 ? (int) round(($count / $maxVal) * 85) : 0;
                            $height = min(85, max(6, $calculatedHeight));

                            $todayISO = (int) \Carbon\Carbon::now()->format('N'); // 1=Mon…7=Sun
                            $dayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
                            $dayIndex = array_search($day['label'] ?? '', $dayLabels, true);
                            $isToday = $dayIndex !== false && (int) $dayIndex + 1 === $todayISO;
                        @endphp
                        <div class="barCol {{ $isToday ? 'today' : '' }}">
                            <span class="barCount">{{ $count }}</span>
                            <div class="bar {{ $isToday ? 'active' : '' }}" style="height: {{ $height }}px;" title="{{ $count }} Sesi"></div>
                            <div class="barDay">{{ $day['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="dashboardCol">
            {{-- Aktivitas Terbaru --}}
            <div class="cardBox">
                <div class="cardHeadRow">
                    <h2>
                        <ion-icon name="pulse-outline" class="text-primary"></ion-icon>
                        <span>Aktivitas Presensi Terbaru</span>
                    </h2>
                    <a class="mutedLink" href="{{ route('admin.laporan.index') }}">Lihat Semua &rsaquo;</a>
                </div>

                <div class="activityList p-0 mt-2">
                    @forelse($latest as $item)
                        @php
                            $tutorName = $item->tutor->nama_lengkap ?? 'Tutor';
                            $siswaName = $item->siswa_display ?? ($item->murid?->nama_murid ?? ($item->siswa?->nama_siswa ?? ($item->siswa_id ?? 'Murid')));
                            $initial = strtoupper(substr((string) $tutorName, 0, 1));
                            $pillClass = $item->status_class ?? 'pending';
                            $statusLabel = $item->status_label ?? strtoupper((string) $item->status);
                            $tgl = \Carbon\Carbon::parse($item->tgl_presensi)->translatedFormat('d M Y');
                            $jam = (string) ($item->jam_mulai ?? '');
                        @endphp
                        <div class="activityRow mb-2">
                            <div class="activityLeft">
                                <div class="activityAvatar">
                                    @if ($item->tutor?->foto_url ?? null)
                                        <img src="{{ $item->tutor->foto_url }}" alt="Avatar"
                                            class="w-full h-full object-cover" />
                                    @else
                                        {{ $initial }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="activityName">{{ $tutorName }}</div>
                                    <div class="activityMeta">
                                        {{ $siswaName }}{{ $jam ? ' · ' . $jam . ' WIB' : '' }}
                                    </div>
                                </div>
                            </div>
                            <div class="activityRight">
                                <div class="pill {{ $pillClass }}">{{ $statusLabel }}</div>
                                <a class="detailBtn" href="{{ route('admin.laporan.index', ['tutor_id' => $item->tutor_id, 'start_date' => $item->tgl_presensi, 'siswa_id' => $item->siswa_id]) }}">DETAIL</a>
                            </div>
                        </div>
                    @empty
                        <div class="emptyState m-0 p-4">Belum ada data presensi terbaru.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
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
        })();
    </script>
@endsection
