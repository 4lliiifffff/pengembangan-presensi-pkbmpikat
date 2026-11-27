<nav class="bottomNavAdmin">
    {{-- 1. Absen Presensi --}}
    <a href="{{ route('tutor.presensi') }}" class="navItem {{ request()->routeIs('tutor.presensi*') ? 'active' : '' }}" aria-label="Absen Presensi">
        <div class="navIconWrap">
            <ion-icon name="{{ request()->routeIs('tutor.presensi*') ? 'camera' : 'camera-outline' }}"></ion-icon>
        </div>
        <span>Absen</span>
    </a>

    {{-- 2. Riwayat Absensi --}}
    <a href="{{ route('tutor.riwayat') }}" class="navItem {{ request()->routeIs('tutor.riwayat*') ? 'active' : '' }}" aria-label="Riwayat Presensi">
        <div class="navIconWrap">
            <ion-icon name="{{ request()->routeIs('tutor.riwayat*') ? 'time' : 'time-outline' }}"></ion-icon>
        </div>
        <span>Riwayat</span>
    </a>

    {{-- 3. DASHBOARD (CENTER PROMINENT HERO ANCHOR) --}}
    <a href="{{ route('tutor.dashboard') }}" class="navItemCenter {{ request()->routeIs('tutor.dashboard') ? 'active' : '' }}" aria-label="Dashboard Tutor">
        <div class="navCenterCircle">
            <ion-icon name="{{ request()->routeIs('tutor.dashboard') ? 'grid' : 'grid-outline' }}"></ion-icon>
        </div>
        <span class="navCenterLabel">Dashboard</span>
    </a>

    {{-- 4. Jadwal Sesi Belajar & Pengganti --}}
    <a href="{{ route('tutor.jadwal') }}" class="navItem {{ request()->routeIs('tutor.jadwal*') || request()->routeIs('tutor.jadwal-sesi*') ? 'active' : '' }}" aria-label="Jadwal Sesi">
        <div class="navIconWrap">
            <ion-icon name="{{ request()->routeIs('tutor.jadwal*') || request()->routeIs('tutor.jadwal-sesi*') ? 'calendar' : 'calendar-outline' }}"></ion-icon>
        </div>
        <span>Jadwal</span>
    </a>

    {{-- 5. Menu Lainnya (Buka Bottom Drawer) --}}
    @php
        $isTutorDrawerActive = request()->routeIs('tutor.payroll*') ||
                               request()->routeIs('tutor.lembur*') ||
                               request()->routeIs('tutor.pengajuan-izin*') ||
                               request()->routeIs('tutor.lupa-lapor*') ||
                               request()->routeIs('profil.*');
    @endphp
    <button type="button" class="navItem {{ $isTutorDrawerActive ? 'active' : '' }}" onclick="toggleNavDrawer('navDrawerTutor')" aria-label="Menu Lainnya">
        <div class="navIconWrap">
            <ion-icon name="{{ $isTutorDrawerActive ? 'apps' : 'apps-outline' }}"></ion-icon>
            @if($isTutorDrawerActive)
                <span class="navDotBadge"></span>
            @endif
        </div>
        <span>Lainnya</span>
    </button>
</nav>

