<?php

namespace Tests\Feature;

use App\Exports\PayrollRekapExport;
use App\Models\JenjangPaket;
use App\Models\KategoriLembur;
use App\Models\KategoriTutorial;
use App\Models\KegiatanLembur;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\PayrollPeriod;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
use App\Models\PresensiLembur;
use App\Models\Tutor;
use App\Models\User;
use App\Services\LemburService;
use App\Services\PayrollService;
use Database\Seeders\KategoriLemburSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AuditLemburPayrollSimpikatRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $kepsek;

    protected User $tutorUser;

    protected Tutor $tutor;

    protected KategoriLembur $kategoriRapat;

    protected function setUp(): void
    {
        parent::setUp();

        (new KategoriLemburSeeder)->run();
        $this->kategoriRapat = KategoriLembur::where('kode_kategori', 'rapat_dewan_guru')->firstOrFail();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'nama_lengkap' => 'Admin Audit',
            'honor_harian' => 25000,
        ]);

        $this->kepsek = User::factory()->create([
            'role' => 'kepala_sekolah',
            'nama_lengkap' => 'Kepsek Audit',
            'honor_harian' => 25000,
        ]);

        $this->tutorUser = User::factory()->create([
            'role' => 'tutor',
            'nama_lengkap' => 'Tutor Audit',
        ]);

        $this->tutor = Tutor::create([
            'user_id' => $this->tutorUser->id,
            'nik' => '3273010101909999',
            'nama_lengkap' => 'Tutor Audit',
            'email' => 'tutor.audit@pkbmpikat.com',
            'no_hp' => '081234567899',
        ]);
    }

    public function test_c01_and_c02_tutor_with_lembur_renders_payroll_slip_pdf_and_locked_period_separates_lembur(): void
    {
        $kategoriKbm = KategoriTutorial::create([
            'nama_kategori' => 'Komunitas Reguler',
            'jenis_layanan' => 'komunitas',
            'durasi_jam' => 2.0,
            'nominal_honor' => 75000,
            'is_abk' => false,
            'is_gabungan' => false,
            'is_flat_pertemuan' => false,
            'urutan' => 1,
            'is_aktif' => true,
        ]);

        $jenjang = JenjangPaket::create(['kode' => 'paket_c', 'nama_jenjang' => 'Paket C', 'urutan' => 3, 'is_aktif' => true]);
        $kelas = Kelas::create(['nama_kelas' => 'Paket C - Kelas 10', 'jenjang_paket' => 'paket_c', 'jenjang_paket_id' => $jenjang->id]);
        $murid = Murid::create([
            'no_absen' => 'MRD-901',
            'nama_murid' => 'Andi Murid',
            'nama_wali' => 'Wali Andi',
            'no_hp' => '081234567801',
            'kelas_id' => $kelas->id,
            'tutor_id' => $this->tutor->id,
            'status_siswa' => 'aktif',
        ]);

        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'murid_id' => $murid->id,
            'kategori_tutorial_id' => $kategoriKbm->id,
            'tgl_presensi' => '2026-11-05',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'hadir',
            'nominal_honor_snapshot' => 75000,
        ]);

        PresensiLembur::create([
            'user_id' => $this->tutorUser->id,
            'tgl_presensi' => '2026-11-12',
            'jam_masuk' => '13:00:00',
            'jam_keluar' => '15:00:00',
            'nominal_honor_sesi' => 50000,
            'status_verifikasi' => 'disetujui',
            'catatan_kegiatan' => 'Rapat Evaluasi Semester',
        ]);

        /** @var PayrollService $payrollService */
        $payrollService = app(PayrollService::class);
        $period = $payrollService->generateDraftPeriod(11, 2026, $this->admin->id);
        $period = $payrollService->verifyPeriod($period, $this->admin->id);
        $period = $payrollService->lockPeriod($period, $this->kepsek->id);
        $period = $payrollService->publishPeriod($period, $this->admin->id);

        // C-02: Locked period harus memisahkan lembur dari sesi KBM
        $lockedPayroll = $payrollService->buildTutorPayrollFromLockedPeriod($this->tutor, 11, 2026, $period);
        $this->assertEquals(1, $lockedPayroll['total_sesi_hadir']);
        $this->assertEquals(2.0, $lockedPayroll['total_jam']);
        $this->assertEquals(75000, $lockedPayroll['subtotal_kbm']);
        $this->assertEquals(50000, $lockedPayroll['subtotal_lembur']);
        $this->assertEquals(125000, $lockedPayroll['total_honor']);
        $this->assertCount(1, $lockedPayroll['lembur_items']);
        $this->assertCount(1, $lockedPayroll['session_rows']);

        // C-02: Ekspor SIMPIKAT dari periode locked harus tetap menandai rapat sebagai 'rapat'
        $simpikat = $payrollService->formatForSimpikat($this->tutor, 11, 2026);
        $this->assertEquals(1, $simpikat['ringkasan']['total_sesi_kbm']);
        $this->assertEquals(1, $simpikat['ringkasan']['total_sesi_lembur']);
        $this->assertEquals('rapat', collect($simpikat['data'])->last()['jenis']);

        // C-01: Render halaman Tutor Payroll & PDF Slip tidak boleh crash HTTP 500
        $this->actingAs($this->tutorUser)
            ->get(route('tutor.payroll.index', ['bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Rapat Evaluasi Semester')
            ->assertSee('Rp. 125.000');

        $this->actingAs($this->tutorUser)
            ->get(route('tutor.payroll.pdf', ['bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->admin)
            ->get(route('admin.payroll.slip-pdf', [$this->tutor->id, 'bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // H-04: Halaman Detail Payroll Admin menampilkan seksi lembur
        $this->actingAs($this->admin)
            ->get(route('admin.payroll.show', [$this->tutor->id, 'bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Rapat Evaluasi Semester')
            ->assertSee('Rincian Honor Lembur');
    }

    public function test_c03_and_h01_checkin_validates_file_blocks_cancelled_and_uninvited_tutors(): void
    {
        /** @var LemburService $lemburService */
        $lemburService = app(LemburService::class);
        $uninvitedTutor = User::factory()->create(['role' => 'tutor', 'nama_lengkap' => 'Tutor Tidak Diundang']);

        $kegiatan = $lemburService->createKegiatanRapat([
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'judul_kegiatan' => 'Rapat Internal Khusus',
            'tgl_kegiatan' => date('Y-m-d'),
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'peserta_ids' => [$this->tutorUser->id, $this->tutorUser->id], // duplikat harus dideduplikasi
        ], $this->admin->id);

        // H-01: Peserta undangan awalnya berstatus 'menunggu' (belum otomatis dibayar sebelum check-in)
        $this->assertEquals(1, $kegiatan->presensiLemburs()->count());
        $this->assertDatabaseHas('presensi_lembur', [
            'kegiatan_lembur_id' => $kegiatan->id,
            'user_id' => $this->tutorUser->id,
            'status_verifikasi' => 'menunggu',
        ]);

        // C-03: Upload file non-gambar ditolak
        $fakePhp = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->actingAs($this->tutorUser)
            ->post(route('tutor.lembur.checkin', $kegiatan->id), ['foto_bukti' => $fakePhp])
            ->assertSessionHasErrors('foto_bukti');

        // C-03: Tutor yang tidak diundang tidak bisa check-in ke rapat tertutup
        $this->actingAs($uninvitedTutor)
            ->post(route('tutor.lembur.checkin', $kegiatan->id), ['catatan' => 'Ikut menyusup'])
            ->assertSessionHas('error');

        // Peserta yang diundang bisa check-in
        $this->actingAs($this->tutorUser)
            ->post(route('tutor.lembur.checkin', $kegiatan->id), ['catatan' => 'Hadir rapat'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('presensi_lembur', [
            'kegiatan_lembur_id' => $kegiatan->id,
            'user_id' => $this->tutorUser->id,
            'status_verifikasi' => 'disetujui',
        ]);

        // C-03: Rapat yang dibatalkan menolak check-in
        $kegiatanBatal = KegiatanLembur::create([
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'penyelenggara_id' => $this->admin->id,
            'judul_kegiatan' => 'Rapat Dibatalkan',
            'tgl_kegiatan' => date('Y-m-d'),
            'nominal_per_sesi' => 50000,
            'status' => 'dibatalkan',
        ]);

        $this->actingAs($this->tutorUser)
            ->post(route('tutor.lembur.checkin', $kegiatanBatal->id))
            ->assertSessionHas('error');
    }

    public function test_h07_verifikasi_blocks_self_approval_reverification_and_locked_period(): void
    {
        /** @var LemburService $lemburService */
        $lemburService = app(LemburService::class);

        // Self-approval harus ditolak
        $adminLembur = $lemburService->submitPengajuanLemburMandiri($this->admin, [
            'kategori_lembur_id' => $this->kategoriRapat->id,
            'tgl_presensi' => '2026-11-10',
            'catatan_kegiatan' => 'Lembur Input Dapodik',
        ]);

        try {
            $lemburService->verifikasiPresensiLembur($adminLembur, 'disetujui', $this->admin->id);
            $this->fail('Self-approval seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('milik Anda sendiri', $e->getMessage());
        }

        // Kepsek menyetujui lembur admin -> berhasil
        $approved = $lemburService->verifikasiPresensiLembur($adminLembur, 'disetujui', $this->kepsek->id, 'Sah');
        $this->assertEquals('disetujui', $approved->status_verifikasi);

        // Re-verification (idempotensi) harus ditolak
        try {
            $lemburService->verifikasiPresensiLembur($approved, 'ditolak', $this->kepsek->id);
            $this->fail('Re-verification seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sudah diverifikasi', $e->getMessage());
        }

        // Periode payroll locked menolak pengajuan baru pada bulan tersebut
        PayrollPeriod::create([
            'periode_bulan' => '2026-10',
            'status' => PayrollPeriod::STATUS_LOCKED,
            'dibuat_oleh' => $this->admin->id,
        ]);

        try {
            $lemburService->submitPengajuanLemburMandiri($this->tutorUser, [
                'kategori_lembur_id' => $this->kategoriRapat->id,
                'tgl_presensi' => '2026-10-15',
                'catatan_kegiatan' => 'Klaim telat bulan terkunci',
            ]);
            $this->fail('Pengajuan pada periode locked seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('2026-10', $e->getMessage());
        }
    }

    public function test_h02_h03_m04_m05_pegawai_payroll_locked_export_unclosed_exclusion_and_honor_harian_update(): void
    {
        // M-04: Admin dapat mengubah honor_harian pegawai
        $this->actingAs($this->admin)->put(route('admin.karyawan.update', $this->kepsek->id), [
            'nama_lengkap' => $this->kepsek->nama_lengkap,
            'nik' => $this->kepsek->nik,
            'role' => 'kepala_sekolah',
            'honor_harian' => 35000,
            'no_hp' => '081234567890',
        ])->assertRedirect(route('admin.karyawan.index'));

        $this->kepsek->refresh();
        $this->assertEquals(35000.0, (float) $this->kepsek->honor_harian);

        // 1 hari lengkap (masuk + pulang) + 1 hari belum clock-out (M-05 tidak boleh dihitung)
        PresensiKaryawan::create([
            'user_id' => $this->kepsek->id,
            'tgl_presensi' => '2026-11-02',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '16:00:00',
            'status' => 'hadir',
        ]);
        PresensiKaryawan::create([
            'user_id' => $this->kepsek->id,
            'tgl_presensi' => '2026-11-03',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => null,
            'status' => 'hadir',
        ]);

        /** @var PayrollService $payrollService */
        $payrollService = app(PayrollService::class);
        $period = $payrollService->generateDraftPeriod(11, 2026, $this->admin->id);
        $period = $payrollService->verifyPeriod($period, $this->admin->id);
        $payrollService->lockPeriod($period, $this->kepsek->id);

        // Ubah honor_harian setelah lock -> ekspor SIMPIKAT tetap harus pakai snapshot locked (35.000)
        $this->kepsek->update(['honor_harian' => 99000]);

        $simpikatPegawai = $payrollService->formatPegawaiForSimpikat(11, 2026);
        $kepsekRow = collect($simpikatPegawai['data'])->firstWhere('user_id', $this->kepsek->id);
        $this->assertNotNull($kepsekRow);
        $this->assertEquals(1, $kepsekRow['hari_hadir']);
        $this->assertEquals(35000.0, $kepsekRow['total_honor']);

        // H-03: PayrollRekapExport menyertakan pegawai agar total baris cocok dengan total_anggaran_global
        $summary = $payrollService->generatePayrollSummary(11, 2026);
        $export = new PayrollRekapExport($summary);
        $this->assertEquals($summary['total_anggaran_global'], $export->collection()->sum('total_honor'));
    }
}
