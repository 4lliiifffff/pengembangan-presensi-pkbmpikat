<?php

namespace Tests\Feature;

use App\Models\Magang;
use App\Models\PengajuanLupaLapor;
use App\Models\PresensiKaryawan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MagangLupaLaporDanKoreksiTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $magangUser;

    protected Magang $magangProfile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'nama_lengkap' => 'Super Administrator PKBM',
        ]);

        $this->magangUser = User::factory()->create([
            'role' => 'magang',
            'nama_lengkap' => 'Rizky Mahasiswa Magang',
        ]);

        $this->magangProfile = Magang::create([
            'user_id' => $this->magangUser->id,
            'asal_instansi' => 'Universitas Pendidikan Indonesia',
            'nim' => '2105123456',
            'jurusan' => 'Teknologi Pendidikan',
            'tgl_mulai' => Carbon::now()->subMonths(1)->toDateString(),
            'tgl_selesai' => Carbon::now()->addMonths(2)->toDateString(),
            'status' => 'aktif',
        ]);
    }

    public function test_magang_dapat_mengakses_halaman_pengajuan_lupa_lapor()
    {
        $response = $this->actingAs($this->magangUser)
            ->get(route('magang.lupa-lapor'));

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Lupa Lapor');
        $response->assertSee('Data Presensi Magang');
    }

    public function test_magang_dapat_mengajukan_permohonan_lupa_lapor_secara_mandiri()
    {
        $tanggalKemarin = Carbon::yesterday('Asia/Jakarta')->toDateString();

        $response = $this->actingAs($this->magangUser)
            ->post(route('magang.lupa-lapor.store'), [
                'tanggal' => $tanggalKemarin,
                'jam_mulai' => '08:30',
                'jam_selesai' => '17:00',
                'alasan' => 'Baterai smartphone habis saat jam pulang sehingga tidak dapat presensi keluar',
            ]);

        $response->assertRedirect(route('magang.lupa-lapor'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'murid_id' => null,
            'tanggal' => $tanggalKemarin,
            'status' => 'pending',
        ]);
    }

    public function test_admin_dapat_menyetujui_lupa_lapor_magang_dan_mensinkronkan_presensi_karyawan()
    {
        $tanggalKemarin = Carbon::yesterday('Asia/Jakarta')->toDateString();

        // Presensi awal masuk tanpa checkout pulang
        $presensiAwal = PresensiKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $tanggalKemarin,
            'jam_mulai' => '08:30:00',
            'jam_selesai' => null,
            'status' => 'proses',
            'status_kehadiran' => 'H',
        ]);

        $pengajuan = PengajuanLupaLapor::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tanggal' => $tanggalKemarin,
            'jam_mulai' => '08:30:00',
            'jam_selesai' => '17:15:00',
            'alasan' => 'Kendala baterai gawai drop saat hendak foto pulang',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->patch(route('admin.lupa-lapor.setujui', $pengajuan->id), [
                'catatan' => 'Disetujui berdasarkan konfirmasi logbook magang',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Pengajuan berubah status
        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $pengajuan->id,
            'status' => 'disetujui',
            'verifikator_id' => $this->adminUser->id,
        ]);

        // Presensi karyawan ter-update dengan jam selesai
        $this->assertDatabaseHas('presensi_karyawan', [
            'id' => $presensiAwal->id,
            'jam_selesai' => '17:15:00',
            'status' => 'hadir',
            'status_kehadiran' => 'H',
        ]);
    }

    public function test_admin_dapat_langsung_mengoreksi_jam_pulang_magang_opsi_a()
    {
        $tanggal = Carbon::yesterday('Asia/Jakarta')->toDateString();

        $presensi = PresensiKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => null,
            'status' => 'proses',
            'status_kehadiran' => 'H',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->patch(route('admin.magang.presensi.koreksi', $presensi->id), [
                'jam_selesai' => '17:00',
                'catatan' => 'Koreksi cepat via konfirmasi WhatsApp pembina',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('presensi_karyawan', [
            'id' => $presensi->id,
            'jam_selesai' => '17:00:00',
            'status' => 'hadir',
            'status_kehadiran' => 'H',
        ]);
    }

    public function test_magang_dapat_membatalkan_pengajuan_lupa_lapor_yang_masih_pending()
    {
        $pengajuan = PengajuanLupaLapor::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tanggal' => Carbon::yesterday('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '08:30:00',
            'jam_selesai' => '17:00:00',
            'alasan' => 'Alasan keliru mau diperbaiki',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->magangUser)
            ->delete(route('magang.lupa-lapor.destroy', $pengajuan->id));

        $response->assertRedirect(route('magang.lupa-lapor'));
        $this->assertDatabaseMissing('pengajuan_lupa_lapor', [
            'id' => $pengajuan->id,
        ]);
    }

    public function test_setelah_presensi_disetujui_admin_dashboard_magang_tidak_lagi_menampilkan_peringatan_unclosed()
    {
        $tanggalKemarin = Carbon::yesterday('Asia/Jakarta')->toDateString();

        $presensi = PresensiKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $tanggalKemarin,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => null,
            'status' => 'proses',
            'status_kehadiran' => 'H',
        ]);

        $pengajuan = PengajuanLupaLapor::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tanggal' => $tanggalKemarin,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '17:00:00',
            'alasan' => 'Lupa checkout kemarin sore',
            'status' => 'pending',
        ]);

        // Sebelum disetujui, dashboard magang mendeteksi sesi ini
        $dashSebelum = $this->actingAs($this->magangUser)->get(route('magang.dashboard'));
        $dashSebelum->assertStatus(200);
        $dashSebelum->assertSee('Presensi Pulang Terlewat');

        // Admin menyetujui pengajuan lupa lapor
        $this->actingAs($this->adminUser)->patch(route('admin.lupa-lapor.setujui', $pengajuan->id), [
            'catatan' => 'Presensi disahkan',
        ]);

        // Setelah disetujui, dashboard magang TIDAK BOLEH lagi menampilkan banner peringatan
        $dashSetelah = $this->actingAs($this->magangUser)->get(route('magang.dashboard'));
        $dashSetelah->assertStatus(200);
        $dashSetelah->assertDontSee('Presensi Pulang Terlewat');
        $this->assertNull($dashSetelah->viewData('unclosedPastSession'));
    }
}
