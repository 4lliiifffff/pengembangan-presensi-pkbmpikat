<?php

namespace Tests\Feature;

use App\Models\KategoriTutorial;
use App\Models\Kelas;
use App\Models\LokasiPresensi;
use App\Models\Magang;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\GeofencingService;
use App\Services\SimpikatAuthService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComprehensiveSystemAuditVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Cache::flush();
    }

    public function test_quick_login_is_disabled_even_when_app_debug_is_true_if_explicit_flag_is_false(): void
    {
        $originalEnv = $this->app['env'];
        try {
            $this->app['env'] = 'production';
            Config::set('app.env', 'production');
            Config::set('app.debug', true);
            Config::set('auth.quick_login', false);

            $this->assertFalse(User::isQuickLoginEnabled());

            $response = $this->get('/quick-login/admin');
            $response->assertRedirect(route('login'));
            $this->assertGuest();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_deactivated_user_is_logged_out_immediately_by_role_middleware(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_sso_token_cannot_be_replayed_a_second_time(): void
    {
        $ssoService = app(SimpikatAuthService::class);
        DB::connection('simpikat')->table('pengguna')->updateOrInsert(
            ['nama_pengguna' => 'admin_replay_test'],
            [
                'nama' => 'Admin Replay Test',
                'email' => 'admin_replay_test@simpikat.sch.id',
                'kata_sandi' => bcrypt('12345678'),
                'peran' => 'admin',
                'status' => 'aktif',
            ]
        );

        $token = $ssoService->generateSsoToken('admin_replay_test', 'presensi', 120);

        // Penggunaan pertama harus berhasil
        $firstResponse = $this->get(route('sso.simpikat', ['token' => $token]));
        $firstResponse->assertRedirect(route('admin.dashboard'));

        auth()->logout();

        // Penggunaan kedua (replay attack) dengan token yang sama harus ditolak
        $replayResponse = $this->get(route('sso.simpikat', ['token' => $token]));
        $replayResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tutor_presensi_deduplicates_duplicate_siswa_ids_and_sanitizes_filename(): void
    {
        $tutorUser = User::factory()->create(['role' => 'tutor', 'is_active' => true]);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => 'TUTOR-AUDIT-01',
            'nama_lengkap' => 'Tutor Audit',
            'email' => 'tutor_audit@pkbmpikat.com',
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Paket C Audit']);
        $siswa = Siswa::create([
            'nama_murid' => 'Siswa Audit',
            'no_absen' => 'AUD-01',
            'nama_wali' => 'Wali Audit',
            'no_hp' => '081234567890',
            'kelas_id' => $kelas->id,
            'tutor_id' => $tutor->id,
        ]);

        $lokasi = LokasiPresensi::create([
            'nama_lokasi' => 'Kampus Audit',
            'latitude' => -7.8011945,
            'longitude' => 110.364917,
            'radius_meter' => 200,
            'is_active' => true,
        ]);

        $katDl = KategoriTutorial::firstOrCreate(
            ['nama_kategori' => 'DL Audit', 'jenis_layanan' => 'dl'],
            ['durasi_jam' => 1.5, 'is_abk' => false, 'is_gabungan' => false, 'is_flat_pertemuan' => false, 'nominal_honor' => 100000, 'is_aktif' => true, 'urutan' => 1]
        );

        $maliciousFile = UploadedFile::fake()->image('../../evil<script>.jpg');

        $response = $this->actingAs($tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$siswa->id],
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 1.5,
            'lokasi' => '-7.8011945,110.364917',
            'lokasi_presensi_id' => $lokasi->id,
            'foto' => $maliciousFile,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));

        $this->assertSame(1, Presensi::where('tutor_id', $tutor->id)->where('murid_id', $siswa->id)->count());

        $presensi = Presensi::where('tutor_id', $tutor->id)->first();
        $this->assertNotNull($presensi);
        $this->assertStringNotContainsString('..', (string) $presensi->foto_mulai);
        $this->assertStringNotContainsString('<script>', (string) $presensi->foto_mulai);
    }

    public function test_tutor_cannot_delete_already_approved_lupa_lapor(): void
    {
        $tutorUser = User::factory()->create(['role' => 'tutor', 'is_active' => true]);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => 'TUTOR-LL-01',
            'nama_lengkap' => 'Tutor Lupa Lapor',
            'email' => 'tutor_ll@pkbmpikat.com',
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'Paket B Audit']);
        $siswa = Siswa::create([
            'nama_murid' => 'Siswa LL',
            'no_absen' => 'LL-01',
            'nama_wali' => 'Wali LL',
            'no_hp' => '081234567891',
            'kelas_id' => $kelas->id,
            'tutor_id' => $tutor->id,
        ]);

        $approved = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'tanggal' => Carbon::yesterday('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'alasan' => 'Sudah disetujui oleh kepala sekolah',
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($tutorUser)->delete(route('tutor.lupa-lapor.destroy', $approved->id));
        $response->assertStatus(404);

        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $approved->id,
            'status' => 'disetujui',
        ]);
    }

    public function test_kepsek_can_approve_magang_lupa_lapor_without_type_error(): void
    {
        $kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'is_active' => true]);
        $magangUser = User::factory()->create(['role' => 'magang', 'is_active' => true]);
        Magang::create([
            'user_id' => $magangUser->id,
            'asal_instansi' => 'Universitas Audit',
            'status' => 'aktif',
        ]);

        $yesterday = Carbon::yesterday('Asia/Jakarta')->toDateString();

        PresensiKaryawan::create([
            'user_id' => $magangUser->id,
            'tgl_presensi' => $yesterday,
            'jam_mulai' => '08:00:00',
            'foto_mulai' => 'presensi_magang/1/masuk.jpg',
        ]);

        $lupaLapor = PengajuanLupaLapor::create([
            'user_id' => $magangUser->id,
            'tutor_id' => null,
            'role' => 'magang',
            'tanggal' => $yesterday,
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'alasan' => 'Baterai HP habis saat pulang magang.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($kepsek)->patch(route('kepsek.lupa-lapor.setujui', $lupaLapor->id), [
            'catatan_kepsek' => 'Disetujui untuk peserta magang.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $lupaLapor->id,
            'status' => 'disetujui',
        ]);

        $this->assertDatabaseHas('presensi_karyawan', [
            'user_id' => $magangUser->id,
            'tgl_presensi' => $yesterday,
            'jam_selesai' => '16:00',
            'status' => 'hadir',
        ]);

        // Verifikasi halaman daftar Lupa Lapor Kepsek menampilkan nama Magang & instansi dengan benar serta dapat dicari
        $listResponse = $this->actingAs($kepsek)->get(route('kepsek.lupa-lapor', ['cari' => $magangUser->nama_lengkap]));
        $listResponse->assertStatus(200);
        $listResponse->assertSee($magangUser->nama_lengkap);
        $listResponse->assertSee('Universitas Audit');
        $listResponse->assertSee('Mahasiswa Magang');
    }

    public function test_admin_magang_controller_blocks_operating_on_non_magang_user_and_prevents_self_delete(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // MagangController::destroy pada akun admin lain harus 404
        $response = $this->actingAs($admin)->delete(route('admin.magang.destroy', $otherAdmin->id));
        $response->assertStatus(404);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);

        // KaryawanController::destroy pada akun sendiri harus ditolak
        $selfDeleteResponse = $this->actingAs($admin)->delete(route('admin.karyawan.destroy', $admin->id));
        $selfDeleteResponse->assertSessionHas('warning');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_dokumen_izin_controller_blocks_open_redirect_to_untrusted_host(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tutorUser = User::factory()->create(['role' => 'tutor', 'is_active' => true]);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => 'TUTOR-DOC-01',
            'nama_lengkap' => 'Tutor Dokumen',
            'email' => 'tutor_doc@pkbmpikat.com',
        ]);

        $izin = PengajuanIzinSakit::create([
            'tutor_id' => $tutor->id,
            'jenis' => 'sakit',
            'tgl_mulai' => Carbon::today('Asia/Jakarta')->toDateString(),
            'tgl_selesai' => Carbon::today('Asia/Jakarta')->toDateString(),
            'alasan' => 'Demam tinggi',
            'dokumen_surat' => 'https://evil-phishing.example.com/malware.pdf',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('pengajuan-izin.dokumen', $izin->id));
        $response->assertStatus(403);
    }

    public function test_geofencing_rejects_out_of_range_coordinates_and_karyawan_blocks_mock_gps(): void
    {
        $geofencing = app(GeofencingService::class);
        $this->assertNull($geofencing->parseCoordinates('999.999,999.999'));
        $this->assertNull($geofencing->parseCoordinates('-95.0,110.0'));
        $this->assertNotNull($geofencing->parseCoordinates('-7.8011945,110.364917'));

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $response = $this->actingAs($admin)->post(route('admin.presensi.store'), [
            'mode' => 'mulai',
            'lokasi' => '-7.8011945,110.364917',
            'is_mock_location' => true,
            'foto' => UploadedFile::fake()->image('mock.jpg'),
        ]);

        $response->assertSessionHas('warning');
        $this->assertDatabaseCount('presensi_karyawan', 0);
    }

    public function test_magang_clock_in_sets_dashboard_status_to_proses_and_detects_unclosed_past_hadir_session(): void
    {
        $magangUser = User::factory()->create(['role' => 'magang', 'is_active' => true]);
        Magang::create([
            'user_id' => $magangUser->id,
            'asal_instansi' => 'Universitas Audit Magang',
            'status' => 'aktif',
        ]);

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $yesterday = Carbon::yesterday('Asia/Jakarta')->toDateString();

        // Sesi kemarin yang masuk melalui kamera (status = 'hadir') namun lupa absen pulang
        PresensiKaryawan::create([
            'user_id' => $magangUser->id,
            'tgl_presensi' => $yesterday,
            'jam_mulai' => '08:00:00',
            'foto_mulai' => 'presensi_magang/1/kemarin.jpg',
            'jam_selesai' => null,
            'foto_selesai' => null,
            'status' => 'hadir',
        ]);

        // Sesi hari ini yang baru absen masuk melalui kamera (status = 'hadir', foto_selesai = null)
        PresensiKaryawan::create([
            'user_id' => $magangUser->id,
            'tgl_presensi' => $today,
            'jam_mulai' => '08:10:00',
            'foto_mulai' => 'presensi_magang/1/hari_ini.jpg',
            'jam_selesai' => null,
            'foto_selesai' => null,
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($magangUser)->get(route('magang.dashboard'));
        $response->assertStatus(200);
        $response->assertViewHas('todayStatus', 'proses');
        $response->assertViewHas('unclosedPastSession', function ($session) use ($yesterday) {
            return $session !== null && Carbon::parse($session->tgl_presensi)->toDateString() === $yesterday;
        });
    }

    public function test_murid_accessing_generic_profil_route_is_redirected_to_murid_profil(): void
    {
        $muridUser = User::factory()->create(['role' => 'murid', 'is_active' => true]);

        $response = $this->actingAs($muridUser)->get(route('profil.index'));
        $response->assertRedirect(route('murid.profil'));
    }

    public function test_tutor_cannot_submit_presensi_or_lupa_lapor_for_another_tutors_student(): void
    {
        $tutorAUser = User::factory()->create(['role' => 'tutor', 'is_active' => true]);
        $tutorA = Tutor::create([
            'user_id' => $tutorAUser->id,
            'nik' => 'TUTOR-IDOR-A',
            'nama_lengkap' => 'Tutor IDOR A',
            'email' => 'tutor_idor_a@pkbmpikat.com',
        ]);

        $tutorBUser = User::factory()->create(['role' => 'tutor', 'is_active' => true]);
        $tutorB = Tutor::create([
            'user_id' => $tutorBUser->id,
            'nik' => 'TUTOR-IDOR-B',
            'nama_lengkap' => 'Tutor IDOR B',
            'email' => 'tutor_idor_b@pkbmpikat.com',
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Paket C IDOR']);
        $siswaB = Siswa::create([
            'nama_murid' => 'Siswa Milik Tutor B',
            'no_absen' => 'IDOR-B01',
            'nama_wali' => 'Wali B',
            'no_hp' => '081234560001',
            'kelas_id' => $kelas->id,
            'tutor_id' => $tutorB->id,
        ]);

        $katDl = KategoriTutorial::firstOrCreate(
            ['nama_kategori' => 'DL Audit', 'jenis_layanan' => 'dl'],
            ['durasi_jam' => 1.5, 'is_abk' => false, 'is_gabungan' => false, 'is_flat_pertemuan' => false, 'nominal_honor' => 100000, 'is_aktif' => true, 'urutan' => 1]
        );

        // 1. Tutor A mencoba clock-in menggunakan siswa milik Tutor B
        $presensiResp = $this->actingAs($tutorAUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$siswaB->id],
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 1.5,
            'lokasi' => '-7.8011945,110.364917',
            'foto' => UploadedFile::fake()->image('attempt.jpg'),
        ]);
        $presensiResp->assertSessionHasErrors('siswa_id');
        $this->assertDatabaseMissing('presensi', [
            'tutor_id' => $tutorA->id,
            'murid_id' => $siswaB->id,
        ]);

        // 2. Tutor A mencoba mengajukan Lupa Lapor menggunakan siswa milik Tutor B
        $llResp = $this->actingAs($tutorAUser)->post(route('tutor.lupa-lapor.store'), [
            'siswa_id' => $siswaB->id,
            'tanggal' => Carbon::yesterday('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'alasan' => 'Mencoba akses murid tutor lain secara tidak sah.',
        ]);
        $llResp->assertSessionHasErrors('siswa_id');
        $this->assertDatabaseMissing('pengajuan_lupa_lapor', [
            'tutor_id' => $tutorA->id,
            'murid_id' => $siswaB->id,
        ]);
    }

    public function test_push_notification_subscribe_blocks_ssrf_localhost_and_non_https_endpoints(): void
    {
        $tutorUser = User::factory()->create(['role' => 'tutor', 'is_active' => true]);

        // HTTP non-TLS harus ditolak
        $httpResp = $this->actingAs($tutorUser)->postJson(route('push.subscribe'), [
            'endpoint' => 'http://fcm.googleapis.com/fcm/send/abc',
            'keys' => ['p256dh' => 'key1', 'auth' => 'auth1'],
        ]);
        $httpResp->assertStatus(422);

        // Localhost / loopback harus ditolak
        $localResp = $this->actingAs($tutorUser)->postJson(route('push.subscribe'), [
            'endpoint' => 'https://127.0.0.1/internal-admin',
            'keys' => ['p256dh' => 'key1', 'auth' => 'auth1'],
        ]);
        $localResp->assertStatus(422);

        // Private IP (169.254.169.254 metadata / 10.x / 192.168.x) harus ditolak
        $metaResp = $this->actingAs($tutorUser)->postJson(route('push.subscribe'), [
            'endpoint' => 'https://169.254.169.254/latest/meta-data',
            'keys' => ['p256dh' => 'key1', 'auth' => 'auth1'],
        ]);
        $metaResp->assertStatus(422);
    }

    public function test_approved_lupa_lapor_populates_payroll_honor_snapshot_and_blocks_reverification(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tutorUser = User::factory()->create(['role' => 'tutor', 'is_active' => true]);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => 'TUTOR-PAY-LL',
            'nama_lengkap' => 'Tutor Payroll LL',
            'email' => 'tutor_pay_ll@pkbmpikat.com',
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'Paket C Payroll']);
        $siswa = Siswa::create([
            'nama_murid' => 'Siswa Payroll LL',
            'no_absen' => 'PAY-01',
            'nama_wali' => 'Wali Payroll',
            'no_hp' => '081234560099',
            'kelas_id' => $kelas->id,
            'tutor_id' => $tutor->id,
        ]);

        $yesterday = Carbon::yesterday('Asia/Jakarta')->toDateString();

        $ll = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'siswa_id' => $siswa->id,
            'role' => 'tutor',
            'tanggal' => $yesterday,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'alasan' => 'Kendala sinyal saat mengunggah foto selesai belajar.',
            'status' => 'pending',
        ]);

        // Setujui oleh Admin
        $approveResp = $this->actingAs($admin)->patch(route('admin.lupa-lapor.setujui', $ll->id), [
            'catatan_admin' => 'Diverifikasi oleh admin.',
        ]);
        $approveResp->assertSessionHas('success');

        $presensi = Presensi::where('tutor_id', $tutor->id)
            ->where('murid_id', $siswa->id)
            ->whereDate('tgl_presensi', $yesterday)
            ->first();

        $this->assertNotNull($presensi);
        $this->assertSame('hadir', $presensi->status);
        $this->assertNotNull($presensi->nominal_honor_snapshot);
        $this->assertGreaterThan(0, (float) $presensi->nominal_honor_snapshot);

        // Percobaan menolak pengajuan yang sudah disetujui harus diblokir (idempotency guard)
        $reRejectResp = $this->actingAs($admin)->patch(route('admin.lupa-lapor.tolak', $ll->id), [
            'catatan_admin' => 'Coba ubah ke tolak.',
        ]);
        $reRejectResp->assertSessionHas('warning');
        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $ll->id,
            'status' => 'disetujui',
        ]);
    }
}
