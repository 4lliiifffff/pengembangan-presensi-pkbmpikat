<?php

namespace Tests\Feature;

use App\Models\JadwalSesi;
use App\Models\JenjangPaket;
use App\Models\KategoriTutorial;
use App\Models\Kelas;
use App\Models\PengaturanPresensi;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\ShiftPresensiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TutorCheckOutEligibilityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $tutorUser;

    protected Tutor $tutor;

    protected User $siswaUser;

    protected Siswa $siswa;

    protected KategoriTutorial $kategori;

    protected ShiftPresensiService $shiftService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->shiftService = app(ShiftPresensiService::class);

        $this->tutorUser = User::factory()->create(['role' => 'tutor', 'is_active' => 1]);
        $this->tutor = Tutor::create([
            'user_id' => $this->tutorUser->id,
            'nama_lengkap' => 'Tutor Smart Checkout',
            'nama_tutor' => 'Tutor Smart Checkout',
            'email' => 'tutor_checkout@pkbmpikat.com',
            'nik' => 'NIKCKOUT01',
        ]);

        $this->siswaUser = User::factory()->create(['role' => 'siswa', 'is_active' => 1]);
        $jp = JenjangPaket::firstOrCreate(['kode' => 'paket_b_checkout'], ['nama_jenjang' => 'Paket B Checkout', 'status' => 'aktif']);
        $kls = Kelas::firstOrCreate(['nama_kelas' => 'Kelas 8 Paket B Checkout'], ['jenjang_paket_id' => $jp->id, 'tingkat' => '8']);
        $this->siswa = Siswa::create([
            'user_id' => $this->siswaUser->id,
            'nama_siswa' => 'Siswa Checkout Test',
            'no_absen' => 'CKO-01',
            'no_hp' => '081234567899',
            'is_abk' => false,
            'nama_wali' => 'Wali Checkout Test',
            'kelas_id' => $kls->id,
            'tutor_id' => $this->tutor->id,
            'status_siswa' => 'aktif',
        ]);

        $this->kategori = KategoriTutorial::firstOrCreate(
            ['nama_kategori' => 'Privat 2 Jam Checkout'],
            ['jenis_layanan' => 'privat', 'durasi_jam' => 2.0, 'nominal_honor' => 80000, 'is_aktif' => true]
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_two_hour_session_check_out_unlocked_at_configured_minutes_before_end(): void
    {
        // Sesi 09:00 - 11:00 (2 jam = 120 menit).
        // Admin mengatur early_checkout_minutes = 30 menit sebelum jam selesai.
        // Maka jam absen pulang dibuka pada 10:30 WIB (90 menit mengajar).
        PengaturanPresensi::create([
            'earliest_minutes' => 30,
            'tolerance_minutes' => 30,
            'early_checkout_minutes' => 30,
            'min_duration_minutes' => 90,
            'strict_schedule_gating' => true,
        ]);

        $jadwal = JadwalSesi::create([
            'siswa_id' => $this->siswa->id,
            'tutor_id' => $this->tutor->id,
            'kategori_tutorial_id' => $this->kategori->id,
            'tanggal_rencana' => '2026-10-10',
            'jam_masuk_rencana' => '09:00:00',
            'jam_pulang_rencana' => '11:00:00',
            'durasi_jam' => 2.0,
            'status' => 'terjadwal',
        ]);

        $presensi = Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $this->siswa->id,
            'jadwal_sesi_id' => $jadwal->id,
            'tgl_presensi' => '2026-10-10',
            'jam_mulai' => '09:00:00',
            'foto_mulai' => 'selfie_in.jpg',
            'status' => 'hadir',
            'durasi_jam' => 2.0,
            'durasi_pilihan' => 2.0,
        ]);

        // Cek pada jam 10:10 (masih kurang 20 menit menuju 10:30 WIB)
        $now1010 = Carbon::parse('2026-10-10 10:10:00', 'Asia/Jakarta');
        $result1010 = $this->shiftService->calculateCheckOutEligibility($presensi, $now1010);
        $this->assertFalse($result1010['bisa_pulang']);
        $this->assertEquals(20, $result1010['sisa_menit']);
        $this->assertEquals('10:30', $result1010['target_waktu_buka']);
        $this->assertEquals(90, $result1010['menit_efektif_wajib']);

        // Cek pada jam 10:30 (30 menit sebelum 11:00 WIB -> sudah boleh pulang)
        $now1030 = Carbon::parse('2026-10-10 10:30:00', 'Asia/Jakarta');
        $result1030 = $this->shiftService->calculateCheckOutEligibility($presensi, $now1030);
        $this->assertTrue($result1030['bisa_pulang']);
        $this->assertEquals(0, $result1030['sisa_detik']);
        $this->assertEquals('10:30', $result1030['target_waktu_buka']);
    }

    public function test_late_check_in_unlocked_earlier_by_target_jadwal_selesai(): void
    {
        // Atur durasi minimal mengajar 90 menit dan toleransi sebelum pulang 10 menit
        PengaturanPresensi::create([
            'earliest_minutes' => 30,
            'tolerance_minutes' => 30,
            'early_checkout_minutes' => 10,
            'min_duration_minutes' => 90,
            'strict_schedule_gating' => true,
        ]);

        // Sesi 10:00 - 12:00 (2 jam).
        // Tutor telat absen masuk jam 10:30.
        // Target B (90 menit dari 10:30): 12:00.
        // Target A (H-10 dari 12:00): 11:50.
        // Earliest: 11:50 (alasan: jadwal_selesai).
        $jadwal = JadwalSesi::create([
            'siswa_id' => $this->siswa->id,
            'tutor_id' => $this->tutor->id,
            'kategori_tutorial_id' => $this->kategori->id,
            'tanggal_rencana' => '2026-10-10',
            'jam_masuk_rencana' => '10:00:00',
            'jam_pulang_rencana' => '12:00:00',
            'durasi_jam' => 2.0,
            'status' => 'terjadwal',
        ]);

        $presensi = Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $this->siswa->id,
            'jadwal_sesi_id' => $jadwal->id,
            'tgl_presensi' => '2026-10-10',
            'jam_mulai' => '10:30:00',
            'foto_mulai' => 'selfie_in.jpg',
            'status' => 'hadir',
            'durasi_jam' => 2.0,
            'durasi_pilihan' => 2.0,
        ]);

        // Cek jam 11:45 -> masih kurang 5 menit dari 11:50
        $now1145 = Carbon::parse('2026-10-10 11:45:00', 'Asia/Jakarta');
        $res1145 = $this->shiftService->calculateCheckOutEligibility($presensi, $now1145);
        $this->assertFalse($res1145['bisa_pulang']);
        $this->assertEquals(5, $res1145['sisa_menit']);
        $this->assertEquals('jadwal_selesai', $res1145['alasan_buka']);
        $this->assertEquals('11:50', $res1145['target_waktu_buka']);

        // Cek jam 11:50 -> sudah memenuhi jadwal_selesai
        $now1150 = Carbon::parse('2026-10-10 11:50:00', 'Asia/Jakarta');
        $res1150 = $this->shiftService->calculateCheckOutEligibility($presensi, $now1150);
        $this->assertTrue($res1150['bisa_pulang']);
        $this->assertEquals('jadwal_selesai', $res1150['alasan_buka']);
    }

    public function test_one_hour_session_allows_clock_out_before_sixty_minutes(): void
    {
        // Sesi 1 jam: 10:00 - 11:00 (durasi 60 menit).
        // H-10 jadwal selesai = 10:50 WIB.
        $jadwal = JadwalSesi::create([
            'siswa_id' => $this->siswa->id,
            'tutor_id' => $this->tutor->id,
            'tanggal_rencana' => '2026-10-10',
            'jam_masuk_rencana' => '10:00:00',
            'jam_pulang_rencana' => '11:00:00',
            'durasi_jam' => 1.0,
            'status' => 'terjadwal',
        ]);

        $presensi = Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $this->siswa->id,
            'jadwal_sesi_id' => $jadwal->id,
            'tgl_presensi' => '2026-10-10',
            'jam_mulai' => '10:00:00',
            'foto_mulai' => 'selfie_in.jpg',
            'status' => 'hadir',
            'durasi_jam' => 1.0,
            'durasi_pilihan' => 1.0,
        ]);

        $now1050 = Carbon::parse('2026-10-10 10:50:00', 'Asia/Jakarta');
        $res1050 = $this->shiftService->calculateCheckOutEligibility($presensi, $now1050);
        $this->assertTrue($res1050['bisa_pulang']);
        $this->assertEquals('10:50', $res1050['target_waktu_buka']);
        $this->assertEquals(50, $res1050['menit_efektif_wajib']);
    }

    public function test_admin_can_configure_pengaturan_presensi_and_apply_to_magang_and_tutor(): void
    {
        $adminUser = User::factory()->create(['role' => 'admin', 'is_active' => 1]);

        $res = $this->actingAs($adminUser)->put(route('admin.pengaturan-presensi.update'), [
            'earliest_minutes' => 45,
            'tolerance_minutes' => 20,
            'early_checkout_minutes' => 15,
            'min_duration_minutes' => 75,
            'strict_schedule_gating' => '1',
            'keterangan' => 'Kebijakan Baru PKBM',
        ]);

        $res->assertRedirect(route('admin.pengaturan-presensi.index'));
        $res->assertSessionHas('success');

        $policy = PengaturanPresensi::getSettings();
        $this->assertEquals(45, $policy['earliest_minutes']);
        $this->assertEquals(20, $policy['tolerance_minutes']);
        $this->assertEquals(15, $policy['early_checkout_minutes']);
        $this->assertEquals(75, $policy['min_duration_minutes']);
    }

    public function test_http_post_selesai_blocked_before_threshold_and_allowed_after(): void
    {
        $today = '2026-10-10';
        $jadwal = JadwalSesi::create([
            'siswa_id' => $this->siswa->id,
            'tutor_id' => $this->tutor->id,
            'tanggal_rencana' => $today,
            'jam_masuk_rencana' => '10:00:00',
            'jam_pulang_rencana' => '12:00:00',
            'durasi_jam' => 2.0,
            'status' => 'terjadwal',
        ]);

        $presensi = Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $this->siswa->id,
            'jadwal_sesi_id' => $jadwal->id,
            'tgl_presensi' => $today,
            'jam_mulai' => '10:00:00',
            'foto_mulai' => 'selfie_in.jpg',
            'moda_pembelajaran' => 'online',
            'status' => 'hadir',
            'durasi_jam' => 2.0,
            'durasi_pilihan' => 2.0,
        ]);

        $fotoOut = UploadedFile::fake()->image('selfie_out.jpg');

        // Jam 10:30 -> Baru 30 menit (ambang 96 menit / 11:36) -> DITOLAK
        Carbon::setTestNow(Carbon::parse("{$today} 10:30:00", 'Asia/Jakarta'));

        $resEarly = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'selesai',
            'siswa_id' => [$this->siswa->id],
            'presensi_id' => $presensi->id,
            'foto' => $fotoOut,
        ]);

        $resEarly->assertRedirect();
        $resEarly->assertSessionHas('warning');

        $presensi->refresh();
        $this->assertNull($presensi->foto_selesai);
        $this->assertNull($presensi->jam_selesai);

        // Jam 11:50 -> 10 menit sebelum 12:00 -> DITERIMA
        Carbon::setTestNow(Carbon::parse("{$today} 11:50:00", 'Asia/Jakarta'));

        $resAllowed = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'selesai',
            'siswa_id' => [$this->siswa->id],
            'presensi_id' => $presensi->id,
            'foto' => $fotoOut,
        ]);

        $resAllowed->assertRedirect(route('tutor.dashboard'));
        $resAllowed->assertSessionHas('success');

        $presensi->refresh();
        $this->assertNotNull($presensi->foto_selesai);
        $this->assertNotNull($presensi->jam_selesai);
    }
}
