<?php

namespace Tests\Feature;

use App\Models\KategoriTutorial;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use App\Services\GeofencingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeofencingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_haversine_distance_calculation(): void
    {
        $service = new GeofencingService;

        // Titik PKBM Pikat: -7.8011945, 110.364917
        $lat1 = -7.8011945;
        $lng1 = 110.364917;

        // Titik sama (jarak 0m)
        $distanceSame = $service->calculateDistance($lat1, $lng1, $lat1, $lng1);
        $this->assertEquals(0.0, round($distanceSame, 2));

        // Titik yang berjarak ~50 meter
        $lat2 = -7.8015500;
        $lng2 = 110.364917;
        $distance50m = $service->calculateDistance($lat1, $lng1, $lat2, $lng2);

        $this->assertGreaterThan(30.0, $distance50m);
        $this->assertLessThan(70.0, $distance50m);
    }

    public function test_presensi_sekolah_valid_within_radius(): void
    {
        $user = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $user->id,
            'nik' => $user->nik,
            'nama_tutor' => 'Tutor Geofence',
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'no_hp' => '081234567890',
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'Kelas A', 'tingkat' => 'SD']);
        $siswa = Siswa::create([
            'nama_siswa' => 'Siswa Geofence',
            'tutor_id' => $tutor->id,
            'kelas_id' => $kelas->id,
            'no_absen' => '001',
            'no_hp' => '081234567890',
            'nama_wali' => 'Wali Geofence',
        ]);

        // Titik sekolah PKBM Pikat dari config
        $lat = config('lokasi.sekolah_lat', -7.8011945);
        $lng = config('lokasi.sekolah_lng', 110.364917);
        $lokasiValid = $lat.','.$lng;

        $kat = KategoriTutorial::firstOrCreate(
            ['nama_kategori' => 'Komunitas Uji Geofence', 'jenis_layanan' => 'komunitas'],
            ['durasi_jam' => 2.0, 'is_abk' => false, 'is_gabungan' => false, 'is_flat_pertemuan' => false, 'nominal_honor' => 75000, 'is_aktif' => true, 'urutan' => 1]
        );

        $response = $this->actingAs($user)->post(route('tutor.presensi.store'), [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'sekolah',
            'kategori_tutorial_id' => $kat->id,
            'durasi_pilihan' => 2.0,
            'lokasi' => $lokasiValid,
            'foto' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $response->assertRedirect(route('tutor.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('presensi', [
            'murid_id' => $siswa->id,
            'tutor_id' => $tutor->id,
            'moda_pembelajaran' => 'sekolah',
            'lokasi_mulai' => $lokasiValid,
        ]);
    }

    public function test_presensi_sekolah_rejected_outside_radius(): void
    {
        $user = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $user->id,
            'nik' => $user->nik,
            'nama_tutor' => 'Tutor Geofence',
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'no_hp' => '081234567890',
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'Kelas B', 'tingkat' => 'SD']);
        $siswa = Siswa::create([
            'nama_siswa' => 'Siswa Geofence',
            'tutor_id' => $tutor->id,
            'kelas_id' => $kelas->id,
            'no_absen' => '002',
            'no_hp' => '081234567890',
            'nama_wali' => 'Wali Geofence',
        ]);

        // Koordinat tutor ~500m dari sekolah (misal: Malioboro / lokasi lain)
        $lokasiJauh = '-7.792592,110.365844';

        $kat = KategoriTutorial::firstOrCreate(
            ['nama_kategori' => 'Komunitas Uji Geofence', 'jenis_layanan' => 'komunitas'],
            ['durasi_jam' => 2.0, 'is_abk' => false, 'is_gabungan' => false, 'is_flat_pertemuan' => false, 'nominal_honor' => 75000, 'is_aktif' => true, 'urutan' => 1]
        );

        $response = $this->actingAs($user)->post(route('tutor.presensi.store'), [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'sekolah',
            'kategori_tutorial_id' => $kat->id,
            'durasi_pilihan' => 2.0,
            'lokasi' => $lokasiJauh,
            'foto' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $warning = session('warning');
        $this->assertStringContainsString('di luar radius', $warning);

        $this->assertDatabaseMissing('presensi', [
            'murid_id' => $siswa->id,
            'tutor_id' => $tutor->id,
        ]);
    }

    public function test_presensi_online_bypasses_geofence_radius(): void
    {
        $user = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $user->id,
            'nik' => $user->nik,
            'nama_tutor' => 'Tutor Geofence',
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'no_hp' => '081234567890',
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'Kelas C', 'tingkat' => 'SMP']);
        $siswa = Siswa::create([
            'nama_siswa' => 'Siswa Geofence',
            'tutor_id' => $tutor->id,
            'kelas_id' => $kelas->id,
            'no_absen' => '003',
            'no_hp' => '081234567890',
            'nama_wali' => 'Wali Geofence',
        ]);

        // Koordinat tutor di luar radius (misal: di rumah / kota lain)
        $lokasiJauh = '-6.2088,106.8456'; // Jakarta

        $katDl = KategoriTutorial::firstOrCreate(
            ['nama_kategori' => 'DL Uji Geofence', 'jenis_layanan' => 'dl'],
            ['durasi_jam' => 1.5, 'is_abk' => false, 'is_gabungan' => false, 'is_flat_pertemuan' => false, 'nominal_honor' => 100000, 'is_aktif' => true, 'urutan' => 2]
        );

        $response = $this->actingAs($user)->post(route('tutor.presensi.store'), [
            'siswa_id' => [$siswa->id],
            'mode' => 'mulai',
            'moda_pembelajaran' => 'online',
            'kategori_tutorial_id' => $katDl->id,
            'durasi_pilihan' => 1.5,
            'link_daring' => 'https://meet.google.com/abc-defg-hij',
            'lokasi' => $lokasiJauh,
            'foto' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $response->assertRedirect(route('tutor.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('presensi', [
            'murid_id' => $siswa->id,
            'tutor_id' => $tutor->id,
            'moda_pembelajaran' => 'online',
            'link_daring' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function test_geofencing_service_generates_correct_google_maps_directions_url(): void
    {
        $service = app(GeofencingService::class);

        $url = $service->getGoogleMapsDirectionsUrl(-7.8011945, 110.364917, -7.805000, 110.360000);
        $this->assertStringContainsString('destination=-7.8011945,110.364917', $url);
        $this->assertStringContainsString('origin=-7.805,110.36', $url);

        $urlNoOrigin = $service->getGoogleMapsDirectionsUrl(-7.8011945, 110.364917);
        $this->assertStringContainsString('destination=-7.8011945,110.364917', $urlNoOrigin);
        $this->assertStringNotContainsString('origin=', $urlNoOrigin);
    }

    public function test_geofencing_service_handles_reverse_geocoding_gracefully(): void
    {
        $service = app(GeofencingService::class);

        // Test with null coordinates
        $result = $service->reverseGeocode(null, null);
        $this->assertNull($result);

        // Test with mock HTTP
        Http::fake([
            'https://nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'PKBM Pikat, Umbulharjo, Yogyakarta',
            ], 200),
        ]);

        $address = $service->reverseGeocode(-7.8011945, 110.364917);
        $this->assertEquals('PKBM Pikat, Umbulharjo, Yogyakarta', $address);
    }

    public function test_geofencing_service_identifies_exempt_roles(): void
    {
        $service = app(GeofencingService::class);

        $this->assertTrue($service->isExemptFromRadius('admin'));
        $this->assertTrue($service->isExemptFromRadius('kepala_sekolah'));
        $this->assertFalse($service->isExemptFromRadius('tutor'));
        $this->assertFalse($service->isExemptFromRadius('magang'));
        $this->assertFalse($service->isExemptFromRadius('siswa'));
    }

    public function test_admin_presensi_bypasses_geofence_radius_for_external_meetings(): void
    {
        $adminUser = User::factory()->create([
            'role' => 'admin',
            'nama_lengkap' => 'Admin Rapat Luar',
        ]);

        // Lokasi koordinat di luar radius sekolah (~50km di luar kota)
        $lokasiLuarKota = '-7.550000,110.820000';

        $response = $this->actingAs($adminUser)->post(route('admin.presensi.store'), [
            'mode' => 'mulai',
            'lokasi' => $lokasiLuarKota,
            'foto' => UploadedFile::fake()->image('admin_selfie.jpg'),
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('presensi_karyawan', [
            'user_id' => $adminUser->id,
            'lokasi_mulai' => $lokasiLuarKota,
            'status' => 'hadir',
        ]);
    }

    public function test_kepsek_presensi_bypasses_geofence_radius_for_urgent_duties(): void
    {
        $kepsekUser = User::factory()->create([
            'role' => 'kepala_sekolah',
            'nama_lengkap' => 'Kepsek Dinas Luar',
        ]);

        // Lokasi koordinat di luar radius sekolah (~20km)
        $lokasiLuarRadius = '-7.650000,110.450000';

        $response = $this->actingAs($kepsekUser)->post(route('kepsek.presensi.store'), [
            'mode' => 'mulai',
            'lokasi' => $lokasiLuarRadius,
            'foto' => UploadedFile::fake()->image('kepsek_selfie.jpg'),
        ]);

        $response->assertRedirect(route('kepsek.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('presensi_karyawan', [
            'user_id' => $kepsekUser->id,
            'lokasi_mulai' => $lokasiLuarRadius,
            'status' => 'hadir',
        ]);
    }
}
