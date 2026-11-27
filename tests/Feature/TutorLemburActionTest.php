<?php

namespace Tests\Feature;

use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PresensiLembur;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutorLemburActionTest extends TestCase
{
    use RefreshDatabase;

    protected User $tutorUser;

    protected Tutor $tutor;

    protected User $admin;

    protected KategoriLembur $kategoriRapat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tutorUser = User::factory()->create(['role' => 'tutor', 'nama_lengkap' => 'Tutor Maya']);
        $this->tutor = Tutor::create([
            'user_id' => $this->tutorUser->id,
            'nik' => '3273010101900003',
            'nama_lengkap' => 'Tutor Maya',
            'email' => 'maya@test.com',
            'no_hp' => '081234567890',
        ]);

        $this->admin = User::factory()->create(['role' => 'admin', 'nama_lengkap' => 'Admin PKBM']);

        $this->kategoriRapat = KategoriLembur::create([
            'kode_kategori' => 'rapat_dewan_guru',
            'nama_kategori' => 'Rapat Dewan Guru & Pengurus',
            'nominal_default' => 50000,
            'is_aktif' => true,
        ]);
    }

    public function test_tutor_can_view_lembur_page(): void
    {
        $response = $this->actingAs($this->tutorUser)->get(route('tutor.lembur.index'));
        $response->assertStatus(200);
        $response->assertViewIs('tutor.lembur');
        $response->assertSee('Lembur & Rapat');
        $response->assertSee('pengajuanPage', false);
        $response->assertSee('kpi-grid', false);
        $response->assertSee('tabBar', false);
        $response->assertSee('fileUploadBox', false);
    }

    public function test_tutor_lembur_page_renders_responsive_dual_view_for_riwayat(): void
    {
        PresensiLembur::create([
            'user_id' => $this->tutorUser->id,
            'tgl_presensi' => date('Y-m-d'),
            'jam_masuk' => '08:00',
            'jam_keluar' => '11:00',
            'catatan_kegiatan' => 'Piket Persiapan Ujian',
            'status_verifikasi' => 'disetujui',
            'nominal_honor_sesi' => 50000,
        ]);

        $response = $this->actingAs($this->tutorUser)->get(route('tutor.lembur.index'));
        $response->assertStatus(200);
        $response->assertSee('table-responsive-desktop', false);
        $response->assertSee('mobile-card-list', false);
    }

    public function test_tutor_can_checkin_rapat_assigned(): void
    {
        $kegiatan = KegiatanLembur::create([
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'penyelenggara_id' => $this->admin->id,
            'judul_kegiatan' => 'Rapat Koordinasi Tutor PKBM',
            'tgl_kegiatan' => date('Y-m-d'),
            'jam_mulai' => '13:00',
            'nominal_per_sesi' => 50000,
            'status' => 'terjadwal',
        ]);

        $response = $this->actingAs($this->tutorUser)->post(route('tutor.lembur.checkin', $kegiatan->id), [
            'catatan' => 'Hadir rapat ruang guru',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('presensi_lembur', [
            'kegiatan_lembur_id' => $kegiatan->id,
            'user_id' => $this->tutorUser->id,
            'status_verifikasi' => 'disetujui',
            'nominal_honor_sesi' => 50000,
        ]);
    }

    public function test_tutor_can_submit_mandiri_lembur(): void
    {
        $response = $this->actingAs($this->tutorUser)->post(route('tutor.lembur.store'), [
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'judul_kegiatan' => 'Piket Ujian Mandiri',
            'tgl_presensi' => date('Y-m-d'),
            'jam_masuk' => '08:00',
            'jam_keluar' => '11:00',
            'catatan_kegiatan' => 'Menjaga ruang ujian Paket B',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('presensi_lembur', [
            'user_id' => $this->tutorUser->id,
            'catatan_kegiatan' => 'Menjaga ruang ujian Paket B',
            'status_verifikasi' => 'menunggu',
            'nominal_honor_sesi' => 50000,
        ]);
    }
}
