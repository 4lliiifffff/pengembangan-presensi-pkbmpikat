@extends('layouts.presensi')

@section('title', 'Pengajuan Izin & Sakit Magang')

@php
    $user = auth()->user();
    $displayName = (string) (($user->nama_lengkap ?? $user->name) ?? 'Peserta Magang');
@endphp

@push('topbar')
    @include('layouts.components.navigasi_atas', [
        'titleName' => 'Pengajuan Izin & Sakit',
        'subTitle' => $displayName . ' • Izin Digital Magang',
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
                    <div class="laporanHeaderLabel">PERIZINAN DIGITAL MAGANG</div>
                    <h1 class="laporanHeaderTitle">Pengajuan Izin &amp; Sakit</h1>
                    <div class="laporanHeaderSub">Formulir izin ketidakhadiran &amp; riwayat persetujuan PKL</div>
                    <p class="laporanHeaderDesc">Kirim permohonan izin/sakit dengan lampiran surat keterangan untuk ditinjau
                        oleh Pembina / Administrator. Pengajuan yang disetujui otomatis dicatat pada rekap kehadiran magang.</p>
                </div>
                <div class="laporanHeaderActions">
                    <div class="badgeDate">
                        <ion-icon name="calendar-outline"></ion-icon>
                        <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Ringkasan Status ── --}}
        <div class="izinSummaryRow">
            <div class="izinSummaryChip chip-total">
                <ion-icon name="documents-outline"></ion-icon>
                <span class="chipValue">{{ $ringkasan['total'] }}</span>
                <span class="chipLabel">Total</span>
            </div>
            <div class="izinSummaryChip chip-pending">
                <ion-icon name="time-outline"></ion-icon>
                <span class="chipValue">{{ $ringkasan['pending'] }}</span>
                <span class="chipLabel">Menunggu</span>
            </div>
            <div class="izinSummaryChip chip-approved">
                <ion-icon name="checkmark-circle-outline"></ion-icon>
                <span class="chipValue">{{ $ringkasan['disetujui'] }}</span>
                <span class="chipLabel">Disetujui</span>
            </div>
            <div class="izinSummaryChip chip-rejected">
                <ion-icon name="close-circle-outline"></ion-icon>
                <span class="chipValue">{{ $ringkasan['ditolak'] }}</span>
                <span class="chipLabel">Ditolak</span>
            </div>
        </div>

        {{-- ── Tabs ── --}}
        <div class="tabBar">
            <button type="button" class="tabBtn active" id="tabForm" onclick="switchTabIzin('form', this)">
                <ion-icon name="add-circle-outline"></ion-icon>
                <span>Ajukan Izin</span>
            </button>
            <button type="button" class="tabBtn" id="tabRiwayat" onclick="switchTabIzin('riwayat', this)">
                <ion-icon name="time-outline"></ion-icon>
                <span>Riwayat ({{ $ringkasan['total'] }})</span>
            </button>
        </div>

        {{-- ═══════════════════ PANEL FORM ═══════════════════ --}}
        <div class="tabPanel active" id="panelForm">

            @if($todayPresensi && in_array($todayPresensi->status, ['izin', 'sakit'], true))
                <div class="izinInfoBox">
                    <ion-icon name="information-circle-outline"></ion-icon>
                    <div>
                        <strong>Hari ini Anda tercatat {{ strtoupper($todayPresensi->status) }}.</strong>
                        Presensi kehadiran hari ini tidak perlu dilakukan, namun Anda tetap dapat mengajukan izin/sakit
                        untuk tanggal lain.
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="errorBox">
                    <div class="d-flex items-center gap-1 mb-1">
                        <ion-icon name="alert-circle-outline" class="icon-md"></ion-icon>
                        <strong>Terdapat kesalahan pada input Anda:</strong>
                    </div>
                    <ul>
                        @foreach($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="izinFormCard">
                <form action="{{ route('magang.pengajuan-izin.store') }}" method="POST" enctype="multipart/form-data"
                    class="d-flex flex-col gap-4">
                    @csrf

                    <div class="formGroup">
                        <label class="formLabel" for="jenis">
                            Jenis Pengajuan <span class="req">*</span>
                        </label>
                        <select name="jenis" id="jenis" class="formControl" required>
                            <option value="izin" {{ old('jenis') == 'izin' ? 'selected' : '' }}>Izin (Keperluan Pribadi /
                                Mendesak)</option>
                            <option value="sakit" {{ old('jenis') == 'sakit' ? 'selected' : '' }}>Sakit (Kondisi Kesehatan /
                                Surat Dokter)</option>
                        </select>
                    </div>

                    <div class="dateInputRow">
                        <div class="formGroup">
                            <label class="formLabel" for="tgl_mulai">
                                Tanggal Mulai <span class="req">*</span>
                            </label>
                            <input type="date" name="tgl_mulai" id="tgl_mulai" class="formControl"
                                value="{{ old('tgl_mulai', date('Y-m-d')) }}" required>
                        </div>

                        <div class="formGroup">
                            <label class="formLabel" for="tgl_selesai">
                                Tanggal Selesai <span class="req">*</span>
                            </label>
                            <input type="date" name="tgl_selesai" id="tgl_selesai" class="formControl"
                                value="{{ old('tgl_selesai', date('Y-m-d')) }}" required>
                        </div>
                    </div>

                    <div class="formGroup">
                        <label class="formLabel" for="alasan">
                            Alasan / Keterangan Lengkap <span class="req">*</span>
                        </label>
                        <textarea name="alasan" id="alasan" class="formControl input--no-resize" rows="3"
                            placeholder="Tuliskan alasan izin atau kondisi sakit secara jelas (minimal 10 karakter)..."
                            required>{{ old('alasan') }}</textarea>
                    </div>

                    <div class="formGroup">
                        <label class="formLabel" for="dokumen_surat">
                            Unggah Dokumen / Surat Bukti <span class="text-xs text-muted font-semibold">(Opsional)</span>
                        </label>
                        <div class="fileUploadBox">
                            <input type="file" name="dokumen_surat" id="dokumen_surat" accept=".pdf,.jpg,.jpeg,.png"
                                onchange="handleFileSelected(this, 'izinDocFeedbackMagang')">
                            <div class="fileUploadIcon">
                                <ion-icon name="document-attach-outline"></ion-icon>
                            </div>
                            <div class="fileUploadText">Pilih atau seret berkas surat bukti</div>
                            <div class="fileUploadSubtext">
                                <span class="fileUploadInfoPill"><ion-icon name="document-text-outline"></ion-icon> PDF, JPG, PNG</span>
                                <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 2 MB</span>
                            </div>
                        </div>
                        <div id="izinDocFeedbackMagang" class="fileUploadFeedback"></div>
                    </div>

                    <button type="submit" class="submitBtn mt-1">
                        <ion-icon name="send-outline"></ion-icon>
                        <span>Kirim Pengajuan Izin</span>
                    </button>
                </form>
            </div>

        </div>

        {{-- ═══════════════════ PANEL RIWAYAT ═══════════════════ --}}
        <div class="tabPanel" id="panelRiwayat">

            @if($riwayat->isEmpty())
                <div class="emptyLL">
                    <ion-icon name="folder-open-outline"></ion-icon>
                    <p class="m-0 font-bold">Belum ada riwayat pengajuan izin/sakit.</p>
                    <button type="button" onclick="switchTabIzin('form', document.getElementById('tabForm'))"
                        class="btnOutline mt-2">
                        <span>Buat Pengajuan Baru</span>
                    </button>
                </div>
            @else
                <div class="izinList">
                    @foreach($riwayat as $r)
                        <div class="izinCard">
                            <div class="izinCardHeader">
                                <div>
                                    <span class="pill {{ $r->jenis === 'sakit' ? 'sakit' : 'izin' }}">
                                        {{ strtoupper($r->jenis_label) }}
                                    </span>
                                    <div class="izinDateTitle">
                                        <ion-icon name="calendar-outline" class="text-primary"></ion-icon>
                                        <span>
                                            {{ \Carbon\Carbon::parse($r->tgl_mulai)->translatedFormat('d M Y') }}
                                            @if($r->tgl_mulai !== $r->tgl_selesai)
                                                - {{ \Carbon\Carbon::parse($r->tgl_selesai)->translatedFormat('d M Y') }}
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                <div class="text-right d-flex flex-col items-end gap-1">
                                    @if($r->status === 'pending')
                                        <span class="pill pending">MENUNGGU</span>
                                        <form action="{{ route('magang.pengajuan-izin.destroy', $r->id) }}" method="POST"
                                            data-confirm="Apakah Anda yakin ingin membatalkan pengajuan ini?"
                                            data-confirm-title="Batalkan Pengajuan" data-confirm-type="danger"
                                            data-confirm-btn="Ya, Batalkan">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="deleteBtn" title="Batalkan Pengajuan">
                                                <ion-icon name="trash-outline"></ion-icon>
                                                <span>Batalkan</span>
                                            </button>
                                        </form>
                                    @elseif($r->status === 'disetujui')
                                        <span class="pill hadir">DISETUJUI</span>
                                    @else
                                        <span class="pill alpha">DITOLAK</span>
                                    @endif
                                </div>
                            </div>

                            <div class="izinAlasan">
                                <div class="text-xs font-extrabold text-uppercase text-muted mb-1 letter-spacing-sm">
                                    Alasan / Keterangan:
                                </div>
                                {{ $r->alasan }}
                            </div>

                            @if($r->dokumen_url)
                                <div class="mt-2">
                                    <a href="{{ $r->dokumen_url }}" target="_blank" class="btn-dokumen-lampiran">
                                        <ion-icon name="document-attach-outline"></ion-icon>
                                        <span>Lihat Dokumen Lampiran</span>
                                    </a>
                                </div>
                            @endif

                            @if($r->catatan_verifikasi)
                                <div class="izinCatatan">
                                    <strong class="text-primary">Catatan Verifikasi:</strong> {{ $r->catatan_verifikasi }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

        </div>
    </div>

    <style>
        .izinSummaryRow {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }

        .izinSummaryChip {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid var(--border-color, #e5e7eb);
            background: var(--card-bg, #ffffff);
            font-size: 13px;
            font-weight: 600;
            min-width: 0;
        }

        .izinSummaryChip ion-icon {
            font-size: 20px;
            flex-shrink: 0;
        }

        .izinSummaryChip .chipValue {
            font-size: 18px;
            font-weight: 800;
            line-height: 1;
        }

        .izinSummaryChip .chipLabel {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
            opacity: .75;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .izinSummaryChip.chip-total { color: #334155; }
        .izinSummaryChip.chip-pending { color: #b45309; }
        .izinSummaryChip.chip-approved { color: #047857; }
        .izinSummaryChip.chip-rejected { color: #b91c1c; }

        .izinInfoBox {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            margin-bottom: 14px;
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.5;
            background: rgba(37, 99, 235, .08);
            border: 1px solid rgba(37, 99, 235, .25);
            border-left: 4px solid #2563eb;
            color: #1e3a8a;
        }

        .izinInfoBox ion-icon {
            font-size: 22px;
            flex-shrink: 0;
            color: #2563eb;
        }

        @media (max-width: 640px) {
            .izinSummaryRow {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .izinSummaryChip {
                padding: 10px 12px;
                gap: 6px;
            }

            .izinSummaryChip .chipValue {
                font-size: 16px;
            }

            .izinSummaryChip .chipLabel {
                font-size: 10px;
            }
        }
    </style>

    <script>
        function switchTabIzin(tab, btn) {
            document.querySelectorAll('.tabBtn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tabPanel').forEach(p => p.classList.remove('active'));

            if (btn) {
                btn.classList.add('active');
            }

            const panel = tab === 'form' ? document.getElementById('panelForm') : document.getElementById('panelRiwayat');
            if (panel) {
                panel.classList.add('active');
            }
        }
    </script>

@endsection
