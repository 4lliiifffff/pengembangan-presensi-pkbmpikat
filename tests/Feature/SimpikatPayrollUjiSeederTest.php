<?php

namespace Tests\Feature;

use App\Models\Tutor;
use App\Services\PayrollService;
use Carbon\Carbon;
use Database\Seeders\SimpikatPayrollUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpikatPayrollUjiSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_generates_accurate_kbm_and_rapat_payload_for_simpikat_and_is_idempotent(): void
    {
        // Jalankan 2x untuk memastikan idempoten (tidak ada duplikasi baris)
        $this->seed(SimpikatPayrollUjiSeeder::class);
        $this->seed(SimpikatPayrollUjiSeeder::class);

        $tutor = Tutor::where('email', 'ahmad.tutor.simpikat@pkbmpikat.sch.id')->firstOrFail();
        $now = Carbon::now('Asia/Jakarta');

        /** @var PayrollService $payrollService */
        $payrollService = app(PayrollService::class);
        $payload = $payrollService->formatForSimpikat($tutor, $now->month, $now->year);

        $this->assertSame('presensi-pikat-v2', $payload['sumber']);
        $this->assertSame(6, $payload['ringkasan']['total_sesi']);
        $this->assertSame(4, $payload['ringkasan']['total_sesi_kbm']);
        $this->assertSame(2, $payload['ringkasan']['total_sesi_lembur']);
        $this->assertEquals(7.5, $payload['ringkasan']['total_jam']);
        $this->assertEquals(350000.0, $payload['ringkasan']['total_honor_kbm']);
        $this->assertEquals(125000.0, $payload['ringkasan']['total_honor_lembur']);
        $this->assertEquals(475000.0, $payload['ringkasan']['total_honor']);
        $this->assertCount(6, $payload['data']);
        $this->assertCount(2, $payload['lembur_data']);
    }
}
