@extends('layouts.admin')

@section('title', 'Edit Shift Kerja Magang - Admin')

@section('content')

    <div class="laporanPageWrapper">
        {{-- ── Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">EDIT MASTER DATA</div>
                    <h1 class="laporanHeaderTitle">Edit Shift Kerja Magang</h1>
                    <div class="laporanHeaderSub">Perbarui jam masuk, jam pulang, dan toleransi keterlambatan piket mahasiswa magang/PKL</div>
                </div>
                <div class="laporanHeaderActions">
                    <a href="{{ route('admin.jadwal-kerja.index') }}" class="btnOutline">
                        <ion-icon name="arrow-back-outline"></ion-icon> Kembali
                    </a>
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

        {{-- ── Form Card ── --}}
        <div class="form-card-container form-card-wide">
            <form method="POST" action="{{ route('admin.jadwal-kerja.update', $jadwalKerja) }}">
                @csrf
                @method('PUT')

                <div class="form-grid-responsive">
                    {{-- Nama Shift --}}
                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Nama Shift Magang <span class="text-danger">*</span></label>
                        <input type="text" name="nama_shift" id="inputNamaShift"
                            value="{{ old('nama_shift', $jadwalKerja->nama_shift) }}"
                            placeholder="Contoh: Shift Reguler Magang (09:00 - 15:00)"
                            class="profileInput @error('nama_shift') border-danger @enderror" required>
                        <span class="field-help-text">Nama shift yang akan tampil pada sistem presensi magang.</span>
                    </div>

                    {{-- Kode Shift --}}
                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Kode Shift Unik <span class="text-danger">*</span></label>
                        <input type="text" name="kode_shift" id="inputKodeShift"
                            value="{{ old('kode_shift', $jadwalKerja->kode_shift) }}"
                            placeholder="Contoh: magang_pagi"
                            class="profileInput @error('kode_shift') border-danger @enderror" required>
                        <span class="field-help-text">Hanya huruf kecil, angka, dash (-), dan underscore (_).</span>
                    </div>
                </div>

                {{-- Jam Kerja & Durasi Card --}}
                <div class="p-3 bg-card-alt rounded-xl border-base my-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-muted mb-3">
                        <ion-icon name="time-outline"></ion-icon> Waktu Operasional &amp; Durasi Piket
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Jam Masuk (WIB) <span class="text-danger">*</span></label>
                            <input type="time" name="jam_masuk" id="inputJamMasuk"
                                value="{{ old('jam_masuk', substr((string) $jadwalKerja->jam_masuk, 0, 5)) }}"
                                onchange="calculateDuration()"
                                class="profileInput @error('jam_masuk') border-danger @enderror" required>
                        </div>

                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Jam Pulang (WIB) <span class="text-danger">*</span></label>
                            <input type="time" name="jam_pulang" id="inputJamPulang"
                                value="{{ old('jam_pulang', substr((string) $jadwalKerja->jam_pulang, 0, 5)) }}"
                                onchange="calculateDuration()"
                                class="profileInput @error('jam_pulang') border-danger @enderror" required>
                        </div>

                        <div class="form-field-wrapper">
                            <label class="filterFieldLabel">Durasi Piket (Jam)</label>
                            <input type="number" step="0.25" min="0.5" max="24" name="durasi_jam" id="inputDurasiJam"
                                value="{{ old('durasi_jam', $jadwalKerja->durasi_jam) }}" class="profileInput">
                            <span class="field-help-text" id="durasiHint">Dihitung otomatis dari selisih waktu.</span>
                        </div>
                    </div>
                </div>

                {{-- Info Toleransi Terstandarisasi --}}
                <div class="p-3 bg-card-alt rounded-xl border-base mb-4 d-flex items-center justify-between flex-wrap gap-2">
                    <div class="text-xs text-muted">
                        <strong class="text-dark">Standar Toleransi Waktu Sistem:</strong>
                        Buka absen <strong>-{{ $policy['earliest_minutes'] ?? 30 }} menit</strong> sebelum jam masuk &bull;
                        Toleransi terlambat <strong>+{{ $policy['tolerance_minutes'] ?? 30 }} menit</strong> &bull;
                        Buka pulang <strong>-{{ $policy['early_checkout_minutes'] ?? 10 }} menit</strong> sebelum jam pulang.
                    </div>
                    <a href="{{ route('admin.pengaturan-presensi.index') }}" class="text-xs font-bold text-primary hover:underline">
                        <ion-icon name="options-outline"></ion-icon> Ubah di Pengaturan Waktu Presensi
                    </a>
                </div>

                <div class="form-grid-responsive">
                    {{-- Urutan --}}
                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Urutan Tampilan</label>
                        <input type="number" min="0" name="urutan" value="{{ old('urutan', $jadwalKerja->urutan) }}"
                            class="profileInput" placeholder="0">
                        <span class="field-help-text">Urutan prioritas saat ditampilkan di daftar.</span>
                    </div>

                    {{-- Status Aktif Switch --}}
                    <div class="form-field-wrapper flex-col justify-end">
                        <label class="checkbox-toggle-card">
                            <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $jadwalKerja->is_aktif) ? 'checked' : '' }}>
                            <div>
                                <div class="font-bold text-dark text-sm">Status Shift Aktif</div>
                                <div class="field-help-text m-0">Shift ini dapat langsung dipilih saat presensi masuk magang.</div>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Keterangan --}}
                <div class="form-field-wrapper mt-3">
                    <label class="filterFieldLabel">Keterangan / Catatan Kebijakan (Opsional)</label>
                    <textarea name="keterangan" rows="3"
                        placeholder="Tambahkan catatan aturan kebijakan shift magang jika diperlukan..."
                        class="profileInput">{{ old('keterangan', $jadwalKerja->keterangan) }}</textarea>
                </div>

                <div class="form-action-footer">
                    <a href="{{ route('admin.jadwal-kerja.index') }}" class="btnOutline">
                        <ion-icon name="arrow-back-outline"></ion-icon> Batal
                    </a>
                    <button type="submit" class="profileBtnPrimary">
                        <ion-icon name="checkmark-circle-outline"></ion-icon> Simpan Perubahan Shift
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function calculateDuration() {
            const masuk = document.getElementById('inputJamMasuk').value;
            const pulang = document.getElementById('inputJamPulang').value;
            const durasiInput = document.getElementById('inputDurasiJam');

            if (masuk && pulang) {
                const [h1, m1] = masuk.split(':').map(Number);
                const [h2, m2] = pulang.split(':').map(Number);
                let diff = (h2 * 60 + m2) - (h1 * 60 + m1);
                if (diff < 0) diff += 24 * 60;
                const hours = (diff / 60).toFixed(2);
                durasiInput.value = hours;
                document.getElementById('durasiHint').textContent = 'Dihitung otomatis: ' + hours + ' jam kerja.';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            calculateDuration();
        });
    </script>

@endsection