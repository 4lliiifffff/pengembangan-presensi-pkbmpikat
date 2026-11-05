@extends('layouts.presensi')

@section('title', 'Lupa Lapor Magang')

@php
    $user = auth()->user();
    $displayName = (string) (($user->nama_lengkap ?? $user->name) ?? 'Peserta Magang');
    $initial = strtoupper(substr($displayName, 0, 1));
@endphp

@push('topbar')
    @include('layouts.components.navigasi_atas', [
        'titleName' => 'Pengajuan Lupa Lapor',
        'subTitle' => $displayName . ' • Magang',
        'dashRoute' => route('magang.dashboard'),
        'backRoute' => route('magang.dashboard'),
    ])
@endpush

@section('content')

    <div class="pengajuanPage">
        {{-- ── Header Card ── --}}
        <div class="laporanHeader">
            <div class="laporanHeaderCard">
                <div class="laporanHeaderInfo">
                    <div class="laporanHeaderLabel">KOREKSI PRESENSI MAGANG</div>
                    <h1 class="laporanHeaderTitle">Pengajuan Lupa Lapor</h1>
                    <div class="laporanHeaderSub">Koreksi data jam masuk atau jam selesai presensi piket magang</div>
                    <p class="laporanHeaderDesc">Ajukan permohonan kehadiran retroaktif jika terlewat presensi pulang (checkout) dengan menyertakan alasan untuk disahkan Pembina / Administrator.</p>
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
                Ajukan Permohonan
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

            @if(session('success'))
                <div class="p-3 mb-3 rounded-xl border border-success bg-success-light text-success text-xs d-flex items-center gap-2">
                    <ion-icon name="checkmark-circle-outline" class="text-lg flex-shrink-0"></ion-icon>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @php
                $latestUnclosed = $unclosedPastPresensis->first();
                $autoTanggal = request('tanggal', $latestUnclosed?->tgl_presensi ?? now()->toDateString());
                $autoJamMulai = request('jam_mulai', $latestUnclosed ? substr((string) $latestUnclosed->jam_mulai, 0, 5) : '');
                $selectedTanggal = old('tanggal', $autoTanggal);
                $selectedJamMulai = old('jam_mulai', $autoJamMulai);
                $isPrefilled = (bool) (request('tanggal') || ($latestUnclosed && !old('tanggal')));
            @endphp

            @if($isPrefilled && $selectedTanggal && $selectedJamMulai)
                <div class="p-3 mb-3 rounded-xl border border-blue bg-blue-subtle text-xs d-flex items-start gap-2.5"
                    style="background: rgba(37,99,235,0.08); border: 1px solid rgba(37,99,235,0.28); color: #1e40af; border-left: 4px solid #2563eb;">
                    <ion-icon name="information-circle-outline" style="font-size: 22px; flex-shrink: 0; margin-top: 1px; color: #2563eb;"></ion-icon>
                    <div>
                        <div class="font-extrabold text-sm mb-0.5" style="color: #1e3a8a;">Data Presensi Terlewat Dimuat Otomatis</div>
                        <div>
                            Formulir telah diisi otomatis berdasarkan presensi piket Anda pada
                            <strong>{{ \Carbon\Carbon::parse($selectedTanggal)->translatedFormat('l, d F Y') }}</strong> (Masuk: <strong>{{ $selectedJamMulai }} WIB</strong>).
                            Silakan lengkapi jam selesai pulang dan alasan sebelum mengirim ke Admin.
                        </div>
                    </div>
                </div>
            @endif

            {{-- Rekomendasi Presensi Lampau Lainnya jika Ada Lebih Dari 1 --}}
            @if($unclosedPastPresensis->count() > 1)
                <div class="p-3 mb-3 rounded-xl border-base bg-card-alt text-xs">
                    <div class="d-flex items-center gap-1.5 font-bold text-amber-700 mb-2">
                        <ion-icon name="alert-circle-outline" class="text-base text-warning"></ion-icon>
                        <span>Sesi Terlewat Lainnya (Total: {{ $unclosedPastPresensis->count() }} sesi):</span>
                    </div>
                    <div class="d-flex flex-col gap-2">
                        @foreach($unclosedPastPresensis as $up)
                            @php
                                $upTgl = \Carbon\Carbon::parse($up->tgl_presensi)->translatedFormat('l, d F Y');
                                $upMasuk = substr((string) $up->jam_mulai, 0, 5);
                                $isCurrent = ($up->tgl_presensi === $selectedTanggal);
                            @endphp
                            <div class="d-flex items-center justify-between gap-2 p-2 rounded-lg border {{ $isCurrent ? 'border-primary bg-blue-50' : 'border-border bg-card' }}">
                                <div>
                                    <div class="font-bold text-dark">{{ $upTgl }} {{ $isCurrent ? '(Sedang Dipilih)' : '' }}</div>
                                    <div class="text-muted text-xs">Masuk Pukul: {{ $upMasuk }} WIB (Belum Pulang)</div>
                                </div>
                                @if(!$isCurrent)
                                    <button type="button"
                                        onclick="isiCepatForm('{{ $up->tgl_presensi }}', '{{ $upMasuk }}')"
                                        class="profileBtnPrimary btn-action-info text-xs py-1 px-2.5 h-auto min-h-0 rounded-md">
                                        Pilih Sesi Ini
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('magang.lupa-lapor.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="llFormSection">
                    <div class="llFormTitle">Data Presensi Magang</div>

                    <div class="llFormCard">
                        {{-- Tanggal --}}
                        <div>
                            <div class="fieldLabel">Tanggal Presensi <span class="req">*</span></div>
                            <input type="date" name="tanggal" id="fieldTanggal" class="input"
                                value="{{ $selectedTanggal }}"
                                max="{{ now()->toDateString() }}" required>
                        </div>

                        {{-- Jam --}}
                        <div class="inputRow">
                            <div>
                                <div class="fieldLabel">Jam Masuk <span class="req">*</span></div>
                                <input type="time" name="jam_mulai" id="fieldJamMulai" class="input"
                                    value="{{ $selectedJamMulai }}" required>
                            </div>
                            <div>
                                <div class="fieldLabel">Jam Pulang <span class="req">*</span></div>
                                <input type="time" name="jam_selesai" id="fieldJamSelesai" class="input"
                                    value="{{ old('jam_selesai', '17:00') }}" required>
                            </div>
                        </div>

                        {{-- Alasan --}}
                        <div>
                            <div class="fieldLabel">Alasan / Kendala Lupa Checkout <span class="req">*</span></div>
                            <textarea name="alasan" class="input" placeholder="Jelaskan alasan terlewat presensi pulang (contoh: kendala baterai habis, sinyal jaringan, atau keperluan mendesak lembaga)..."
                                required rows="3">{{ old('alasan') }}</textarea>
                            <div class="text-xs text-muted mt-1">Minimal 10 karakter penjelasan faktual.</div>
                        </div>

                        {{-- Foto Bukti (Opsional) --}}
                        <div>
                            <label class="fieldLabel" for="fotoBuktiInput">
                                Foto Bukti / Dokumen Pendukung <span class="text-muted text-xs font-semibold">(Opsional)</span>
                            </label>
                            <div class="fileUploadBox">
                                <input type="file" name="foto_bukti" id="fotoBuktiInput" accept="image/jpeg,image/png,image/jpg"
                                    onchange="handleFileSelected(this, 'fotoBuktiFeedback', 3)">
                                <div class="fileUploadIcon">
                                    <ion-icon name="camera-outline"></ion-icon>
                                </div>
                                <div class="fileUploadText">Pilih atau seret foto bukti aktivitas / logbook</div>
                                <div class="fileUploadSubtext">
                                    <span class="fileUploadInfoPill"><ion-icon name="image-outline"></ion-icon> JPG, PNG</span>
                                    <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 3 MB</span>
                                </div>
                            </div>
                            <div id="fotoBuktiFeedback" class="fileUploadFeedback"></div>
                            <div class="text-xs text-muted mt-1.5">Dapat melampirkan foto aktivitas magang, presensi fisik, atau dokumentasi tugas harian.</div>
                        </div>
                    </div>

                    <button type="submit" class="submitBtn" id="btnSubmitLupa">
                        <ion-icon name="send-outline"></ion-icon>
                        Kirim Pengajuan ke Pembina / Admin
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
                                        <ion-icon name="time-outline" class="text-xs align-middle"></ion-icon>
                                        Piket Magang ({{ $jMulai }} &ndash; {{ $jSelesai }} WIB)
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
                                    @if(($item->status ?? 'pending') === 'pending')
                                        <form method="POST" action="{{ route('magang.lupa-lapor.destroy', $item->id) }}"
                                            data-confirm="Batalkan permohonan lupa lapor ini?"
                                            data-confirm-title="Batalkan Pengajuan" data-confirm-type="danger"
                                            data-confirm-btn="Ya, Batalkan">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="deleteBtn">Batalkan</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <div class="llAlasanLabel">Alasan Pengajuan</div>
                            <div class="llAlasan">{{ $item->alasan }}</div>

                            @if($item->foto_bukti)
                                <div class="mt-2">
                                    <a href="{{ $item->foto_bukti_url }}" target="_blank" class="btn-dokumen-lampiran" style="height: 32px; min-height: 32px; padding: 0 10px; font-size: 11px; border-radius: 8px;">
                                        <ion-icon name="image-outline"></ion-icon>
                                        <span>Lihat Lampiran Foto Bukti</span>
                                    </a>
                                </div>
                            @endif

                            @if($item->catatan_kepsek)
                                <div class="llAlasanLabel mt-2 text-primary">Tanggapan Verifikator / Admin</div>
                                <div class="llAlasan font-italic text-dark">{{ $item->catatan_kepsek }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="emptyLL">
                    <ion-icon name="document-text-outline"></ion-icon>
                    Belum ada riwayat pengajuan lupa lapor magang.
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

        function isiCepatForm(tanggal, jamMulai) {
            document.getElementById('fieldTanggal').value = tanggal;
            document.getElementById('fieldJamMulai').value = jamMulai;
            document.getElementById('fieldJamSelesai').focus();
        }

        @if($errors->any())
            document.getElementById('tabForm').click();
        @endif
    </script>

@endsection

