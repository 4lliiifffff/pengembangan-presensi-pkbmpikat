@extends('layouts.presensi')

@section('title', 'Presensi Tutor')


@section('content')


    @php
        $user = auth()->user();
        $displayName = (string) ($user->nama_lengkap ?? ($user->name ?? 'Tutor'));
        $initial = strtoupper(substr($displayName, 0, 1));
        $selectedSiswa = (int) old('siswa_id', request('siswa_id', $selectedJadwalSesi?->siswa_id ?? 0));

        // Tentukan state sesi aktif hari ini
        // Sesi AKTIF = sudah absen masuk (foto_mulai ada) tapi BELUM absen pulang (foto_selesai kosong)
        $activeSesi = $globalActiveSesi; // dari controller: foto_mulai ada, foto_selesai null

        // Hitung sisa waktu jika sesi berjalan menggunakan Model Hibrida Cerdas
        $sisamenit = 0;
        $sisaDetik = 0;
        $bisaPulang = false;
        $sudahLewat2Jam = false;
        if ($activeSesi) {
            try {
                if (isset($checkOutEligibility) && is_array($checkOutEligibility)) {
                    $bisaPulang = (bool) $checkOutEligibility['bisa_pulang'];
                    $sisaDetik = (int) $checkOutEligibility['sisa_detik'];
                    $sisamenit = (int) $checkOutEligibility['sisa_menit'];
                } else {
                    $shiftService = app(\App\Services\ShiftPresensiService::class);
                    $checkOutEligibility = $shiftService->calculateCheckOutEligibility($activeSesi);
                    $bisaPulang = (bool) $checkOutEligibility['bisa_pulang'];
                    $sisaDetik = (int) $checkOutEligibility['sisa_detik'];
                    $sisamenit = (int) $checkOutEligibility['sisa_menit'];
                }

                $jamMulaiDt = \Carbon\Carbon::parse($today . ' ' . $activeSesi->jam_mulai, 'Asia/Jakarta');
                $nowDt = \Carbon\Carbon::now('Asia/Jakarta');
                $diffDetik = (int) $jamMulaiDt->diffInSeconds($nowDt, false);
                $sudahLewat2Jam = $diffDetik >= 7200;
            } catch (\Throwable) {
            }
        }

        $effectiveLokasi = $activeLokasi ?? ($targetLokasi ?? null);
        $activeModa = (string) ($activeSesi?->moda_pembelajaran ?? '');
        $initialTargetLat = (float) ($effectiveLokasi?->latitude ?? config('lokasi.sekolah_lat', -7.8011945));
        $initialTargetLng = (float) ($effectiveLokasi?->longitude ?? config('lokasi.sekolah_lng', 110.364917));
        $initialTargetRadius = (int) ($effectiveLokasi?->radius_meter ?? config('lokasi.radius_meter', 100));
        $initialTargetNama = (string) ($effectiveLokasi?->nama_lokasi ?? config('lokasi.sekolah_nama', 'PKBM Pikat'));
        $initialTargetAlamat = (string) ($effectiveLokasi?->alamat ?? '');

        // Mode otomatis: mulai (belum/sudah selesai) atau selesai (sedang berjalan)
        $autoMode = $activeSesi ? 'selesai' : 'mulai';
        $dashRoute = match ($user?->role) {
            'admin' => route('admin.dashboard'),
            'kepala_sekolah' => route('kepsek.dashboard'),
            default => route('tutor.dashboard'),
        };
        $storeRoute = match ($user?->role) {
            'admin' => route('admin.presensi.store'),
            'kepala_sekolah' => route('kepsek.presensi.store'),
            default => route('tutor.presensi.store'),
        };
        $adminWa = \App\Models\User::getAdminWaContact();
    @endphp

    {{-- ── Standard Top Navigation Bar ── --}}
    @include('layouts.components.navigasi_atas', [
        'titleName' => $displayName,
        'subTitle' => 'Presensi • ' . \Carbon\Carbon::parse($today)->translatedFormat('d M Y'),
        'dashRoute' => $dashRoute,
        'backRoute' => $dashRoute,
    ])

    {{-- ── Warning Banner Izin ── --}}
    <div id="permWarning" class="permWarning">
        <div class="flex-1 min-w-0">
            <div class="permWarnTitle" id="permWarnTitle">Izin Akses Diperlukan</div>
            <div class="permWarnDesc" id="permWarnDesc">Kamera dan lokasi diperlukan untuk mencatat kehadiran Anda.</div>
        </div>
        <button type="button" onclick="checkPermissions()" class="permWarnBtn">
            <ion-icon name="refresh-outline"></ion-icon> Aktifkan Izin
        </button>
    </div>

    {{-- ══════════════════ MAIN CONTENT ══════════════════ --}}
    <div class="pagePad" id="mainContent">

        {{-- ── PERINGATAN SESI LAMPAU TANPA CHECKOUT (LUPA ABSEN PULANG) ── --}}
        @if (isset($unclosedPastSession) && $unclosedPastSession)
            @php
                $tglUnclosed = \Carbon\Carbon::parse($unclosedPastSession->tgl_presensi, 'Asia/Jakarta');
                $jamMulaiUnclosed = substr((string) $unclosedPastSession->jam_mulai, 0, 5);
                $unclosedMuridObj = $unclosedPastSession->murid ?? $unclosedPastSession->siswa;
                $siswaUnclosed = $unclosedMuridObj->nama_murid ?? ($unclosedMuridObj->nama_siswa ?? 'Murid');
            @endphp
            <div id="bannerUnclosedPastSession" class="statusBanner mb-4"
                style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3); border-left: 4px solid #f59e0b;">
                <div class="statusIcon warn" style="background: rgba(245, 158, 11, 0.15); color: #d97706;">
                    <ion-icon name="alert-circle-outline"></ion-icon>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="statusTitle" style="color: #b45309;">
                        Presensi Pulang Terlewat pada {{ $tglUnclosed->translatedFormat('l, d F Y') }}
                    </div>
                    <div class="statusSub" style="color: #92400e; line-height: 1.5;">
                        Sesi KBM bersama <strong>{{ $siswaUnclosed }}</strong> (Mulai: {{ $jamMulaiUnclosed }} WIB) belum
                        tercatat selesai (*checkout*). Sesi ini <strong>belum masuk perhitungan honorarium SK</strong> hingga
                        disetujui Kepala Sekolah.
                    </div>
                    <div class="statusBannerActions d-flex items-center gap-2 mt-2.5 flex-wrap">
                        <a href="{{ route('tutor.lupa-lapor', ['tanggal' => $unclosedPastSession->tgl_presensi, 'siswa_id' => $unclosedPastSession->murid_id ?? $unclosedPastSession->siswa_id, 'jam_mulai' => $jamMulaiUnclosed]) }}"
                            class="profileBtnPrimary text-xs py-1.5 px-3 d-inline-flex items-center gap-1"
                            style="background: #d97706; border-color: #d97706;">
                            <ion-icon name="paper-plane-outline"></ion-icon> Ajukan Lupa Lapor Sesi Ini
                        </a>
                        <button type="button"
                            onclick="document.getElementById('bannerUnclosedPastSession').style.display='none'"
                            class="btnOutline text-xs py-1.5 px-3" style="background: transparent;">
                            Abaikan &amp; Lanjut Absen Hari Ini
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- ── RIWAYAT SESI SELESAI HARI INI (Smart Collapse) ── --}}
        @if ($completedSessions->count() > 0)
            <div class="presensiCollapse mb-4" data-presensi-collapse="history">
                <button type="button" class="presensiCollapseToggle" aria-expanded="false" data-label-open="Lihat" data-label-close="Tutup">
                    <div class="presensiCollapseLeft">
                        <span class="presensiCollapseIcon success">
                            <ion-icon name="checkmark-done-outline"></ion-icon>
                        </span>
                        <div class="presensiCollapseTexts">
                            <div class="presensiCollapseTitle">Riwayat Sesi Selesai Hari Ini</div>
                            <div class="presensiCollapseSub">{{ $completedSessions->count() }} sesi selesai tercatat hari ini</div>
                        </div>
                    </div>
                    <span class="presensiCollapseRight">
                        <span class="presensiCollapseActionLabel">Lihat</span>
                        <ion-icon name="chevron-down-outline" class="presensiCollapseChevron"></ion-icon>
                    </span>
                </button>
                <div class="presensiCollapseBody" hidden>
                    @foreach ($completedSessions as $sesi)
                        @php
                            $jm = substr((string) $sesi->jam_mulai, 0, 5);
                            $js = substr((string) $sesi->jam_selesai, 0, 5);
                            $completedMurid = $sesi->murid ?? $sesi->siswa;
                            try {
                                $mMulai = \Carbon\Carbon::parse($today . ' ' . $sesi->jam_mulai, 'Asia/Jakarta');
                                $mSelesai = \Carbon\Carbon::parse($today . ' ' . $sesi->jam_selesai, 'Asia/Jakarta');
                                $durMin = $mMulai->diffInMinutes($mSelesai);
                                $durLabel = floor($durMin / 60) . ' jam ' . ($durMin % 60 > 0 ? ($durMin % 60) . ' menit' : '');
                            } catch (\Throwable) {
                                $durLabel = '-';
                            }
                        @endphp
                        <div class="border-b-base py-2.5">
                            <div class="text-sm font-bold text-dark">
                                {{ $completedMurid->nama_murid ?? ($completedMurid->nama_siswa ?? 'Murid') }}
                            </div>
                            <div class="text-xs text-muted mt-1">
                                Pukul {{ $jm }} - {{ $js }} ({{ $durLabel }})
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ── SESI SEDANG BERJALAN (sudah absen masuk, belum absen pulang) ── --}}
        @if ($activeSesi)
            @php
                $jamMasuk = substr((string) $activeSesi->jam_mulai, 0, 5);
                $activeMuridNames = $activeSessions->map(function ($s) {
                    $m = $s->murid ?? $s->siswa;
                    return $m->nama_murid ?? ($m->nama_siswa ?? 'Murid');
                })->join(', ');
            @endphp

            @if ($bisaPulang)
                {{-- Sesi Siap Absen Pulang (Desain Lembut, Kontras Ramah Mata, & Responsif Mobile) --}}
                <div class="card mb-3 p-3.5 border-base bg-card-alt rounded-2xl">
                    <div class="d-flex items-center justify-between gap-2 flex-wrap mb-2">
                        <div class="d-flex items-center gap-2 flex-wrap">
                            <span
                                class="badge bg-success-light text-success font-bold text-xs px-2.5 py-1 rounded-full d-inline-flex items-center gap-1">
                                <ion-icon name="checkmark-circle-outline"></ion-icon>
                                Siap Absen Pulang
                            </span>
                        </div>
                        <div class="text-xs font-semibold text-muted">
                            Masuk: <span class="text-dark font-bold">{{ $jamMasuk }} WIB</span>
                        </div>
                    </div>
                    <div class="text-xs text-muted leading-relaxed">
                        Sesi bimbingan KBM (Murid: <strong
                            class="text-dark">{{ $activeMuridNames }}</strong>) telah memenuhi
                        syarat durasi kepulangan. Silakan verifikasi titik lokasi dan ambil foto untuk presensi pulang.
                    </div>
                </div>
            @else
                <div class="statusBanner running mb-3">
                    <div class="statusIcon warn">
                        <ion-icon name="time-outline"></ion-icon>
                    </div>
                    <div class="flex-1">
                        <div class="statusTitle">Sesi Sedang Berjalan</div>
                        <div class="statusSub">Masuk pukul {{ $jamMasuk }} WIB - Murid:
                            {{ $activeMuridNames }}</div>
                    </div>
                </div>

                @php
                    $menit = (int) floor($sisaDetik / 60);
                    $detik = (int) ($sisaDetik % 60);
                    $sisaMenitLabel = sprintf('%02d:%02d', $menit, $detik);
                    $jamPulangTarget = $checkOutEligibility['jam_pulang_rencana'] ?? null;
                    $waktuBukaTarget = $checkOutEligibility['target_waktu_buka'] ?? null;
                    $durasiJamSesi = $checkOutEligibility['durasi_rencana_jam'] ?? 2.0;
                    $menitWajib = $checkOutEligibility['menit_efektif_wajib'] ?? 60;
                    $toleransiPulangMenit = $checkOutEligibility['early_checkout_minutes'] ?? 10;
                @endphp
                <div class="countdownCard mb-3">
                    <div class="countdownLabel">Waktu Tunggu Absen Pulang (Sesi {{ $durasiJamSesi }} Jam)</div>
                    <div class="countdownTime" id="countdown">{{ $sisaMenitLabel }}</div>
                    <div class="countdownSub">
                        @if ($jamPulangTarget)
                            Target jadwal selesai: <strong>{{ $jamPulangTarget }} WIB</strong> (bisa absen pulang mulai
                            <strong>{{ $waktuBukaTarget }} WIB</strong> / {{ $toleransiPulangMenit }} menit sebelum jadwal selesai)
                        @else
                            Bisa absen pulang setelah memenuhi durasi mengajar minimal (<strong>{{ $menitWajib }} menit</strong>)
                        @endif
                    </div>
                </div>
            @endif

            {{-- Warning: sudah lebih dari 2 jam --}}
            @if ($sudahLewat2Jam)
                <div class="statusBanner mb-4 alert-danger-box">
                    <div class="flex-1">
                        <div class="statusTitle text-danger">Waktu Sesi Sudah Lebih Dari 2 Jam</div>
                        <div class="statusSub">Jangan lupa untuk segera melakukan absen pulang sekarang.</div>
                    </div>
                </div>
            @endif

            {{-- Form absen PULANG: hanya tampil jika sudah bisa pulang --}}
            @if ($bisaPulang)
                <form method="POST" action="{{ $storeRoute }}" enctype="multipart/form-data" id="presensiForm" novalidate>
                    @csrf
                    <input type="hidden" name="mode" value="selesai">
                    <input type="hidden" name="lokasi_presensi_id" value="{{ $activeSesi->lokasi_presensi_id ?? '' }}">
                    @foreach($activeSessions as $sesi)
                        <input type="hidden" name="siswa_id[]" value="{{ $sesi->siswa_id }}">
                    @endforeach
                    <input type="hidden" name="lokasi" id="lokasi" value="">
                    <input type="hidden" name="lokasi_akurasi" id="lokasi_akurasi" value="">
                    <input type="hidden" name="is_mock_location" id="is_mock_location" value="0">

                    <div class="presensiCollapse mb-4" data-presensi-collapse="location">
                        <button type="button" class="presensiCollapseToggle" aria-expanded="false" data-label-open="Lihat Peta" data-label-close="Tutup Peta">
                            <div class="presensiCollapseLeft">
                                <span class="presensiCollapseIcon">
                                    <ion-icon name="location-outline"></ion-icon>
                                </span>
                                <div class="presensiCollapseTexts">
                                    <div class="presensiCollapseTitle">Lokasi Presensi Pulang</div>
                                    <div class="presensiCollapseSub" data-loc-summary>Mendeteksi titik GPS Anda...</div>
                                </div>
                            </div>
                            <span class="presensiCollapseRight">
                                <span class="presensiCollapseActionLabel">Lihat Peta</span>
                                <ion-icon name="chevron-down-outline" class="presensiCollapseChevron"></ion-icon>
                            </span>
                        </button>
                        <div class="presensiCollapseBody" hidden>
                            <div id="mapBox" class="mapBox pos-relative">
                                <div class="mapPlaceholder" id="mapPlaceholder">Menyiapkan peta lokasi...</div>
                                <div id="leafletMap" class="map-camera-box d-none"></div>
                            </div>
                            <div id="geofenceBadge" class="geofence-feedback-badge d-none"></div>

                            {{-- Proximity Radar Card --}}
                            <div id="proximityRadarCard" class="proximityRadarCard d-none">
                                <div class="radarHeader">
                                    <div class="radarStatusDot" id="radarStatusDot"></div>
                                    <div class="radarInfo">
                                        <div class="radarTitle" id="radarTitle">Mencari lokasi Anda...</div>
                                        <div class="radarSub" id="radarSub">Menghubungkan ke penunjuk lokasi...</div>
                                    </div>
                                </div>
                                <div class="radarActions">
                                    <a id="btnPetunjukArah" href="#" target="_blank" class="btnNavMaps d-none">
                                        <ion-icon name="navigate-outline"></ion-icon> <span>Petunjuk Arah</span>
                                    </a>
                                    <button type="button" id="btnToggleLiveGps" class="btnLiveGpsActive" onclick="toggleLiveTracking()">
                                        <span id="liveGpsLabel">Pantau Lokasi: Aktif</span>
                                    </button>
                                </div>
                            </div>

                            <div class="mapToolbar">
                                <button type="button" class="btnRefreshLocation" onclick="refreshLocation(true)">
                                    <ion-icon name="locate-outline"></ion-icon> <span>Perbarui Lokasi</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="cardTitle">
                            <div class="cardTitleStart">
                                <ion-icon name="camera-outline"></ion-icon>
                                <span>Foto Presensi Pulang</span>
                            </div>
                        </div>
                        <div class="photoFrame pos-relative overflow-hidden">
                            <video id="videoPreview" playsinline muted></video>
                            <img id="previewImg" alt="Preview foto" />

                            {{-- Grid Overlay --}}
                            <div id="cameraGrid" class="cameraGridOverlay d-none">
                                <div class="gridBox">
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                    <div class="gridCell"></div>
                                </div>
                            </div>

                            {{-- Floating Camera Toolbar Overlay --}}
                            <div id="camControlBar" class="camControlBar d-none">
                                <div class="camControlGroup">
                                    <button type="button" class="camToolBtn active" id="btnToggleMirror"
                                        onclick="toggleCameraMirror()" title="Cermin">
                                        Cermin
                                    </button>
                                </div>
                                <div class="camControlGroup">
                                    <button type="button" class="camToolBtn" id="btnToggleGrid" onclick="toggleCameraGrid()"
                                        title="Garis Bantu">
                                        Garis Bantu
                                    </button>
                                </div>
                            </div>

                            <div class="photoPlaceholder" id="placeholder">
                                Ketuk <b>Buka Kamera</b> untuk mengambil foto presensi pulang.
                            </div>
                        </div>

                        <input type="file" name="foto" id="fotoInput" accept="image/jpeg" class="d-none" />
                        <div class="camActions" id="camActions">
                            <button type="button" class="captureBtn" id="btnBukaKamera" onclick="openLiveCamera()">
                                Buka Kamera
                            </button>
                            <div id="camRowStreaming" class="camRow d-none">
                                <button type="button" class="captureBtn" onclick="snapPhoto()">
                                    Ambil Foto
                                </button>
                                <button type="button" class="captureBtn secondary" onclick="cancelCamera()">Batal</button>
                            </div>
                            <button type="button" id="btnUlangi" onclick="retakePhoto()" class="captureBtn secondary d-none">
                                Ambil Ulang Foto
                            </button>
                        </div>

                        {{-- Tombol SELESAI --}}
                        <button type="submit" id="btnSubmit" @if (!$bisaPulang) disabled @endif class="captureBtn primary-red mt-4">
                            <ion-icon name="log-out-outline"></ion-icon> Kirim Presensi Pulang
                        </button>
                    </div>
                </form>

            @else
                {{-- Belum 1 jam: tampilkan info saja, tanpa form --}}
                <div class="card text-center p-4 rounded-xl">
                    <div class="text-md font-bold text-dark">Form Absen Pulang Terbuka Otomatis</div>
                    <div class="text-sm text-muted mt-2">
                        Tersisa {{ number_format($sisaDetik / 60, 0) }} menit lagi (minimal 1 jam durasi mengajar).
                    </div>
                </div>
            @endif

            {{-- ── BELUM ABSEN (belum masuk, atau sesi sudah selesai → tombol Mulai) ── --}}
        @else
            @if(isset($shiftEval))
                <div class="card mb-4 p-4 border-base bg-card-alt rounded-xl">
                    <div class="d-flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <div class="text-xs font-bold text-primary text-uppercase tracking-wider">Jadwal:
                                {{ $shiftEval['shift_nama'] }}</div>
                            @if(!empty($shiftEval['has_shift']))
                                <div class="text-xs text-muted mt-1">Target Masuk: <b>{{ $shiftEval['jam_masuk_target'] }} WIB</b>
                                    &bull; Batas Masuk: <b>{{ $shiftEval['batas_toleransi'] }} WIB</b></div>
                            @else
                                <div class="text-xs text-muted mt-1">Waktu Presensi: <b>{{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB</b> &bull; Presensi fleksibel sesuai sesi bimbingan</div>
                            @endif
                        </div>
                        <div>
                            @if($shiftEval['status_kehadiran'] === 'tepat_waktu')
                                <span class="badge bg-success-light text-success font-bold text-xs py-1 px-3 rounded-full">Tepat
                                    Waktu</span>
                            @elseif($shiftEval['status_kehadiran'] === 'lebih_awal')
                                <span class="badge bg-primary-light text-primary font-bold text-xs py-1 px-3 rounded-full">Lebih
                                    Awal</span>
                            @else
                                <span class="badge bg-warning-light text-warning font-bold text-xs py-1 px-3 rounded-full">Terlambat
                                    (+{{ $shiftEval['menit_keterlambatan'] }} mnt)</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @php
                $displayScheduledGroups = $scheduledSessionGroups ?? collect();
            @endphp
            @if($displayScheduledGroups->count() > 0)
                <div class="card p-4 rounded-xl border-primary bg-primary-light mb-4" id="boxScheduledSessions">
                    <div class="scheduled-sessions-header d-flex items-start justify-between mb-3 gap-2">
                        <div class="d-flex items-start gap-2.5 flex-1 min-w-0">
                            <span class="d-inline-flex p-1.5 rounded-lg bg-primary text-white flex-shrink-0 mt-0.5">
                                <ion-icon name="calendar-outline"></ion-icon>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="font-extrabold text-dark text-sm leading-snug">Sesi Bimbingan Terjadwal Hari Ini</div>
                                <div class="text-xs text-muted mt-0.5 leading-relaxed">Pilih sesi untuk menyinkronkan seluruh murid terjadwal &amp; titik lokasi secara otomatis</div>
                            </div>
                        </div>
                        <span class="badgeCount font-bold flex-shrink-0">{{ $displayScheduledGroups->count() }} Sesi</span>
                    </div>
                    <div class="d-flex flex-col gap-2.5">
                        @foreach($displayScheduledGroups as $sGroup)
                            @php
                                $sLokasi = $sGroup->lokasiPresensi;
                                $isSelectedThis = (isset($selectedSessionGroup) && $selectedSessionGroup?->id === $sGroup->id)
                                    || (!isset($selectedSessionGroup) && isset($selectedJadwalSesi) && in_array($selectedJadwalSesi?->id, $sGroup->sesi_ids ?? [$sGroup->id], true));
                            @endphp
                            <div class="p-3.5 rounded-xl bg-card border-base text-xs transition-all card-sesi-item {{ $isSelectedThis ? 'is-selected border-primary ring-2 ring-primary/20 shadow-sm' : '' }}"
                                id="sesiItemCard-{{ $sGroup->id }}" data-sesi-id="{{ $sGroup->id }}">
                                <div class="card-sesi-info min-w-0 flex-1">
                                    <div class="card-sesi-title-row d-flex items-center gap-1.5 flex-wrap">
                                        <span class="card-sesi-murid font-bold text-dark text-sm">{{ $sGroup->nama_murid_display }}</span>
                                        <span
                                            class="app-badge {{ $sGroup->jenis_sesi === 'pengganti' ? 'badge-layanan-dl' : 'badge-layanan-komunitas' }} text-xxs py-0.5 px-2 flex-shrink-0">
                                            {{ $sGroup->jenis_label }}
                                        </span>
                                        <span class="sesi-active-badge badge bg-success-light text-success font-bold text-xxs py-0.5 px-2 rounded-md d-inline-flex items-center gap-1 flex-shrink-0 {{ $isSelectedThis ? '' : 'd-none' }}">
                                            <ion-icon name="checkmark-circle-outline"></ion-icon> Aktif Dipilih
                                        </span>
                                    </div>
                                    <div class="card-sesi-meta text-muted mt-1.5 d-flex items-center gap-2 flex-wrap">
                                        <span class="d-inline-flex items-center gap-1">
                                            <ion-icon name="time-outline" class="flex-shrink-0"></ion-icon>
                                            <span><b>{{ $sGroup->jam_masuk_formatted }} - {{ $sGroup->jam_pulang_formatted }} WIB</b> ({{ $sGroup->durasi_jam }} jam)</span>
                                        </span>
                                        @if($sLokasi)
                                            <span class="badge bg-info-light text-info font-bold text-xxs py-0.5 px-2 rounded-md d-inline-flex items-center gap-1 max-w-full">
                                                <ion-icon name="location-outline" class="flex-shrink-0"></ion-icon>
                                                <span class="truncate">{{ $sLokasi->nama_lokasi }}</span>
                                            </span>
                                        @endif
                                        @if($sGroup->kategoriTutorial)
                                            <span class="text-xs text-secondary font-medium">&bull; {{ $sGroup->kategoriTutorial->nama_kategori }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button type="button"
                                    onclick='pilihSesiTerjadwal({{ $sGroup->id }}, @json($sGroup->siswa_ids), {{ $sLokasi?->id ?? "null" }}, {{ $sGroup->kategori_tutorial_id ?? "null" }}, {{ $sGroup->durasi_jam ?? "null" }})'
                                    class="profileBtnPrimary card-sesi-btn py-2 px-3.5 text-xs {{ $isSelectedThis ? 'btn-action-success' : '' }}">
                                    <ion-icon class="sesi-btn-icon" name="{{ $isSelectedThis ? 'checkmark-circle' : 'finger-print-outline' }}"></ion-icon>
                                    <span class="sesi-btn-label">{{ $isSelectedThis ? 'Terpilih' : 'Pilih Sesi' }}</span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="statusBanner ready mb-4">
                <div class="statusIcon blue">
                    <ion-icon name="finger-print-outline"></ion-icon>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="statusTitle">Belum Melakukan Presensi</div>
                    <div class="statusSub">Silakan lengkapi pilihan di bawah untuk memulai sesi mengajar hari ini.</div>
                </div>
            </div>

            {{-- Form absen MASUK (tombol "Mulai") --}}
            <form method="POST" action="{{ $storeRoute }}" enctype="multipart/form-data" id="presensiForm" novalidate>
                @csrf
                <input type="hidden" name="mode" value="mulai">
                <input type="hidden" name="jadwal_sesi_id" id="inputJadwalSesiId" value="{{ $selectedJadwalSesi?->id ?? '' }}">
                <input type="hidden" name="lokasi" id="lokasi" value="">
                <input type="hidden" name="lokasi_akurasi" id="lokasi_akurasi" value="">
                <input type="hidden" name="is_mock_location" id="is_mock_location" value="0">

                {{-- ── CARD 1: INFORMASI SESI MENGAJAR ── --}}
                <div class="card mb-4">
                    <div class="cardTitle">
                        <div class="cardTitleStart">
                            <ion-icon name="options-outline"></ion-icon>
                            <span>Pilihan Sesi Mengajar</span>
                        </div>
                    </div>

                    {{-- 1. Tempat Belajar (Moda) --}}
                    <div class="mb-4">
                        <label class="d-block text-sm font-bold text-dark mb-2">
                            Tempat Belajar <span class="text-danger">*</span>
                        </label>
                        <select name="moda_pembelajaran" id="selectModa" onchange="handleModaChange(this.value)"
                            data-searchable="true" data-placeholder="-- Pilih Tempat Belajar --" class="searchable-select select w-full" required>
                            <option value="" {{ old('moda_pembelajaran') ? '' : 'selected' }}>-- Pilih Tempat Belajar --</option>
                            <option value="sekolah" {{ old('moda_pembelajaran') == 'sekolah' ? 'selected' : '' }}>Di Sekolah
                                (Tatap Muka di PKBM)</option>
                            <option value="kunjungan_rumah" {{ old('moda_pembelajaran') == 'kunjungan_rumah' ? 'selected' : '' }}>
                                Kunjungan ke Rumah Murid</option>
                            <option value="online" {{ old('moda_pembelajaran') == 'online' ? 'selected' : '' }}>Belajar Daring
                                (Online)</option>
                        </select>
                    </div>

                    {{-- 2. Link Daring (Jika Moda = Online) --}}
                    <div id="boxLinkDaring" class="mb-4 d-none">
                        <label class="d-block text-sm font-bold text-primary mb-2">
                            Tautan Kelas Online (Opsional)
                        </label>
                        <input type="url" name="link_daring" placeholder="Contoh: https://meet.google.com/..."
                            value="{{ old('link_daring') }}"
                            class="input w-full rounded-xl p-3 text-md text-dark bg-card-alt border-primary">
                    </div>

                    {{-- 3. Pengaturan Sesi Lanjutan (Smart Collapse: Kategori SK, Durasi, Gabungan) --}}
                    <div class="presensiCollapse is-nested mb-4" data-presensi-collapse="advanced">
                        <button type="button" class="presensiCollapseToggle" aria-expanded="false" data-label-open="Ubah" data-label-close="Tutup">
                            <div class="presensiCollapseLeft">
                                <span class="presensiCollapseIcon amber">
                                    <ion-icon name="options-outline"></ion-icon>
                                </span>
                                <div class="presensiCollapseTexts">
                                    <div class="presensiCollapseTitle">Pengaturan Sesi Lanjutan <span class="text-danger">*</span></div>
                                    <div class="presensiCollapseSub" id="advancedSesiSummary">Belum dipilih (Wajib)</div>
                                </div>
                            </div>
                            <span class="presensiCollapseRight">
                                <span class="presensiCollapseActionLabel">Ubah</span>
                                <ion-icon name="chevron-down-outline" class="presensiCollapseChevron"></ion-icon>
                            </span>
                        </button>
                        <div class="presensiCollapseBody" hidden>
                            {{-- Pilihan Kategori / Jenis Layanan SK (Dinamis) --}}
                            <div class="mb-4">
                                <label class="d-block text-sm font-bold text-dark mb-2">
                                    Kategori / Jenis Layanan SK <span class="text-danger">*</span>
                                </label>
                                @php
                                    $preselectedKategoriId = old('kategori_tutorial_id', $selectedJadwalSesi?->kategori_tutorial_id ?? '');
                                @endphp
                                <select name="kategori_tutorial_id" id="selectKategoriTutorial" onchange="handleKategoriTutorialChange()"
                                    data-searchable="true" data-placeholder="-- Pilih Kategori / Jenis Layanan SK --" class="searchable-select select w-full" required>
                                    <option value="" data-flat="0">-- Pilih Kategori / Jenis Layanan SK --</option>
                                    @foreach($kategoriTutorials ?? [] as $kat)
                                        <option value="{{ $kat->id }}"
                                            data-durasi="{{ $kat->durasi_jam }}"
                                            data-jenis-layanan="{{ $kat->jenis_layanan }}"
                                            data-gabungan="{{ $kat->is_gabungan ? '1' : '0' }}"
                                            data-flat="{{ $kat->is_flat_pertemuan ? '1' : '0' }}"
                                            data-nominal="{{ $kat->formatted_nominal_honor }}"
                                            data-layanan="{{ $kat->jenis_layanan_label }}"
                                            {{ (string) $preselectedKategoriId === (string) $kat->id ? 'selected' : '' }}>
                                            {{ $kat->label_lengkap }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="text-xs text-muted mt-1.5">
                                    Pilih kategori khusus jika sesi ini menggunakan layanan dengan ketentuan tarif tertentu (misal Flat per Pertemuan).
                                </div>
                            </div>

                            {{-- Durasi Sesi Pertemuan --}}
                            <div class="mb-4">
                                <div class="flex-between flex-wrap gap-2 mb-2">
                                    <label class="text-sm font-bold text-dark">
                                        Lama Pertemuan <span class="text-danger">*</span>
                                    </label>
                                    <span id="labelKategoriLayanan"
                                        class="text-xs font-bold text-primary rounded-sm badge-tutorial-pill">Tutorial Komunitas</span>
                                </div>
                                <select name="durasi_pilihan" id="selectDurasi"
                                    data-searchable="true" class="searchable-select select w-full" required>
                                    <option value="">-- Pilih Kategori SK Terlebih Dahulu --</option>
                                </select>
                                <input type="hidden" name="durasi_pilihan" id="hiddenDurasiPilihan" value="" disabled>
                                <div id="durasiLockHint" class="d-none text-xs text-primary font-semibold mt-1.5">
                                    <ion-icon name="lock-closed-outline" style="vertical-align: -2px;"></ion-icon>
                                    Durasi dikunci otomatis mengikuti Kategori / Jenis Layanan SK terpilih.
                                </div>
                            </div>

                            {{-- Checkbox Gabungan Komunitas --}}
                            <div id="boxGabungan" class="border-base rounded-xl p-3.5 bg-card">
                                <div class="flex-between flex-wrap gap-2">
                                    <label class="d-flex items-center gap-2 text-sm font-bold cursor-pointer text-dark m-0 min-w-0 flex-1">
                                        <input type="checkbox" name="is_gabungan" id="inputIsGabungan" value="1" {{ old('is_gabungan') ? 'checked' : '' }} onchange="updateSelectedSiswaCount()" class="checkbox-custom flex-shrink-0">
                                        <input type="hidden" name="is_gabungan" id="hiddenIsGabungan" value="0" disabled>
                                        <span>Sesi Gabungan Beberapa Kelas</span>
                                    </label>
                                    <span id="badgeAutoGabungan"
                                        class="d-none text-xs font-bold rounded-sm badge-auto-gabungan flex-shrink-0">Otomatis</span>
                                </div>
                                <div id="gabunganLockHint" class="d-none text-xs text-primary font-semibold mt-1.5">
                                    <ion-icon name="lock-closed-outline" style="vertical-align: -2px;"></ion-icon>
                                    Aturan rombel dikunci otomatis oleh Kategori / Jenis Layanan SK terpilih.
                                </div>
                                <div class="text-xs text-muted mt-2 line-height-base">
                                    Centang pilihan ini jika sesi Anda menggabungkan murid dari kelas yang berbeda dalam satu jenjang
                                    paket yang sama.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 5. Searchable Pemilihan Siswa (Smart Collapse) --}}
                    <div class="presensiCollapse is-nested" data-presensi-collapse="students" id="wrapperSiswaDropdown">
                        <button type="button" class="presensiCollapseToggle" aria-expanded="false" data-label-open="Pilih Murid" data-label-close="Sembunyikan">
                            <div class="presensiCollapseLeft">
                                <span class="presensiCollapseIcon">
                                    <ion-icon name="people-outline"></ion-icon>
                                </span>
                                <div class="presensiCollapseTexts">
                                    <div class="presensiCollapseTitle">
                                        Pilih Murid yang Diajar <span class="text-danger">*</span>
                                    </div>
                                    <div class="presensiCollapseSub" id="selectedSiswaSummary">Belum ada murid dipilih</div>
                                </div>
                            </div>
                            <span class="presensiCollapseRight">
                                <span class="presensiCollapseActionLabel">Pilih Murid</span>
                                <ion-icon name="chevron-down-outline" class="presensiCollapseChevron"></ion-icon>
                            </span>
                        </button>

                        <div class="presensiCollapseBody" hidden>
                            {{-- Search Input Bar --}}
                            <div class="pos-relative d-flex items-center mb-3">
                                <input type="text" id="inputSearchSiswa" placeholder="Ketik nama murid..."
                                    oninput="filterSiswaList(this.value)" autocomplete="off"
                                    class="w-full rounded-xl border-base py-2.5 px-3.5 text-sm font-semibold text-dark bg-card">
                                <button type="button" onclick="clearSiswaSearch()" id="btnClearSiswaSearch"
                                    class="d-none pos-absolute bg-none border-none text-muted cursor-pointer text-md right-2 p-1">&times;</button>
                            </div>

                            {{-- Banner Filter Sesi Terjadwal Aktif --}}
                            <div id="scheduledSiswaFilterBanner" class="d-none mb-2.5 p-2.5 rounded-lg border-primary bg-primary-light d-flex items-center justify-between flex-wrap gap-2">
                                <div class="text-xs font-semibold text-primary d-flex items-center gap-1.5">
                                    <ion-icon name="lock-closed-outline" class="text-sm flex-shrink-0"></ion-icon>
                                    <span>Menampilkan murid sesuai <b>Jadwal Sesi Terpilih</b></span>
                                </div>
                                <button type="button" onclick="lepasFilterSesiTerjadwal()"
                                    class="text-xs font-bold text-primary bg-card border-primary rounded-md py-1 px-2.5 cursor-pointer">
                                    Tampilkan Semua Murid
                                </button>
                            </div>

                            {{-- Selected Counter & Quick Toggle --}}
                            <div class="d-flex justify-between items-center flex-wrap gap-2 mb-2 border-b-base pb-2">
                                <div id="selectedSiswaBadge" class="text-xs font-bold text-primary">
                                    <span id="selectedSiswaCount">0</span> Murid Terpilih
                                </div>
                                <div class="d-flex items-center gap-3">
                                    <button type="button" onclick="selectAllVisibleSiswa(true)"
                                        class="text-xs font-bold text-primary bg-none border-none cursor-pointer p-0">Pilih
                                        Semua</button>
                                    <span class="text-muted">|</span>
                                    <button type="button" onclick="selectAllVisibleSiswa(false)"
                                        class="text-xs font-bold text-danger bg-none border-none cursor-pointer p-0">Reset</button>
                                </div>
                            </div>

                            {{-- Info Banner Deteksi Rombel --}}
                            <div id="rombelDetectionBadge" class="d-none mb-2 rounded-md text-sm font-bold p-3 border-none">
                            </div>

                            {{-- Alert Mismatch Paket Siswa Terpilih --}}
                            <div id="gabunganPaketMismatchAlert"
                                class="d-none mb-2 rounded-md text-danger text-sm font-bold p-3 alert-danger-box">
                                <span id="gabunganPaketMismatchMsg">Peringatan: Murid yang dipilih berasal dari jenjang paket
                                    yang berbeda.</span>
                            </div>

                            {{-- Scrollable List of Students --}}
                            <div id="listSiswaItems" class="overflow-y-auto pr-1">
                                @php
                                    $preselectedSiswaIds = old('siswa_id')
                                        ? array_map('intval', (array) old('siswa_id', []))
                                        : (!empty($selectedScheduledSiswaIds)
                                            ? array_map('intval', (array) $selectedScheduledSiswaIds)
                                            : (!empty($selectedSiswa) ? array_map('intval', (array) $selectedSiswa) : []));
                                @endphp
                                @forelse ($siswas as $siswa)
                                    @php
                                        $p = collect($presensiToday)->get($siswa->id);
                                        $badge = '';
                                        if ($p?->foto_mulai && !$p?->foto_selesai) {
                                            $badge = ' <span class="text-warning text-xs font-bold">(Sedang Berjalan)</span>';
                                        }
                                        $isPreselected = in_array((int) $siswa->id, $preselectedSiswaIds, true);
                                        $isChecked = $isPreselected ? 'checked' : '';
                                        $searchKeyword = strtolower(($siswa->nama_murid ?? $siswa->nama_siswa) . ' ' . $siswa->no_absen . ' ' . ($siswa->is_abk ? 'abk berkebutuhan khusus' : 'reguler'));
                                    @endphp
                                    <label class="siswa-item-row" data-search="{{ $searchKeyword }}"
                                        data-paket="{{ $siswa->jenjang_paket }}"
                                        data-paket-label="{{ $siswa->jenjang_paket_label }}" data-kelas-id="{{ $siswa->kelas_id }}"
                                        data-kelas-nama="{{ $siswa->relKelas?->nama_kelas ?? 'Kelas' }}">
                                        <div class="d-flex items-center gap-3 min-w-0 flex-1">
                                            <input type="checkbox" name="siswa_id[]" class="siswa-checkbox checkbox-custom flex-shrink-0" value="{{ $siswa->id }}"
                                                data-paket="{{ $siswa->jenjang_paket }}"
                                                data-paket-label="{{ $siswa->jenjang_paket_label }}"
                                                data-kelas-id="{{ $siswa->kelas_id }}"
                                                data-kelas-nama="{{ $siswa->relKelas?->nama_kelas ?? 'Kelas' }}" {{ $isChecked }}
                                                onchange="updateSelectedSiswaCount()">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-sm font-bold text-dark line-height-tight break-words">
                                                    {{ $siswa->nama_murid ?? $siswa->nama_siswa }} {!! $badge !!}
                                                </div>
                                                <div class="text-xs text-muted mt-1">
                                                    Kelas: {{ $siswa->relKelas->nama_kelas ?? '-' }} • No: {{ $siswa->no_absen }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex items-center gap-1 flex-shrink-0">
                                            @if($siswa->is_abk)
                                                <span
                                                    class="d-inline-block rounded-sm text-xs font-bold text-warning badge-abk">ABK</span>
                                            @else
                                                <span
                                                    class="d-inline-block rounded-sm text-xs font-bold text-success badge-reguler">Reguler</span>
                                            @endif
                                        </div>
                                    </label>
                                @empty
                                    <div class="p-4 text-center text-sm text-muted">
                                        Belum ada murid yang ditugaskan ke akun Anda.
                                    </div>
                                @endforelse
                                <div id="noMatchSiswa" class="d-none p-4 text-center text-xs text-muted font-semibold">
                                    Tidak ditemukan murid yang sesuai
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── CARD 2: LOKASI PRESENSI (Smart Collapse) ── --}}
                <div class="presensiCollapse mb-4" data-presensi-collapse="location">
                    <button type="button" class="presensiCollapseToggle" aria-expanded="false" data-label-open="Peta & Lokasi" data-label-close="Tutup Peta">
                        <div class="presensiCollapseLeft">
                            <span class="presensiCollapseIcon">
                                <ion-icon name="location-outline"></ion-icon>
                            </span>
                            <div class="presensiCollapseTexts">
                                <div class="presensiCollapseTitle">Lokasi Presensi Masuk</div>
                                <div class="presensiCollapseSub" data-loc-summary>Mendeteksi titik GPS Anda...</div>
                            </div>
                        </div>
                        <span class="presensiCollapseRight">
                            <span class="presensiCollapseActionLabel">Peta &amp; Lokasi</span>
                            <ion-icon name="chevron-down-outline" class="presensiCollapseChevron"></ion-icon>
                        </span>
                    </button>

                    <div class="presensiCollapseBody" hidden>
                        {{-- Dropdown Pemilihan Titik Lokasi Absen --}}
                        <div class="mb-3" id="boxPilihLokasi">
                            <label class="d-block text-sm font-semibold text-muted mb-2">
                                Pilih Titik Lokasi Presensi <span class="text-danger">*</span>
                            </label>
                            @php
                                $preselectedLokasiId = old('lokasi_presensi_id', $targetLokasi?->id ?? ($activeLokasi?->id ?? null));
                            @endphp
                            <select name="lokasi_presensi_id" id="selectLokasiPresensi" onchange="handleLokasiPresensiChange()"
                                data-searchable="true" class="searchable-select select w-full">
                                @forelse($lokasiPresensis as $lok)
                                    <option value="{{ $lok->id }}" data-lat="{{ $lok->latitude }}" data-lng="{{ $lok->longitude }}"
                                        data-radius="{{ $lok->radius_meter }}" data-nama="{{ $lok->nama_lokasi }}"
                                        data-alamat="{{ $lok->alamat ?? '' }}" {{ ($preselectedLokasiId ? $preselectedLokasiId == $lok->id : $loop->first) ? 'selected' : '' }}>
                                        {{ $lok->nama_lokasi }} (Area: {{ $lok->radius_meter }} meter)
                                    </option>
                                @empty
                                    <option value="" data-lat="{{ config('lokasi.sekolah_lat', -7.8011945) }}"
                                        data-lng="{{ config('lokasi.sekolah_lng', 110.364917) }}"
                                        data-radius="{{ config('lokasi.radius_meter', 100) }}"
                                        data-nama="{{ config('lokasi.sekolah_nama', 'PKBM Pikat') }}"
                                        data-alamat="Gedung Pusat PKBM Pikat">
                                        Gedung Pusat PKBM Pikat
                                    </option>
                                @endforelse
                            </select>
                            <div id="lokasiPresensiAlamat" class="text-xs text-muted mt-2 font-medium"></div>
                        </div>

                        <div id="mapBox" class="mapBox pos-relative">
                            <div class="mapPlaceholder" id="mapPlaceholder">Menyiapkan peta lokasi...</div>
                            <div id="leafletMap" class="map-camera-box d-none"></div>
                        </div>
                        <div id="geofenceBadge" class="geofence-feedback-badge d-none"></div>

                        {{-- Proximity Radar Card --}}
                        <div id="proximityRadarCard" class="proximityRadarCard d-none">
                            <div class="radarHeader">
                                <div class="radarStatusDot" id="radarStatusDot"></div>
                                <div class="radarInfo">
                                    <div class="radarTitle" id="radarTitle">Mencari lokasi Anda...</div>
                                    <div class="radarSub" id="radarSub">Menghubungkan ke penunjuk lokasi...</div>
                                </div>
                            </div>
                            <div class="radarActions">
                                <a id="btnPetunjukArah" href="#" target="_blank" class="btnNavMaps d-none">
                                    <ion-icon name="navigate-outline"></ion-icon> <span>Petunjuk Arah</span>
                                </a>
                                <button type="button" id="btnToggleLiveGps" class="btnLiveGpsActive" onclick="toggleLiveTracking()">
                                    <span id="liveGpsLabel">Pantau Lokasi: Aktif</span>
                                </button>
                            </div>
                        </div>

                        <div class="mapToolbar">
                            <button type="button" class="btnRefreshLocation" onclick="refreshLocation(true)">
                                <ion-icon name="locate-outline"></ion-icon> <span>Perbarui Lokasi</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ── CARD 3: FOTO KAMERA ── --}}
                <div class="card mb-4">
                    <div class="cardTitle">
                        <div class="cardTitleStart">
                            <ion-icon name="camera-outline"></ion-icon>
                            <span>Foto Presensi Masuk</span>
                        </div>
                    </div>
                    <div class="photoFrame pos-relative overflow-hidden">
                        <video id="videoPreview" playsinline muted></video>
                        <img id="previewImg" alt="Preview foto" />

                        {{-- Grid Overlay --}}
                        <div id="cameraGrid" class="cameraGridOverlay d-none">
                            <div class="gridBox">
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                                <div class="gridCell"></div>
                            </div>
                        </div>

                        {{-- Floating Camera Toolbar Overlay --}}
                        <div id="camControlBar" class="camControlBar d-none">
                            <div class="camControlGroup">
                                <button type="button" class="camToolBtn active" id="btnToggleMirror"
                                    onclick="toggleCameraMirror()" title="Cermin">
                                    Cermin
                                </button>
                            </div>
                            <div class="camControlGroup">
                                <button type="button" class="camToolBtn" id="btnToggleGrid" onclick="toggleCameraGrid()"
                                    title="Garis Bantu">
                                    Garis Bantu
                                </button>
                            </div>
                        </div>

                        <div class="photoPlaceholder" id="placeholder">
                            Ketuk <b>Buka Kamera</b> untuk mengambil foto presensi masuk.
                        </div>
                    </div>

                    <input type="file" name="foto" id="fotoInput" accept="image/jpeg" class="d-none" />
                    <div class="camActions" id="camActions">
                        <button type="button" class="captureBtn" id="btnBukaKamera" onclick="openLiveCamera()">
                            Buka Kamera
                        </button>
                        <div id="camRowStreaming" class="camRow d-none">
                            <button type="button" class="captureBtn" onclick="snapPhoto()">
                                Ambil Foto
                            </button>
                            <button type="button" class="captureBtn secondary" onclick="cancelCamera()">Batal</button>
                        </div>
                        <button type="button" id="btnUlangi" onclick="retakePhoto()" class="captureBtn secondary d-none">
                            Ambil Ulang Foto
                        </button>
                    </div>

                    {{-- Tombol MULAI --}}
                    <button type="submit" id="btnSubmit" class="captureBtn primary-blue mt-4">
                        <ion-icon name="checkmark-circle-outline"></ion-icon> Kirim Presensi Masuk
                    </button>

                    <div class="presensi-aux-actions">
                        <a href="{{ route('tutor.pengajuan-izin') }}" class="btn-izin-action">
                            <ion-icon name="document-text-outline"></ion-icon>
                            <span>Ajukan Izin / Sakit (Sistem)</span>
                        </a>

                        <a href="https://wa.me/{{ $adminWa }}?text={{ urlencode('Halo Admin, saya ' . $displayName . ' mengalami kendala saat presensi hari ini: ') }}"
                            target="_blank" class="wa-support-btn">
                            <ion-icon name="logo-whatsapp"></ion-icon>
                            <span>Kendala Presensi (Hubungi Admin)</span>
                        </a>
                    </div>
                </div>
            </form>

        @endif

    </div>{{-- #mainContent --}}

    <script>
        function showGateError(msg) {
            const permW = document.getElementById('permWarning');
            if (permW) permW.style.display = 'flex';
            const permD = document.getElementById('permWarnDesc');
            if (permD) permD.innerHTML = msg;

            var btnSubmit = document.getElementById('btnSubmit');
            if (btnSubmit) btnSubmit.disabled = true;

            const cleanMsg = msg.replace(/<[^>]+>/g, '');
            if (window.showAppToast) {
                window.showAppToast({
                    type: 'warning',
                    title: 'Izin Diperlukan',
                    message: cleanMsg,
                    duration: 4000
                });
            }
        }

        function showMainContent() {
            document.getElementById('permWarning').style.display = 'none';
            if (document.getElementById('mapBox')) refreshLocation();
        }

        function requestCameraPermission() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                return Promise.reject(new Error('no_media_devices'));
            }
            return navigator.mediaDevices.getUserMedia({
                video: true,
                audio: false
            }).then(function (stream) {
                if (stream) {
                    stream.getTracks().forEach(function (t) {
                        t.stop();
                    });
                }
                return true;
            });
        }

        function requestLocationPermission() {
            return new Promise(function (resolve, reject) {
                if (!navigator.geolocation) {
                    return reject(new Error('no_geolocation'));
                }
                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        resolve(pos);
                    },
                    function (err) {
                        if (err && (err.code === 2 || err.code === 3)) {
                            navigator.geolocation.getCurrentPosition(
                                function (pos) {
                                    resolve(pos);
                                },
                                function (retryErr) {
                                    reject(retryErr);
                                },
                                {
                                    enableHighAccuracy: false,
                                    timeout: 10000,
                                    maximumAge: 60000
                                }
                            );
                        } else {
                            reject(err);
                        }
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 8000,
                        maximumAge: 30000
                    }
                );
            });
        }

        function checkPermissions() {
            var permW = document.getElementById('permWarning');
            if (permW) permW.style.display = 'none';

            requestCameraPermission()
                .then(function () {
                    return requestLocationPermission();
                })
                .then(function () {
                    showMainContent();
                })
                .catch(function (err) {
                    var name = err && err.name ? err.name : '';
                    var code = err && typeof err.code !== 'undefined' ? err.code : null;

                    if (err && err.message === 'no_media_devices') {
                        showGateError('Peramban tidak mendukung kamera. Gunakan Chrome atau Safari terbaru.');
                    } else if (err && err.message === 'no_geolocation') {
                        showGateError('Peramban tidak mendukung geolokasi GPS.');
                    } else if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || code === 1) {
                        if (code === 1) {
                            showGateError('Izin <strong>lokasi GPS</strong> belum diizinkan.<br>Silakan aktifkan GPS dan izinkan akses lokasi.');
                        } else {
                            showGateError('Izin <strong>kamera</strong> belum diizinkan.<br>Kamera depan wajib untuk foto selfie presensi.');
                        }
                    } else {
                        showGateError('Gagal mendapatkan izin kamera/lokasi GPS. Pastikan GPS aktif dan izin diberikan.');
                    }
                });
        }

        document.addEventListener('DOMContentLoaded', function () {
            checkPermissions();

            // ── Countdown timer untuk sesi berjalan yang belum bisa pulang ──
            var cdEl = document.getElementById('countdown');
            @if ($activeSesi && !$bisaPulang)
                var sisaDetik = {{ (int) $sisaDetik }};
                if (cdEl && sisaDetik > 0) {
                    var totalSec = Math.floor(sisaDetik);
                    var cdInterval = setInterval(function () {
                        totalSec--;
                        if (totalSec <= 0) {
                            clearInterval(cdInterval);
                            cdEl.textContent = '00:00';
                            // Refresh halaman agar tombol aktif
                            window.location.reload();
                            return;
                        }
                        var m = Math.floor(totalSec / 60);
                        var s = Math.floor(totalSec % 60);
                        cdEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                    }, 1000);
                }
            @endif
            });

        /* ══════════════════ MAP LEAFLET GEOFENCING VISUALIZER ══════════════════ */
        const DEFAULT_GEOFENCE_LAT = {{ config('lokasi.sekolah_lat', -7.8011945) }};
        const DEFAULT_GEOFENCE_LNG = {{ config('lokasi.sekolah_lng', 110.364917) }};
        const DEFAULT_GEOFENCE_RADIUS = {{ config('lokasi.radius_meter', 100) }};
        const DEFAULT_GEOFENCE_NAMA = @json(config('lokasi.sekolah_nama', 'PKBM Pikat'));
        const ACTIVE_MODA = @json($activeModa);

        let currentTargetLat = {{ $initialTargetLat }};
        let currentTargetLng = {{ $initialTargetLng }};
        let currentTargetRadius = {{ $initialTargetRadius }};
        let currentTargetNama = @json($initialTargetNama);
        let currentTargetAlamat = @json($initialTargetAlamat);

        let allLokasiPoints = @json($lokasiPresensis ?? []);

        let presensiMap = null;
        let watchPositionId = null;
        let isLiveTracking = true;
        let lastWithinZone = null;
        let lastUserLat = null;
        let lastUserLng = null;
        let lastUserAccuracy = null;

        function updateTargetFromDropdown() {
            var selectEl = document.getElementById('selectLokasiPresensi');
            var alamatEl = document.getElementById('lokasiPresensiAlamat');
            if (selectEl && selectEl.selectedOptions && selectEl.selectedOptions[0]) {
                var opt = selectEl.selectedOptions[0];
                currentTargetLat = parseFloat(opt.dataset.lat) || DEFAULT_GEOFENCE_LAT;
                currentTargetLng = parseFloat(opt.dataset.lng) || DEFAULT_GEOFENCE_LNG;
                currentTargetRadius = parseInt(opt.dataset.radius) || DEFAULT_GEOFENCE_RADIUS;
                currentTargetNama = opt.dataset.nama || DEFAULT_GEOFENCE_NAMA;
                currentTargetAlamat = opt.dataset.alamat || '';

                if (alamatEl) {
                    alamatEl.textContent = currentTargetAlamat ? ('Alamat: ' + currentTargetAlamat) : '';
                }
            } else {
                currentTargetLat = {{ $initialTargetLat }};
                currentTargetLng = {{ $initialTargetLng }};
                currentTargetRadius = {{ $initialTargetRadius }};
                currentTargetNama = @json($initialTargetNama);
                currentTargetAlamat = @json($initialTargetAlamat);
            }
        }

        function handleLokasiPresensiChange() {
            updateTargetFromDropdown();

            if (presensiMap) {
                presensiMap.setTarget(
                    currentTargetLat,
                    currentTargetLng,
                    currentTargetRadius,
                    currentTargetNama,
                    currentTargetAlamat,
                    allLokasiPoints
                );
            }
        }

        function initPresensiMapInstance() {
            var mapEl = document.getElementById('leafletMap');
            if (!mapEl || presensiMap) return;

            if (typeof window.createPresensiMap === 'undefined') {
                setTimeout(initPresensiMapInstance, 100);
                return;
            }

            mapEl.classList.remove('d-none');
            mapEl.style.display = 'block';

            var ph = document.getElementById('mapPlaceholder');
            if (ph) {
                ph.classList.add('hidden');
                ph.style.display = 'none';
            }

            updateTargetFromDropdown();

            presensiMap = window.createPresensiMap({
                elementId: 'leafletMap',
                targetLat: currentTargetLat,
                targetLng: currentTargetLng,
                targetRadius: currentTargetRadius,
                targetNama: currentTargetNama,
                targetAlamat: currentTargetAlamat,
                lokasiList: allLokasiPoints,
                onDistanceUpdate: function (state) {
                    var hint = document.getElementById('mapHint');
                    var badge = document.getElementById('geofenceBadge');
                    var radarCard = document.getElementById('proximityRadarCard');
                    var radarDot = document.getElementById('radarStatusDot');
                    var radarTitle = document.getElementById('radarTitle');
                    var radarSub = document.getElementById('radarSub');
                    var btnMaps = document.getElementById('btnPetunjukArah');

                    var selectModa = document.getElementById('selectModa');
                    var isSekolahModa = selectModa ? (selectModa.value === 'sekolah') : (ACTIVE_MODA ? ACTIVE_MODA === 'sekolah' : true);

                    if (badge) {
                        badge.style.display = 'block';
                        if (state.isWithin) {
                            badge.style.background = 'rgba(22, 163, 74, 0.12)';
                            badge.style.border = '1px solid rgba(22, 163, 74, 0.35)';
                            badge.style.color = '#15803d';
                            badge.innerHTML = '<span class="d-inline-flex items-center gap-1"><b>Di Dalam Area ' + state.targetNama + '</b> (' + Math.round(state.distance) + ' m)</span>';
                        } else if (isSekolahModa) {
                            badge.style.background = 'rgba(220, 38, 38, 0.12)';
                            badge.style.border = '1px solid rgba(220, 38, 38, 0.35)';
                            badge.style.color = '#dc2626';
                            badge.innerHTML = '<span class="d-inline-flex items-center gap-1"><b>Di Luar Area ' + state.targetNama + '</b> (' + Math.round(state.distance) + ' m)</span>';
                        } else {
                            badge.style.background = 'rgba(2, 132, 199, 0.12)';
                            badge.style.border = '1px solid rgba(2, 132, 199, 0.35)';
                            badge.style.color = '#0369a1';
                            badge.innerHTML = '<span class="d-inline-flex items-center gap-1"><b>Bebas Batas Jarak (Khusus Kunjungan / Daring)</b> - Jarak: ' + Math.round(state.distance) + ' m</span>';
                        }
                    }

                    if (radarCard && radarDot && radarTitle && radarSub) {
                        radarCard.classList.remove('d-none');
                        radarCard.style.display = 'flex';
                        var sisaJarak = Math.max(0, Math.round(state.distance - state.targetRadius));

                        if (state.isWithin) {
                            radarDot.className = 'radarStatusDot pulse-green';
                            radarTitle.textContent = 'Posisi Anda Sesuai di ' + state.targetNama;
                            radarSub.textContent = 'Lokasi telah cocok. Silakan ambil foto dan kirim presensi.';
                            if (btnMaps) {
                                btnMaps.classList.add('d-none');
                                btnMaps.style.display = 'none';
                            }

                            if (state.zoneChanged && navigator.vibrate) {
                                navigator.vibrate([100, 50, 100]);
                            }
                        } else if (!isSekolahModa) {
                            radarDot.className = 'radarStatusDot pulse-blue';
                            radarTitle.textContent = 'Mode Kunjungan / Daring: Bebas Radius';
                            radarSub.textContent = 'Titik lokasi GPS Anda berhasil dideteksi dan dicatat (' + Math.round(state.distance) + 'm dari ' + state.targetNama + ').';
                            if (btnMaps) {
                                btnMaps.classList.add('d-none');
                                btnMaps.style.display = 'none';
                            }
                        } else {
                            if (state.distance > 200) {
                                radarDot.className = 'radarStatusDot pulse-red';
                                radarTitle.textContent = 'Jarak ke Lokasi: ' + Math.round(state.distance) + ' meter';
                                radarSub.textContent = 'Silakan bergerak mendekati ' + state.targetNama + ' (perlu mendekat ' + sisaJarak + ' m).';
                            } else {
                                radarDot.className = 'radarStatusDot pulse-yellow';
                                radarTitle.textContent = 'Mendekati Lokasi (tinggal ' + sisaJarak + ' meter lagi)';
                                radarSub.textContent = 'Sedikit lagi! Bergeraklah mendekat agar dapat melakukan presensi.';
                            }

                            if (btnMaps) {
                                btnMaps.classList.remove('d-none');
                                btnMaps.style.display = 'inline-flex';
                                btnMaps.href = 'https://www.google.com/maps/dir/?api=1&destination=' + state.targetLat + ',' + state.targetLng + '&origin=' + state.userLat + ',' + state.userLng;
                            }
                        }
                    }

                    if (state.zoneChanged && window.showAppToast) {
                        if (state.isWithin) {
                            window.showAppToast({
                                type: 'success',
                                title: 'Memasuki Area ' + state.targetNama,
                                message: 'Anda berada dalam jangkauan presensi (' + Math.round(state.distance) + 'm).',
                                duration: 3500
                            });
                        } else if (isSekolahModa) {
                            window.showAppToast({
                                type: 'warning',
                                title: 'Keluar Dari Area ' + state.targetNama,
                                message: 'Anda berada ' + Math.round(state.distance) + 'm dari titik pusat.',
                                duration: 3500
                            });
                        }
                    }

                    lastWithinZone = state.isWithin;

                    if (hint) {
                        hint.textContent = state.userLat.toFixed(5) + ', ' + state.userLng.toFixed(5) + ' (Jarak: ' + Math.round(state.distance) + 'm dari ' + state.targetNama + ')';
                    }
                }
            });
        }

        function setMapFromLatLng(lat, lng, accuracy = null) {
            lastUserLat = lat;
            lastUserLng = lng;
            lastUserAccuracy = accuracy;

            var lokasiEl = document.getElementById('lokasi');
            var ph = document.getElementById('mapPlaceholder');
            var mapEl = document.getElementById('leafletMap');

            if (lokasiEl) {
                lokasiEl.value = lat.toFixed(6) + ',' + lng.toFixed(6);
            }

            if (mapEl) {
                mapEl.classList.remove('d-none');
                mapEl.style.display = 'block';
            }

            initPresensiMapInstance();

            if (ph) {
                ph.classList.add('hidden');
                ph.style.display = 'none';
            }

            if (presensiMap) {
                presensiMap.updateUserLocation(lat, lng, accuracy);
            }
        }


        function handleGpsSuccess(pos) {
            var isFake = false;
            var accuracy = pos.coords.accuracy || 0;

            // Simpan data akurasi & mock location ke hidden input form
            var akurasiEls = document.querySelectorAll('input[name="lokasi_akurasi"]');
            var mockEls = document.querySelectorAll('input[name="is_mock_location"]');

            akurasiEls.forEach(function (el) { el.value = accuracy; });

            // Deteksi heuristik Fake GPS
            if (pos.coords.mocked === true) {
                isFake = true;
            } else if (accuracy === 0) {
                isFake = true;
            } else if (pos.coords.altitude === 0 && pos.coords.altitudeAccuracy === 0 && pos.coords.speed === 0 && pos.coords.heading === 0) {
                isFake = true;
            }

            mockEls.forEach(function (el) { el.value = isFake ? '1' : '0'; });

            var ph = document.getElementById('mapPlaceholder');
            if (isFake) {
                if (ph) {
                    ph.textContent = 'Terdeteksi penggunaan Fake GPS / Mock Location. Matikan aplikasi Fake GPS Anda!';
                    ph.style.color = '#ef4444';
                }
                alert('Peringatan: Sistem mendeteksi kemungkinan penggunaan aplikasi Fake GPS atau Mock Location. Harap matikan aplikasi tersebut untuk dapat melanjutkan presensi.');
                return;
            }

            if (ph) ph.style.color = 'var(--muted)';
            setMapFromLatLng(pos.coords.latitude, pos.coords.longitude, accuracy);

            var refreshBtn = document.querySelector('.btnRefreshLocation');
            if (refreshBtn) {
                refreshBtn.classList.remove('loading');
                var span = refreshBtn.querySelector('span');
                if (span) span.textContent = 'Perbarui Lokasi';
            }
        }

        function handleGpsError() {
            var refreshBtn = document.querySelector('.btnRefreshLocation');
            if (refreshBtn) {
                refreshBtn.classList.remove('loading');
                var span = refreshBtn.querySelector('span');
                if (span) span.textContent = 'Perbarui Lokasi';
            }

            var ph = document.getElementById('mapPlaceholder');
            if (ph) ph.textContent = 'Gagal mengambil lokasi. Pastikan izin GPS aktif.';
        }

        function startLiveTracking() {
            if (!navigator.geolocation || watchPositionId !== null) return;
            isLiveTracking = true;
            updateLiveGpsButton();

            watchPositionId = navigator.geolocation.watchPosition(
                handleGpsSuccess,
                handleGpsError,
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 3000 }
            );
        }

        function stopLiveTracking() {
            if (watchPositionId !== null) {
                navigator.geolocation.clearWatch(watchPositionId);
                watchPositionId = null;
            }
            isLiveTracking = false;
            updateLiveGpsButton();
        }

        function toggleLiveTracking() {
            if (isLiveTracking) {
                stopLiveTracking();
            } else {
                startLiveTracking();
            }
        }

        function updateLiveGpsButton() {
            var btn = document.getElementById('btnToggleLiveGps');
            var label = document.getElementById('liveGpsLabel');
            var dot = document.getElementById('liveGpsDot');
            if (!btn || !label) return;

            if (isLiveTracking) {
                btn.className = 'btnLiveGpsActive';
                label.textContent = 'Pantau Lokasi: Aktif';
                if (dot) dot.className = 'liveDot';
            } else {
                btn.className = 'btnLiveGpsPaused';
                label.textContent = 'Pantau Lokasi: Jeda';
                if (dot) dot.className = 'liveDot paused';
            }
        }

        function refreshLocation(manualClick) {
            var refreshBtn = document.querySelector('.btnRefreshLocation');
            if (refreshBtn && manualClick) {
                refreshBtn.classList.add('loading');
                var span = refreshBtn.querySelector('span');
                if (span) span.textContent = 'Mencari Lokasi...';
            }

            var ph = document.getElementById('mapPlaceholder');
            if (!navigator.geolocation) {
                if (ph) ph.textContent = 'Geolocation tidak didukung.';
                if (refreshBtn) {
                    refreshBtn.classList.remove('loading');
                    var span = refreshBtn.querySelector('span');
                    if (span) span.textContent = 'Perbarui Lokasi';
                }
                return;
            }
            if (ph) {
                ph.classList.remove('hidden');
                ph.textContent = 'Mencari lokasi GPS…';
            }

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    handleGpsSuccess(pos);
                    if (manualClick && !isLiveTracking) {
                        startLiveTracking();
                    }
                },
                function (err) {
                    handleGpsError();
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        }

        // Jalankan inisialisasi peta dan tracking saat halaman selesai dimuat
        document.addEventListener('DOMContentLoaded', function () {
            initPresensiMapInstance();
            refreshLocation(false);
            startLiveTracking();
        });



        /* ══════════════════ ADVANCED CAMERA CONTROLS ══════════════════ */
        let mediaStream = null;
        // Dibatasi hanya kamera depan untuk presensi kehadiran
        const currentFacingMode = 'user';
        let isMirrored = true;          // default mirror kamera depan
        let isGridActive = false;
        let isTorchOn = false;

        function updateCameraTransform() {
            var video = document.getElementById('videoPreview');
            if (video) {
                video.style.transform = isMirrored ? 'scaleX(-1)' : 'scaleX(1)';
            }
            var btnMirror = document.getElementById('btnToggleMirror');
            if (btnMirror) {
                if (isMirrored) {
                    btnMirror.classList.add('active');
                } else {
                    btnMirror.classList.remove('active');
                }
            }
        }

        function toggleCameraMirror() {
            isMirrored = !isMirrored;
            updateCameraTransform();
        }

        function toggleCameraGrid() {
            isGridActive = !isGridActive;
            var gridEl = document.getElementById('cameraGrid');
            var btnGrid = document.getElementById('btnToggleGrid');
            if (gridEl) {
                gridEl.style.display = isGridActive ? 'block' : 'none';
            }
            if (btnGrid) {
                if (isGridActive) {
                    btnGrid.classList.add('active');
                } else {
                    btnGrid.classList.remove('active');
                }
            }
        }

        function toggleCameraTorch() {
            if (!mediaStream) return;
            var videoTrack = mediaStream.getVideoTracks()[0];
            if (!videoTrack) return;

            var btnTorch = document.getElementById('btnToggleTorch');

            isTorchOn = !isTorchOn;
            videoTrack.applyConstraints({
                advanced: [{ torch: isTorchOn }]
            }).then(function () {
                if (btnTorch) {
                    if (isTorchOn) {
                        btnTorch.classList.add('active');
                    } else {
                        btnTorch.classList.remove('active');
                    }
                }
            }).catch(function (err) {
                console.log('Flash/Torch error or not supported:', err);
                isTorchOn = false;
                if (btnTorch) btnTorch.classList.remove('active');
            });
        }

        function checkTorchSupport() {
            var btnTorch = document.getElementById('btnToggleTorch');
            if (!btnTorch) return;
            if (!mediaStream) {
                btnTorch.style.display = 'none';
                return;
            }
            var videoTrack = mediaStream.getVideoTracks()[0];
            if (videoTrack && typeof videoTrack.getCapabilities === 'function') {
                var capabilities = videoTrack.getCapabilities();
                if (capabilities.torch) {
                    btnTorch.style.display = 'inline-flex';
                    return;
                }
            }
            btnTorch.style.display = 'none';
        }

        function switchCameraFacing() {
            // Dibatasi hanya kamera depan untuk presensi selfie / kehadiran
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Kamera Depan',
                    text: 'Pengambilan foto presensi dibatasi hanya menggunakan kamera depan.',
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        }

        function openLiveCamera(isSwitching = false) {
            if (!isSwitching) {
                var checkboxes = document.querySelectorAll('.siswa-checkbox');
                if (checkboxes.length > 0) {
                    var isChecked = Array.from(checkboxes).some(cb => cb.checked);
                    if (!isChecked) {
                        alert('Pilih murid terlebih dahulu.');
                        return;
                    }
                }
            }

            if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                alert('Peramban tidak mendukung kamera langsung. Gunakan Chrome/Safari terbaru.');
                return;
            }

            var video = document.getElementById('videoPreview');
            var tryCamera = function () {
                return navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'user' },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    },
                    audio: false
                }).catch(function () {
                    return navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user' },
                        audio: false
                    });
                }).catch(function () {
                    return navigator.mediaDevices.getUserMedia({
                        video: true,
                        audio: false
                    });
                });
            };

            tryCamera().then(function (stream) {
                mediaStream = stream;
                video.srcObject = stream;
                video.classList.add('active');

                updateCameraTransform();
                checkTorchSupport();

                document.getElementById('placeholder').classList.add('hidden');

                var bar = document.getElementById('camControlBar');
                if (bar) bar.style.display = 'flex';

                var img = document.getElementById('previewImg');
                img.classList.remove('visible');
                img.removeAttribute('src');

                document.getElementById('btnBukaKamera').style.display = 'none';
                document.getElementById('camRowStreaming').style.display = 'flex';
                document.getElementById('btnUlangi').style.display = 'none';

                return video.play();
            }).catch(function (err) {
                alert('Tidak bisa membuka kamera: ' + (err && err.message ? err.message : 'izin ditolak.'));
            });
        }

        function stopCameraStream() {
            if (mediaStream) {
                mediaStream.getTracks().forEach(function (t) {
                    t.stop();
                });
                mediaStream = null;
            }
            var video = document.getElementById('videoPreview');
            if (video) video.srcObject = null;
            var bar = document.getElementById('camControlBar');
            if (bar) bar.style.display = 'none';
        }

        function cancelCamera() {
            stopCameraStream();
            document.getElementById('videoPreview').classList.remove('active');
            document.getElementById('camRowStreaming').style.display = 'none';
            document.getElementById('btnBukaKamera').style.display = 'flex';
            var input = document.getElementById('fotoInput');
            if (!input || !input.files || !input.files.length) {
                document.getElementById('placeholder').classList.remove('hidden');
            }
        }

        function snapPhoto() {
            var video = document.getElementById('videoPreview');
            if (!video || !video.videoWidth) {
                alert('Kamera belum siap, tunggu sebentar.');
                return;
            }

            // Target aspect ratio standar portrait 3:4 (0.75) sesuai bingkai preview .photoFrame
            var targetAspect = 3 / 4;
            var videoWidth = video.videoWidth;
            var videoHeight = video.videoHeight;
            var videoAspect = videoWidth / videoHeight;
            var sx, sy, sWidth, sHeight;

            if (videoAspect > targetAspect) {
                // Video lebih lebar daripada 3:4 (misal 16:9 atau 4:3), crop horizontal secara simetris
                sHeight = videoHeight;
                sWidth = Math.round(videoHeight * targetAspect);
                sx = Math.round((videoWidth - sWidth) / 2);
                sy = 0;
            } else {
                // Video lebih tinggi daripada 3:4 (misal 9:16), crop vertikal secara simetris
                sWidth = videoWidth;
                sHeight = Math.round(videoWidth / targetAspect);
                sx = 0;
                sy = Math.round((videoHeight - sHeight) / 2);
            }

            // Resolusi kanvas output standar 3:4 (maksimum lebar 960px agar tajam & hemat kuota)
            var outputWidth = Math.min(sWidth, 960);
            var outputHeight = Math.round(outputWidth / targetAspect);

            var canvas = document.createElement('canvas');
            canvas.width = outputWidth;
            canvas.height = outputHeight;
            var ctx = canvas.getContext('2d');

            // Tangkap gambar dengan memperhatikan status mirror
            if (isMirrored) {
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
            }

            ctx.drawImage(video, sx, sy, sWidth, sHeight, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(function (blob) {
                if (!blob) {
                    alert('Gagal membuat gambar.');
                    return;
                }
                try {
                    var file = new File([blob], 'presensi-' + Date.now() + '.jpg', {
                        type: 'image/jpeg'
                    });
                    var dt = new DataTransfer();
                    dt.items.add(file);
                    document.getElementById('fotoInput').files = dt.files;
                } catch (e) {
                    alert('Coba Chrome/Safari terbaru.');
                    return;
                }

                var url = URL.createObjectURL(blob);
                var img = document.getElementById('previewImg');
                img.src = url;
                img.classList.add('visible');

                stopCameraStream();

                document.getElementById('videoPreview').classList.remove('active');
                document.getElementById('camRowStreaming').style.display = 'none';
                document.getElementById('btnBukaKamera').style.display = 'none';
                document.getElementById('btnUlangi').style.display = 'flex';
                document.getElementById('placeholder').classList.add('hidden');

            }, 'image/jpeg', 0.88);
        }


        function toggleModaDaring(val) {
            var box = document.getElementById('boxLinkDaring');
            if (box) {
                box.style.display = (val === 'online') ? 'block' : 'none';
            }
        }

        function formatDurasiJamId(val) {
            var num = parseFloat(val);
            if (isNaN(num)) return String(val);
            return Number.isInteger(num) ? String(num) : String(num).replace('.', ',');
        }

        function setSelectDurasiOptions(html, dispatchChange) {
            var selectDurasi = document.getElementById('selectDurasi');
            if (!selectDurasi) return;
            selectDurasi.innerHTML = html;
            if (window.refreshSearchableSelect) window.refreshSearchableSelect(selectDurasi);
            if (dispatchChange !== false) {
                selectDurasi.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function setDurasiLocked(isLocked, lockedVal) {
            var selectDurasi = document.getElementById('selectDurasi');
            var hiddenDurasi = document.getElementById('hiddenDurasiPilihan');
            var lockHint = document.getElementById('durasiLockHint');

            if (selectDurasi) {
                selectDurasi.disabled = !!isLocked;
                if (window.refreshSearchableSelect) window.refreshSearchableSelect(selectDurasi);
            }
            if (hiddenDurasi) {
                hiddenDurasi.disabled = !isLocked;
                hiddenDurasi.value = isLocked ? String(lockedVal || '') : '';
            }
            if (lockHint) {
                lockHint.classList.toggle('d-none', !isLocked);
            }
        }

        function setGabunganLocked(isLocked, lockedBool) {
            var inputGabungan = document.getElementById('inputIsGabungan');
            var hiddenGabungan = document.getElementById('hiddenIsGabungan');
            var lockHint = document.getElementById('gabunganLockHint');

            if (inputGabungan) {
                if (isLocked) {
                    inputGabungan.checked = !!lockedBool;
                }
                inputGabungan.disabled = !!isLocked;
            }
            if (hiddenGabungan) {
                hiddenGabungan.disabled = !isLocked;
                hiddenGabungan.value = lockedBool ? '1' : '0';
            }
            if (lockHint) {
                lockHint.classList.toggle('d-none', !isLocked);
            }
        }

        // ── Integrasi Metode (Moda) dengan Pilihan Durasi Sesi SK ──
        function handleModaChange(val) {
            var boxLink = document.getElementById('boxLinkDaring');
            var boxGabungan = document.getElementById('boxGabungan');
            var selectDurasi = document.getElementById('selectDurasi');
            var labelLayanan = document.getElementById('labelKategoriLayanan');
            var inputGabungan = document.getElementById('inputIsGabungan');
            var selectKat = document.getElementById('selectKategoriTutorial');
            var hasExplicitKategori = !!(selectKat && selectKat.value);

            if (boxLink) {
                boxLink.style.display = (val === 'online') ? 'block' : 'none';
            }

            if (hasExplicitKategori) {
                handleKategoriTutorialChange();
                return;
            }

            setDurasiLocked(false, '');

            if (!val) {
                if (boxGabungan) boxGabungan.style.display = 'none';
                setGabunganLocked(false, false);
                if (labelLayanan) {
                    labelLayanan.innerText = 'Belum Dipilih';
                    labelLayanan.style.background = '#f1f5f9';
                    labelLayanan.style.color = '#64748b';
                }
                setSelectDurasiOptions('<option value="" selected>-- Pilih Kategori SK Terlebih Dahulu --</option>');
                return;
            }

            if (val === 'online') {
                // Pembelajaran Online -> Distance Learning (DL)
                if (boxGabungan) {
                    boxGabungan.style.display = 'none';
                }
                setGabunganLocked(true, false);
                if (labelLayanan) {
                    labelLayanan.innerText = 'Distance Learning (DL)';
                    labelLayanan.style.background = '#e0f2fe';
                    labelLayanan.style.color = '#0369a1';
                }
                setSelectDurasiOptions('<option value="1.5" selected>Durasi 1,5 Jam (Standar Distance Learning / DL)</option>');
            } else {
                // Tatap Muka (Sekolah / Kunjungan Rumah) -> Tutorial Komunitas
                if (boxGabungan) boxGabungan.style.display = 'block';
                setGabunganLocked(false, false);
                if (labelLayanan) {
                    labelLayanan.innerText = 'Tutorial Komunitas';
                    labelLayanan.style.background = '#e0e7ff';
                    labelLayanan.style.color = '#3730a3';
                }
                var cur = selectDurasi ? selectDurasi.value : '2.0';
                setSelectDurasiOptions(
                    '<option value="2.0"' + (cur === '3.0' ? '' : ' selected') + '>Durasi 2 Jam (Standar Tutorial Komunitas)</option>' +
                    '<option value="3.0"' + (cur === '3.0' ? ' selected' : '') + '>Durasi 3 Jam (Tutorial Komunitas Panjang)</option>'
                );
            }
        }

        // ── Searchable Siswa Selection Logic (Debounced for 60fps Mobile Performance) ──
        var filterDebounceTimer = null;
        var activeScheduledSiswaIds = null;

        function filterSiswaList(query) {
            clearTimeout(filterDebounceTimer);
            filterDebounceTimer = setTimeout(function () {
                var q = (query || '').toLowerCase().trim();
                var items = document.querySelectorAll('.siswa-item-row');
                var clearBtn = document.getElementById('btnClearSiswaSearch');
                var noMatch = document.getElementById('noMatchSiswa');
                var visibleCount = 0;

                if (clearBtn) {
                    clearBtn.style.display = q ? 'block' : 'none';
                }

                items.forEach(function (item) {
                    var cb = item.querySelector('.siswa-checkbox');
                    var sId = cb ? parseInt(cb.value, 10) : 0;
                    var isAllowedBySchedule = !activeScheduledSiswaIds || activeScheduledSiswaIds.indexOf(sId) !== -1;
                    var searchData = item.getAttribute('data-search') || '';
                    if (isAllowedBySchedule && (!q || searchData.indexOf(q) !== -1)) {
                        item.style.display = 'flex';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if (noMatch) {
                    noMatch.style.display = (visibleCount === 0) ? 'block' : 'none';
                }
            }, 80);
        }

        function clearSiswaSearch() {
            var input = document.getElementById('inputSearchSiswa');
            if (input) {
                input.value = '';
                filterSiswaList('');
                input.focus();
            }
        }

        function isSelectedKategoriFlat() {
            var selectKat = document.getElementById('selectKategoriTutorial');
            if (!selectKat || !selectKat.value) return false;
            var opt = selectKat.options[selectKat.selectedIndex];
            return opt && opt.getAttribute('data-flat') === '1';
        }

        function handleKategoriTutorialChange() {
            var selectKat = document.getElementById('selectKategoriTutorial');
            var selectModa = document.getElementById('selectModa');
            var labelLayanan = document.getElementById('labelKategoriLayanan');
            var boxGabungan = document.getElementById('boxGabungan');
            var currentModa = selectModa ? selectModa.value : '';

            if (selectKat && selectKat.value) {
                var opt = selectKat.options[selectKat.selectedIndex];
                var isFlat = opt.getAttribute('data-flat') === '1';
                var jenisLayanan = (opt.getAttribute('data-jenis-layanan') || '').toLowerCase();
                var isKatGabungan = opt.getAttribute('data-gabungan') === '1';
                var layanan = opt.getAttribute('data-layanan') || 'Kategori SK';
                var rawDurasi = opt.getAttribute('data-durasi');
                var durNum = parseFloat(rawDurasi);

                if (labelLayanan) {
                    labelLayanan.innerText = isFlat ? (layanan + ' • Flat Pertemuan') : layanan;
                    if (jenisLayanan === 'dl' || layanan.toLowerCase().indexOf('distance') !== -1 || Math.abs(durNum - 1.5) < 0.05) {
                        labelLayanan.style.background = '#e0f2fe';
                        labelLayanan.style.color = '#0369a1';
                    } else {
                        labelLayanan.style.background = '#e0e7ff';
                        labelLayanan.style.color = '#3730a3';
                    }
                }

                if (boxGabungan) {
                    if (isFlat || jenisLayanan === 'dl' || currentModa === 'online') {
                        boxGabungan.style.display = 'none';
                        setGabunganLocked(true, false);
                    } else if (jenisLayanan === 'komunitas') {
                        boxGabungan.style.display = 'block';
                        setGabunganLocked(true, isKatGabungan);
                    } else {
                        boxGabungan.style.display = 'block';
                        setGabunganLocked(false, false);
                    }
                }

                if (!isNaN(durNum) && durNum > 0) {
                    var durVal = durNum.toFixed(1);
                    setSelectDurasiOptions(
                        '<option value="' + durVal + '" selected>Durasi ' + formatDurasiJamId(durNum) + ' Jam (' + layanan + ')</option>'
                    );
                    setDurasiLocked(true, durVal);
                } else {
                    setDurasiLocked(false, '');
                }
            } else {
                setDurasiLocked(false, '');
                setGabunganLocked(false, false);
                handleModaChange(currentModa);
            }
            updateSelectedSiswaCount();
        }

        function updateSelectedSiswaCount() {
            var checked = document.querySelectorAll('.siswa-checkbox:checked');
            var countLabel = document.getElementById('selectedSiswaCount');
            if (countLabel) {
                countLabel.innerText = checked.length;
            }

            var alertBox = document.getElementById('gabunganPaketMismatchAlert');
            var alertMsg = document.getElementById('gabunganPaketMismatchMsg');
            var rombelBadge = document.getElementById('rombelDetectionBadge');
            var inputGabungan = document.getElementById('inputIsGabungan');
            var badgeAuto = document.getElementById('badgeAutoGabungan');
            var selectModa = document.getElementById('selectModa');
            var isOnline = selectModa && selectModa.value === 'online';
            var isFlatKategori = isSelectedKategoriFlat();

            if (checked.length === 0) {
                if (alertBox) alertBox.style.display = 'none';
                if (rombelBadge) rombelBadge.style.display = 'none';
                if (badgeAuto) badgeAuto.style.display = 'none';
                return;
            }

            // 1. Kumpulkan data paket & kelas siswa terpilih
            var paketMap = {};
            var kelasMap = {};

            checked.forEach(function (cb) {
                var p = cb.getAttribute('data-paket') || 'umum';
                var pLbl = cb.getAttribute('data-paket-label') || p;
                paketMap[p] = pLbl;

                var kId = cb.getAttribute('data-kelas-id') || '0';
                var kNama = cb.getAttribute('data-kelas-nama') || 'Kelas';
                kelasMap[kId] = kNama;
            });

            var uniquePakets = Object.keys(paketMap);
            var uniqueKelas = Object.keys(kelasMap);

            // 2. Cek Keseragaman Paket (Universal Guard - termasuk layanan Flat Pertemuan wajib 1 jenjang paket yang sama)
            if (checked.length > 1 && uniquePakets.length > 1) {
                var labels = Object.values(paketMap).join(' dan ');
                if (alertBox && alertMsg) {
                    alertMsg.innerText = 'Murid terpilih berasal dari jenjang paket yang berbeda (' + labels + '). Presensi bersamaan hanya diperbolehkan untuk murid dalam jenjang paket yang sama.';
                    alertBox.style.display = 'block';
                }
                if (rombelBadge) rombelBadge.style.display = 'none';
                if (badgeAuto) badgeAuto.style.display = 'none';
                return;
            } else {
                if (alertBox) alertBox.style.display = 'none';
            }

            if (isFlatKategori) {
                if (badgeAuto) badgeAuto.style.display = 'none';
                if (inputGabungan) inputGabungan.checked = false;

                var selectKat = document.getElementById('selectKategoriTutorial');
                var optKat = selectKat ? selectKat.options[selectKat.selectedIndex] : null;
                var nominalStr = (optKat && optKat.getAttribute('data-nominal')) ? optKat.getAttribute('data-nominal') : 'Rp. 50.000';

                if (rombelBadge) {
                    rombelBadge.style.display = 'block';
                    rombelBadge.style.background = '#f0fdf4';
                    rombelBadge.style.borderColor = '#bbf7d0';
                    rombelBadge.style.color = '#15803d';
                    rombelBadge.innerHTML = '<span class="font-extrabold">Skema Tarif Flat per Pertemuan (' + checked.length + ' Murid):</span><div class="text-xs font-semibold text-success mt-1">Honor dihitung flat 1 kali per pertemuan (' + nominalStr + ') tanpa dikalikan jumlah murid.</div>';
                }
                return;
            }

            // 3. Deteksi Otomatis Multi-Rombel (Gabungan Komunitas) vs 1 Rombel Reguler
            if (!isOnline && checked.length > 1) {
                if (uniqueKelas.length > 1) {
                    // Multi-Rombel (Beda Kelas, Paket Sama) -> Otomatis Gabungan Komunitas
                    if (inputGabungan && !inputGabungan.disabled) inputGabungan.checked = true;
                    if (badgeAuto && (!inputGabungan || !inputGabungan.disabled)) badgeAuto.style.display = 'inline-block';

                    var tarifGabunganPerRombel = {{ (int) (\App\Models\KategoriTutorial::where('is_gabungan', true)->where('is_aktif', true)->value('nominal_honor') ?? 50000) }};
                    var tarifGabunganStr = 'Rp. ' + tarifGabunganPerRombel.toLocaleString('id-ID');
                    var kelasListStr = Object.values(kelasMap).join(' & ');
                    var totalGabunganNum = uniqueKelas.length * tarifGabunganPerRombel;
                    var totalGabunganStr = 'Rp. ' + totalGabunganNum.toLocaleString('id-ID');
                    if (rombelBadge) {
                        rombelBadge.style.display = 'block';
                        rombelBadge.style.background = '#eef2ff';
                        rombelBadge.style.borderColor = '#c7d2fe';
                        rombelBadge.style.color = '#3730a3';
                        rombelBadge.innerHTML = '<span class="font-extrabold">Terdeteksi Sesi Gabungan (' + uniqueKelas.length + ' Rombel):</span> ' + kelasListStr + '<div class="text-xs font-semibold text-indigo mt-1">Honor otomatis dihitung ' + tarifGabunganStr + ',- / rombel (' + uniqueKelas.length + ' rombel = ' + totalGabunganStr + ',-) sesuai SK PKBM.</div>';
                    }
                } else {
                    // Single-Rombel (Sama Kelas, Paket Sama) -> Tutorial Komunitas Reguler
                    if (inputGabungan && !inputGabungan.disabled) inputGabungan.checked = false;
                    if (badgeAuto) badgeAuto.style.display = 'none';

                    var singleKelas = Object.values(kelasMap)[0] || '1 Rombel';
                    if (rombelBadge) {
                        rombelBadge.style.display = 'block';
                        rombelBadge.style.background = '#f0fdf4';
                        rombelBadge.style.borderColor = '#bbf7d0';
                        rombelBadge.style.color = '#15803d';
                        rombelBadge.innerHTML = '<span class="font-extrabold">Sesi 1 Rombel Reguler:</span> ' + singleKelas + '<div class="text-xs font-semibold text-success mt-1">Honor dihitung per murid &amp; jenis layanan (Rp. 75.000,- Reguler / Rp. 100.000,- ABK).</div>';
                    }
                }
            } else {
                if (rombelBadge) rombelBadge.style.display = 'none';
                if (badgeAuto) badgeAuto.style.display = 'none';
            }
        }

        function selectAllVisibleSiswa(status) {
            var items = document.querySelectorAll('.siswa-item-row');
            items.forEach(function (item) {
                if (item.style.display !== 'none') {
                    var cb = item.querySelector('.siswa-checkbox');
                    if (cb) cb.checked = status;
                }
            });
            updateSelectedSiswaCount();
        }

        function pilihSiswaSesiTerjadwal(siswaId) {
            pilihSesiTerjadwal(null, siswaId, null);
        }

        function lepasFilterSesiTerjadwal() {
            activeScheduledSiswaIds = null;
            var banner = document.getElementById('scheduledSiswaFilterBanner');
            if (banner) {
                banner.classList.add('d-none');
            }
            var items = document.querySelectorAll('.siswa-item-row');
            var searchInput = document.getElementById('inputSearchSiswa');
            var q = searchInput ? (searchInput.value || '').toLowerCase().trim() : '';
            items.forEach(function (item) {
                var searchData = item.getAttribute('data-search') || '';
                item.style.display = (!q || searchData.indexOf(q) !== -1) ? 'flex' : 'none';
            });
            updateSelectedSiswaCount();
        }

        function pilihSesiTerjadwal(sesiId, siswaIdOrIds, lokasiId, kategoriId, durasiJam) {
            var inputSesi = document.getElementById('inputJadwalSesiId');
            if (inputSesi && sesiId) {
                inputSesi.value = sesiId;
            }

            if (kategoriId) {
                var selectKat = document.getElementById('selectKategoriTutorial');
                if (selectKat) {
                    selectKat.value = String(kategoriId);
                    if (window.refreshSearchableSelect) window.refreshSearchableSelect(selectKat);
                    handleKategoriTutorialChange();
                }
            }

            if (durasiJam) {
                var selectDurasi = document.getElementById('selectDurasi');
                if (selectDurasi) {
                    var targetNum = parseFloat(durasiJam);
                    var matched = false;
                    for (var i = 0; i < selectDurasi.options.length; i++) {
                        if (Math.abs(parseFloat(selectDurasi.options[i].value) - targetNum) < 0.05) {
                            selectDurasi.value = selectDurasi.options[i].value;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched && !isNaN(targetNum) && targetNum > 0) {
                        var durVal = targetNum.toFixed(1);
                        var optEl = document.createElement('option');
                        optEl.value = durVal;
                        optEl.textContent = 'Durasi ' + formatDurasiJamId(targetNum) + ' Jam (Sesuai Jadwal Sesi)';
                        optEl.selected = true;
                        selectDurasi.appendChild(optEl);
                        selectDurasi.value = durVal;
                    }
                    if (window.refreshSearchableSelect) window.refreshSearchableSelect(selectDurasi);
                    selectDurasi.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            if (siswaIdOrIds !== null && siswaIdOrIds !== undefined) {
                var targetIds = Array.isArray(siswaIdOrIds)
                    ? siswaIdOrIds.map(function (id) { return parseInt(id, 10); })
                    : [parseInt(siswaIdOrIds, 10)];

                activeScheduledSiswaIds = targetIds;

                var banner = document.getElementById('scheduledSiswaFilterBanner');
                var allRows = document.querySelectorAll('.siswa-item-row');
                var hasUnscheduledMurid = false;

                allRows.forEach(function (row) {
                    var cb = row.querySelector('.siswa-checkbox');
                    if (!cb) return;
                    var val = parseInt(cb.value, 10);
                    var isScheduled = targetIds.indexOf(val) !== -1;
                    cb.checked = isScheduled;
                    if (isScheduled) {
                        row.style.display = 'flex';
                    } else {
                        row.style.display = 'none';
                        hasUnscheduledMurid = true;
                    }
                });

                if (banner) {
                    if (hasUnscheduledMurid) {
                        banner.classList.remove('d-none');
                    } else {
                        banner.classList.add('d-none');
                    }
                }

                updateSelectedSiswaCount();
            }

            if (lokasiId) {
                var selectLokasi = document.getElementById('selectLokasiPresensi');
                if (selectLokasi) {
                    selectLokasi.value = String(lokasiId);
                    if (window.refreshSearchableSelect) window.refreshSearchableSelect(selectLokasi);
                    handleLokasiPresensiChange();
                }
            }

            // Update card, badge & button state for scheduled sessions
            var sessionCards = document.querySelectorAll('.card-sesi-item');
            sessionCards.forEach(function (cardEl) {
                var isMatch = sesiId && String(cardEl.getAttribute('data-sesi-id')) === String(sesiId);
                var activeBadge = cardEl.querySelector('.sesi-active-badge');
                var actionBtn = cardEl.querySelector('.card-sesi-btn');
                var btnIcon = cardEl.querySelector('.sesi-btn-icon');
                var btnLabel = cardEl.querySelector('.sesi-btn-label');

                if (isMatch) {
                    cardEl.classList.add('is-selected', 'border-primary', 'ring-2', 'ring-primary/20', 'shadow-sm');
                    if (activeBadge) activeBadge.classList.remove('d-none');
                    if (actionBtn) actionBtn.classList.add('btn-action-success');
                    if (btnIcon) btnIcon.setAttribute('name', 'checkmark-circle');
                    if (btnLabel) btnLabel.textContent = 'Terpilih';
                } else {
                    cardEl.classList.remove('is-selected', 'border-primary', 'ring-2', 'ring-primary/20', 'shadow-sm');
                    if (activeBadge) activeBadge.classList.add('d-none');
                    if (actionBtn) actionBtn.classList.remove('btn-action-success');
                    if (btnIcon) btnIcon.setAttribute('name', 'finger-print-outline');
                    if (btnLabel) btnLabel.textContent = 'Pilih Sesi';
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            var selectModa = document.getElementById('selectModa');
            if (selectModa) {
                handleModaChange(selectModa.value);
            }
            handleKategoriTutorialChange();
            updateSelectedSiswaCount();

            @if($selectedJadwalSesi)
                pilihSesiTerjadwal({{ $selectedSessionGroup?->id ?? $selectedJadwalSesi->id }}, @json($selectedScheduledSiswaIds ?? ($selectedJadwalSesi->siswa_id ? [$selectedJadwalSesi->siswa_id] : [])), {{ $targetLokasi?->id ?? 'null' }}, {{ $selectedJadwalSesi->kategori_tutorial_id ?? 'null' }}, {{ $selectedJadwalSesi->durasi_jam ?? 'null' }});
            @endif
        });

        function retakePhoto() {
            document.getElementById('fotoInput').value = '';
            var img = document.getElementById('previewImg');
            img.removeAttribute('src');
            img.classList.remove('visible');
            document.getElementById('btnUlangi').style.display = 'none';
            document.getElementById('btnBukaKamera').style.display = 'flex';
            document.getElementById('placeholder').classList.remove('hidden');
        }

        function showPresensiAlert(title, message) {
            if (window.AppNotify && typeof window.AppNotify.alert === 'function') {
                window.AppNotify.alert({
                    type: 'warning',
                    title: title,
                    message: message,
                    confirmText: 'Mengerti'
                });
            } else {
                alert(title + '\n\n' + message);
            }
        }

        function openPresensiCollapsePanel(type) {
            var panel = document.querySelector('[data-presensi-collapse="' + type + '"]');
            if (panel && typeof panel._setCollapseOpen === 'function') {
                panel._setCollapseOpen(true);
            }
        }

        function validatePengaturanSesiLanjutan() {
            var modeInput = document.querySelector('#presensiForm input[name="mode"]');
            if (!modeInput || modeInput.value !== 'mulai') {
                return null;
            }

            var selectModa = document.getElementById('selectModa');
            var selectKat = document.getElementById('selectKategoriTutorial');
            var selectDurasi = document.getElementById('selectDurasi');
            var hiddenDurasi = document.getElementById('hiddenDurasiPilihan');
            var inputGabungan = document.getElementById('inputIsGabungan');
            var hiddenGabungan = document.getElementById('hiddenIsGabungan');

            var moda = selectModa ? selectModa.value : '';
            if (!moda) {
                return {
                    title: 'Tempat Belajar Wajib Dipilih',
                    message: 'Silakan pilih Tempat Belajar (Di Sekolah, Kunjungan ke Rumah Murid, atau Belajar Daring) terlebih dahulu.'
                };
            }

            if (!selectKat || !selectKat.value) {
                return {
                    title: 'Kategori / Jenis Layanan SK Wajib Dipilih',
                    message: 'Silakan pilih Kategori / Jenis Layanan SK pada bagian Pengaturan Sesi Lanjutan sebelum mengirim presensi masuk.'
                };
            }

            var durasiVal = (hiddenDurasi && !hiddenDurasi.disabled && hiddenDurasi.value)
                ? parseFloat(hiddenDurasi.value)
                : (selectDurasi ? parseFloat(selectDurasi.value) : NaN);
            var isGabungan = (hiddenGabungan && !hiddenGabungan.disabled)
                ? hiddenGabungan.value === '1'
                : !!(inputGabungan && inputGabungan.checked);

            if (isNaN(durasiVal) || durasiVal <= 0) {
                return {
                    title: 'Lama Pertemuan Tidak Valid',
                    message: 'Silakan pilih Lama Pertemuan yang valid sebelum mengirim presensi masuk.'
                };
            }

            if (selectKat && selectKat.value) {
                var opt = selectKat.options[selectKat.selectedIndex];
                var jenisLayanan = (opt.getAttribute('data-jenis-layanan') || '').toLowerCase();
                var isFlat = opt.getAttribute('data-flat') === '1';
                var isKatGabungan = opt.getAttribute('data-gabungan') === '1';
                var katDurasi = parseFloat(opt.getAttribute('data-durasi'));
                var katLabel = opt.textContent.trim();

                if (jenisLayanan === 'dl' && moda !== 'online') {
                    return {
                        title: 'Kombinasi Layanan & Tempat Belajar Tidak Sinkron',
                        message: 'Kategori "' + katLabel + '" adalah layanan Distance Learning (DL) yang wajib menggunakan Tempat Belajar "Online / Daring". Silakan ubah Tempat Belajar ke Online atau pilih kategori Tutorial Komunitas.'
                    };
                }

                if (jenisLayanan === 'komunitas' && moda === 'online') {
                    return {
                        title: 'Kombinasi Layanan & Tempat Belajar Tidak Sinkron',
                        message: 'Kategori "' + katLabel + '" adalah layanan Tutorial Komunitas (Tatap Muka) dan tidak dapat digabungkan dengan Tempat Belajar "Online / Daring".'
                    };
                }

                if (!isNaN(katDurasi) && katDurasi > 0 && Math.abs(durasiVal - katDurasi) > 0.05) {
                    return {
                        title: 'Lama Pertemuan Tidak Sinkron',
                        message: 'Lama Pertemuan (' + formatDurasiJamId(durasiVal) + ' Jam) tidak sesuai dengan ketentuan durasi Kategori SK terpilih (' + formatDurasiJamId(katDurasi) + ' Jam).'
                    };
                }

                if ((isFlat || jenisLayanan === 'dl') && isGabungan) {
                    return {
                        title: 'Sesi Gabungan Tidak Diizinkan',
                        message: 'Kategori layanan yang dipilih tidak mendukung opsi Sesi Gabungan Beberapa Kelas.'
                    };
                }

                if (jenisLayanan === 'komunitas' && !isFlat && isGabungan !== isKatGabungan) {
                    return {
                        title: 'Aturan Rombel Tidak Sinkron',
                        message: 'Status Sesi Gabungan Beberapa Kelas tidak sesuai dengan ketentuan Kategori SK terpilih.'
                    };
                }
            } else {
                // Mode Otomatis
                if (moda === 'online') {
                    if (Math.abs(durasiVal - 1.5) > 0.05) {
                        return {
                            title: 'Lama Pertemuan Online Tidak Sesuai',
                            message: 'Pembelajaran Online / Distance Learning (DL) pada mode Otomatis wajib menggunakan Lama Pertemuan 1,5 Jam.'
                        };
                    }
                    if (isGabungan) {
                        return {
                            title: 'Sesi Gabungan Tidak Diizinkan',
                            message: 'Pembelajaran Online / Distance Learning (DL) tidak mendukung opsi Sesi Gabungan Beberapa Kelas.'
                        };
                    }
                } else {
                    var isValidTatapMuka = Math.abs(durasiVal - 2.0) < 0.05 || Math.abs(durasiVal - 3.0) < 0.05;
                    if (!isValidTatapMuka) {
                        return {
                            title: 'Lama Pertemuan Tatap Muka Tidak Sesuai',
                            message: 'Pembelajaran tatap muka (Tutorial Komunitas) pada mode Otomatis hanya mendukung Lama Pertemuan 2 Jam atau 3 Jam.'
                        };
                    }
                }
            }

            return null;
        }

        var presensiForm = document.getElementById('presensiForm');
        if (presensiForm) {
            presensiForm.addEventListener('submit', function (e) {
                var modeInput = presensiForm.querySelector('input[name="mode"]');
                var isModeMulai = modeInput && modeInput.value === 'mulai';

                if (isModeMulai) {
                    var checked = document.querySelectorAll('.siswa-checkbox:checked');
                    if (checked.length === 0) {
                        e.preventDefault();
                        openPresensiCollapsePanel('students');
                        showPresensiAlert('Murid Belum Dipilih', 'Silakan pilih minimal 1 murid yang diajar sebelum mengirim presensi masuk.');
                        return;
                    }

                    // Check Mismatch Paket on Submit (Universal Multi-Siswa, wajib 1 jenjang paket yang sama)
                    if (checked.length > 1) {
                        var paketMap = {};
                        checked.forEach(function (cb) {
                            var p = cb.getAttribute('data-paket') || 'umum';
                            var pLbl = cb.getAttribute('data-paket-label') || p;
                            paketMap[p] = pLbl;
                        });
                        if (Object.keys(paketMap).length > 1) {
                            e.preventDefault();
                            openPresensiCollapsePanel('students');
                            showPresensiAlert(
                                'Jenjang Paket Murid Berbeda',
                                'Presensi bersamaan tidak dapat menggabungkan murid dari paket yang berbeda (' + Object.values(paketMap).join(' dan ') + '). Silakan pilih murid dalam jenjang paket yang sama.'
                            );
                            return;
                        }
                    }

                    // Validasi Sinkronisasi Pengaturan Sesi Lanjutan
                    var syncError = validatePengaturanSesiLanjutan();
                    if (syncError) {
                        e.preventDefault();
                        openPresensiCollapsePanel('advanced');
                        showPresensiAlert(syncError.title, syncError.message);
                        return;
                    }
                }

                var input = document.getElementById('fotoInput');
                if (!input || !input.files || !input.files.length) {
                    e.preventDefault();
                    showPresensiAlert('Foto Presensi Wajib Diambil', 'Ambil foto dengan kamera terlebih dahulu (Buka kamera → Ambil Foto).');
                    return;
                }
            });
        }
    </script>

@endsection