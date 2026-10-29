@extends('layouts.admin')

@section('title', 'Pengaturan Waktu Presensi - Admin')

@section('content')

    <div class="laporanPageWrapper">
        {{-- ── Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">STANDARDISASI KEBIJAKAN PRESENSI</div>
                    <h1 class="laporanHeaderTitle">Pengaturan Toleransi Waktu Presensi</h1>
                    <div class="laporanHeaderSub">Pusat kendali batas waktu presensi masuk, toleransi keterlambatan, dan batas kepulangan seluruh peran</div>
                    <p class="laporanHeaderDesc">
                        Aturan waktu di halaman ini berlaku terpusat dan otomatis menyeragamkan evaluasi presensi untuk <strong>Tutor</strong>, <strong>Murid</strong>, dan <strong>Mahasiswa Magang (PKL)</strong>.
                    </p>
                </div>
                <div class="laporanHeaderActions header-actions-group">
                    <a href="{{ route('admin.jadwal-kerja.index') }}" class="btnOutline">
                        <ion-icon name="time-outline" class="icon-sm"></ion-icon> Lihat Shift Magang
                    </a>
                </div>
            </div>
        </div>

        {{-- ── KPI Summary Cards ── --}}
        <div class="kpi-grid mb-4">
            <div class="kpi-card blue">
                <div class="kpi-top">
                    <div class="kpi-label">Batas Awal Buka Absen</div>
                    <div class="kpi-icon-wrap">
                        <ion-icon name="log-in-outline"></ion-icon>
                    </div>
                </div>
                <div>
                    <div class="kpi-val">-{{ $settings['earliest_minutes'] }} Menit</div>
                    <div class="kpi-sub">Sebelum jam jadwal / shift dimulai</div>
                </div>
            </div>

            <div class="kpi-card emerald">
                <div class="kpi-top">
                    <div class="kpi-label">Toleransi Keterlambatan</div>
                    <div class="kpi-icon-wrap">
                        <ion-icon name="timer-outline"></ion-icon>
                    </div>
                </div>
                <div>
                    <div class="kpi-val">+{{ $settings['tolerance_minutes'] }} Menit</div>
                    <div class="kpi-sub">Setelah jam masuk (tetap Tepat Waktu)</div>
                </div>
            </div>

            <div class="kpi-card cyan">
                <div class="kpi-top">
                    <div class="kpi-label">Toleransi Absen Pulang</div>
                    <div class="kpi-icon-wrap">
                        <ion-icon name="log-out-outline"></ion-icon>
                    </div>
                </div>
                <div>
                    <div class="kpi-val">-{{ $settings['early_checkout_minutes'] }} Menit</div>
                    <div class="kpi-sub">Sebelum jam pulang jadwal / shift</div>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="error-list-container mb-4">
                <div class="error-title">Periksa input berikut:</div>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ── Form Pengaturan Terpusat ── --}}
        <div class="form-card-container form-card-wide">
            <form method="POST" action="{{ route('admin.pengaturan-presensi.update') }}">
                @csrf
                @method('PUT')

                {{-- Bagian 1: Presensi Masuk --}}
                <div class="p-4 bg-card-alt rounded-xl border-base mb-4">
                    <div class="d-flex items-center justify-between flex-wrap gap-2 mb-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-primary d-flex items-center gap-1.5">
                            <ion-icon name="enter-outline" class="text-base"></ion-icon>
                            <span>1. Standar Waktu Presensi Masuk (Tutor, Murid &amp; Magang)</span>
                        </div>
                        <span class="app-badge badge-status-aktif">Berlaku Semua Peran</span>
                    </div>

                    <div class="form-grid-responsive">
                        {{-- Batas Awal Buka Presensi Masuk --}}
                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">
                                Batas Awal Buka Presensi Masuk (Menit Sebelum Jadwal) <span class="text-danger">*</span>
                            </label>
                            <input type="number" min="0" max="240" name="earliest_minutes" id="inputEarliestMinutes"
                                value="{{ old('earliest_minutes', $settings['earliest_minutes']) }}"
                                oninput="updateSimulation()"
                                class="profileInput @error('earliest_minutes') border-danger @enderror" required>
                            <span class="field-help-text">
                                Berapa <strong>menit sebelum jam masuk</strong> presensi mulai dibuka (untuk kunci presensi mandiri Murid, evaluasi Tutor, dan Shift Magang).
                            </span>
                        </div>

                        {{-- Toleransi Keterlambatan Masuk --}}
                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">
                                Toleransi Keterlambatan Masuk (Menit Setelah Jadwal) <span class="text-danger">*</span>
                            </label>
                            <input type="number" min="0" max="240" name="tolerance_minutes" id="inputToleranceMinutes"
                                value="{{ old('tolerance_minutes', $settings['tolerance_minutes']) }}"
                                oninput="updateSimulation()"
                                class="profileInput @error('tolerance_minutes') border-danger @enderror" required>
                            <span class="field-help-text">
                                Berapa <strong>menit setelah jam masuk</strong> kehadiran masih tercatat sebagai <strong>Tepat Waktu</strong> sebelum dihitung Terlambat.
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Bagian 2: Presensi Pulang --}}
                <div class="p-4 bg-card-alt rounded-xl border-base mb-4">
                    <div class="d-flex items-center justify-between flex-wrap gap-2 mb-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-primary d-flex items-center gap-1.5">
                            <ion-icon name="exit-outline" class="text-base"></ion-icon>
                            <span>2. Standar Waktu Presensi Pulang (Menit Sebelum Jam Selesai)</span>
                        </div>
                        <span class="app-badge badge-layanan-komunitas">Tutor &amp; Magang</span>
                    </div>

                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">
                            Batas Awal Buka Presensi Pulang (Menit Sebelum Jam Selesai) <span class="text-danger">*</span>
                        </label>
                        <input type="number" min="0" max="240" name="early_checkout_minutes" id="inputEarlyCheckoutMinutes"
                            value="{{ old('early_checkout_minutes', $settings['early_checkout_minutes']) }}"
                            oninput="updateSimulation()"
                            class="profileInput @error('early_checkout_minutes') border-danger @enderror" required>
                        <span class="field-help-text">
                            Berapa <strong>menit sebelum jam selesai jadwal/shift</strong> tombol Presensi Pulang dibuka (Contoh: Jika diatur <strong>30 menit</strong> sebelum jam selesai, maka untuk sesi <strong>09:00 - 11:00 WIB</strong>, presensi pulang dibuka mulai pukul <strong>10:30 WIB</strong>). Berlaku seragam untuk <strong>Tutor</strong> dan <strong>Mahasiswa Magang</strong>.
                        </span>
                    </div>
                </div>

                {{-- Bagian 3: Kebijakan Gating Jadwal Murid & Catatan --}}
                <div class="form-grid-responsive mb-3">
                    <div class="form-field-wrapper">
                        <label class="checkbox-toggle-card">
                            <input type="checkbox" name="strict_schedule_gating" value="1"
                                {{ old('strict_schedule_gating', $settings['strict_schedule_gating']) ? 'checked' : '' }}>
                            <div>
                                <div class="font-bold text-dark text-sm">Kunci Presensi Mandiri Murid Sesuai Jadwal KBM</div>
                                <div class="field-help-text m-0">
                                    Jika diaktifkan, murid hanya dapat melakukan presensi mandiri pada hari dan jam sesi KBM yang terjadwal.
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Catatan Kebijakan (Opsional)</label>
                        <input type="text" name="keterangan"
                            value="{{ old('keterangan', $record?->keterangan) }}"
                            placeholder="Contoh: Sesuai SK Operasional Semester Ganjil..."
                            class="profileInput">
                        @if($record && $record->updated_at)
                            <span class="field-help-text">
                                Terakhir diperbarui: {{ $record->updated_at->translatedFormat('d M Y, H:i') }} WIB
                                @if($record->updatedByUser)
                                    oleh <strong>{{ $record->updatedByUser->nama_lengkap ?? $record->updatedByUser->name }}</strong>
                                @endif
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Simulasi Interaktif Real-time --}}
                <div class="p-4 rounded-xl border-base mb-4" style="background: rgba(11, 94, 215, 0.04); border: 1px dashed rgba(11, 94, 215, 0.28);">
                    <div class="text-xs font-bold text-primary uppercase tracking-wider mb-2 d-flex items-center gap-1.5">
                        <ion-icon name="sparkles-outline"></ion-icon>
                        <span>Simulasi Penerapan Otomatis (Contoh Sesi / Jadwal 09:00 WIB - 11:00 WIB)</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-2.5 rounded-lg bg-card border-base">
                            <div class="text-muted font-semibold">Jam Buka Absen Masuk</div>
                            <div class="text-dark font-extrabold text-sm mt-0.5" id="simOpenIn">08:30 WIB</div>
                        </div>
                        <div class="p-2.5 rounded-lg bg-card border-base">
                            <div class="text-muted font-semibold">Batas Akhir Tepat Waktu</div>
                            <div class="text-warning font-extrabold text-sm mt-0.5" id="simLateIn">09:30 WIB</div>
                        </div>
                        <div class="p-2.5 rounded-lg bg-card border-base">
                            <div class="text-muted font-semibold">Jam Buka Absen Pulang</div>
                            <div class="text-success font-extrabold text-sm mt-0.5" id="simOpenOut">10:50 WIB</div>
                        </div>
                    </div>
                </div>

                <div class="form-action-footer">
                    <button type="submit" class="profileBtnPrimary">
                        <ion-icon name="save-outline"></ion-icon> Simpan &amp; Standarisasikan Waktu Presensi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function formatMinutesToTime(totalMinutes) {
            let mins = ((totalMinutes % 1440) + 1440) % 1440;
            const h = String(Math.floor(mins / 60)).padStart(2, '0');
            const m = String(mins % 60).padStart(2, '0');
            return h + ':' + m + ' WIB';
        }

        function updateSimulation() {
            const earliest = parseInt(document.getElementById('inputEarliestMinutes')?.value || '0', 10);
            const tolerance = parseInt(document.getElementById('inputToleranceMinutes')?.value || '0', 10);
            const earlyOut = parseInt(document.getElementById('inputEarlyCheckoutMinutes')?.value || '0', 10);

            const baseIn = 9 * 60;   // 09:00
            const baseOut = 11 * 60; // 11:00

            document.getElementById('simOpenIn').textContent = formatMinutesToTime(baseIn - earliest);
            document.getElementById('simLateIn').textContent = formatMinutesToTime(baseIn + tolerance);
            document.getElementById('simOpenOut').textContent = formatMinutesToTime(baseOut - earlyOut);
        }

        document.addEventListener('DOMContentLoaded', updateSimulation);
    </script>
@endsection
