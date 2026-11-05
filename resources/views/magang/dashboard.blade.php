@extends('layouts.presensi')

@section('title', 'Dashboard Magang / PKL')

@php
    $user = auth()->user();
    $magang = $user->magang;
    $displayName = (string) ($user->nama_lengkap ?? ($user->name ?? 'Mahasiswa Magang'));
    $subTitle = 'Mahasiswa/Siswa Magang';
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
                <div class="laporanHeaderLabel">PORTAL PRAKTIK KERJA &amp; MAGANG</div>
                <h1 class="laporanHeaderTitle">Dashboard Magang / PKL</h1>
                <div class="laporanHeaderSub">Selamat datang kembali, {{ $displayName }}!</div>
                <p class="laporanHeaderDesc">Lakukan presensi harian masuk dan pulang, serta pantau riwayat kehadiran
                    praktik kerja di PKBM.</p>
            </div>
            <div class="laporanHeaderActions">
                <div class="badgeDate">
                    <ion-icon name="calendar-outline"></ion-icon>
                    <span>{{ \Carbon\Carbon::parse($today)->translatedFormat('d M Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── PERINGATAN PRESENSI PULANG LAMPAU TERLEWAT (MAGANG) ── --}}
    @if (isset($unclosedPastSession) && $unclosedPastSession)
        @php
            $tglUnclosed = \Carbon\Carbon::parse($unclosedPastSession->tgl_presensi, 'Asia/Jakarta');
            $jamMulaiUnclosed = substr((string) $unclosedPastSession->jam_mulai, 0, 5);
            $adminWaNumber = preg_replace('/[^0-9]/', '', (string) config('lokasi.admin_wa', '6281234567890'));
            $pesanWa = urlencode("Halo Admin PKBM Pikat, saya {$displayName} (Mahasiswa Magang) terlewat presensi pulang pada hari {$tglUnclosed->translatedFormat('l, d F Y')} (masuk pukul {$jamMulaiUnclosed} WIB). Mohon bantuan verifikasi/koreksi kehadiran magang di sistem. Terima kasih.");
        @endphp
        <div class="dashboardBannerWrapper">
            <div id="bannerUnclosedPastDashboard" class="statusBanner bannerUnclosedPast">
                <div class="statusIcon warn">
                    <ion-icon name="time-outline"></ion-icon>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="bannerTitleRow">
                        <div class="statusTitle">
                            ⚠️ Presensi Pulang Terlewat pada {{ $tglUnclosed->translatedFormat('l, d F Y') }}
                        </div>
                        @if (isset($pendingLupaLaporCount) && $pendingLupaLaporCount > 0)
                            <span class="badge badgePendingLupa">
                                <ion-icon name="time-outline" class="align-middle"></ion-icon> {{ $pendingLupaLaporCount }} Menunggu Persetujuan
                            </span>
                        @endif
                    </div>
                    <div class="statusSub">
                        Anda tercatat masuk pukul <strong>{{ $jamMulaiUnclosed }} WIB</strong> namun belum melakukan presensi pulang (<em>checkout</em>). Anda dapat mengajukan permohonan <strong>Lupa Lapor Mandiri</strong> di aplikasi atau konfirmasi langsung ke Pembina/Admin. Presensi hari ini tetap dapat dicatat normal.
                    </div>
                    <div class="statusBannerActions">
                        <a href="{{ route('magang.lupa-lapor', ['tanggal' => $unclosedPastSession->tgl_presensi, 'jam_mulai' => $jamMulaiUnclosed]) }}"
                            class="profileBtnPrimary btnBannerActionPrimary" style="background: #d97706; border-color: #d97706; color: #ffffff !important; font-weight: 700;">
                            <ion-icon name="paper-plane-outline"></ion-icon> <span>Ajukan Lupa Lapor (Data Terisi Otomatis)</span>
                        </a>
                        <a href="https://wa.me/{{ $adminWaNumber }}?text={{ $pesanWa }}" target="_blank" rel="noopener noreferrer"
                            class="btnOutline btnBannerActionOutline">
                            <ion-icon name="logo-whatsapp"></ion-icon> <span>Konfirmasi WhatsApp</span>
                        </a>
                        <a href="{{ route('magang.presensi.foto') }}" class="btnOutline btnBannerActionOutline">
                            <span>Lanjut Presensi Hari Ini</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Prompt Otomatis Presensi Terlewat --}}
        <div id="modalAutoPromptUnclosed" class="app-modal-backdrop" style="display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px;">
            <div class="app-modal-card p-0 overflow-hidden max-w-md w-full" style="background: var(--card, #ffffff); border-radius: 20px; border: 1px solid rgba(245, 158, 11, 0.4); box-shadow: 0 24px 48px rgba(0,0,0,0.25);">
                <div class="p-4" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.14) 0%, rgba(217, 119, 6, 0.08) 100%); border-bottom: 1px solid rgba(245, 158, 11, 0.25); display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(245, 158, 11, 0.22); color: #b45309; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">
                        <ion-icon name="time-outline"></ion-icon>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-bold text-uppercase" style="color: #b45309; letter-spacing: 0.5px;">Pemberitahuan Otomatis</div>
                        <h4 class="font-extrabold text-base m-0" style="color: #92400e;">Presensi Pulang Terlewat</h4>
                    </div>
                    <button type="button" onclick="tutupAutoPromptUnclosed()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #92400e; padding: 4px;">&times;</button>
                </div>
                <div class="p-4">
                    <p class="text-sm text-dark mb-3" style="line-height: 1.6;">
                        Halo <strong>{{ $displayName }}</strong>, sistem mendeteksi Anda tercatat masuk pada hari
                        <strong>{{ $tglUnclosed->translatedFormat('l, d F Y') }}</strong> pukul <strong>{{ $jamMulaiUnclosed }} WIB</strong>,
                        namun belum melakukan presensi pulang (<em>checkout</em>).
                    </p>
                    <div class="p-3 rounded-xl mb-4" style="background: rgba(37, 99, 235, 0.08); border: 1px solid rgba(37, 99, 235, 0.2); color: #1e40af; font-size: 12px; line-height: 1.5;">
                        <div class="d-flex items-center gap-1.5 font-bold mb-1">
                            <ion-icon name="sparkles-outline" style="font-size: 16px; color: #2563eb;"></ion-icon>
                            <span>Navigasi Otomatis Siap Digunakan</span>
                        </div>
                        Klik tombol di bawah untuk langsung menuju formulir Lupa Lapor dengan tanggal dan jam masuk yang sudah terisi otomatis.
                    </div>
                    <div class="d-flex flex-col gap-2">
                        <a href="{{ route('magang.lupa-lapor', ['tanggal' => $unclosedPastSession->tgl_presensi, 'jam_mulai' => $jamMulaiUnclosed]) }}"
                            class="profileBtnPrimary w-full justify-center text-sm py-2.5"
                            style="background: #d97706; border-color: #d97706; font-weight: 700; color: #ffffff !important; box-shadow: 0 4px 14px rgba(217, 119, 6, 0.35); text-decoration: none;">
                            <ion-icon name="paper-plane-outline"></ion-icon> <span>Buka &amp; Selesaikan Lupa Lapor Sekarang</span>
                        </a>
                        <button type="button" onclick="tutupAutoPromptUnclosed()" class="btnOutline w-full justify-center text-xs py-2">
                            Nanti Saja (Tetap di Dashboard)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="dashboardGrid">
        {{-- ── KOLOM KIRI: WAKTU, STATUS HARI INI & INFO INSTANSI ── --}}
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
                    'proses' => 'Sedang Berjalan (Sudah Masuk)',
                    'selesai' => 'Selesai Hari Ini (Sudah Pulang)',
                    default => 'Belum Presensi Hari Ini',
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
                            <span class="todayTimeLbl">Jam Masuk</span>
                        </div>
                        <div class="todayTimeChip">
                            <span class="todayTimeVal">{{ $jamPulangToday }}</span>
                            <span class="todayTimeLbl">Jam Pulang</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── INFORMASI MAGANG / INSTANSI ── --}}
            @if ($magang)
                <div class="magangInfoCard">
                    <div class="magangInfoHead">
                        <div class="magangInfoIcon">
                            <ion-icon name="school-outline"></ion-icon>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="magangInfoTitle">
                                {{ $magang->asal_instansi }}
                            </div>
                            <div class="magangInfoSub">
                                {{ $magang->jurusan ?: 'Peserta Magang' }} • {{ $magang->nim_nisn ?: $user->nik }}
                            </div>
                        </div>
                    </div>
                    <div class="magangInfoGrid">
                        <div class="magangInfoItem">
                            <span class="magangInfoItemLbl">Mulai Magang</span>
                            <span class="magangInfoItemVal">
                                {{ $magang->tgl_mulai ? \Carbon\Carbon::parse($magang->tgl_mulai)->translatedFormat('d M Y') : '-' }}
                            </span>
                        </div>
                        <div class="magangInfoItem">
                            <span class="magangInfoItemLbl">Selesai Magang</span>
                            <span class="magangInfoItemVal">
                                {{ $magang->tgl_selesai ? \Carbon\Carbon::parse($magang->tgl_selesai)->translatedFormat('d M Y') : '-' }}
                            </span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- ── KOLOM KANAN: SESI AKTIF/CTA, STATISTIK & RIWAYAT ── --}}
        <div class="dashboardCol">
            {{-- ── CARD SESI AKTIF ATAU TOMBOL PRESENSI ── --}}
            @if ($activeSesi)
                @php
                    $jamMulaiDt = \Carbon\Carbon::parse($today . ' ' . $activeSesi->jam_mulai, 'Asia/Jakarta');
                    $nowDt = \Carbon\Carbon::now('Asia/Jakarta');
                    $diffDetik = $jamMulaiDt->diffInSeconds($nowDt, false);
                    $bisaPulang = $diffDetik >= 3600;
                    $sisaDetik = max(0, 3600 - $diffDetik);
                @endphp
                <div class="activeCard">
                    <div class="activePulse"></div>
                    <div class="activeBody">
                        <div class="activeTitle">Sesi Magang Sedang Berlangsung</div>
                        <div class="activeSub">
                            Masuk pukul <strong>{{ substr((string) $activeSesi->jam_mulai, 0, 5) }} WIB</strong>
                        </div>
                        <div class="activeLoc">
                            <ion-icon name="location-outline"></ion-icon>
                            <span>Lokasi Masuk Terverifikasi (PKBM Pikat)</span>
                        </div>
                    </div>
                    <a href="{{ route('magang.presensi.foto') }}" class="activeActionBtn">
                        <ion-icon name="camera-outline"></ion-icon>
                        <span>{{ $bisaPulang ? 'Absen Pulang Sekarang' : 'Absen Pulang' }}</span>
                    </a>
                </div>
            @elseif ($todayStatus !== 'selesai')
                <div class="magangCtaCard">
                    <div class="magangCtaTitle">
                        Siap Memulai Aktivitas Magang?
                    </div>
                    <div class="magangCtaDesc">
                        Ambil foto selfie presensi masuk dan pastikan Anda berada di area PKBM Pikat.
                    </div>
                    <a href="{{ route('magang.presensi.foto') }}" class="magangCtaBtn">
                        <ion-icon name="camera-outline" class="icon-md"></ion-icon>
                        <span>Absen Masuk Sekarang</span>
                    </a>
                </div>
            @endif

            {{-- ── STATISTIK KEHADIRAN BULAN INI ── --}}
            <div class="cardBox">
                <div class="cardHeadRow">
                    <h2>
                        <ion-icon name="pie-chart-outline" class="text-primary"></ion-icon>
                        <span>Statistik Kehadiran ({{ \Carbon\Carbon::parse($today)->translatedFormat('F Y') }})</span>
                    </h2>
                </div>
                <div class="statsGrid">
                    <div class="statCard">
                        <div class="statIcon success"><ion-icon name="checkmark-done-circle-outline"></ion-icon></div>
                        <div class="statValue">{{ $hadirBulanIni }}</div>
                        <div class="statLabel">Hari Hadir</div>
                    </div>
                    <div class="statCard">
                        <div class="statIcon primary"><ion-icon name="calendar-outline"></ion-icon></div>
                        <div class="statValue">{{ $totalHariKerja }}</div>
                        <div class="statLabel">Hari Kerja</div>
                    </div>
                    <div class="statCard">
                        <div class="statIcon warning"><ion-icon name="pie-chart-outline"></ion-icon></div>
                        <div class="statValue">{{ $persentaseKehadiran }}%</div>
                        <div class="statLabel">Kehadiran</div>
                    </div>
                </div>
            </div>

            {{-- ── RIWAYAT TERAKHIR ── --}}
            <div class="cardBox">
                <div class="cardHeadRow">
                    <h2>
                        <ion-icon name="time-outline" class="text-primary"></ion-icon>
                        <span>Riwayat Presensi Terbaru</span>
                    </h2>
                    @if (Route::has('magang.riwayat'))
                        <a href="{{ route('magang.riwayat') }}" class="mutedLink">Lihat Semua &rsaquo;</a>
                    @endif
                </div>

                <div class="recentWrap">
                    @forelse($recentPresensi as $p)
                        @php
                            $tgl = \Carbon\Carbon::parse($p->tgl_presensi);
                            $hari = $tgl->translatedFormat('l, d M Y');
                            $masuk = $p->jam_mulai ? substr((string) $p->jam_mulai, 0, 5) : '-';
                            $pulang = $p->jam_selesai ? substr((string) $p->jam_selesai, 0, 5) : '-';
                        @endphp
                        <div class="recentItem">
                            <div class="recentLeft">
                                <div class="recentCheck {{ ($p->foto_mulai && !$p->foto_selesai) ? 'pending' : '' }}">
                                    <ion-icon name="{{ $p->foto_selesai ? 'checkmark' : 'time-outline' }}"
                                        class="text-md"></ion-icon>
                                </div>
                                <div class="recentMeta">
                                    <div class="recentDay">{{ $hari }}</div>
                                    <div class="recentTime">
                                        Masuk: {{ $masuk }} • Pulang: {{ $pulang }}
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="pillSmall {{ $p->foto_selesai ? 'pillOk' : 'pillPending' }}">
                                    {{ $p->foto_selesai ? 'Selesai' : 'Proses' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="tableEmptyState p-4">
                            <div class="tableEmptyIconWrap indigo"
                                style="width: 44px; height: 44px; font-size: 20px; margin-bottom: 8px;">
                                <ion-icon name="time-outline" class="tableEmptyIcon"></ion-icon>
                            </div>
                            <div class="tableEmptyTitle" style="font-size: 13.5px;">Belum Ada Riwayat Presensi</div>
                            <div class="tableEmptyDesc" style="font-size: 11.5px;">Log presensi magang Anda bulan ini akan
                                tampil di sini.</div>
                        </div>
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

        @if(isset($unclosedPastSession) && $unclosedPastSession)
            document.addEventListener('DOMContentLoaded', function () {
                const promptKey = 'dismiss_unclosed_prompt_{{ $unclosedPastSession->tgl_presensi }}_{{ $jamMulaiUnclosed }}';
                if (!sessionStorage.getItem(promptKey)) {
                    const promptModal = document.getElementById('modalAutoPromptUnclosed');
                    if (promptModal) {
                        promptModal.style.display = 'flex';
                    }
                }
            });

            function tutupAutoPromptUnclosed() {
                const promptKey = 'dismiss_unclosed_prompt_{{ $unclosedPastSession->tgl_presensi }}_{{ $jamMulaiUnclosed }}';
                sessionStorage.setItem(promptKey, 'dismissed');
                const promptModal = document.getElementById('modalAutoPromptUnclosed');
                if (promptModal) {
                    promptModal.style.display = 'none';
                }
            }
        @endif
    </script>
@endsection