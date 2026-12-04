<?php

namespace Tests\Feature;

use App\Models\KategoriTutorial;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\PayrollService;
use Carbon\Carbon;
use Database\Seeders\KategoriTutorialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DynamicKategoriTutorialPayrollTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $tutorUser;

    protected Tutor $tutor;

    protected Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KategoriTutorialSeeder::class);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->tutorUser = User::factory()->create(['role' => 'tutor']);
        $this->tutor = Tutor::create([
            'user_id' => $this->tutorUser->id,
            'nik' => $this->tutorUser->nik,
            'nama_lengkap' => $this->tutorUser->nama_lengkap,
            'email' => $this->tutorUser->email,
            'no_hp' => '081234567890',
        ]);

        $this->kelas = Kelas::create(['nama_kelas' => 'Paket B']);
    }

    public function test_admin_can_view_and_create_kategori_tutorial(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.kategori-tutorial.index'));
        $response->assertStatus(200);
        $response->assertSee('Tutorial Komunitas');
        $response->assertSee('Tutorial Distance Learning (DL)');

        $createResponse = $this->actingAs($this->admin)->post(route('admin.kategori-tutorial.store'), [
            'nama_kategori' => 'Tutorial Khusus Matrikulasi',
            'jenis_layanan' => 'komunitas',
            'durasi_jam' => 2.0,
            'nominal_honor' => 100000,
            'is_abk' => 0,
            'is_gabungan' => 0,
            'is_aktif' => 1,
            'urutan' => 7,
        ]);

        $createResponse->assertRedirect(route('admin.kategori-tutorial.index'));
        $this->assertDatabaseHas('kategori_tutorial', [
            'nama_kategori' => 'Tutorial Khusus Matrikulasi',
            'nominal_honor' => 100000,
        ]);
    }

    public function test_admin_can_toggle_kategori_status_and_update(): void
    {
        $kategori = KategoriTutorial::first();

        $response = $this->actingAs($this->admin)->patch(route('admin.kategori-tutorial.toggleStatus', $kategori));
        $response->assertRedirect(route('admin.kategori-tutorial.index'));
        $this->assertDatabaseHas('kategori_tutorial', [
            'id' => $kategori->id,
            'is_aktif' => false,
        ]);

        $updateResponse = $this->actingAs($this->admin)->put(route('admin.kategori-tutorial.update', $kategori), [
            'nama_kategori' => 'Tutorial Komunitas 2 Jam Update',
            'jenis_layanan' => 'komunitas',
            'durasi_jam' => 2.0,
            'nominal_honor' => 85000,
            'is_aktif' => 1,
        ]);

        $updateResponse->assertRedirect(route('admin.kategori-tutorial.index'));
        $this->assertDatabaseHas('kategori_tutorial', [
            'id' => $kategori->id,
            'nama_kategori' => 'Tutorial Komunitas 2 Jam Update',
            'nominal_honor' => 85000,
            'is_aktif' => true,
        ]);
    }

    public function test_admin_can_manage_siswa_abk_status(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.murid.store'), [
            'no_absen' => 'SISWA-ABK-01',
            'nama_murid' => 'Budi ABK',
            'is_abk' => 1,
            'no_hp' => '081122334455',
            'nama_wali' => 'Ayah Budi',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $response->assertRedirect(route('admin.murid.index'));
        $this->assertDatabaseHas('murid', [
            'no_absen' => 'SISWA-ABK-01',
            'is_abk' => true,
        ]);
    }

    public function test_presensi_auto_resolves_abk_rate_for_abk_student(): void
    {
        Storage::fake('public');

        $siswaAbk = Siswa::create([
            'no_absen' => 'SISWA-ABK-TEST',
            'nama_siswa' => 'Citra ABK',
            'is_abk' => true,
            'no_hp' => '081111222333',
            'nama_wali' => 'Wali Citra',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $katAbk = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('durasi_jam', 2.0)->where('is_abk', true)->firstOrFail();

        $response = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$siswaAbk->id],
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katAbk->id,
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('bukti_masuk.jpg'),
            'lokasi' => '-7.7828,110.3670',
            'lokasi_akurasi' => 15,
            'is_mock_location' => 0,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));

        $presensi = Presensi::where('murid_id', $siswaAbk->id)->latest('id')->first();
        $this->assertNotNull($presensi);
        $this->assertEquals(2.0, $presensi->durasi_pilihan);
        // Sesuai SK: Komunitas ABK 2 jam = Rp 100.000
        $this->assertEquals(100000.00, $presensi->nominal_honor_snapshot);
    }

    public function test_presensi_resolves_regular_rate_for_non_abk_student(): void
    {
        Storage::fake('public');

        $siswaReguler = Siswa::create([
            'no_absen' => 'SISWA-REG-TEST',
            'nama_siswa' => 'Doni Reguler',
            'is_abk' => false,
            'no_hp' => '081111222444',
            'nama_wali' => 'Wali Doni',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $katReguler = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('durasi_jam', 2.0)->where('is_abk', false)->where('is_gabungan', false)->firstOrFail();

        $response = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$siswaReguler->id],
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katReguler->id,
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('bukti_masuk.jpg'),
            'lokasi' => '-7.7828,110.3670',
            'lokasi_akurasi' => 15,
            'is_mock_location' => 0,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));

        $presensi = Presensi::where('murid_id', $siswaReguler->id)->latest('id')->first();
        $this->assertNotNull($presensi);
        // Sesuai SK: Komunitas Reguler 2 jam = Rp 75.000
        $this->assertEquals(75000.00, $presensi->nominal_honor_snapshot);
    }

    public function test_payroll_service_calculates_with_snapshot_and_sk_rules(): void
    {
        $siswaReg = Siswa::create([
            'no_absen' => 'SISWA-1',
            'nama_siswa' => 'Siswa Reguler',
            'is_abk' => false,
            'no_hp' => '0812345678',
            'nama_wali' => 'Wali 1',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $siswaAbk = Siswa::create([
            'no_absen' => 'SISWA-2',
            'nama_siswa' => 'Siswa ABK',
            'is_abk' => true,
            'no_hp' => '0812345679',
            'nama_wali' => 'Wali 2',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $date = Carbon::now();

        // 1. Sesi Komunitas Reguler 2 jam (Rp 75.000)
        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswaReg->id,
            'tgl_presensi' => $date->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_pilihan' => 2.0,
            'nominal_honor_snapshot' => 75000,
            'status' => 'hadir',
        ]);

        // 2. Sesi Komunitas ABK 2 jam (Rp 100.000)
        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswaAbk->id,
            'tgl_presensi' => $date->toDateString(),
            'jam_mulai' => '10:30:00',
            'jam_selesai' => '12:30:00',
            'durasi_pilihan' => 2.0,
            'nominal_honor_snapshot' => 100000,
            'status' => 'hadir',
        ]);

        // 3. Sesi Distance Learning ABK 1.5 jam (Rp 130.000)
        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswaAbk->id,
            'tgl_presensi' => $date->toDateString(),
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '14:30:00',
            'durasi_pilihan' => 1.5,
            'nominal_honor_snapshot' => 130000,
            'status' => 'hadir',
        ]);

        $service = app(PayrollService::class);
        $payroll = $service->calculateTutorPayroll($this->tutor, $date->month, $date->year);

        // Total Honor: 75.000 + 100.000 + 130.000 = 305.000
        $this->assertEquals(305000.00, $payroll['total_honor']);
        $this->assertEquals(3, $payroll['total_sesi_hadir']);
    }

    public function test_changing_master_rate_does_not_affect_past_snapshots(): void
    {
        $siswa = Siswa::create([
            'no_absen' => 'SISWA-IMMUTABLE',
            'nama_siswa' => 'Siswa Snapshot',
            'is_abk' => false,
            'no_hp' => '0812345678',
            'nama_wali' => 'Wali',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $date = Carbon::now();

        // Presensi dengan snapshot Rp 75.000
        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswa->id,
            'tgl_presensi' => $date->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_pilihan' => 2.0,
            'nominal_honor_snapshot' => 75000,
            'status' => 'hadir',
        ]);

        // Admin menaikkan tarif master menjadi Rp 90.000
        KategoriTutorial::where('jenis_layanan', 'komunitas')
            ->where('durasi_jam', 2.0)
            ->where('is_abk', false)
            ->update(['nominal_honor' => 90000]);

        // Hitung ulang payroll
        $service = app(PayrollService::class);
        $payroll = $service->calculateTutorPayroll($this->tutor, $date->month, $date->year);

        // Snapshot menjamin honor sesi lama tetap Rp 75.000
        $this->assertEquals(75000.00, $payroll['total_honor']);
    }

    public function test_backward_compatibility_with_legacy_null_category(): void
    {
        $siswa = Siswa::create([
            'no_absen' => 'SISWA-LEGACY',
            'nama_siswa' => 'Siswa Legacy',
            'is_abk' => false,
            'no_hp' => '0812345678',
            'nama_wali' => 'Wali',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $date = Carbon::now();

        // Data presensi legacy tanpa snapshot dan tanpa kategori_tutorial_id
        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $siswa->id,
            'tgl_presensi' => $date->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00', // 2 jam
            'durasi_pilihan' => null,
            'kategori_tutorial_id' => null,
            'nominal_honor_snapshot' => null,
            'status' => 'hadir',
        ]);

        $service = app(PayrollService::class);
        $payroll = $service->calculateTutorPayroll($this->tutor, $date->month, $date->year);

        // Standar SK Tutorial Komunitas = Rp 75.000
        $this->assertEquals(75000.00, $payroll['total_honor']);
    }

    public function test_presensi_online_distance_learning_auto_resolves_honor(): void
    {
        Storage::fake('public');

        $siswa = Siswa::create([
            'no_absen' => 'SISWA-DL-TEST',
            'nama_siswa' => 'Siswa DL ABK',
            'is_abk' => true,
            'no_hp' => '081234567899',
            'nama_wali' => 'Wali DL',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $katDlAbk = KategoriTutorial::where('jenis_layanan', 'dl')->where('durasi_jam', 1.5)->where('is_abk', true)->firstOrFail();

        $response = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$siswa->id],
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDlAbk->id,
            'durasi_pilihan' => 1.5,
            'foto' => UploadedFile::fake()->image('bukti_masuk_dl.jpg'),
            'lokasi' => '-7.7828,110.3670',
            'lokasi_akurasi' => 10,
            'is_mock_location' => 0,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));

        $presensi = Presensi::where('murid_id', $siswa->id)->latest('id')->first();
        $this->assertNotNull($presensi);
        $this->assertEquals(1.5, $presensi->durasi_pilihan);
        // Sesuai SK: Distance Learning 1,5 jam ABK = Rp 130.000
        $this->assertEquals(130000.00, $presensi->nominal_honor_snapshot);
    }

    public function test_admin_can_create_custom_dynamic_jenis_layanan_and_delete_protection(): void
    {
        // 1. Admin bisa membuat kategori dengan jenis layanan baru/kustom (misal: 'vokasi')
        $createResponse = $this->actingAs($this->admin)->post(route('admin.kategori-tutorial.store'), [
            'nama_kategori' => 'Kursus Vokasi Desain Grafis',
            'jenis_layanan' => 'Vokasi Kreatif', // Title case yang akan dinormalisasi
            'durasi_jam' => 3.0,
            'nominal_honor' => 125000,
            'is_abk' => 0,
            'is_gabungan' => 0,
            'is_aktif' => 1,
            'urutan' => 99,
        ]);

        $createResponse->assertRedirect(route('admin.kategori-tutorial.index'));
        $kategoriVokasi = KategoriTutorial::where('nama_kategori', 'Kursus Vokasi Desain Grafis')->first();
        $this->assertNotNull($kategoriVokasi);
        $this->assertEquals('vokasi kreatif', $kategoriVokasi->jenis_layanan);
        $this->assertEquals('Vokasi Kreatif', $kategoriVokasi->jenis_layanan_label);
        $this->assertEquals('badge-layanan-custom', $kategoriVokasi->jenis_layanan_badge_class);

        // 2. Kategori baru yang belum dipakai sama sekali bisa dihapus permanen
        $deleteResponse = $this->actingAs($this->admin)->delete(route('admin.kategori-tutorial.destroy', $kategoriVokasi));
        $deleteResponse->assertRedirect(route('admin.kategori-tutorial.index'));
        $this->assertDatabaseMissing('kategori_tutorial', ['id' => $kategoriVokasi->id]);

        // 3. Kategori yang sudah memiliki relasi (misal presensi) tidak bisa dihapus permanen, melainkan di-nonaktifkan
        $kategoriAktif = KategoriTutorial::first();
        $dummySiswa = Siswa::create([
            'no_absen' => 'SISWA-DEL-PROT',
            'nama_siswa' => 'Siswa Proteksi Hapus',
            'no_hp' => '081234567800',
            'nama_wali' => 'Wali Proteksi',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        Presensi::create([
            'tutor_id' => $this->tutor->id,
            'siswa_id' => $dummySiswa->id,
            'tgl_presensi' => now()->toDateString(),
            'jam_mulai' => '08:00:00',
            'status' => 'hadir',
            'kategori_tutorial_id' => $kategoriAktif->id,
            'nominal_honor_snapshot' => $kategoriAktif->nominal_honor,
        ]);

        $safeDeleteResponse = $this->actingAs($this->admin)->delete(route('admin.kategori-tutorial.destroy', $kategoriAktif));
        $safeDeleteResponse->assertRedirect(route('admin.kategori-tutorial.index'));
        // Data tetap ada di database namun is_aktif menjadi false
        $this->assertDatabaseHas('kategori_tutorial', [
            'id' => $kategoriAktif->id,
            'is_aktif' => false,
        ]);
    }

    public function test_flat_pertemuan_multi_murid_calculates_flat_75000_per_meeting_opsi_a(): void
    {
        Storage::fake('public');

        // 1. Admin membuat Jenis Layanan dengan aturan Flat Rp 75.000 per pertemuan (is_flat_pertemuan = true)
        $createResponse = $this->actingAs($this->admin)->post(route('admin.kategori-tutorial.store'), [
            'nama_kategori' => 'Layanan Kelas Vokasi Flat',
            'jenis_layanan' => 'vokasi',
            'durasi_jam' => 2.0,
            'nominal_honor' => 75000,
            'is_abk' => 0,
            'is_gabungan' => 0,
            'is_flat_pertemuan' => 1,
            'is_aktif' => 1,
            'urutan' => 10,
        ]);
        $createResponse->assertRedirect(route('admin.kategori-tutorial.index'));

        $kategoriFlat = KategoriTutorial::where('nama_kategori', 'Layanan Kelas Vokasi Flat')->first();
        $this->assertNotNull($kategoriFlat);
        $this->assertTrue($kategoriFlat->is_flat_pertemuan);

        // 2. Buat 3 murid (bahkan dari kelas berbeda) yang hadir dalam 1 pertemuan yang sama
        $kelasA = Kelas::create(['nama_kelas' => 'Paket B - Kelas 7']);
        $kelasB = Kelas::create(['nama_kelas' => 'Paket B - Kelas 8']);

        $murid1 = Siswa::create([
            'no_absen' => 'FLAT-M1',
            'nama_siswa' => 'Andi Pratama',
            'is_abk' => false,
            'no_hp' => '081234560001',
            'nama_wali' => 'Wali Andi',
            'kelas_id' => $kelasA->id,
            'tutor_id' => $this->tutor->id,
        ]);
        $murid2 = Siswa::create([
            'no_absen' => 'FLAT-M2',
            'nama_siswa' => 'Budi Santoso',
            'is_abk' => false,
            'no_hp' => '081234560002',
            'nama_wali' => 'Wali Budi',
            'kelas_id' => $kelasA->id,
            'tutor_id' => $this->tutor->id,
        ]);
        $murid3 = Siswa::create([
            'no_absen' => 'FLAT-M3',
            'nama_siswa' => 'Citra Lestari',
            'is_abk' => false,
            'no_hp' => '081234560003',
            'nama_wali' => 'Wali Citra',
            'kelas_id' => $kelasB->id,
            'tutor_id' => $this->tutor->id,
        ]);

        // 3. Tutor melakukan Clock-In bersama 3 murid menggunakan kategori Flat Pertemuan
        $clockInResponse = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$murid1->id, $murid2->id, $murid3->id],
            'kategori_tutorial_id' => $kategoriFlat->id,
            'moda_pembelajaran' => 'kunjungan_rumah',
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('masuk_flat.jpg'),
            'lokasi' => '-6.9308,107.6074',
            'lokasi_akurasi' => 15,
            'is_mock_location' => 0,
        ]);
        $clockInResponse->assertRedirect(route('tutor.dashboard'));

        // Pastikan ketiga murid tercatat hadir dengan kode_pertemuan yang sama dan snapshot flat 75.000
        $presensiRecords = Presensi::where('tutor_id', $this->tutor->id)
            ->whereIn('murid_id', [$murid1->id, $murid2->id, $murid3->id])
            ->get();

        $this->assertCount(3, $presensiRecords);
        $this->assertEquals(1, $presensiRecords->pluck('kode_pertemuan')->filter()->unique()->count());

        // Simulasikan selesai mengajar 2 jam (08:00 s/d 10:00)
        $now = Carbon::now('Asia/Jakarta');
        foreach ($presensiRecords as $rec) {
            $rec->update([
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '10:00:00',
                'foto_selesai' => 'presensi/selesai.jpg',
            ]);
        }

        // 4. Hitung Payroll: Harus Flat Rp 75.000 (1 pertemuan, 2 jam), TIDAK dikali 3 murid
        $service = app(PayrollService::class);
        $payroll = $service->calculateTutorPayroll($this->tutor, $now->month, $now->year);

        $this->assertEquals(1, $payroll['total_sesi_hadir']);
        $this->assertEquals(2.0, $payroll['total_jam']);
        $this->assertEquals(75000.00, $payroll['total_honor']);
        $this->assertEquals('Rp. 75.000', $payroll['formatted_total_honor']);

        // 5. Pastikan Opsi A: Rincian menampilkan 1 baris pertemuan dengan daftar ketiga murid & subtotal Rp 75.000
        $this->assertCount(1, $payroll['siswa_summary']);
        $summaryRow = $payroll['siswa_summary'][0];
        $this->assertTrue($summaryRow['is_flat_pertemuan']);
        $this->assertEquals(3, $summaryRow['jumlah_murid']);
        $this->assertEquals(1, $summaryRow['total_sesi']);
        $this->assertEquals(2.0, $summaryRow['total_jam']);
        $this->assertEquals(75000.00, $summaryRow['subtotal_honor']);
        $this->assertStringContainsString('Andi Pratama', $summaryRow['nama_murid']);
        $this->assertStringContainsString('Budi Santoso', $summaryRow['nama_murid']);
        $this->assertStringContainsString('Citra Lestari', $summaryRow['nama_murid']);
        $this->assertStringContainsString('(3 Murid)', $summaryRow['nama_murid']);
    }

    public function test_scheduled_multi_murid_session_groups_and_preselects_only_scheduled_students(): void
    {
        Storage::fake('public');

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Murid yang TIDAK dijadwalkan (misal: Yasir Bazaz)
        $unscheduledMurid = Siswa::create([
            'no_absen' => 'SCH-M0',
            'nama_siswa' => 'Yasir Bazaz',
            'is_abk' => false,
            'no_hp' => '081234569000',
            'nama_wali' => 'Wali Yasir',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        // 2 Murid yang dijadwalkan bersama pada slot waktu yang sama
        $scheduledMurid1 = Siswa::create([
            'no_absen' => 'SCH-M1',
            'nama_siswa' => 'Helena Clarisa',
            'is_abk' => false,
            'no_hp' => '081234569001',
            'nama_wali' => 'Wali Helena',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);
        $scheduledMurid2 = Siswa::create([
            'no_absen' => 'SCH-M2',
            'nama_siswa' => 'Mia Angelina',
            'is_abk' => false,
            'no_hp' => '081234569002',
            'nama_wali' => 'Wali Mia',
            'kelas_id' => $this->kelas->id,
            'tutor_id' => $this->tutor->id,
        ]);

        // Tutor membuat jadwal sesi untuk 2 murid (Helena & Mia) tanpa Yasir Bazaz
        $kategoriKomunitas = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('durasi_jam', 2.0)->first();
        $storeScheduleResp = $this->actingAs($this->tutorUser)->post(route('tutor.jadwal.store'), [
            'is_recurring' => '0',
            'siswa_ids' => [$scheduledMurid1->id, $scheduledMurid2->id],
            'jenis_sesi' => 'reguler',
            'tanggal_rencana' => $today,
            'jam_masuk_rencana' => '10:00',
            'jam_pulang_rencana' => '12:00',
            'durasi_jam' => 2.0,
            'kategori_tutorial_id' => $kategoriKomunitas?->id,
        ]);
        $storeScheduleResp->assertRedirect();

        // Buka halaman presensi tutor
        $presensiPage = $this->actingAs($this->tutorUser)->get(route('tutor.presensi'));
        $presensiPage->assertStatus(200);

        // Pastikan kelompok sesi terjadwal menggabungkan Helena & Mia menjadi 1 kartu sesi (2 Murid)
        $groups = $presensiPage->viewData('scheduledSessionGroups');
        $this->assertCount(1, $groups);
        $this->assertEquals(
            [$scheduledMurid1->id, $scheduledMurid2->id],
            $groups->first()->siswa_ids
        );
        $this->assertStringContainsString('Helena Clarisa, Mia Angelina (2 Murid)', $groups->first()->nama_murid_display);

        // Pastikan murid yang terpilih otomatis hanya Helena & Mia (BUKAN Yasir Bazaz)
        $selectedScheduledSiswaIds = $presensiPage->viewData('selectedScheduledSiswaIds');
        $this->assertEquals([$scheduledMurid1->id, $scheduledMurid2->id], $selectedScheduledSiswaIds);
        $this->assertNotContains($unscheduledMurid->id, $selectedScheduledSiswaIds);

        $katRegulerSesi = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('durasi_jam', 2.0)->where('is_abk', false)->where('is_gabungan', false)->firstOrFail();

        // Saat Clock-In untuk kedua murid terjadwal, kedua record JadwalSesi harus berubah menjadi 'berlangsung'
        $clockInResp = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'jadwal_sesi_id' => $groups->first()->id,
            'siswa_id' => [$scheduledMurid1->id, $scheduledMurid2->id],
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katRegulerSesi->id,
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('masuk_sesi.jpg'),
            'lokasi' => '-6.9308,107.6074',
            'lokasi_akurasi' => 15,
            'is_mock_location' => 0,
        ]);
        $clockInResp->assertRedirect(route('tutor.dashboard'));

        $this->assertDatabaseHas('jadwal_sesi', [
            'tutor_id' => $this->tutor->id,
            'murid_id' => $scheduledMurid1->id,
            'status' => 'berlangsung',
        ]);
        $this->assertDatabaseHas('jadwal_sesi', [
            'tutor_id' => $this->tutor->id,
            'murid_id' => $scheduledMurid2->id,
            'status' => 'berlangsung',
        ]);

        // Pastikan Dashboard Tutor menampilkan jadwal hari ini sebagai 1 sesi tergabung (2 Murid) dan tautan absen mengarah ke jadwal_sesi_id
        $tutorDash = $this->actingAs($this->tutorUser)->get(route('tutor.dashboard'));
        $tutorDash->assertStatus(200);
        $todaySessions = $tutorDash->viewData('todaySessions');
        $this->assertCount(1, $todaySessions);
        $this->assertStringContainsString('Helena Clarisa, Mia Angelina (2 Murid)', $todaySessions->first()->nama_murid_display);

        // Pastikan Riwayat Terbaru di Dashboard Tutor mengelompokkan presensi pertemuan bersama menjadi 1 baris
        $recentPresensi = $tutorDash->viewData('recentPresensi');
        $this->assertCount(1, $recentPresensi);
        $this->assertStringContainsString('Helena Clarisa, Mia Angelina (2 Murid)', $recentPresensi->first()->siswa_label_group);

        // Pastikan Dashboard Admin & Kepsek menghitung sesi jadwal & presensi pertemuan multi-murid tanpa duplikasi
        $adminDash = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $adminDash->assertStatus(200);
        $adminCounts = $adminDash->viewData('counts');
        $this->assertEquals(1, $adminCounts['total_sesi']);
    }

    public function test_three_core_payroll_rules_gabungan_per_rombel_same_class_per_murid_and_flat_pertemuan(): void
    {
        Storage::fake('public');

        $now = Carbon::now('Asia/Jakarta');
        $kelas1 = Kelas::create(['nama_kelas' => 'Paket B - Kelas 7']);
        $kelas2 = Kelas::create(['nama_kelas' => 'Paket B - Kelas 8']);

        // ── SKENARIO 1: Sesi Gabungan Komunitas (Kelas 7 dan Kelas 8 @ Rp 50.000/rombel = Rp 100.000) ──
        $muridK1A = Siswa::create([
            'no_absen' => 'GAB-K1A',
            'nama_siswa' => 'Murid Kelas 1A',
            'is_abk' => false,
            'no_hp' => '081234560101',
            'nama_wali' => 'Wali K1A',
            'kelas_id' => $kelas1->id,
            'tutor_id' => $this->tutor->id,
        ]);
        $muridK1B = Siswa::create([
            'no_absen' => 'GAB-K1B',
            'nama_siswa' => 'Murid Kelas 1B',
            'is_abk' => false,
            'no_hp' => '081234560102',
            'nama_wali' => 'Wali K1B',
            'kelas_id' => $kelas1->id,
            'tutor_id' => $this->tutor->id,
        ]);
        $muridK2A = Siswa::create([
            'no_absen' => 'GAB-K2A',
            'nama_siswa' => 'Murid Kelas 2A',
            'is_abk' => false,
            'no_hp' => '081234560201',
            'nama_wali' => 'Wali K2A',
            'kelas_id' => $kelas2->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $katKomunitasGabungan = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('is_gabungan', true)->firstOrFail();

        // Tutor presensi memilih 3 murid dari 2 rombel berbeda (Kelas 7 & Kelas 8)
        $respGabungan = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$muridK1A->id, $muridK1B->id, $muridK2A->id],
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katKomunitasGabungan->id,
            'durasi_pilihan' => (float) $katKomunitasGabungan->durasi_jam,
            'is_gabungan' => 1,
            'foto' => UploadedFile::fake()->image('masuk_gabungan.jpg'),
            'lokasi' => '-6.9308,107.6074',
            'lokasi_akurasi' => 12,
            'is_mock_location' => 0,
        ]);
        $respGabungan->assertRedirect(route('tutor.dashboard'));

        Presensi::where('tutor_id', $this->tutor->id)
            ->whereIn('murid_id', [$muridK1A->id, $muridK1B->id, $muridK2A->id])
            ->update([
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '10:00:00',
                'foto_selesai' => 'presensi/selesai_gabungan.jpg',
            ]);

        $service = app(PayrollService::class);
        $payrollGabungan = $service->calculateTutorPayroll($this->tutor, $now->month, $now->year);

        // 2 rombel unik x Rp 50.000 = Rp 100.000 (meskipun ada 3 murid)
        $this->assertEquals(1, $payrollGabungan['total_sesi_hadir']);
        $this->assertEquals(100000.00, $payrollGabungan['total_honor']);

        // ── SKENARIO 2: 1 Kelas/Rombel yang Sama (1 ABK Rp 100k + 1 Reguler Rp 75k = Rp 175.000) ──
        Presensi::where('tutor_id', $this->tutor->id)->delete();

        $muridRegKelas2 = Siswa::create([
            'no_absen' => 'SAME-REG',
            'nama_siswa' => 'Murid Reguler Kelas 2',
            'is_abk' => false,
            'no_hp' => '081234560301',
            'nama_wali' => 'Wali Reg',
            'kelas_id' => $kelas2->id,
            'tutor_id' => $this->tutor->id,
        ]);
        $muridAbkKelas2 = Siswa::create([
            'no_absen' => 'SAME-ABK',
            'nama_siswa' => 'Murid ABK Kelas 2',
            'is_abk' => true,
            'no_hp' => '081234560302',
            'nama_wali' => 'Wali ABK',
            'kelas_id' => $kelas2->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $katKomunitasReguler = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('durasi_jam', 2.0)->where('is_abk', false)->where('is_gabungan', false)->firstOrFail();

        $respSameClass = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$muridRegKelas2->id, $muridAbkKelas2->id],
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katKomunitasReguler->id,
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('masuk_1kelas.jpg'),
            'lokasi' => '-6.9308,107.6074',
            'lokasi_akurasi' => 12,
            'is_mock_location' => 0,
        ]);
        $respSameClass->assertRedirect(route('tutor.dashboard'));

        Presensi::where('tutor_id', $this->tutor->id)
            ->whereIn('murid_id', [$muridRegKelas2->id, $muridAbkKelas2->id])
            ->update([
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '12:00:00',
                'foto_selesai' => 'presensi/selesai_1kelas.jpg',
            ]);

        $payrollSameClass = $service->calculateTutorPayroll($this->tutor, $now->month, $now->year);

        // 1 ABK (100.000) + 1 Reguler (75.000) = Rp 175.000
        $this->assertEquals(175000.00, $payrollSameClass['total_honor']);

        // ── SKENARIO 3: Flat Pertemuan (Bebas Berapa Banyak Murid Asal 1 Jenjang = Rp 50.000 per sesi) ──
        Presensi::where('tutor_id', $this->tutor->id)->delete();

        $kategoriFlat50k = KategoriTutorial::where('is_flat_pertemuan', true)
            ->where('is_gabungan', false)
            ->first();
        $this->assertNotNull($kategoriFlat50k);
        $this->assertEquals(50000.00, (float) $kategoriFlat50k->nominal_honor);

        // Jika lintas jenjang paket (misal Paket A + Paket B), tetap ditolak meskipun Flat
        $kelasPaketA = Kelas::create(['nama_kelas' => 'Paket A - Kelas 5']);
        $muridPaketA = Siswa::create([
            'no_absen' => 'FLAT-PA',
            'nama_siswa' => 'Murid Paket A',
            'is_abk' => false,
            'no_hp' => '081234560401',
            'nama_wali' => 'Wali PA',
            'kelas_id' => $kelasPaketA->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $respCrossPackageFlat = $this->actingAs($this->tutorUser)->from(route('tutor.presensi'))->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$muridK1A->id, $muridPaketA->id],
            'kategori_tutorial_id' => $kategoriFlat50k->id,
            'moda_pembelajaran' => 'kunjungan_rumah',
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('masuk_flat_lintas.jpg'),
            'lokasi' => '-6.9308,107.6074',
        ]);
        $respCrossPackageFlat->assertRedirect(route('tutor.presensi'));
        $respCrossPackageFlat->assertSessionHas('warning');

        // Jika 1 jenjang paket yang sama (4 murid sekaligus di Paket B), berhasil dan dihitung flat Rp 50.000
        $respFlat = $this->actingAs($this->tutorUser)->post(route('tutor.presensi.store'), [
            'mode' => 'mulai',
            'siswa_id' => [$muridK1A->id, $muridK1B->id, $muridRegKelas2->id, $muridAbkKelas2->id],
            'kategori_tutorial_id' => $kategoriFlat50k->id,
            'moda_pembelajaran' => 'kunjungan_rumah',
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('masuk_flat_50k.jpg'),
            'lokasi' => '-6.9308,107.6074',
            'lokasi_akurasi' => 12,
            'is_mock_location' => 0,
        ]);
        $respFlat->assertRedirect(route('tutor.dashboard'));

        Presensi::where('tutor_id', $this->tutor->id)->update([
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'foto_selesai' => 'presensi/selesai_flat50k.jpg',
        ]);

        $payrollFlat = $service->calculateTutorPayroll($this->tutor, $now->month, $now->year);
        $this->assertEquals(1, $payrollFlat['total_sesi_hadir']);
        $this->assertEquals(50000.00, $payrollFlat['total_honor']);
    }
}
