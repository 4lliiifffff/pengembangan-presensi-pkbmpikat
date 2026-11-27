<?php

namespace Tests\Unit;

use App\Models\JenjangPaket;
use App\Models\KategoriTutorial;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\PresensiLembur;
use App\Models\Tutor;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollMultiRoleEngineTest extends TestCase
{
    use RefreshDatabase;

    protected PayrollService $payrollService;

    protected User $adminUser;

    protected User $kepsekUser;

    protected User $tutorUser;

    protected Tutor $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->payrollService = app(PayrollService::class);

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'nama_lengkap' => 'Admin Dewi',
            'honor_harian' => 25000,
        ]);

        $this->kepsekUser = User::factory()->create([
            'role' => 'kepala_sekolah',
            'nama_lengkap' => 'Kepsek Hendra',
            'honor_harian' => 25000,
        ]);

        $this->tutorUser = User::factory()->create([
            'role' => 'tutor',
            'nama_lengkap' => 'Tutor Maya',
        ]);

        $this->tutor = Tutor::create([
            'user_id' => $this->tutorUser->id,
            'nik' => '3273010101900002',
            'nama_lengkap' => 'Tutor Maya',
            'email' => 'maya@pkbmpikat.com',
            'no_hp' => '081234567890',
        ]);
    }

    public function test_calculate_pegawai_payroll_multiplies_valid_attendance_days_by_daily_rate(): void
    {
        // 3 Hari hadir kerja sah admin di bulan November 2026
        PresensiKaryawan::create([
            'user_id' => $this->adminUser->id,
            'tgl_presensi' => '2026-11-02',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '16:00:00',
            'status' => 'hadir',
        ]);
        PresensiKaryawan::create([
            'user_id' => $this->adminUser->id,
            'tgl_presensi' => '2026-11-03',
            'jam_mulai' => '08:05:00',
            'jam_selesai' => '16:00:00',
            'status' => 'hadir',
        ]);
        PresensiKaryawan::create([
            'user_id' => $this->adminUser->id,
            'tgl_presensi' => '2026-11-04',
            'jam_mulai' => '07:55:00',
            'jam_selesai' => '16:00:00',
            'status' => 'hadir',
        ]);
        // 1 Hari izin sakit (tidak boleh dihitung dapat honor kehadiran)
        PresensiKaryawan::create([
            'user_id' => $this->adminUser->id,
            'tgl_presensi' => '2026-11-05',
            'status' => 'sakit',
        ]);

        // 1 Sesi rapat lembur disetujui (Rp 50.000)
        PresensiLembur::create([
            'user_id' => $this->adminUser->id,
            'tgl_presensi' => '2026-11-10',
            'nominal_honor_sesi' => 50000,
            'status_verifikasi' => 'disetujui',
            'catatan_kegiatan' => 'Rapat Pleno Yayasan',
        ]);

        $payroll = $this->payrollService->calculatePegawaiPayroll($this->adminUser, 11, 2026);

        $this->assertEquals(3, $payroll['total_hari_hadir']);
        $this->assertEquals(25000, $payroll['tarif_harian']);
        $this->assertEquals(75000, $payroll['subtotal_kehadiran']); // 3 x 25.000
        $this->assertEquals(50000, $payroll['subtotal_lembur']);
        $this->assertEquals(125000, $payroll['total_honor_bersih']);
        $this->assertCount(1, $payroll['lembur_items']);
    }

    public function test_calculate_tutor_payroll_includes_kbm_and_approved_lembur(): void
    {
        $kategoriKbm = KategoriTutorial::create([
            'nama_kategori' => 'Tutorial Reguler Komunitas',
            'jenis_layanan' => 'komunitas',
            'durasi_jam' => 1.5,
            'nominal_honor' => 75000,
            'is_abk' => false,
            'is_gabungan' => false,
            'is_flat_pertemuan' => false,
            'urutan' => 1,
            'is_aktif' => true,
        ]);

        $jenjang = JenjangPaket::create([
            'kode' => 'paket_a',
            'nama_jenjang' => 'Paket A',
            'urutan' => 1,
            'is_aktif' => true,
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas 6 SD',
            'jenjang_paket' => 'paket_a',
            'jenjang_paket_id' => $jenjang->id,
        ]);

        $murid = Murid::create([
            'no_absen' => 'MRD-001',
            'nama_murid' => 'Budi Siswa',
            'nama_wali' => 'Wali Budi',
            'no_hp' => '081234567891',
            'kelas_id' => $kelas->id,
            'is_abk' => false,
            'status_siswa' => 'aktif',
        ]);

        // 1 Sesi Mengajar KBM (Rp 75.000)
        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $murid->id,
            'kategori_tutorial_id' => $kategoriKbm->id,
            'tgl_presensi' => '2026-11-05',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'status' => 'hadir',
            'nominal_honor_snapshot' => 75000,
        ]);

        // 1 Sesi Rapat Dewan Guru Disetujui (Rp 50.000)
        PresensiLembur::create([
            'user_id' => $this->tutorUser->id,
            'tgl_presensi' => '2026-11-12',
            'nominal_honor_sesi' => 50000,
            'status_verifikasi' => 'disetujui',
            'catatan_kegiatan' => 'Rapat Dewan Guru & Kurikulum',
        ]);

        $payroll = $this->payrollService->calculateTutorPayroll($this->tutor, 11, 2026);

        $this->assertEquals(75000, $payroll['total_honorarium_kbm']);
        $this->assertEquals(50000, $payroll['total_honorarium_lembur']);
        $this->assertEquals(125000, $payroll['total_honorarium_bersih']);
        $this->assertCount(1, $payroll['lembur_items']);
    }

    public function test_generate_draft_period_saves_multi_role_payroll_items(): void
    {
        // Hadir 1 hari untuk Admin
        PresensiKaryawan::create([
            'user_id' => $this->adminUser->id,
            'tgl_presensi' => '2026-11-02',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '16:00:00',
            'status' => 'hadir',
        ]);

        $period = $this->payrollService->generateDraftPeriod(11, 2026, $this->adminUser->id);

        $this->assertEquals('2026-11', $period->periode_bulan);

        // Harus ada item kehadiran_harian untuk Admin
        $this->assertDatabaseHas('payroll_items', [
            'period_id' => $period->id,
            'user_id' => $this->adminUser->id,
            'jenis_item' => 'kehadiran_harian',
            'nominal' => 25000,
        ]);
    }
}
