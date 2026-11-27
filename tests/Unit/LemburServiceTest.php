<?php

namespace Tests\Unit;

use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PresensiLembur;
use App\Models\User;
use App\Services\LemburService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LemburServiceTest extends TestCase
{
    use RefreshDatabase;

    protected LemburService $lemburService;

    protected User $admin;

    protected User $tutorUser;

    protected KategoriLembur $kategoriRapat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lemburService = app(LemburService::class);
        $this->admin = User::factory()->create(['role' => 'admin', 'nama_lengkap' => 'Admin PKBM']);
        $this->tutorUser = User::factory()->create(['role' => 'tutor', 'nama_lengkap' => 'Tutor Budi']);

        $this->kategoriRapat = KategoriLembur::create([
            'kode_kategori' => 'rapat_dewan_guru',
            'nama_kategori' => 'Rapat Dewan Guru & Pengurus',
            'nominal_default' => 50000,
            'is_aktif' => true,
        ]);
    }

    public function test_can_create_kegiatan_rapat_bersama(): void
    {
        $kegiatan = $this->lemburService->createKegiatanRapat([
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'judul_kegiatan' => 'Rapat Koordinasi Tengah Semester',
            'deskripsi' => 'Evaluasi capaian kurikulum',
            'tgl_kegiatan' => '2026-11-20',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'nominal_per_sesi' => 50000,
            'peserta_ids' => [$this->tutorUser->id, $this->admin->id],
        ], $this->admin->id);

        $this->assertDatabaseHas('kegiatan_lembur', [
            'id' => $kegiatan->id,
            'judul_kegiatan' => 'Rapat Koordinasi Tengah Semester',
            'nominal_per_sesi' => 50000,
        ]);

        $this->assertEquals(2, $kegiatan->presensiLemburs()->count());
    }

    public function test_checkin_rapat_records_attendance_and_prevents_duplicate(): void
    {
        $kegiatan = KegiatanLembur::create([
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'penyelenggara_id' => $this->admin->id,
            'judul_kegiatan' => 'Rapat Kurikulum',
            'tgl_kegiatan' => '2026-11-20',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'nominal_per_sesi' => 50000,
            'status' => 'terjadwal',
        ]);

        $presensi = $this->lemburService->checkInRapat($kegiatan, $this->tutorUser, 'bukti_rapat.jpg', 'Hadir tepat waktu');

        $this->assertEquals('disetujui', $presensi->status_verifikasi);
        $this->assertEquals(50000, $presensi->nominal_honor_sesi);
        $this->assertEquals('bukti_rapat.jpg', $presensi->foto_bukti);

        // Tidak boleh check-in ganda
        $this->expectException(DomainException::class);
        $this->lemburService->checkInRapat($kegiatan, $this->tutorUser);
    }

    public function test_submit_and_verify_pengajuan_lembur_mandiri(): void
    {
        $presensi = $this->lemburService->submitPengajuanLemburMandiri($this->tutorUser, [
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'judul_kegiatan' => 'Piket Panitia Tryout Mandiri',
            'tgl_presensi' => '2026-11-21',
            'jam_masuk' => '08:00',
            'jam_keluar' => '12:00',
            'catatan_kegiatan' => 'Menjaga dan mengoreksi naskah tryout',
            'foto_bukti' => 'foto_piket.jpg',
        ]);

        $this->assertEquals('menunggu', $presensi->status_verifikasi);
        $this->assertEquals(50000, $presensi->nominal_honor_sesi);

        // Verifikasi setujui oleh Admin
        $approved = $this->lemburService->verifikasiPresensiLembur($presensi, 'disetujui', $this->admin->id, 'Disetujui untuk dihitung di payroll');
        $this->assertEquals('disetujui', $approved->status_verifikasi);
        $this->assertEquals($this->admin->id, $approved->verifikator_id);
    }

    public function test_get_approved_lembur_filters_by_period_and_status(): void
    {
        $kegiatan = KegiatanLembur::create([
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'penyelenggara_id' => $this->admin->id,
            'judul_kegiatan' => 'Rapat Bulanan',
            'tgl_kegiatan' => '2026-11-15',
            'nominal_per_sesi' => 50000,
        ]);

        // 1 Disetujui
        PresensiLembur::create([
            'kegiatan_lembur_id' => $kegiatan->id,
            'user_id' => $this->tutorUser->id,
            'tgl_presensi' => '2026-11-15',
            'nominal_honor_sesi' => 50000,
            'status_verifikasi' => 'disetujui',
        ]);

        // 1 Menunggu (tidak boleh masuk payroll)
        PresensiLembur::create([
            'user_id' => $this->tutorUser->id,
            'tgl_presensi' => '2026-11-18',
            'nominal_honor_sesi' => 50000,
            'status_verifikasi' => 'menunggu',
        ]);

        $approvedList = $this->lemburService->getApprovedLemburForUserInPeriod(
            $this->tutorUser->id,
            Carbon::parse('2026-11-01'),
            Carbon::parse('2026-11-30')
        );

        $this->assertCount(1, $approvedList);
        $this->assertEquals(50000, $approvedList->sum('nominal_honor_sesi'));
    }
}
