<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tutor\Concerns\ResolvesTutor;
use App\Models\PayrollPeriod;
use App\Services\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TutorPayrollController extends Controller
{
    use ResolvesTutor;

    public function __construct(protected PayrollService $payrollService) {}

    /**
     * Tampilkan slip gaji digital tutor yang sedang login (hanya nominal untuk periode published).
     */
    public function index(Request $request)
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Profil tutor belum terhubung ke akun ini.');
        }

        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now()->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now()->year)));
        $startDate = Carbon::createFromDate($tahun, $bulan, 1);

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        $isPublished = $period && $period->status === PayrollPeriod::STATUS_PUBLISHED;

        if ($isPublished) {
            $payroll = $this->payrollService->buildTutorPayrollFromLockedPeriod($tutor, $bulan, $tahun, $period);
        } else {
            $payroll = [
                'tutor' => $tutor,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'periode_label' => $startDate->translatedFormat('F Y'),
                'total_sesi_hadir' => 0,
                'total_izin_sakit' => 0,
                'total_jam' => 0.0,
                'total_honor' => 0.0,
                'formatted_total_honor' => 'Belum diverifikasi',
                'murid_summary' => [],
                'siswa_summary' => [],
                'session_rows' => [],
            ];
        }

        $tahunOptions = range(Carbon::now()->year, Carbon::now()->year - 3);

        return view('tutor.payroll', compact('payroll', 'period', 'isPublished', 'bulan', 'tahun', 'tahunOptions'));
    }

    /**
     * Unduh Slip Gaji PDF mandiri oleh tutor (hanya untuk periode yang telah dipublikasikan).
     */
    public function exportPdf(Request $request)
    {
        $tutor = $this->resolveTutor();
        if (! $tutor) {
            return redirect()->route('tutor.dashboard')->with('warning', 'Profil tutor belum terhubung ke akun ini.');
        }

        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::now()->month)));
        $tahun = max(2020, min(2100, (int) $request->get('tahun', Carbon::now()->year)));

        $period = $this->payrollService->findPeriod($bulan, $tahun);
        if (! $period || $period->status !== PayrollPeriod::STATUS_PUBLISHED) {
            return redirect()->route('tutor.payroll.index', ['bulan' => $bulan, 'tahun' => $tahun])
                ->with('warning', 'Slip gaji periode ini belum diverifikasi dan belum diterbitkan.');
        }

        $payroll = $this->payrollService->buildTutorPayrollFromLockedPeriod($tutor, $bulan, $tahun, $period);
        $tanggalCetak = Carbon::now('Asia/Jakarta');

        $pdf = Pdf::loadView('admin.payroll.slip_pdf', compact('payroll', 'tutor', 'tanggalCetak'))
            ->setPaper('a4', 'portrait');

        $filename = 'Slip_Gaji_'.str_replace(' ', '_', $tutor->nama_lengkap).'_'.$tahun.'_'.sprintf('%02d', $bulan).'.pdf';

        return $pdf->download($filename);
    }
}
