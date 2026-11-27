<?php

namespace Tests\Feature;

use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PresensiLembur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLemburManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $tutorUser;

    protected KategoriLembur $kategoriRapat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama_lengkap' => 'Admin Test']);
        $this->tutorUser = User::factory()->create(['role' => 'tutor', 'nama_lengkap' => 'Tutor Maya']);

        $this->kategoriRapat = KategoriLembur::create([
            'kode_kategori' => 'rapat_dewan_guru',
            'nama_kategori' => 'Rapat Dewan Guru & Pengurus',
            'nominal_default' => 50000,
            'is_aktif' => true,
        ]);
    }

    public function test_admin_can_access_lembur_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.lembur.index'));
        $response->assertStatus(200);
        $response->assertViewIs('admin.lembur.index');
        $response->assertSee('Lembur & Rapat');
    }

    public function test_admin_can_create_kategori_lembur(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.lembur.kategori.store'), [
            'kode_kategori' => 'piket_ujian',
            'nama_kategori' => 'Piket Panitia Ujian Sekolah',
            'nominal_default' => 40000,
            'keterangan' => 'Honor flat per sesi piket ujian',
            'is_aktif' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('kategori_lembur', [
            'kode_kategori' => 'piket_ujian',
            'nominal_default' => 40000,
        ]);
    }

    public function test_admin_can_schedule_rapat_bersama(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.lembur.rapat.store'), [
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'judul_kegiatan' => 'Rapat Pleno Semester Genap',
            'deskripsi' => 'Pembahasan jadwal KBM dan modul',
            'tgl_kegiatan' => '2026-11-25',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'nominal_per_sesi' => 50000,
            'peserta_ids' => [$this->tutorUser->id],
        ]);

        $response->assertRedirect(route('admin.lembur.index'));
        $this->assertDatabaseHas('kegiatan_lembur', [
            'judul_kegiatan' => 'Rapat Pleno Semester Genap',
            'nominal_per_sesi' => 50000,
        ]);

        $this->assertDatabaseHas('presensi_lembur', [
            'user_id' => $this->tutorUser->id,
            'status_verifikasi' => 'disetujui',
        ]);
    }

    public function test_admin_can_verify_mandiri_lembur(): void
    {
        $presensi = PresensiLembur::create([
            'user_id' => $this->tutorUser->id,
            'tgl_presensi' => '2026-11-20',
            'nominal_honor_sesi' => 50000,
            'catatan_kegiatan' => 'Lembur Pembuatan Modul Ajar',
            'status_verifikasi' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.lembur.verifikasi', $presensi->id), [
            'status' => 'disetujui',
            'catatan' => 'Pekerjaan modul terverifikasi',
        ]);

        $response->assertRedirect();
        $presensi->refresh();
        $this->assertEquals('disetujui', $presensi->status_verifikasi);
        $this->assertEquals($this->admin->id, $presensi->verifikator_id);
    }

    public function test_admin_can_filter_lembur_and_views_render_consistent_components(): void
    {
        KegiatanLembur::create([
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'penyelenggara_id' => $this->admin->id,
            'judul_kegiatan' => 'Rapat Pleno Dewan Guru',
            'tgl_kegiatan' => '2026-11-25',
            'nominal_per_sesi' => 50000,
            'status' => 'terjadwal',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.lembur.index', [
            'bulan' => 11,
            'tahun' => 2026,
            'kategori_id' => $this->kategoriRapat->id,
            'cari' => 'Pleno',
        ]));

        $response->assertStatus(200);
        $response->assertSee('laporanFilterCard', false);
        $response->assertSee('laporanFilterHeaderMobile', false);
        $response->assertSee('btnToggleFilterMobile', false);
        $response->assertSee('kpi-grid', false);
        $response->assertSee('table-responsive-desktop', false);
        $response->assertSee('mobile-card-list', false);
    }
}
