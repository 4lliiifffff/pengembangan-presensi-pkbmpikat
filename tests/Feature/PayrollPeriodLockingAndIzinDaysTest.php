<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\PayrollService;
use Database\Seeders\KategoriTutorialSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollPeriodLockingAndIzinDaysTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $kepsek;

    protected User $tutorUser;

    protected Tutor $tutor;

    protected Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KategoriTutorialSeeder::class);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kepsek = User::factory()->create(['role' => 'kepala_sekolah']);
        $this->tutorUser = User::factory()->create(['role' => 'tutor']);

        $this->tutor = Tutor::create([
            'user_id' => $this->tutorUser->id,
            'nik' => $this->tutorUser->nik,
            'nama_tutor' => $this->tutorUser->nama_lengkap,
            'nama_lengkap' => $this->tutorUser->nama_lengkap,
            'email' => $this->tutorUser->email,
            'no_hp' => '081234567890',
        ]);

        $this->kelas = Kelas::create([
            'nama_kelas' => 'Paket C - Kelas 11',
            'jenjang_paket' => 'paket_c',
            'tingkat' => 11,
        ]);
    }

    public function test_payroll_period_lifecycle_draft_verify_lock_publish(): void
    {
        $siswa = Siswa::create([
            'nama_siswa' => 'Murid Lifecycle',
            'is_abk' => false,
            'tutor_id' => $this->tutor->id,
            'kelas_id' => $this->kelas->id,
            'no_absen' => '201',
            'no_hp' => '081234567891',
            'nama_wali' => 'Wali Lifecycle',
        ]);

        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-10-12',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'nominal_honor_snapshot' => 75000.00,
            'status' => 'hadir',
        ]);

        // 1. Admin membuat draft periode payroll
        $draftResp = $this->actingAs($this->admin)->post(route('admin.payroll.period.draft'), [
            'bulan' => 10,
            'tahun' => 2026,
        ]);
        $draftResp->assertRedirect(route('admin.payroll.index', ['bulan' => 10, 'tahun' => 2026]));

        $period = PayrollPeriod::where('periode_bulan', '2026-10')->first();
        $this->assertNotNull($period);
        $this->assertEquals(PayrollPeriod::STATUS_DRAFT, $period->status);
        $this->assertEquals($this->admin->id, $period->dibuat_oleh);
        $this->assertEquals(1, PayrollItem::where('period_id', $period->id)->count());

        // Broadcast harus ditolak ketika status masih draft
        $broadcastDraftResp = $this->actingAs($this->admin)->post(route('admin.payroll.broadcast-notifikasi'), [
            'bulan' => 10,
            'tahun' => 2026,
        ]);
        $broadcastDraftResp->assertSessionHas('error');

        // 2. Admin memverifikasi periode (draft -> terverifikasi)
        $verifyResp = $this->actingAs($this->admin)->post(route('admin.payroll.period.verify'), [
            'bulan' => 10,
            'tahun' => 2026,
        ]);
        $verifyResp->assertRedirect(route('admin.payroll.index', ['bulan' => 10, 'tahun' => 2026]));

        $period->refresh();
        $this->assertEquals(PayrollPeriod::STATUS_TERVERIFIKASI, $period->status);
        $this->assertEquals($this->admin->id, $period->diverifikasi_oleh);
        $this->assertNotNull($period->diverifikasi_pada);

        // 3. Kepala Sekolah menyetujui & mengunci periode (terverifikasi -> locked)
        $lockResp = $this->actingAs($this->kepsek)->post(route('kepsek.payroll.period.lock'), [
            'bulan' => 10,
            'tahun' => 2026,
        ]);
        $lockResp->assertRedirect(route('kepsek.payroll.index', ['bulan' => 10, 'tahun' => 2026]));

        $period->refresh();
        $this->assertEquals(PayrollPeriod::STATUS_LOCKED, $period->status);
        $this->assertEquals($this->kepsek->id, $period->dikunci_oleh);
        $this->assertNotNull($period->dikunci_pada);

        // 4. Admin mempublikasikan periode (locked -> published)
        $publishResp = $this->actingAs($this->admin)->post(route('admin.payroll.period.publish'), [
            'bulan' => 10,
            'tahun' => 2026,
        ]);
        $publishResp->assertRedirect(route('admin.payroll.index', ['bulan' => 10, 'tahun' => 2026]));

        $period->refresh();
        $this->assertEquals(PayrollPeriod::STATUS_PUBLISHED, $period->status);
        $this->assertEquals($this->admin->id, $period->dipublikasi_oleh);
        $this->assertNotNull($period->dipublikasi_pada);

        // Broadcast berhasil setelah periode berstatus published
        $broadcastPubResp = $this->actingAs($this->admin)->post(route('admin.payroll.broadcast-notifikasi'), [
            'bulan' => 10,
            'tahun' => 2026,
        ]);
        $broadcastPubResp->assertSessionHas('success');
    }

    public function test_tutor_cannot_see_nominal_for_unverified_or_unpublished_months(): void
    {
        $siswa = Siswa::create([
            'nama_siswa' => 'Murid Rahasia',
            'is_abk' => false,
            'tutor_id' => $this->tutor->id,
            'kelas_id' => $this->kelas->id,
            'no_absen' => '202',
            'no_hp' => '081234567892',
            'nama_wali' => 'Wali Rahasia',
        ]);

        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-05',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'nominal_honor_snapshot' => 75000.00,
            'status' => 'hadir',
        ]);

        // Bulan belum ada PayrollPeriod sama sekali -> harus menampilkan 'Belum diverifikasi' dan bukan Rp 75.000
        $respUncreated = $this->actingAs($this->tutorUser)->get(route('tutor.payroll.index', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));
        $respUncreated->assertOk();
        $respUncreated->assertSee('Belum diverifikasi');
        $respUncreated->assertDontSee('Rp. 75.000');

        // Buat draft, verifikasi, hingga locked (belum published) -> tetap 'Belum diverifikasi' bagi tutor
        $service = app(PayrollService::class);
        $period = $service->generateDraftPeriod(11, 2026, $this->admin->id);
        $period = $service->verifyPeriod($period, $this->admin->id);
        $period = $service->lockPeriod($period, $this->kepsek->id);

        $respLocked = $this->actingAs($this->tutorUser)->get(route('tutor.payroll.index', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));
        $respLocked->assertOk();
        $respLocked->assertSee('Belum diverifikasi');
        $respLocked->assertDontSee('Rp. 75.000');

        // Unduh PDF saat belum published ditolak (redirect dengan warning)
        $pdfBlocked = $this->actingAs($this->tutorUser)->get(route('tutor.payroll.pdf', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));
        $pdfBlocked->assertRedirect(route('tutor.payroll.index', ['bulan' => 11, 'tahun' => 2026]));

        // Setelah published, tutor dapat melihat nominal Rp 75.000
        $service->publishPeriod($period, $this->admin->id);

        $respPublished = $this->actingAs($this->tutorUser)->get(route('tutor.payroll.index', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));
        $respPublished->assertOk();
        $respPublished->assertSee('Rp. 75.000');
    }

    public function test_izin_rombel_6_murid_on_same_date_counts_as_1_hari_izin(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $siswa = Siswa::create([
                'nama_siswa' => "Murid Rombel {$i}",
                'is_abk' => false,
                'tutor_id' => $this->tutor->id,
                'kelas_id' => $this->kelas->id,
                'no_absen' => "30{$i}",
                'no_hp' => "08123456000{$i}",
                'nama_wali' => "Wali {$i}",
            ]);

            Presensi::create([
                'tutor_id' => $this->tutor->id,
                'siswa_id' => $siswa->id,
                'tgl_presensi' => '2026-10-20',
                'kode_pertemuan' => 'ROMBEL-IZIN-01',
                'status' => 'izin',
            ]);
        }

        $service = app(PayrollService::class);
        $payroll = $service->calculateTutorPayroll($this->tutor, 10, 2026);

        // 6 baris murid izin pada 1 tanggal yang sama harus dihitung sebagai 1 hari izin
        $this->assertEquals(1, $payroll['total_izin_sakit']);
    }

    public function test_payroll_items_cannot_be_mutated_after_period_is_locked_and_supports_recorded_correction(): void
    {
        $siswa = Siswa::create([
            'nama_siswa' => 'Murid Immutable',
            'is_abk' => false,
            'tutor_id' => $this->tutor->id,
            'kelas_id' => $this->kelas->id,
            'no_absen' => '401',
            'no_hp' => '081234567899',
            'nama_wali' => 'Wali Immutable',
        ]);

        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-08-15',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'nominal_honor_snapshot' => 75000.00,
            'status' => 'hadir',
        ]);

        $service = app(PayrollService::class);
        $period = $service->generateDraftPeriod(8, 2026, $this->admin->id);
        $period = $service->verifyPeriod($period, $this->admin->id);
        $period = $service->lockPeriod($period, $this->kepsek->id);

        $item = PayrollItem::where('period_id', $period->id)->firstOrFail();

        // Upaya mengubah nominal item setelah periode locked wajib melempar DomainException
        $mutated = false;
        try {
            $item->update(['nominal' => 999999]);
            $mutated = true;
        } catch (DomainException $e) {
            $this->assertStringContainsString('locked', $e->getMessage());
        }
        $this->assertFalse($mutated, 'PayrollItem seharusnya tidak bisa diubah setelah periode locked.');
        $this->assertEquals(75000.00, (float) $item->fresh()->nominal);

        // Upaya menghapus item setelah periode locked juga wajib diblokir
        $deleted = false;
        try {
            $item->delete();
            $deleted = true;
        } catch (DomainException $e) {
            $this->assertStringContainsString('locked', $e->getMessage());
        }
        $this->assertFalse($deleted, 'PayrollItem seharusnya tidak bisa dihapus setelah periode locked.');

        // Upaya generate ulang draft setelah locked wajib ditolak
        $regenerated = false;
        try {
            $service->generateDraftPeriod(8, 2026, $this->admin->id);
            $regenerated = true;
        } catch (DomainException $e) {
            $this->assertStringContainsString('dikunci', $e->getMessage());
        }
        $this->assertFalse($regenerated, 'Periode locked tidak boleh di-generate ulang.');

        // Prosedur koreksi tercatat (audit log) tetap diizinkan tanpa merusak item historis
        $corrResp = $this->actingAs($this->admin)->post(route('admin.payroll.period.correction'), [
            'bulan' => 8,
            'tahun' => 2026,
            'tutor_id' => $this->tutor->id,
            'alasan' => 'Koreksi kekurangan 1 sesi susulan',
            'selisih_nominal' => 75000,
        ]);
        $corrResp->assertSessionHas('success');

        $period->refresh();
        $this->assertNotEmpty($period->snapshot['corrections'] ?? []);
        $this->assertEquals('Koreksi kekurangan 1 sesi susulan', $period->snapshot['corrections'][0]['alasan']);
    }
}
