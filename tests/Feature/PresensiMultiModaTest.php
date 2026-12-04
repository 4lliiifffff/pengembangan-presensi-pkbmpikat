<?php

namespace Tests\Feature;

use App\Models\KategoriTutorial;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Database\Seeders\KategoriTutorialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PresensiMultiModaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new KategoriTutorialSeeder)->run();
    }

    public function test_tutor_can_presensi_with_different_moda_pembelajaran(): void
    {
        Storage::fake('public');

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Paket A - Kelas 1', 'jenjang_paket' => 'paket_a', 'tingkat' => 1]);
        $siswa = Siswa::create([
            'no_absen' => 'TEST903',
            'nama_siswa' => 'Budi Santoso MultiModa',
            'no_hp' => '08123456789',
            'nama_wali' => 'Wali Budi',
            'kelas_id' => $kelas->id,
        ]);

        $katDl = KategoriTutorial::where('jenis_layanan', 'dl')->where('durasi_jam', 1.5)->firstOrFail();

        // 1. Test Clock In Online Moda
        $file = UploadedFile::fake()->image('bukti_online.jpg');
        $response = $this->actingAs($userTutor)->post('/tutor/presensi', [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 1.5,
            'link_daring' => 'https://meet.google.com/abc-defg-hij',
            'foto' => $file,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));
        $this->assertDatabaseHas('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'moda_pembelajaran' => 'online',
            'link_daring' => 'https://meet.google.com/abc-defg-hij',
        ]);

        $presensi = Presensi::where('tutor_id', $tutor->id)->first();
        $this->assertEquals('Pembelajaran Online (Daring)', $presensi->moda_label);
    }

    public function test_gabungan_komunitas_fails_when_students_belong_to_different_packages(): void
    {
        Storage::fake('public');

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelasA = Kelas::create(['nama_kelas' => 'Paket A (Setara SD)']);
        $kelasC = Kelas::create(['nama_kelas' => 'Paket C (Setara SMA)']);

        $siswaA = Siswa::create([
            'no_absen' => 'TEST_A',
            'nama_siswa' => 'Siswa Paket A',
            'no_hp' => '08123456781',
            'nama_wali' => 'Wali A',
            'kelas_id' => $kelasA->id,
        ]);

        $siswaC = Siswa::create([
            'no_absen' => 'TEST_C',
            'nama_siswa' => 'Siswa Paket C',
            'no_hp' => '08123456782',
            'nama_wali' => 'Wali C',
            'kelas_id' => $kelasC->id,
        ]);

        $katGabungan = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('is_gabungan', true)->firstOrFail();

        $file = UploadedFile::fake()->image('bukti_gabungan.jpg');
        $response = $this->actingAs($userTutor)->from(route('tutor.presensi'))->post('/tutor/presensi', [
            'siswa_id' => [$siswaA->id, $siswaC->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katGabungan->id,
            'durasi_pilihan' => (float) $katGabungan->durasi_jam,
            'is_gabungan' => 1,
            'foto' => $file,
        ]);

        $response->assertRedirect(route('tutor.presensi'));
        $response->assertSessionHas('warning');
        $this->assertDatabaseMissing('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswaA->id,
        ]);
    }

    public function test_regular_multi_siswa_fails_when_students_belong_to_different_packages(): void
    {
        Storage::fake('public');

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelasA = Kelas::create(['nama_kelas' => 'Paket A (Setara SD)']);
        $kelasB = Kelas::create(['nama_kelas' => 'Paket B (Setara SMP)']);

        $siswaA = Siswa::create([
            'no_absen' => 'TEST_REG_A',
            'nama_siswa' => 'Siswa Paket A Reguler',
            'no_hp' => '08123456781',
            'nama_wali' => 'Wali A',
            'kelas_id' => $kelasA->id,
        ]);

        $siswaB = Siswa::create([
            'no_absen' => 'TEST_REG_B',
            'nama_siswa' => 'Siswa Paket B Reguler',
            'no_hp' => '08123456782',
            'nama_wali' => 'Wali B',
            'kelas_id' => $kelasB->id,
        ]);

        $katReguler = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('is_gabungan', false)->where('durasi_jam', 2.0)->firstOrFail();

        $file = UploadedFile::fake()->image('bukti_regular.jpg');
        // Sesi Reguler (is_gabungan = 0) tetapi memilih siswa Paket A dan Paket B
        $response = $this->actingAs($userTutor)->from(route('tutor.presensi'))->post('/tutor/presensi', [
            'siswa_id' => [$siswaA->id, $siswaB->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katReguler->id,
            'durasi_pilihan' => 2.0,
            'is_gabungan' => 0,
            'foto' => $file,
        ]);

        $response->assertRedirect(route('tutor.presensi'));
        $response->assertSessionHas('warning');
        $this->assertDatabaseMissing('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswaA->id,
        ]);
        $this->assertDatabaseMissing('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswaB->id,
        ]);
    }

    public function test_gabungan_komunitas_succeeds_when_students_belong_to_same_package(): void
    {
        Storage::fake('public');

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelasB1 = Kelas::create(['nama_kelas' => 'Paket B Kelas 7']);
        $kelasB2 = Kelas::create(['nama_kelas' => 'Paket B Kelas 8']);

        $siswaB1 = Siswa::create([
            'no_absen' => 'TEST_B1',
            'nama_siswa' => 'Siswa Paket B1',
            'no_hp' => '08123456783',
            'nama_wali' => 'Wali B1',
            'kelas_id' => $kelasB1->id,
        ]);

        $siswaB2 = Siswa::create([
            'no_absen' => 'TEST_B2',
            'nama_siswa' => 'Siswa Paket B2',
            'no_hp' => '08123456784',
            'nama_wali' => 'Wali B2',
            'kelas_id' => $kelasB2->id,
        ]);

        $katGabungan = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('is_gabungan', true)->firstOrFail();

        $file = UploadedFile::fake()->image('bukti_gabungan.jpg');
        $response = $this->actingAs($userTutor)->post('/tutor/presensi', [
            'siswa_id' => [$siswaB1->id, $siswaB2->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katGabungan->id,
            'durasi_pilihan' => (float) $katGabungan->durasi_jam,
            'is_gabungan' => 1,
            'foto' => $file,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));
        $this->assertDatabaseHas('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswaB1->id,
        ]);
        $this->assertDatabaseHas('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswaB2->id,
        ]);
    }

    public function test_auto_detect_gabungan_komunitas_when_students_from_different_classes_in_same_package(): void
    {
        Storage::fake('public');

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelasB7 = Kelas::create(['nama_kelas' => 'Paket B - Kelas 7']);
        $kelasB8 = Kelas::create(['nama_kelas' => 'Paket B - Kelas 8']);

        $siswa1 = Siswa::create([
            'no_absen' => 'AUTO_B7',
            'nama_siswa' => 'Siswa Auto B7',
            'no_hp' => '08123456788',
            'nama_wali' => 'Wali B7',
            'kelas_id' => $kelasB7->id,
        ]);

        $siswa2 = Siswa::create([
            'no_absen' => 'AUTO_B8',
            'nama_siswa' => 'Siswa Auto B8',
            'no_hp' => '08123456789',
            'nama_wali' => 'Wali B8',
            'kelas_id' => $kelasB8->id,
        ]);

        $katReguler = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('is_gabungan', false)->where('durasi_jam', 2.0)->firstOrFail();

        $file = UploadedFile::fake()->image('bukti_auto.jpg');
        // Tutor tidak mencentang is_gabungan (is_gabungan = 0)
        $response = $this->actingAs($userTutor)->post('/tutor/presensi', [
            'siswa_id' => [$siswa1->id, $siswa2->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katReguler->id,
            'durasi_pilihan' => 2.0,
            'is_gabungan' => 0,
            'foto' => $file,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));

        // Harus otomatis terdeteksi sebagai Gabungan Komunitas (SK Rp 50.000,- per rombel)
        $presensi1 = Presensi::where('tutor_id', $tutor->id)->where('murid_id', $siswa1->id)->first();
        $presensi2 = Presensi::where('tutor_id', $tutor->id)->where('murid_id', $siswa2->id)->first();

        $this->assertNotNull($presensi1);
        $this->assertNotNull($presensi2);
        $this->assertEquals(50000.0, (float) $presensi1->nominal_honor_snapshot);
        $this->assertEquals(50000.0, (float) $presensi2->nominal_honor_snapshot);
    }

    public function test_auto_detect_single_rombel_when_students_from_same_class(): void
    {
        Storage::fake('public');

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelasC10 = Kelas::create(['nama_kelas' => 'Paket C - Kelas 10']);

        $siswa1 = Siswa::create([
            'no_absen' => 'SINGLE_C1',
            'nama_siswa' => 'Siswa Single C1',
            'no_hp' => '08123456791',
            'nama_wali' => 'Wali C1',
            'kelas_id' => $kelasC10->id,
        ]);

        $siswa2 = Siswa::create([
            'no_absen' => 'SINGLE_C2',
            'nama_siswa' => 'Siswa Single C2',
            'no_hp' => '08123456792',
            'nama_wali' => 'Wali C2',
            'kelas_id' => $kelasC10->id,
        ]);

        $katReguler = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('is_gabungan', false)->where('durasi_jam', 2.0)->firstOrFail();

        $file = UploadedFile::fake()->image('bukti_single.jpg');
        $response = $this->actingAs($userTutor)->post('/tutor/presensi', [
            'siswa_id' => [$siswa1->id, $siswa2->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katReguler->id,
            'durasi_pilihan' => 2.0,
            'foto' => $file,
        ]);

        $response->assertRedirect(route('tutor.dashboard'));

        // Harus otomatis terdeteksi sebagai 1 Rombel Tutorial Komunitas Standar (Rp 75.000,-)
        $presensi1 = Presensi::where('tutor_id', $tutor->id)->where('murid_id', $siswa1->id)->first();
        $this->assertNotNull($presensi1);
        $this->assertEquals(75000.0, (float) $presensi1->nominal_honor_snapshot);
    }

    public function test_presensi_rejected_when_kategori_sk_and_durasi_or_moda_mismatch(): void
    {
        Storage::fake('public');

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Paket B - Kelas 7', 'jenjang_paket' => 'paket_b', 'tingkat' => 7]);
        $siswa = Siswa::create([
            'no_absen' => 'SYNC01',
            'nama_siswa' => 'Siswa Uji Sinkron',
            'no_hp' => '08123456799',
            'nama_wali' => 'Wali Uji',
            'kelas_id' => $kelas->id,
        ]);

        $katDl = KategoriTutorial::where('jenis_layanan', 'dl')->where('durasi_jam', 1.5)->firstOrFail();
        $katKomunitas = KategoriTutorial::where('jenis_layanan', 'komunitas')->where('durasi_jam', 2.0)->where('is_gabungan', false)->firstOrFail();

        // 1. Kategori DL (1.5 Jam) + Moda Online, tetapi durasi_pilihan = 2.0 -> harus ditolak
        $res1 = $this->actingAs($userTutor)->from(route('tutor.presensi'))->post('/tutor/presensi', [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('dl_bad_dur.jpg'),
        ]);
        $res1->assertRedirect(route('tutor.presensi'));
        $res1->assertSessionHasErrors('durasi_pilihan');
        $this->assertDatabaseCount('presensi', 0);

        // 2. Kategori DL (1.5 Jam) + Moda Kunjungan Rumah -> harus ditolak
        $res2 = $this->actingAs($userTutor)->from(route('tutor.presensi'))->post('/tutor/presensi', [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'kunjungan_rumah',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 1.5,
            'foto' => UploadedFile::fake()->image('dl_bad_moda.jpg'),
        ]);
        $res2->assertRedirect(route('tutor.presensi'));
        $res2->assertSessionHasErrors('moda_pembelajaran');
        $this->assertDatabaseCount('presensi', 0);

        // 3. Kategori Komunitas (2.0 Jam) + Moda Online -> harus ditolak
        $res3 = $this->actingAs($userTutor)->from(route('tutor.presensi'))->post('/tutor/presensi', [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katKomunitas->id,
            'durasi_pilihan' => 2.0,
            'foto' => UploadedFile::fake()->image('kom_bad_moda.jpg'),
        ]);
        $res3->assertRedirect(route('tutor.presensi'));
        $res3->assertSessionHasErrors('moda_pembelajaran');
        $this->assertDatabaseCount('presensi', 0);

        // 4. Tanpa kategori_tutorial_id dan tanpa moda_pembelajaran -> wajib ditolak (required_if:mode,mulai)
        $res4 = $this->actingAs($userTutor)->from(route('tutor.presensi'))->post('/tutor/presensi', [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'foto' => UploadedFile::fake()->image('missing_required.jpg'),
        ]);
        $res4->assertRedirect(route('tutor.presensi'));
        $res4->assertSessionHasErrors(['kategori_tutorial_id', 'moda_pembelajaran']);
        $this->assertDatabaseCount('presensi', 0);

        // 5. Kombinasi valid: Kategori DL (1.5 Jam) + Moda Online + durasi_pilihan = 1.5 -> berhasil
        $res5 = $this->actingAs($userTutor)->from(route('tutor.presensi'))->post('/tutor/presensi', [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 1.5,
            'is_gabungan' => 0,
            'foto' => UploadedFile::fake()->image('dl_valid.jpg'),
        ]);
        $res5->assertRedirect(route('tutor.dashboard'));
        $this->assertDatabaseHas('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 1.5,
        ]);
    }
}
