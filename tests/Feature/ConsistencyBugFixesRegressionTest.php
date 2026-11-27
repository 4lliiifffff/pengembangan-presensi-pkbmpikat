<?php

namespace Tests\Feature;

use App\Models\JadwalSesi;
use App\Models\JenjangPaket;
use App\Models\Kelas;
use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\WebPushService;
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
}
