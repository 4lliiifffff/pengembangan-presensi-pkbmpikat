<?php

namespace Tests\Feature;

use App\Models\Magang;
use App\Models\PengajuanIzinSakit;
use App\Models\PresensiKaryawan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MagangPengajuanIzinTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $kepsekUser;

    protected User $magangUser;

    protected Magang $magangProfile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'nama_lengkap' => 'Super Administrator PKBM',
        ]);

        $this->kepsekUser = User::factory()->create([
            'role' => 'kepala_sekolah',
            'nama_lengkap' => 'Kepala Sekolah PKBM',
        ]);

        $this->magangUser = User::factory()->create([
            'role' => 'magang',
            'nama_lengkap' => 'Nadia Peserta Magang',
        ]);

        $this->magangProfile = Magang::create([
            'user_id' => $this->magangUser->id,
            'asal_instansi' => 'Politeknik Negeri Subang',
            'nim_nisn' => '2105998877',
            'jurusan_prodi' => 'D3 Sistem Informasi',
            'tgl_mulai_magang' => Carbon::now()->subMonth()->toDateString(),
            'tgl_selesai_magang' => Carbon::now()->addMonths(2)->toDateString(),
            'status' => 'aktif',
        ]);
    }

    public function test_magang_dapat_membuka_halaman_pengajuan_izin_dan_sakit(): void
    {
        $response = $this->actingAs($this->magangUser)->get(route('magang.pengajuan-izin'));

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Izin &amp; Sakit', false);
        $response->assertSee('PERIZINAN DIGITAL MAGANG');
        $response->assertSee('Ajukan Izin');
    }

    public function test_magang_dapat_mengirim_pengajuan_izin_dengan_role_magang(): void
    {
        $mulai = Carbon::tomorrow('Asia/Jakarta')->toDateString();
        $selesai = Carbon::tomorrow('Asia/Jakarta')->addDay()->toDateString();

        $response = $this->actingAs($this->magangUser)->post(route('magang.pengajuan-izin.store'), [
            'jenis' => 'izin',
            'tgl_mulai' => $mulai,
            'tgl_selesai' => $selesai,
            'alasan' => 'Menghadiri sidang tugas akhir di kampus pada tanggal tersebut',
        ]);

        $response->assertRedirect(route('magang.pengajuan-izin'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_izin_sakit', [
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => $mulai,
            'tgl_selesai' => $selesai,
            'status' => 'pending',
        ]);
    }

    public function test_magang_tidak_bisa_mengajukan_izin_yang_tumpang_tindih(): void
    {
        $tanggal = Carbon::tomorrow('Asia/Jakarta')->toDateString();

        PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => $tanggal,
            'tgl_selesai' => $tanggal,
            'alasan' => 'Pengajuan pertama yang masih menunggu verifikasi admin',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->magangUser)
            ->from(route('magang.pengajuan-izin'))
            ->post(route('magang.pengajuan-izin.store'), [
                'jenis' => 'sakit',
                'tgl_mulai' => $tanggal,
                'tgl_selesai' => $tanggal,
                'alasan' => 'Pengajuan kedua pada tanggal yang sama persis',
            ]);

        $response->assertRedirect(route('magang.pengajuan-izin'));
        $response->assertSessionHas('warning');

        $this->assertSame(1, PengajuanIzinSakit::where('user_id', $this->magangUser->id)->count());
    }

    public function test_admin_menyetujui_izin_magang_dan_presensi_karyawan_tersinkron(): void
    {
        $mulai = Carbon::yesterday('Asia/Jakarta')->toDateString();
        $selesai = Carbon::today('Asia/Jakarta')->toDateString();

        $pengajuan = PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'sakit',
            'tgl_mulai' => $mulai,
            'tgl_selesai' => $selesai,
            'alasan' => 'Demam tinggi dan disertai surat keterangan dokter',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->patch(route('admin.pengajuan-izin.setujui', $pengajuan->id), [
                'catatan_verifikasi' => 'Disetujui, surat dokter lengkap',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_izin_sakit', [
            'id' => $pengajuan->id,
            'status' => 'disetujui',
            'disetujui_oleh' => $this->adminUser->id,
        ]);

        foreach ([$mulai, $selesai] as $tanggal) {
            $this->assertDatabaseHas('presensi_karyawan', [
                'user_id' => $this->magangUser->id,
                'tgl_presensi' => $tanggal,
                'status' => 'sakit',
                'pengajuan_izin_sakit_id' => $pengajuan->id,
            ]);
        }

        // Tidak boleh menimpa presensi hadir aktual (foto kamera asli)
        $this->assertSame(0, PresensiKaryawan::where('user_id', $this->magangUser->id)->where('status', 'hadir')->count());
    }

    public function test_kepsek_menyetujui_izin_magang_dan_status_kehadiran_terisi(): void
    {
        $tanggal = Carbon::yesterday('Asia/Jakarta')->toDateString();

        $pengajuan = PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => $tanggal,
            'tgl_selesai' => $tanggal,
            'alasan' => 'Mengurus administrasi beasiswa di kampus asal',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->kepsekUser)
            ->patch(route('kepsek.pengajuan-izin.setujui', $pengajuan->id), [
                'catatan_verifikasi' => 'Disetujui oleh Kepala Sekolah',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('presensi_karyawan', [
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $tanggal,
            'status' => 'izin',
            'status_kehadiran' => 'I',
            'pengajuan_izin_sakit_id' => $pengajuan->id,
        ]);
    }

    public function test_izin_magang_tidak_menimpa_presensi_hadir_dengan_foto_kamera(): void
    {
        $tanggal = Carbon::yesterday('Asia/Jakarta')->toDateString();

        $presensi = PresensiKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '17:00:00',
            'foto_mulai' => 'presensi_magang/'.$this->magangUser->id.'/masuk.jpg',
            'foto_selesai' => 'presensi_magang/'.$this->magangUser->id.'/keluar.jpg',
            'status' => 'hadir',
            'status_kehadiran' => 'H',
        ]);

        $pengajuan = PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => $tanggal,
            'tgl_selesai' => $tanggal,
            'alasan' => 'Pengajuan keliru, seharusnya tidak menimpa presensi hadir',
            'status' => 'pending',
        ]);

        $this->actingAs($this->adminUser)
            ->patch(route('admin.pengajuan-izin.setujui', $pengajuan->id))
            ->assertRedirect();

        $this->assertDatabaseHas('presensi_karyawan', [
            'id' => $presensi->id,
            'status' => 'hadir',
            'foto_mulai' => 'presensi_magang/'.$this->magangUser->id.'/masuk.jpg',
        ]);
    }

    public function test_admin_menghapus_izin_magang_yang_disetujui_me_revert_presensi_karyawan(): void
    {
        $tanggal = Carbon::yesterday('Asia/Jakarta')->toDateString();

        $pengajuan = PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => $tanggal,
            'tgl_selesai' => $tanggal,
            'alasan' => 'Izin keluarga yang kemudian dibatalkan oleh peserta magang',
            'status' => 'disetujui',
            'disetujui_oleh' => $this->adminUser->id,
        ]);

        PresensiKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $tanggal,
            'status' => 'izin',
            'status_kehadiran' => 'I',
            'pengajuan_izin_sakit_id' => $pengajuan->id,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->delete(route('admin.pengajuan-izin.destroy', $pengajuan->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('pengajuan_izin_sakit', ['id' => $pengajuan->id]);
        $this->assertSame(0, PresensiKaryawan::where('user_id', $this->magangUser->id)->count());
    }

    public function test_magang_dapat_membatalkan_pengajuan_izin_yang_masih_pending(): void
    {
        $pengajuan = PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'tgl_selesai' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'alasan' => 'Salah memilih tanggal pengajuan izin',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->magangUser)
            ->delete(route('magang.pengajuan-izin.destroy', $pengajuan->id));

        $response->assertRedirect(route('magang.pengajuan-izin'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('pengajuan_izin_sakit', ['id' => $pengajuan->id]);
    }

    public function test_magang_tidak_bisa_membatalkan_pengajuan_yang_sudah_disetujui(): void
    {
        $pengajuan = PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'tgl_selesai' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'alasan' => 'Pengajuan yang sudah disetujui administrator',
            'status' => 'disetujui',
            'disetujui_oleh' => $this->adminUser->id,
        ]);

        $this->actingAs($this->magangUser)
            ->delete(route('magang.pengajuan-izin.destroy', $pengajuan->id))
            ->assertStatus(404);

        $this->assertDatabaseHas('pengajuan_izin_sakit', ['id' => $pengajuan->id]);
    }

    public function test_admin_melihat_pengajuan_izin_magang_pada_halaman_kelola_izin(): void
    {
        PengajuanIzinSakit::create([
            'user_id' => $this->magangUser->id,
            'role' => 'magang',
            'tutor_id' => null,
            'jenis' => 'izin',
            'tgl_mulai' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'tgl_selesai' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'alasan' => 'Keperluan administrasi kampus yang tidak bisa ditinggalkan',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.pengajuan-izin'));

        $response->assertStatus(200);
        $response->assertSee('Nadia Peserta Magang');
        $response->assertSee('MAGANG');
    }
}
