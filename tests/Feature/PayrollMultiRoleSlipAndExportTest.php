<?php

namespace Tests\Feature;

use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PresensiLembur;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollMultiRoleSlipAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $kepsek;

    protected User $tutorUser;

    protected Tutor $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'nama_lengkap' => 'Admin Keuangan',
            'honor_harian' => 25000,
        ]);

        $this->kepsek = User::factory()->create([
            'role' => 'kepala_sekolah',
            'nama_lengkap' => 'Kepala Sekolah PKBM',
            'honor_harian' => 25000,
        ]);

        $this->tutorUser = User::factory()->create([
            'role' => 'tutor',
            'nama_lengkap' => 'Tutor Budi',
        ]);

        $this->tutor = Tutor::create([
            'user_id' => $this->tutorUser->id,
            'nik' => '3273010101900004',
            'nama_lengkap' => 'Tutor Budi',
            'email' => 'budi@test.com',
            'no_hp' => '081234567891',
        ]);
    }

    public function test_admin_can_view_payroll_index_tutor_and_pegawai_tabs(): void
    {
        $responseTutor = $this->actingAs($this->admin)->get(route('admin.payroll.index', ['tab' => 'tutor']));
        $responseTutor->assertStatus(200);
        $responseTutor->assertSee('Honor Mengajar Tutor (KBM)');

        $responsePegawai = $this->actingAs($this->admin)->get(route('admin.payroll.index', ['tab' => 'pegawai']));
        $responsePegawai->assertStatus(200);
        $responsePegawai->assertSee('Daftar Honor Pegawai');
        $responsePegawai->assertSee('Admin Keuangan');
        $responsePegawai->assertSee('Kepala Sekolah PKBM');
    }

    public function test_admin_can_export_pegawai_slip_pdf(): void
    {
        $kategori = KategoriLembur::create([
            'kode_kategori' => 'rapat_dinas',
            'nama_kategori' => 'Rapat Dinas Bulanan',
            'nominal_default' => 50000,
            'is_aktif' => true,
        ]);

        $kegiatan = KegiatanLembur::create([
            'kategori_lembur_id' => $kategori->id,
            'penyelenggara_id' => $this->admin->id,
            'judul_kegiatan' => 'Rapat Koordinasi Dinas Pendidikan',
            'tgl_kegiatan' => date('Y-m-d'),
            'jam_mulai' => '09:00',
            'nominal_per_sesi' => 50000,
            'status' => 'terjadwal',
        ]);

        PresensiLembur::create([
            'kegiatan_lembur_id' => $kegiatan->id,
            'user_id' => $this->admin->id,
            'tgl_presensi' => date('Y-m-d'),
            'jam_masuk' => '09:00:00',
            'status_verifikasi' => 'disetujui',
            'nominal_honor_sesi' => 50000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.payroll.pegawai-slip-pdf', [
            'userId' => $this->admin->id,
            'bulan' => date('n'),
            'tahun' => date('Y'),
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_kepsek_can_export_pegawai_slip_pdf(): void
    {
        $response = $this->actingAs($this->kepsek)->get(route('kepsek.payroll.pegawai-slip-pdf', [
            'userId' => $this->kepsek->id,
            'bulan' => date('n'),
            'tahun' => date('Y'),
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_tutor_payroll_page_renders_cleanly(): void
    {
        $response = $this->actingAs($this->tutorUser)->get(route('tutor.payroll.index'));
        $response->assertStatus(200);
        $response->assertSee('Slip Gaji Digital Tutor');
    }
}