{{-- Drawer Sheet: Menu Tambahan Tutor --}}
<div id="navDrawerTutor" class="navDrawerBackdrop" onclick="if(event.target === this) toggleNavDrawer('navDrawerTutor')">
    <div class="navDrawerSheet" onclick="event.stopPropagation()">
        <div class="navDrawerHandle"></div>
        
        <div class="navDrawerHeader">
            <div class="navDrawerTitleWrap">
                <div class="navDrawerSub">Aktivitas, Keuangan &amp; Akun</div>
                <h3 class="navDrawerTitle">Pusat Menu Tutor</h3>
            </div>
            <button type="button" class="navDrawerCloseBtn" onclick="toggleNavDrawer('navDrawerTutor')" aria-label="Tutup Menu">
                <ion-icon name="close-outline"></ion-icon>
            </button>
        </div>

        <div class="navDrawerBody">
            <div class="navDrawerSection">
                <div class="navDrawerSectionTitle">
                    <ion-icon name="calendar-clear-outline"></ion-icon>
                    <span>Aktivitas &amp; Pembelajaran</span>
                </div>
                <div class="navDrawerGrid">
                    <a href="{{ route('tutor.presensi') }}" class="navDrawerCard {{ request()->routeIs('tutor.presensi*') ? 'active' : '' }}">
                        <div class="navCardIcon emerald">
                            <ion-icon name="camera-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Presensi Kamera</div>
                            <div class="navCardDesc">Absen Masuk &amp; Pulang</div>
                        </div>
                    </a>

                    <a href="{{ route('tutor.riwayat') }}" class="navDrawerCard {{ request()->routeIs('tutor.riwayat*') ? 'active' : '' }}">
                        <div class="navCardIcon teal">
                            <ion-icon name="time-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Riwayat Presensi</div>
                            <div class="navCardDesc">Rekap Kehadiran Pribadi</div>
                        </div>
                    </a>

                    <a href="{{ route('tutor.jadwal') }}" class="navDrawerCard {{ request()->routeIs('tutor.jadwal*') || request()->routeIs('tutor.jadwal-sesi*') ? 'active' : '' }}">
                        <div class="navCardIcon indigo">
                            <ion-icon name="calendar-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Jadwal &amp; Sesi KBM</div>
                            <div class="navCardDesc">Sesi Belajar &amp; Pengganti</div>
                        </div>
                    </a>

                    <a href="{{ route('tutor.jadwal-sesi.index', ['tab' => 'agenda']) }}" class="navDrawerCard {{ request()->routeIs('tutor.jadwal-sesi*') && request('tab') === 'agenda' ? 'active' : '' }}">
                        <div class="navCardIcon amber">
                            <ion-icon name="megaphone-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Agenda PKBM</div>
                            <div class="navCardDesc">Pengumuman &amp; Kalender</div>
                        </div>
                    </a>
                </div>
            </div>

            <div class="navDrawerSection">
                <div class="navDrawerSectionTitle">
                    <ion-icon name="wallet-outline"></ion-icon>
                    <span>Keuangan &amp; Akun</span>
                </div>
                <div class="navDrawerGrid">
                    <a href="{{ route('tutor.payroll.index') }}" class="navDrawerCard {{ request()->routeIs('tutor.payroll*') ? 'active' : '' }}">
                        <div class="navCardIcon blue">
                            <ion-icon name="wallet-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Payroll &amp; Slip</div>
                            <div class="navCardDesc">Honorarium Tutorial</div>
                        </div>
                    </a>

                    <a href="{{ route('tutor.lembur.index') }}" class="navDrawerCard {{ request()->routeIs('tutor.lembur*') ? 'active' : '' }}">
                        <div class="navCardIcon purple">
                            <ion-icon name="briefcase-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Lembur &amp; Rapat</div>
                            <div class="navCardDesc">Presensi Kegiatan Tambahan</div>
                        </div>
                    </a>

                    <a href="{{ route('tutor.pengajuan-izin') }}" class="navDrawerCard {{ request()->routeIs('tutor.pengajuan-izin*') ? 'active' : '' }}">
                        <div class="navCardIcon rose">
                            <ion-icon name="medkit-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Izin &amp; Sakit</div>
                            <div class="navCardDesc">Pengajuan Ketidakhadiran</div>
                        </div>
                    </a>

                    <a href="{{ route('tutor.lupa-lapor') }}" class="navDrawerCard {{ request()->routeIs('tutor.lupa-lapor*') ? 'active' : '' }}">
                        <div class="navCardIcon orange">
                            <ion-icon name="document-text-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Lupa Lapor</div>
                            <div class="navCardDesc">Koreksi Absensi</div>
                        </div>
                    </a>

                    <a href="{{ route('profil.index') }}" class="navDrawerCard {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                        <div class="navCardIcon slate">
                            <ion-icon name="person-outline"></ion-icon>
                        </div>
                        <div class="navCardMeta">
                            <div class="navCardTitle">Profil Saya</div>
                            <div class="navCardDesc">Data Akun &amp; Kata Sandi</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    if (typeof window.toggleNavDrawer === 'undefined') {
        window.toggleNavDrawer = function(id) {
            const drawer = document.getElementById(id);
            if (!drawer) return;
            const isActive = drawer.classList.contains('active');
            if (isActive) {
                drawer.classList.remove('active');
                document.body.style.overflow = '';
            } else {
                drawer.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        };

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.navDrawerBackdrop.active').forEach(d => {
                    d.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }
        });
    }
</script>
