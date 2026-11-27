<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PayrollBulkTarifTemplateExport;
use App\Exports\PayrollRekapExport;
use App\Http\Controllers\Controller;
use App\Imports\PayrollBulkTarifImport;
use App\Models\PayrollPeriod;
use App\Models\Tutor;
use App\Models\User;
use App\Services\PayrollService;
use App\Services\WebPushService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class PayrollController extends Controller
{
    public function __construct(protected PayrollService $payrollService) {}

    /**
     * Tampilkan Rekapitulasi Payroll & Anggaran Penggajian Sekolah.
     */
    public function index(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $summary = $this->payrollService->generatePayrollSummary($bulan, $tahun);
        $period = $summary['period'] ?? null;
        $tahunOptions = range(Carbon::now('Asia/Jakarta')->year, Carbon::now('Asia/Jakarta')->year - 3);

        return view('admin.payroll.index', compact('summary', 'period', 'bulan', 'tahun', 'tahunOptions'));
    }

    /**
     * Buat atau perbarui Draft Periode Payroll beserta item snapshot-nya.
     */
    public function generateDraft(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->input('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->input('tahun', Carbon::now('Asia/Jakarta')->year)));

        try {
            $period = $this->payrollService->generateDraftPeriod($bulan, $tahun, (int) Auth::id());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.payroll.index', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('success', "Draft periode payroll {$period->periode_bulan} berhasil dibuat.");
    }

    /**
     * Admin memverifikasi periode payroll (draft/review -> terverifikasi).
     */
    public function verifyPeriod(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->input('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->input('tahun', Carbon::now('Asia/Jakarta')->year)));

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        if (! $period) {
            return redirect()->back()->with('error', 'Draft periode payroll belum dibuat untuk bulan ini.');
        }

        try {
            $period = $this->payrollService->verifyPeriod($period, (int) Auth::id());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.payroll.index', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('success', "Periode payroll {$period->periode_bulan} berhasil diverifikasi dan siap disetujui Kepala Sekolah.");
    }

    /**
     * Kepala Sekolah menyetujui & mengunci periode payroll (terverifikasi -> locked).
     */
    public function lockPeriod(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->input('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->input('tahun', Carbon::now('Asia/Jakarta')->year)));

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        if (! $period) {
            return redirect()->back()->with('error', 'Periode payroll belum ditemukan.');
        }

        try {
            $period = $this->payrollService->lockPeriod($period, (int) Auth::id());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $routePrefix = Auth::user()?->role === 'kepala_sekolah' ? 'kepsek' : 'admin';

        return redirect()->route($routePrefix.'.payroll.index', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('success', "Periode payroll {$period->periode_bulan} telah disetujui dan dikunci (locked).");
    }

    /**
     * Admin mempublikasikan periode payroll yang sudah disetujui Kepala Sekolah (locked -> published).
     */
    public function publishPeriod(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->input('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->input('tahun', Carbon::now('Asia/Jakarta')->year)));

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        if (! $period) {
            return redirect()->back()->with('error', 'Periode payroll belum ditemukan.');
        }

        try {
            $period = $this->payrollService->publishPeriod($period, (int) Auth::id());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.payroll.index', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('success', "Periode payroll {$period->periode_bulan} resmi dipublikasikan. Slip gaji tutor kini dapat diakses.");
    }

    /**
     * Prosedur pencatatan koreksi resmi untuk periode payroll yang sudah locked/published.
     */
    public function recordCorrection(Request $request)
    {
        $validated = $request->validate([
            'bulan' => 'required|integer|min:1|max:12',
            'tahun' => 'required|integer|min:2020|max:2100',
            'tutor_id' => 'required|exists:tutor,id',
            'alasan' => 'required|string|max:500',
            'selisih_nominal' => 'nullable|numeric',
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];
        $period = $this->payrollService->findPeriod($bulan, $tahun);

        if (! $period) {
            return redirect()->back()->with('error', 'Periode payroll belum ditemukan.');
        }

        $this->payrollService->recordCorrectionNote(
            $period,
            (int) Auth::id(),
            (int) $validated['tutor_id'],
            (string) $validated['alasan'],
            (float) ($validated['selisih_nominal'] ?? 0)
        );

        return redirect()->back()->with('success', 'Catatan koreksi payroll berhasil direkam dalam log audit periode.');
    }

    /**
     * Tampilkan detail rincian Slip Gaji Tutor per siswa.
     */
    public function show(int $tutorId, Request $request)
    {
        $tutor = Tutor::findOrFail($tutorId);
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        $payroll = $this->payrollService->getTutorPayrollForPeriod($tutor, $bulan, $tahun, $period);

        return view('admin.payroll.show', compact('payroll', 'period', 'tutor', 'bulan', 'tahun'));
    }

    /**
     * Ekspor Slip Gaji Individual Tutor ke format PDF.
     */
    public function exportSlipPdf(int $tutorId, Request $request)
    {
        $tutor = Tutor::findOrFail($tutorId);
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $payroll = $this->payrollService->getTutorPayrollForPeriod($tutor, $bulan, $tahun);
        $tanggalCetak = Carbon::now('Asia/Jakarta');

        $pdf = Pdf::loadView('admin.payroll.slip_pdf', compact('payroll', 'tutor', 'tanggalCetak'))
            ->setPaper('a4', 'portrait');

        $filename = 'Slip_Gaji_'.str_replace(' ', '_', $tutor->nama_lengkap).'_'.$tahun.'_'.sprintf('%02d', $bulan).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Ekspor Slip Gaji Pegawai (Admin / Kepala Sekolah) ke format PDF.
     */
    public function exportSlipPegawaiPdf(int $userId, Request $request)
    {
        $user = User::whereIn('role', ['admin', 'kepala_sekolah'])->findOrFail($userId);
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        $payroll = $this->payrollService->getPegawaiPayrollForPeriod($user, $bulan, $tahun, $period);
        $tanggalCetak = Carbon::now('Asia/Jakarta');

        $pdf = Pdf::loadView('admin.payroll.slip_pegawai_pdf', compact('payroll', 'user', 'tanggalCetak', 'bulan', 'tahun'))
            ->setPaper('a4', 'portrait');

        $filename = 'Slip_Gaji_Pegawai_'.str_replace(' ', '_', $user->nama_lengkap ?? $user->name).'_'.$tahun.'_'.sprintf('%02d', $bulan).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Ekspor data presensi mengajar tutor ke format JSON rekonsiliasi untuk SIMPIKAT.
     */
    public function exportSimpikatJson(int $tutorId, Request $request)
    {
        $tutor = Tutor::findOrFail($tutorId);
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $payload = $this->payrollService->formatForSimpikat($tutor, $bulan, $tahun);
        $filename = 'SIMPIKAT_Presensi_'.str_replace(' ', '_', $tutor->nama_lengkap).'_'.$tahun.'_'.sprintf('%02d', $bulan).'.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Ekspor data presensi mengajar tutor ke format CSV rekonsiliasi untuk SIMPIKAT.
     */
    public function exportSimpikatCsv(int $tutorId, Request $request)
    {
        $tutor = Tutor::findOrFail($tutorId);
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $payload = $this->payrollService->formatForSimpikat($tutor, $bulan, $tahun);
        $filename = 'SIMPIKAT_Presensi_'.str_replace(' ', '_', $tutor->nama_lengkap).'_'.$tahun.'_'.sprintf('%02d', $bulan).'.csv';

        $callback = function () use ($payload) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'tanggal',
                'jenis',
                'durasi_menit',
                'is_abk',
                'jumlah_rombel',
                'keterangan',
                'nominal_honor',
                'kategori_nama',
            ]);

            foreach ($payload['data'] as $row) {
                fputcsv($handle, [
                    $row['tanggal'],
                    $row['jenis'],
                    $row['durasi_menit'],
                    $row['is_abk'] ? '1' : '0',
                    $row['jumlah_rombel'],
                    $row['keterangan'],
                    $row['nominal_honor'],
                    $row['kategori_nama'],
                ]);
            }

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor rekapitulasi honor kehadiran & lembur seluruh pegawai ke format JSON untuk pencatatan kas SIMPIKAT.
     */
    public function exportPegawaiSimpikatJson(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $payload = $this->payrollService->formatPegawaiForSimpikat($bulan, $tahun);
        $filename = 'SIMPIKAT_Kas_Pegawai_'.$tahun.'_'.sprintf('%02d', $bulan).'.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Ekspor rekapitulasi honor kehadiran & lembur seluruh pegawai ke format CSV untuk pencatatan kas SIMPIKAT.
     */
    public function exportPegawaiSimpikatCsv(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $payload = $this->payrollService->formatPegawaiForSimpikat($bulan, $tahun);
        $filename = 'SIMPIKAT_Kas_Pegawai_'.$tahun.'_'.sprintf('%02d', $bulan).'.csv';

        $callback = function () use ($payload) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'user_id',
                'nama',
                'email',
                'role',
                'role_label',
                'hari_hadir',
                'tarif_harian',
                'subtotal_kehadiran',
                'sesi_lembur',
                'subtotal_lembur',
                'total_honor',
            ]);

            foreach ($payload['data'] as $row) {
                fputcsv($handle, [
                    $row['user_id'],
                    $row['nama'],
                    $row['email'],
                    $row['role'],
                    $row['role_label'],
                    $row['hari_hadir'],
                    $row['tarif_harian'],
                    $row['subtotal_kehadiran'],
                    $row['sesi_lembur'],
                    $row['subtotal_lembur'],
                    $row['total_honor'],
                ]);
            }
            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor Laporan Rekapitulasi Anggaran Penggajian Sekolah ke format PDF.
     */
    public function exportRekapPdf(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $summary = $this->payrollService->generatePayrollSummary($bulan, $tahun);
        $tanggalCetak = Carbon::now('Asia/Jakarta');

        $pdf = Pdf::loadView('admin.payroll.rekap_pdf', compact('summary', 'tanggalCetak'))
            ->setPaper('a4', 'landscape');

        $filename = 'Rekap_Anggaran_Payroll_'.$tahun.'_'.sprintf('%02d', $bulan).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Ekspor Laporan Rekapitulasi Anggaran Penggajian Sekolah ke format Excel (.xlsx).
     */
    public function exportRekapExcel(Request $request)
    {
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));

        $summary = $this->payrollService->generatePayrollSummary($bulan, $tahun);

        return Excel::download(
            new PayrollRekapExport($summary),
            'Rekap_Anggaran_Payroll_'.$tahun.'_'.sprintf('%02d', $bulan).'.xlsx'
        );
    }

    /**
     * Unduh template pembaruan massal tarif siswa ke format Excel (.xlsx).
     */
    public function downloadTarifTemplate()
    {
        return Excel::download(
            new PayrollBulkTarifTemplateExport,
            'Template_Pembaruan_Tarif_Honor_Siswa_PKBM_Pikat.xlsx'
        );
    }

    /**
     * Impor pembaruan massal tarif honor mengajar siswa dari spreadsheet.
     */
    public function importBulkTarif(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file_excel.required' => 'Silakan pilih berkas spreadsheet Excel/CSV terlebih dahulu.',
            'file_excel.mimes' => 'Format berkas harus berekstensi .xlsx, .xls, atau .csv.',
            'file_excel.max' => 'Ukuran berkas maksimal adalah 5MB.',
        ]);

        $import = new PayrollBulkTarifImport;
        Excel::import($import, $request->file('file_excel'));

        return redirect()->back()->with(
            'success',
            "Pembaruan tarif siswa berhasil diproses: {$import->updatedCount} tarif siswa diperbarui, {$import->skippedCount} data dilewati."
        );
    }

    /**
     * Kirim broadcast notifikasi pengumuman slip gaji ke semua Tutor aktif (hanya untuk periode published).
     */
    public function broadcastNotifikasi(Request $request, WebPushService $webPushService)
    {
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now('Asia/Jakarta')->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now('Asia/Jakarta')->year)));
        $namaBulan = Carbon::create()->month($bulan)->locale('id')->isoFormat('MMMM');

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        if (! $period || $period->status !== PayrollPeriod::STATUS_PUBLISHED) {
            return redirect()->back()->with(
                'error',
                "Broadcast notifikasi slip gaji ditolak: Periode {$namaBulan} {$tahun} belum berstatus diterbitkan (published)."
            );
        }

        $sentCount = $webPushService->sendToAllTutors([
            'title' => '💰 Slip Gaji & Honor Diterbitkan',
            'body' => "Slip gaji dan rekap honor mengajar periode {$namaBulan} {$tahun} telah diterbitkan. Silakan periksa di menu Profil/Payroll Anda.",
            'url' => route('tutor.payroll.index'),
        ]);

        return redirect()->back()->with(
            'success',
            "Notifikasi pengumuman payroll periode {$namaBulan} {$tahun} berhasil dikirim ke {$sentCount} perangkat tutor."
        );
    }
}
