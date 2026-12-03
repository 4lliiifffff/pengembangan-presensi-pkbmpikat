<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Slip Gaji Pegawai - {{ $user->nama_lengkap ?? $user->name }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 12px;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #0b5ed7;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .header h2 {
            margin: 0;
            font-size: 18px;
            color: #0b5ed7;
            text-transform: uppercase;
        }

        .header p {
            margin: 2px 0 0;
            font-size: 11px;
            color: #64748b;
        }

        .title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 16px;
            text-decoration: underline;
        }

        .info-table {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 4px 0;
            vertical-align: top;
        }

        .section-header {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin: 16px 0 8px;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .table-data th {
            background: #f1f5f9;
            color: #334155;
            font-weight: bold;
            padding: 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }

        .table-data td {
            padding: 8px;
            border: 1px solid #cbd5e1;
        }

        .total-box {
            background: #ecfdf5;
            border: 1px solid #10b981;
            padding: 12px;
            border-radius: 6px;
            text-align: right;
            margin-bottom: 30px;
        }

        .total-box .amount {
            font-size: 18px;
            font-weight: bold;
            color: #047857;
        }

        .signature-table {
            width: 100%;
            margin-top: 40px;
        }

        .signature-table td {
            text-align: center;
            vertical-align: top;
            width: 50%;
        }

        .signature-space {
            height: 60px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h2>PKBM PIKAT</h2>
        <p>Pusat Kegiatan Belajar Masyarakat Pikat • Sistem Presensi &amp; Payroll Digital</p>
        <p>Alamat: {{ $brandAddress ?? 'Bandung, Jawa Barat' }} • Sistem Informasi Manajemen Presensi Terpadu</p>
    </div>

    <div class="title">SLIP HONORARIUM KEHADIRAN &amp; LEMBUR PEGAWAI</div>

    <table class="info-table">
        <tr>
            <td style="width: 15%;"><strong>Nama Pegawai</strong></td>
            <td style="width: 35%;">: {{ $user->nama_lengkap ?? $user->name }}</td>
            <td style="width: 15%;"><strong>Periode</strong></td>
            <td style="width: 35%;">: {{ \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y') }}</td>
        </tr>
        <tr>
            <td><strong>Jabatan / Peran</strong></td>
            <td>: {{ $payroll['role_label'] }}</td>
            <td><strong>Tgl Cetak</strong></td>
            <td>: {{ $tanggalCetak->translatedFormat('d F Y H:i') }} WIB</td>
        </tr>
    </table>

    {{-- 1. Rincian Kehadiran Harian --}}
    <div class="section-header">1. Rincian Honor Kehadiran Harian (Presensi Masuk &amp; Pulang)</div>
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 40%;">Deskripsi Komponen</th>
                <th style="width: 20%; text-align: center;">Jumlah Hari Hadir</th>
                <th style="width: 20%; text-align: right;">Tarif per Hari</th>
                <th style="width: 20%; text-align: right;">Subtotal Honor</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Presensi Kerja Operasional Harian</strong> (Status Hadir Sah)</td>
                <td style="text-align: center; font-weight: bold;">{{ $payroll['total_hari_hadir'] }} Hari</td>
                <td style="text-align: right;">Rp. {{ number_format($payroll['honor_harian_rate'], 0, ',', '.') }}</td>
                <td style="text-align: right; font-weight: bold; color: #065f46;">{{ $payroll['formatted_subtotal_kehadiran'] }}</td>
            </tr>
        </tbody>
    </table>

    {{-- 2. Rincian Lembur & Rapat --}}
    <div class="section-header">2. Rincian Honor Lembur, Rapat, &amp; Kegiatan Tambahan</div>
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 20%;">Tanggal</th>
                <th style="width: 35%;">Kategori &amp; Nama Kegiatan</th>
                <th style="width: 20%; text-align: center;">Waktu / Jam</th>
                <th style="width: 20%; text-align: right;">Honor Sesi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payroll['lembur_items'] as $idx => $lembur)
                @php
                    $lmbTgl = is_array($lembur) ? ($lembur['tgl_presensi'] ?? '') : $lembur->tgl_presensi;
                    $lmbJudul = is_array($lembur) ? ($lembur['judul_kegiatan'] ?? ($lembur['catatan'] ?? 'Lembur')) : ($lembur->kegiatanLembur?->judul_kegiatan ?? ($lembur->catatan_kegiatan ?? 'Lembur'));
                    $lmbKategori = is_array($lembur) ? ($lembur['kategori_nama'] ?? 'Kegiatan Tambahan') : ($lembur->kegiatanLembur?->kategoriLembur?->nama_kategori ?? 'Kegiatan Tambahan');
                    $lmbJam = is_array($lembur) ? ($lembur['jam'] ?? '1 Sesi') : (substr($lembur->jam_masuk, 0, 5) . ($lembur->jam_keluar ? ' - ' . substr($lembur->jam_keluar, 0, 5) : ''));
                    $lmbNominal = is_array($lembur) ? ($lembur['nominal'] ?? 0) : ($lembur->nominal_honor_sesi ?? 0);
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>{{ $lmbTgl ? \Carbon\Carbon::parse($lmbTgl)->translatedFormat('d M Y') : '-' }}</td>
                    <td>
                        <strong>{{ $lmbJudul }}</strong><br>
                        <span style="font-size: 10px; color: #64748b;">{{ $lmbKategori }}</span>
                    </td>
                    <td style="text-align: center;">
                        {{ $lmbJam }}
                    </td>
                    <td style="text-align: right; font-weight: bold; color: #065f46;">
                        Rp. {{ number_format($lmbNominal, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #94a3b8;">Tidak ada data sesi lembur atau rapat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f8fafc; font-weight: bold;">
                <td colspan="4" style="text-align: right;">Subtotal Honor Lembur &amp; Rapat:</td>
                <td style="text-align: right; color: #065f46;">{{ $payroll['formatted_subtotal_lembur'] }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Total Box --}}
    <div class="total-box">
        <div style="font-size: 11px; color: #475569; margin-bottom: 4px;">
            Subtotal Kehadiran: <strong>{{ $payroll['formatted_subtotal_kehadiran'] }}</strong> | 
            Subtotal Lembur/Rapat: <strong>{{ $payroll['formatted_subtotal_lembur'] }}</strong>
        </div>
        <span style="font-size: 13px; font-weight: bold; color: #065f46;">TOTAL TAKE HOME PAY (HONORARIUM BERSIH):</span><br>
        <span class="amount">{{ $payroll['formatted_total_honor_bersih'] }}</span>
    </div>

    {{-- Signatures --}}
    <table class="signature-table">
        <tr>
            <td>
                Penerima,
                <div class="signature-space"></div>
                <strong>({{ $user->nama_lengkap ?? $user->name }})</strong><br>
                <span>{{ $payroll['role_label'] }}</span>
            </td>
            <td>
                {{ $brandCity ?? 'Bandung' }}, {{ $tanggalCetak->translatedFormat('d F Y') }}<br>
                Kepala Sekolah PKBM Pikat,
                <div class="signature-space"></div>
                <strong>( Kepala Sekolah )</strong>
            </td>
        </tr>
    </table>
</body>

</html>
