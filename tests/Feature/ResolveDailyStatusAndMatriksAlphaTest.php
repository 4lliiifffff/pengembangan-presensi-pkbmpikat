<?php

namespace Tests\Feature;

use App\Models\JadwalSesi;
use App\Models\JenjangPaket;
use App\Models\Kelas;
use App\Models\LokasiPresensi;
use App\Models\Murid;
use App\Models\PengajuanIzinSakit;
use App\Models\Presensi;
use App\Models\PresensiMandiriMurid;
use App\Models\Tutor;
use App\Models\User;
use App\Services\LaporanPresensiService;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ResolveDailyStatusAndMatriksAlphaTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Tutor $tutor;

    protected Murid $murid;

    protected Kelas $kelas;

    protected LokasiPresensi $lokasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama_lengkap' => 'Admin Test']);
        $tutorUser = User::factory()->create(['role' => 'tutor', 'nama_lengkap' => 'Tutor Test']);

        $this->tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => '3273010101900099',
            'nama_lengkap' => 'Tutor Test',
            'email' => 'tutor.alpha@test.com',
            'no_hp' => '081234567890',
        ]);

        $jenjang = JenjangPaket::create([
            'kode' => 'paket_b',
            'nama_jenjang' => 'Paket B (Setara SMP)',
            'urutan' => 2,
            'is_aktif' => true,
        ]);

        $this->kelas = Kelas::create([
            'nama_kelas' => 'Kelas 8 SMP',
            'jenjang_paket' => 'paket_b',
            'jenjang_paket_id' => $jenjang->id,
        ]);

        $this->murid = Murid::create([
            'no_absen' => 'MURID-ALPHA-01',
            'nama_murid' => 'Murid Test Alpha',
            'nama_wali' => 'Wali Murid Alpha',
            'no_hp' => '081298765432',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
            'status_murid' => 'aktif',
            'is_abk' => false,
        ]);

        $this->lokasi = LokasiPresensi::create([
            'nama_lokasi' => 'Kampus PKBM Pikat',
            'latitude' => -6.9308526,
            'longitude' => 107.6074633,
            'radius_meter' => 100,
            'is_aktif' => true,
        ]);
    }

    public function test_command_marks_past_unattended_scheduled_sessions_as_alpha_idempotently(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 15, 14, 0, 0, 'Asia/Jakarta'));

        // 1. Sesi kemarin yang terlewat tanpa presensi & tanpa izin -> harus jadi alpha
        $pastMissed = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'lokasi_presensi_id' => $this->lokasi->id,
            'tanggal_rencana' => '2026-09-10',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'terjadwal',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        // 2. Sesi hari ini yang sudah lewat jam_pulang_rencana + toleransi (10:00 + 30m < 14:00) -> harus jadi alpha
        $todayOverdue = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'lokasi_presensi_id' => $this->lokasi->id,
            'tanggal_rencana' => '2026-09-15',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'terjadwal',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        // 3. Sesi hari ini yang belum melewati jam_pulang_rencana + toleransi (13:30 + 30m = 14:00) -> tetap belum_presensi
        $todayNotYetOverdue = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'lokasi_presensi_id' => $this->lokasi->id,
            'tanggal_rencana' => '2026-09-15',
            'jam_masuk_rencana' => '12:00:00',
            'jam_pulang_rencana' => '13:30:00',
            'durasi_jam' => 1.5,
            'jenis_sesi' => 'rutin',
            'status' => 'terjadwal',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        // 4. Sesi dibatalkan -> tidak boleh berubah jadi alpha
        $cancelledSesi = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'lokasi_presensi_id' => $this->lokasi->id,
            'tanggal_rencana' => '2026-09-11',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'dibatalkan',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        $this->artisan('presensi:resolve-daily-status')
            ->expectsOutputToContain('2 sesi ditandai alpha')
            ->assertExitCode(0);

        $this->assertEquals('alpha', $pastMissed->fresh()->status_kehadiran_murid);
        $this->assertEquals('alpha', $todayOverdue->fresh()->status_kehadiran_murid);
        $this->assertEquals('belum_presensi', $todayNotYetOverdue->fresh()->status_kehadiran_murid);
        $this->assertEquals('belum_presensi', $cancelledSesi->fresh()->status_kehadiran_murid);

        // Uji idempotensi: eksekusi kedua tidak mengubah ulang sesi yang sudah alpha
        $this->artisan('presensi:resolve-daily-status')
            ->expectsOutputToContain('0 sesi ditandai alpha')
            ->assertExitCode(0);

        Carbon::setTestNow();
    }

    public function test_command_does_not_mark_alpha_when_presensi_or_approved_izin_exists(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 20, 23, 30, 0, 'Asia/Jakarta'));

        // 1. Sesi dengan PresensiMandiriMurid
        $presensiMandiri = PresensiMandiriMurid::create([
            'murid_id' => $this->murid->id,
            'lokasi_presensi_id' => $this->lokasi->id,
            'tgl_presensi' => '2026-09-12',
            'jam_masuk' => '08:05:00',
            'status' => 'hadir',
            'status_kehadiran' => 'tepat_waktu',
        ]);

        $sesiWithMandiri = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'tanggal_rencana' => '2026-09-12',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'terjadwal',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        // 2. Sesi dengan Presensi KBM Tutor
        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'tgl_presensi' => '2026-09-13',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'hadir',
        ]);

        $sesiWithTutorPresensi = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'tanggal_rencana' => '2026-09-13',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'terjadwal',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        // 3. Sesi dengan PengajuanIzinSakit disetujui
        PengajuanIzinSakit::create([
            'tutor_id' => $this->tutor->id,
            'jenis' => 'izin',
            'tgl_mulai' => '2026-09-14',
            'tgl_selesai' => '2026-09-14',
            'alasan' => 'Izin keluarga',
            'status' => 'disetujui',
            'disetujui_oleh' => $this->admin->id,
        ]);

        $sesiWithApprovedIzin = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'tanggal_rencana' => '2026-09-14',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'terjadwal',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        // 4. Sesi sedang berlangsung / selesai
        $sesiBerlangsung = JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'tanggal_rencana' => '2026-09-15',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'berlangsung',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        $this->artisan('presensi:resolve-daily-status')
            ->expectsOutputToContain('0 sesi ditandai alpha')
            ->assertExitCode(0);

        $this->assertEquals('belum_presensi', $sesiWithMandiri->fresh()->status_kehadiran_murid);
        $this->assertEquals('belum_presensi', $sesiWithTutorPresensi->fresh()->status_kehadiran_murid);
        $this->assertEquals('belum_presensi', $sesiWithApprovedIzin->fresh()->status_kehadiran_murid);
        $this->assertEquals('belum_presensi', $sesiBerlangsung->fresh()->status_kehadiran_murid);

        Carbon::setTestNow();
    }

    public function test_matriks_bulanan_murid_calculates_1_of_10_attendance_as_10_percent_and_excludes_cancelled(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 25, 12, 0, 0, 'Asia/Jakarta'));

        // Buat 10 jadwal sesi aktif pada tanggal 1 s/d 10 September 2026
        for ($day = 1; $day <= 10; $day++) {
            $dateStr = sprintf('2026-09-%02d', $day);

            JadwalSesi::create([
                'tutor_id' => $this->tutor->id,
                'murid_id' => $this->murid->id,
                'lokasi_presensi_id' => $this->lokasi->id,
                'tanggal_rencana' => $dateStr,
                'jam_masuk_rencana' => '08:00:00',
                'jam_pulang_rencana' => '10:00:00',
                'durasi_jam' => 2.0,
                'jenis_sesi' => 'rutin',
                'status' => $day === 1 ? 'selesai' : 'terjadwal',
                'status_kehadiran_murid' => $day === 1 ? 'hadir' : 'belum_presensi',
            ]);
        }

        // Murid hadir hanya pada 1 sesi (1 September 2026)
        PresensiMandiriMurid::create([
            'murid_id' => $this->murid->id,
            'lokasi_presensi_id' => $this->lokasi->id,
            'tgl_presensi' => '2026-09-01',
            'jam_masuk' => '08:00:00',
            'status' => 'hadir',
            'status_kehadiran' => 'tepat_waktu',
        ]);

        // Tambahkan 1 sesi dibatalkan pada 11 September 2026 (tidak boleh masuk pembagi totalSesi)
        JadwalSesi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $this->murid->id,
            'lokasi_presensi_id' => $this->lokasi->id,
            'tanggal_rencana' => '2026-09-11',
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'durasi_jam' => 2.0,
            'jenis_sesi' => 'rutin',
            'status' => 'dibatalkan',
            'status_kehadiran_murid' => 'belum_presensi',
        ]);

        // Jalankan command resolve-daily-status terlebih dahulu
        $this->artisan('presensi:resolve-daily-status')->assertExitCode(0);

        $service = app(LaporanPresensiService::class);
        $matriksData = $service->getMatriksBulananMurid(9, 2026);

        $this->assertCount(1, $matriksData['matrix']);
        $row = $matriksData['matrix'][0];

        $this->assertEquals(1, $row['hadir']);
        $this->assertEquals(9, $row['alpha']);
        $this->assertEquals(10, $row['totalSesi']);
        $this->assertEquals(10, $row['keaktifan']);
        $this->assertEquals('H', $row['days'][1]['status']);
        $this->assertEquals('A', $row['days'][2]['status']);
        $this->assertEquals('-', $row['days'][11]['status']);

        Carbon::setTestNow();
    }

    public function test_daily_resolution_command_is_registered_in_console_schedule_with_jakarta_timezone(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events())->filter(function ($event) {
            return str_contains((string) $event->command, 'presensi:resolve-daily-status');
        });

        $this->assertNotEmpty($events, 'Command presensi:resolve-daily-status harus terdaftar di console schedule.');
        $event = $events->first();
        $this->assertEquals('Asia/Jakarta', $event->timezone);
    }

    public function test_manifest_json_start_url_and_scope_are_root(): void
    {
        $manifest = json_decode(File::get(public_path('manifest.json')), true);

        $this->assertEquals('/', $manifest['start_url']);
        $this->assertEquals('/', $manifest['scope']);
    }
}
