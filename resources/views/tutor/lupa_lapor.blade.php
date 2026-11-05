@extends('layouts.presensi')

@section('title', 'Lupa Lapor')

@php
    $user = auth()->user();
    $displayName = (string) (($user->nama_lengkap ?? $user->name) ?? 'Tutor');
    $initial = strtoupper(substr($displayName, 0, 1));
@endphp

@push('topbar')
    @include('layouts.components.navigasi_atas', [
        'titleName' => 'Pengajuan Lupa Lapor',
        'subTitle' => $displayName . ' • Presensi',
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
                    <div class="laporanHeaderLabel">KOREKSI ABSENSI SESI</div>
                    <h1 class="laporanHeaderTitle">Pengajuan Lupa Lapor</h1>
                    <div class="laporanHeaderSub">Koreksi data jam masuk atau jam selesai sesi mengajar</div>
                    <p class="laporanHeaderDesc">Ajukan permohonan lupa absen dengan menyertakan alasan dan bukti foto untuk
                        disetujui Kepala Sekolah.</p>
                </div>
                <div class="laporanHeaderActions">
                    <div class="badgeDate">
                        <ion-icon name="calendar-outline"></ion-icon>
                        <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Tabs ── --}}
        <div class="tabBar">
            <button class="tabBtn active" id="tabForm" onclick="switchTab('form', this)">
                <ion-icon name="add-circle-outline" class="text-lg align-middle"></ion-icon>
                Ajukan
            </button>
            <button class="tabBtn" id="tabRiwayat" onclick="switchTab('riwayat', this)">
                <ion-icon name="time-outline" class="text-lg align-middle"></ion-icon>
                Riwayat ({{ $riwayat->count() }})
            </button>
        </div>

        {{-- ═══════════════════ PANEL FORM ═══════════════════ --}}
        <div class="tabPanel active" id="panelForm">

            @if($errors->any())
                <div class="errorBox mt-3">
                    <ul>
                        @foreach($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(request('tanggal') || request('siswa_id'))
                <div class="p-3 mb-3 rounded-xl border border-blue bg-blue-subtle text-xs d-flex items-start gap-2"
                    style="background: rgba(37,99,235,0.08); border: 1px solid rgba(37,99,235,0.25); color: #1d4ed8;">
                    <ion-icon name="information-circle-outline"
                        style="font-size: 20px; flex-shrink: 0; margin-top: 1px;"></ion-icon>
                    <div>
                        <strong>Pemberitahuan:</strong> Formulir telah diisi otomatis berdasarkan sesi mengajar Anda yang belum
                        melakukan checkout pada
                        <strong>{{ request('tanggal') ? \Carbon\Carbon::parse(request('tanggal'))->translatedFormat('l, d F Y') : 'sesi sebelumnya' }}</strong>.
                        Silakan lengkapi jam selesai dan alasan sebelum mengirim ke Kepala Sekolah.
                    </div>
                </div>
            @endif

            @php
                $unclosedList = $unclosedPastPresensis ?? collect();
                $latestUnclosed = $unclosedList->first();
                $autoSiswaId = request('siswa_id', $latestUnclosed?->murid_id ?? ($latestUnclosed?->siswa_id ?? ''));
                $autoTanggal = request('tanggal', $latestUnclosed?->tgl_presensi ?? now()->toDateString());
                $autoJamMulai = request('jam_mulai', $latestUnclosed ? substr((string) $latestUnclosed->jam_mulai, 0, 5) : '');
                $selectedSiswaId = old('siswa_id', $autoSiswaId);
                $selectedTanggal = old('tanggal', $autoTanggal);
                $selectedJamMulai = old('jam_mulai', $autoJamMulai);
                $isPrefilled = (bool) (request('tanggal') || ($latestUnclosed && !old('tanggal')));
                $unclosedMuridNama = $latestUnclosed ? ($latestUnclosed->murid->nama_murid ?? ($latestUnclosed->siswa->nama_siswa ?? 'Murid')) : '';
            @endphp

            @if($isPrefilled && $selectedTanggal && $selectedJamMulai)
                <div class="p-3 mb-3 rounded-xl border border-blue bg-blue-subtle text-xs d-flex items-start gap-2.5"
                    style="background: rgba(37,99,235,0.08); border: 1px solid rgba(37,99,235,0.28); color: #1e40af; border-left: 4px solid #2563eb;">
                    <ion-icon name="information-circle-outline" style="font-size: 22px; flex-shrink: 0; margin-top: 1px; color: #2563eb;"></ion-icon>
                    <div>
                        <div class="font-extrabold text-sm mb-0.5" style="color: #1e3a8a;">Data Presensi KBM Dimuat Otomatis</div>
                        <div>
                            Formulir telah diisi otomatis berdasarkan sesi KBM Anda
                            @if($unclosedMuridNama) bersama <strong>{{ $unclosedMuridNama }}</strong> @endif
                            pada <strong>{{ \Carbon\Carbon::parse($selectedTanggal)->translatedFormat('l, d F Y') }}</strong>
                            (Mulai: <strong>{{ $selectedJamMulai }} WIB</strong>).
                            Silakan lengkapi jam selesai dan alasan sebelum mengirim ke Kepala Sekolah.
                        </div>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('tutor.lupa-lapor.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="llFormSection">
                    <div class="llFormTitle">Data Pengajuan</div>

                    <div class="llFormCard">
                        {{-- Murid --}}
                        <div>
                            <div class="fieldLabel">Murid <span class="req">*</span></div>
                            <select name="siswa_id" class="input searchable-select" data-searchable="true" data-placeholder="Cari & Pilih Murid..." required>
                                <option value="">- Cari / Pilih Murid -</option>
                                @foreach($siswaList as $siswa)
                                    @php
                                        $labelNama = $siswa->nama_murid ?? ($siswa->nama_siswa ?? 'Murid #' . $siswa->id);
                                        $labelKelas = $siswa->relKelas?->nama_kelas;
                                        $labelAbk = $siswa->is_abk ? ' [ABK]' : '';
                                        $labelLengkap = $labelNama . ($labelKelas ? ' • ' . $labelKelas : '') . $labelAbk;
                                    @endphp
                                    <option value="{{ $siswa->id }}" {{ (string) $selectedSiswaId === (string) $siswa->id ? 'selected' : '' }}>
                                        {{ $labelLengkap }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Tanggal --}}
                        <div>
                            <div class="fieldLabel">Tanggal <span class="req">*</span></div>
                            <input type="date" name="tanggal" class="input"
                                value="{{ $selectedTanggal }}"
                                max="{{ now()->toDateString() }}" required>
                        </div>

                        {{-- Jam --}}
                        <div class="inputRow">
                            <div>
                                <div class="fieldLabel">Jam Mulai <span class="req">*</span></div>
                                <input type="time" name="jam_mulai" class="input"
                                    value="{{ $selectedJamMulai }}" required>
                            </div>
                            <div>
                                <div class="fieldLabel">Jam Selesai <span class="req">*</span></div>
                                <input type="time" name="jam_selesai" class="input" value="{{ old('jam_selesai') }}"
                                    required>
                            </div>
                        </div>

                        {{-- Alasan --}}
                        <div>
                            <div class="fieldLabel">Alasan / Keterangan <span class="req">*</span></div>
                            <textarea name="alasan" class="input" placeholder="Jelaskan alasan lupa lapor..."
                                required>{{ old('alasan') }}</textarea>
                        </div>

                        {{-- Foto Bukti (Opsional) --}}
                        <div>
                            <label class="fieldLabel" for="fotoBuktiTutorInput">
                                Foto Bukti / Dokumen Pendukung <span class="text-muted text-xs font-semibold">(Opsional)</span>
                            </label>
                            <div class="fileUploadBox">
                                <input type="file" name="foto_bukti" id="fotoBuktiTutorInput" accept="image/jpeg,image/png,image/jpg"
                                    onchange="handleFileSelected(this, 'tutorFotoBuktiFeedback', 3)">
                                <div class="fileUploadIcon">
                                    <ion-icon name="camera-outline"></ion-icon>
                                </div>
                                <div class="fileUploadText">Pilih atau seret foto bukti sesi mengajar</div>
                                <div class="fileUploadSubtext">
                                    <span class="fileUploadInfoPill"><ion-icon name="image-outline"></ion-icon> JPG, PNG</span>
                                    <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 3 MB</span>
                                </div>
                            </div>
                            <div id="tutorFotoBuktiFeedback" class="fileUploadFeedback"></div>
                            <div class="text-xs text-muted mt-1.5">Dapat melampirkan foto sesi kegiatan belajar, jurnal mengajar, atau logbook.</div>
                        </div>
                    </div>

                    <button type="submit" class="submitBtn" id="btnSubmitLupa">
                        <ion-icon name="send-outline"></ion-icon>
                        Kirim Pengajuan
                    </button>
                </div>
            </form>

            <div class="h-spacer-110"></div>
        </div>

        {{-- ═══════════════════ PANEL RIWAYAT ═══════════════════ --}}
        <div class="tabPanel" id="panelRiwayat">

            @if($riwayat->count() > 0)
                <div class="llList">
                    @foreach($riwayat as $item)
                        @php
                            $tgl = \Carbon\Carbon::parse($item->tanggal)->locale('id')->translatedFormat('l, d F Y');
                            $jMulai = substr((string) $item->jam_mulai, 0, 5);
                            $jSelesai = substr((string) $item->jam_selesai, 0, 5);
                        @endphp
                        <div class="llCard">
                            <div class="llCardHead">
                                <div>
                                    <div class="llDate">{{ $tgl }}</div>
                                    <div class="llSiswa">
                                        <ion-icon name="person-outline" class="text-xs align-middle"></ion-icon>
                                        {{ $item->murid->nama_murid ?? ($item->siswa->nama_siswa ?? 'Murid #' . $item->siswa_id) }}
                                    </div>
                                </div>
                                <div class="d-flex flex-col items-end gap-1">
                                    @if(($item->status ?? 'pending') === 'disetujui')
                                        <span class="badgeStatus disetujui">
                                            <ion-icon name="checkmark-circle-outline" class="align-middle"></ion-icon> Disetujui
                                        </span>
                                    @elseif(($item->status ?? 'pending') === 'ditolak')
                                        <span class="badgeStatus ditolak">
                                            <ion-icon name="close-circle-outline" class="align-middle"></ion-icon> Ditolak
                                        </span>
                                    @else
                                        <span class="badgeStatus pending">
                                            <ion-icon name="time-outline" class="align-middle"></ion-icon> Menunggu
                                        </span>
                                    @endif
                                    <div class="llJam">{{ $jMulai }} – {{ $jSelesai }}</div>
                                    @if(($item->status ?? 'pending') === 'pending')
                                        <form method="POST" action="{{ route('tutor.lupa-lapor.destroy', $item->id) }}"
                                            data-confirm="Apakah Anda yakin ingin menghapus pengajuan lupa lapor ini?"
                                            data-confirm-title="Hapus Pengajuan" data-confirm-type="danger"
                                            data-confirm-btn="Ya, Hapus">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="deleteBtn">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <div class="llAlasanLabel">Alasan / Keterangan</div>
                            <div class="llAlasan">{{ $item->alasan }}</div>

                            @if($item->foto_bukti)
                                <div class="mt-2">
                                    <a href="{{ $item->foto_bukti_url }}" target="_blank" class="btn-dokumen-lampiran" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 11.5px; border-radius: 8px; font-weight: 600; text-decoration: none;">
                                        <ion-icon name="image-outline"></ion-icon>
                                        <span>Lihat Lampiran Foto Bukti</span>
                                    </a>
                                </div>
                            @endif

                            @if($item->catatan_kepsek)
                                <div class="llAlasanLabel mt-1 text-primary">Catatan Kepala Sekolah</div>
                                <div class="llAlasan font-italic text-dark">{{ $item->catatan_kepsek }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="emptyLL">
                    <ion-icon name="document-text-outline"></ion-icon>
                    Belum ada riwayat pengajuan lupa lapor.
                </div>
            @endif

            <div class="h-spacer-110"></div>
        </div>
    </div>

    <script>
        function switchTab(panel, btn) {
            document.querySelectorAll('.tabPanel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tabBtn').forEach(b => b.classList.remove('active'));
            document.getElementById('panel' + panel.charAt(0).toUpperCase() + panel.slice(1)).classList.add('active');
            btn.classList.add('active');
        }

        // Jika ada error validasi, otomatis open tab Form
        @if($errors->any())
            document.getElementById('tabForm').click();
        @endif
    </script>

@endsection