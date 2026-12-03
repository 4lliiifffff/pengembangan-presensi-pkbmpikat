<?php

namespace Tests\Feature;

use App\Models\JadwalKerja;
use App\Models\JadwalSesi;
use App\Models\JenjangPaket;
use App\Models\Kelas;
use App\Models\Magang;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\PengaturanPresensi;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\PayrollService;
use App\Services\WebPushService;
use App\Support\Branding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ConsistencyBugFixesRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_jadwal_renders_successfully_when_session_has_presensi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tutorUser = User::factory()->create(['role' => 'tutor']);

        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => '3213010101900001',
            'nama_lengkap' => 'Tutor Uji Jadwal',
            'email' => $tutorUser->email,
        ]);

        $jenjang = JenjangPaket::create([
            'kode' => 'PAKET_A',
            'nama_jenjang' => 'Paket A',
            'is_aktif' => true,
            'urutan' => 1,
        ]);

        $kelas = Kelas::create([
            'jenjang_paket_id' => $jenjang->id,
            'nama_kelas' => 'Kelas 1A',
            'tingkat' => 1,
        ]);

        $murid = Siswa::create([
            'kelas_id' => $kelas->id,
            'no_absen' => '001',
            'nama_murid' => 'Murid Uji Jadwal',
            'no_hp' => '081234567801',
            'nama_wali' => 'Wali Uji 1',
            'status_murid' => 'aktif',
        ]);

        $tanggal = now('Asia/Jakarta')->toDateString();

        $presensi = Presensi::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $murid->id,
            'tgl_presensi' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'hadir',
        ]);

        JadwalSesi::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $murid->id,
            'tanggal_rencana' => $tanggal,
            'jam_masuk_rencana' => '08:00:00',
            'jam_pulang_rencana' => '10:00:00',
            'status' => 'selesai',
            'presensi_id' => $presensi->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.jadwal.index', ['tanggal' => $tanggal]));

        $response->assertOk();
        $response->assertSee('Cek Presensi');
        $response->assertSee(route('admin.laporan.index', [
            'tab' => 'tutor',
            'start_date' => $tanggal,
            'end_date' => $tanggal,
            'tutor_id' => $tutor->id,
        ]));
    }

    public function test_web_push_does_not_fallback_to_tutor_primary_key_when_tutor_user_id_is_null(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kepsek = User::factory()->create(['role' => 'kepala_sekolah']);

        $jenjang = JenjangPaket::create([
            'kode' => 'PAKET_B',
            'nama_jenjang' => 'Paket B',
            'is_aktif' => true,
            'urutan' => 2,
        ]);

        $kelas = Kelas::create([
            'jenjang_paket_id' => $jenjang->id,
            'nama_kelas' => 'Kelas 7B',
            'tingkat' => 7,
        ]);

        $murid = Siswa::create([
            'kelas_id' => $kelas->id,
            'no_absen' => '002',
            'nama_murid' => 'Murid Uji Push',
            'no_hp' => '081234567802',
            'nama_wali' => 'Wali Uji 2',
            'status_murid' => 'aktif',
        ]);

        // Buat beberapa user terlebih dahulu sehingga $tutorUser->id !== $tutor->id
        User::factory()->count(3)->create(['role' => 'murid']);
        $tutorUser = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => '3213010101900099',
            'nama_lengkap' => 'Tutor Uji Push',
            'email' => $tutorUser->email,
        ]);

        $this->assertNotSame($tutor->id, $tutorUser->id);

        $izinAdmin = PengajuanIzinSakit::create([
            'tutor_id' => $tutor->id,
            'user_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => '2026-11-10',
            'tgl_selesai' => '2026-11-10',
            'alasan' => 'Uji tolak admin',
            'status' => 'pending',
        ]);

        $izinKepsek = PengajuanIzinSakit::create([
            'tutor_id' => $tutor->id,
            'user_id' => null,
            'jenis' => 'sakit',
            'tgl_mulai' => '2026-11-11',
            'tgl_selesai' => '2026-11-11',
            'alasan' => 'Uji tolak kepsek',
            'status' => 'pending',
        ]);

        $lupaAdmin = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'user_id' => null,
            'murid_id' => $murid->id,
            'tanggal' => '2026-11-12',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'alasan' => 'Uji tolak lupa lapor admin',
            'status' => 'pending',
        ]);

        $lupaKepsek = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'user_id' => null,
            'murid_id' => $murid->id,
            'tanggal' => '2026-11-13',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'alasan' => 'Uji tolak lupa lapor kepsek',
            'status' => 'pending',
        ]);

        $mockPush = Mockery::mock(WebPushService::class);
        $mockPush->shouldReceive('sendToUser')
            ->times(4)
            ->with($tutorUser->id, Mockery::type('array'));
        $this->app->instance(WebPushService::class, $mockPush);

        $this->actingAs($admin)
            ->patch(route('admin.pengajuan-izin.tolak', $izinAdmin->id), ['catatan_verifikasi' => 'Ditolak'])
            ->assertRedirect();

        $this->actingAs($kepsek)
            ->patch(route('kepsek.pengajuan-izin.tolak', $izinKepsek->id), ['catatan_verifikasi' => 'Ditolak'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.lupa-lapor.tolak', $lupaAdmin->id), ['catatan' => 'Ditolak'])
            ->assertRedirect();

        $this->actingAs($kepsek)
            ->patch(route('kepsek.lupa-lapor.tolak', $lupaKepsek->id), ['catatan_kepsek' => 'Ditolak'])
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_izin_sakit', ['id' => $izinAdmin->id, 'status' => 'ditolak']);
        $this->assertDatabaseHas('pengajuan_izin_sakit', ['id' => $izinKepsek->id, 'status' => 'ditolak']);
        $this->assertDatabaseHas('pengajuan_lupa_lapor', ['id' => $lupaAdmin->id, 'status' => 'ditolak']);
        $this->assertDatabaseHas('pengajuan_lupa_lapor', ['id' => $lupaKepsek->id, 'status' => 'ditolak']);
    }

    public function test_kepsek_pengajuan_izin_pagination_preserves_query_string(): void
    {
        $kepsek = User::factory()->create(['role' => 'kepala_sekolah']);
        $tutorUser = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => '3213010101900002',
            'nama_lengkap' => 'Tutor Pagination Uji',
            'email' => $tutorUser->email,
        ]);

        for ($i = 1; $i <= 17; $i++) {
            PengajuanIzinSakit::create([
                'tutor_id' => $tutor->id,
                'jenis' => 'izin',
                'tgl_mulai' => sprintf('2026-11-%02d', $i),
                'tgl_selesai' => sprintf('2026-11-%02d', $i),
                'alasan' => 'Izin ke-'.$i,
                'status' => 'pending',
            ]);
        }

        $response = $this->actingAs($kepsek)->get(route('kepsek.pengajuan-izin', [
            'status' => 'pending',
            'cari' => 'Pagination',
        ]));

        $response->assertOk();
        $response->assertSee('status=pending', false);
        $response->assertSee('cari=Pagination', false);
        $response->assertSee('page=2', false);
    }

    public function test_kepsek_export_pdf_defaults_to_harian_tab_matching_admin(): void
    {
        $kepsek = User::factory()->create(['role' => 'kepala_sekolah']);

        $response = $this->actingAs($kepsek)->get(route('kepsek.laporan.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_laporan_perizinan_includes_magang_tutor_lupa_lapor_manual_izin_and_role_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tutorUser = User::factory()->create(['role' => 'tutor', 'nama_lengkap' => 'Tutor Perizinan Uji']);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => '3213010101900055',
            'nama_lengkap' => 'Tutor Perizinan Uji',
            'email' => $tutorUser->email,
        ]);

        $magangUser = User::factory()->create(['role' => 'magang', 'nama_lengkap' => 'Salsa Peserta Magang']);
        Magang::create([
            'user_id' => $magangUser->id,
            'nim_nisn' => '10111999',
            'nama_lengkap' => 'Salsa Peserta Magang',
            'asal_instansi' => 'Politeknik Negeri Subang',
            'jurusan' => 'Sistem Informasi',
        ]);

        $jenjang = JenjangPaket::create([
            'kode' => 'PAKET_C_UJI',
            'nama_jenjang' => 'Paket C',
            'is_aktif' => true,
            'urutan' => 3,
        ]);

        $kelas = Kelas::create([
            'jenjang_paket_id' => $jenjang->id,
            'nama_kelas' => 'Kelas 10C',
            'tingkat' => 10,
        ]);

        $murid = Siswa::create([
            'kelas_id' => $kelas->id,
            'no_absen' => '099',
            'nama_murid' => 'Murid Izin Manual',
            'no_hp' => '081234567899',
            'nama_wali' => 'Wali Murid',
            'status_murid' => 'aktif',
        ]);

        $now = now('Asia/Jakarta');

        // 1. Izin Magang (upcoming date in current month)
        PengajuanIzinSakit::create([
            'user_id' => $magangUser->id,
            'tutor_id' => null,
            'role' => 'magang',
            'jenis' => 'sakit',
            'tgl_mulai' => $now->copy()->endOfMonth()->toDateString(),
            'tgl_selesai' => $now->copy()->endOfMonth()->toDateString(),
            'alasan' => 'Sakit demam magang',
            'status' => 'pending',
        ]);

        // 2. Lupa Lapor Magang (5 days ago — bisa lintas bulan sebelumnya)
        PengajuanLupaLapor::create([
            'user_id' => $magangUser->id,
            'tutor_id' => null,
            'role' => 'magang',
            'tanggal' => $now->copy()->subDays(5)->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '16:00:00',
            'alasan' => 'Lupa klik pulang piket magang',
            'status' => 'pending',
        ]);

        // 3. Input Izin Manual Admin dari /admin/izin (presensi.status = izin, pengajuan_izin_sakit_id = null)
        Presensi::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $murid->id,
            'tgl_presensi' => $now->toDateString(),
            'jam_mulai' => '08:00:00',
            'status' => 'izin',
        ]);

        // Akses default tanpa parameter tanggal -> harus langsung menampilkan semua data di atas
        $resAll = $this->actingAs($admin)->get(route('admin.laporan.index', ['tab' => 'perizinan']));
        $resAll->assertOk();
        $resAll->assertSee('Salsa Peserta Magang');
        $resAll->assertSee('Politeknik Negeri Subang');
        $resAll->assertSee('Lupa klik pulang piket magang');
        $resAll->assertSee('Tutor Perizinan Uji');
        $resAll->assertSee('Murid Izin Manual');

        // Filter khusus role=magang -> hanya menampilkan data Magang, tidak menyertakan Izin Manual Tutor
        $resMagang = $this->actingAs($admin)->get(route('admin.laporan.index', ['tab' => 'perizinan', 'role' => 'magang']));
        $resMagang->assertOk();
        $resMagang->assertSee('Salsa Peserta Magang');
        $resMagang->assertDontSee('Murid Izin Manual');

        // Export PDF tab=perizinan harus merender sukses
        $resPdf = $this->actingAs($admin)->get(route('admin.laporan.exportPdf', ['tab' => 'perizinan']));
        $resPdf->assertOk();
        $resPdf->assertHeader('content-type', 'application/pdf');
    }

    public function test_push_test_rate_limiter_allows_six_per_minute_and_returns_friendly_429_json(): void
    {
        $user = User::factory()->create(['role' => 'tutor']);

        for ($i = 1; $i <= 6; $i++) {
            $res = $this->actingAs($user)->postJson(route('push.test'));
            $this->assertNotSame(429, $res->getStatusCode(), "Request ke-{$i} seharusnya tidak terkena rate limit 429.");
        }

        $throttled = $this->actingAs($user)->postJson(route('push.test'));
        $throttled->assertStatus(429);
        $throttled->assertHeader('Retry-After');
        $throttled->assertJson([
            'status' => 'rate_limited',
        ]);
        $this->assertStringContainsString('Terlalu banyak percobaan', (string) $throttled->json('message'));
    }

    public function test_dynamic_branding_shift_tolerance_and_zero_honor_harian_are_not_overridden(): void
    {
        // 1. Dynamic Branding favicon & MIME type
        config()->set('branding.favicon_path', 'favicon.ico');
        $this->assertSame('image/x-icon', Branding::faviconMimeType());
        $this->assertStringContainsString('favicon.ico', Branding::faviconUrl());

        // 2. Per-shift tolerance takes priority over global PengaturanPresensi
        PengaturanPresensi::updateOrCreate(['id' => 1], [
            'earliest_minutes' => 30,
            'tolerance_minutes' => 30,
        ]);

        $shift = JadwalKerja::create([
            'nama_shift' => 'Shift Khusus Uji',
            'kode_shift' => 'UJI-SHIFT-1',
            'jenis_shift' => 'karyawan',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'durasi_jam' => 8,
            'earliest_minutes' => 15,
            'tolerance_minutes' => 10,
            'is_aktif' => true,
        ]);

        $this->assertSame('07:45', $shift->batas_awal_masuk);
        $this->assertSame('08:10', $shift->batas_toleransi_masuk);

        // 3. honor_harian = 0 is respected (not overridden to 25000)
        $pegawaiZero = User::factory()->create([
            'role' => 'admin',
            'honor_harian' => 0,
        ]);

        $now = now('Asia/Jakarta');
        PresensiKaryawan::create([
            'user_id' => $pegawaiZero->id,
            'tgl_presensi' => $now->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '16:00:00',
            'status' => 'hadir',
        ]);

        /** @var PayrollService $payrollService */
        $payrollService = app(PayrollService::class);
        $result = $payrollService->calculatePegawaiPayroll($pegawaiZero, $now->month, $now->year);

        $this->assertSame(0.0, (float) $result['tarif_harian']);
        $this->assertSame(0.0, (float) $result['subtotal_kehadiran']);
    }

    public function test_rupiah_formatted_inputs_are_normalized_and_stored_accurately(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.lembur.kategori.store'), [
            'kode_kategori' => 'uji_format_rupiah',
            'nama_kategori' => 'Kategori Uji Rupiah',
            'nominal_default' => 'Rp. 5.000.000',
            'keterangan' => 'Uji normalisasi input Rp. 5.000.000',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('kategori_lembur', [
            'kode_kategori' => 'uji_format_rupiah',
            'nominal_default' => 5000000,
        ]);

        $viewRes = $this->actingAs($admin)->get(route('admin.lembur.kategori.index'));
        $viewRes->assertOk();
        $viewRes->assertSee('Rp. 5.000.000');
    }
}
