<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\JadwalKerja;
use App\Models\JadwalKerjaKaryawan;
use App\Models\LokasiPresensi;
use App\Models\Magang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MagangWfhTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $magangUser;

    protected Magang $magangProfile;

    protected LokasiPresensi $lokasi;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Config::set('lokasi.sekolah_lat', -6.930852);
        Config::set('lokasi.sekolah_lng', 107.607463);
        Config::set('lokasi.radius_meter', 100);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'nik' => 'ADM_TEST_WFH_01',
            'is_active' => 1,
        ]);

        $this->magangUser = User::factory()->create([
            'role' => 'magang',
            'nik' => 'MG_TEST_WFH_01',
            'is_active' => 1,
        ]);

        $this->magangProfile = Magang::create([
            'user_id' => $this->magangUser->id,
            'asal_instansi' => 'Universitas Pendidikan Indonesia',
            'nim_nisn' => '210555001',
            'jurusan' => 'Teknologi Pendidikan',
            'tgl_mulai' => Carbon::now('Asia/Jakarta')->subMonth()->toDateString(),
            'tgl_selesai' => Carbon::now('Asia/Jakarta')->addMonths(2)->toDateString(),
            'status' => 'aktif',
        ]);

        $this->lokasi = LokasiPresensi::create([
            'nama_lokasi' => 'Kampus PKBM Pikat',
            'alamat' => 'Jl. Cikutra No. 100',
            'tipe' => 'sekolah',
            'latitude' => -6.930852,
            'longitude' => 107.607463,
            'radius_meter' => 100,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_magang_jadwal_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.magang.jadwal.index', $this->magangUser->id));

        $response->assertStatus(200);
        $response->assertSee('Jadwal &amp; Penugasan WFH', false);
        $response->assertSee($this->magangUser->nama_lengkap);
    }

    public function test_admin_accessing_magang_show_redirects_to_jadwal_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.magang.show', $this->magangUser->id));

        $response->assertRedirect(route('admin.magang.jadwal.index', $this->magangUser->id));
    }

    public function test_admin_can_assign_wfh_schedule_for_magang(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $response = $this->actingAs($this->admin)->post(route('admin.magang.jadwal.store', $this->magangUser->id), [
            'tanggal_mulai' => $today,
            'moda_kerja' => 'wfh',
            'keterangan' => 'Penyusunan modul ajar mandiri dari rumah',
        ]);

        $response->assertRedirect(route('admin.magang.jadwal.index', $this->magangUser->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('jadwal_kerja_karyawan', [
            'user_id' => $this->magangUser->id,
            'tanggal' => $today,
            'moda_kerja' => 'wfh',
            'keterangan' => 'Penyusunan modul ajar mandiri dari rumah',
        ]);
    }

    public function test_magang_with_wfh_schedule_can_clock_in_outside_radius(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Admin menetapkan jadwal WFH hari ini
        JadwalKerjaKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tanggal' => $today,
            'moda_kerja' => 'wfh',
            'keterangan' => 'Tugas Desain WFH',
            'created_by' => $this->admin->id,
        ]);

        // Magang melihat halaman presensi: banner WFH harus muncul
        $pageResponse = $this->actingAs($this->magangUser)->get(route('magang.presensi.foto'));
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Jadwal Work From Home (WFH) Aktif');

        // Koordinat rumah magang (berjarak ~20 KM di luar radius kantor)
        $rumahLat = -6.850000;
        $rumahLng = 107.550000;
        $file = UploadedFile::fake()->image('selfie_wfh.jpg');

        $response = $this->actingAs($this->magangUser)->post(route('magang.presensi.store'), [
            'mode' => 'mulai',
            'lokasi_presensi_id' => $this->lokasi->id,
            'foto' => $file,
            'lokasi' => "{$rumahLat},{$rumahLng}",
            'lokasi_akurasi' => 12.5,
        ]);

        $response->assertRedirect(route('magang.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('presensi_karyawan', [
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $today,
            'is_wfh' => 1,
            'catatan_wfh' => 'Tugas Desain WFH',
            'status' => 'hadir',
        ]);
    }

    public function test_magang_without_wfh_schedule_is_rejected_outside_radius(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Tidak ada jadwal WFH (default WFO)
        $rumahLat = -6.850000;
        $rumahLng = 107.550000;
        $file = UploadedFile::fake()->image('selfie_kantor.jpg');

        $response = $this->actingAs($this->magangUser)->from(route('magang.presensi.foto'))->post(route('magang.presensi.store'), [
            'mode' => 'mulai',
            'lokasi_presensi_id' => $this->lokasi->id,
            'foto' => $file,
            'lokasi' => "{$rumahLat},{$rumahLng}",
            'lokasi_akurasi' => 12.5,
        ]);

        $response->assertRedirect(route('magang.presensi.foto'));
        $response->assertSessionHas('warning');

        $this->assertDatabaseMissing('presensi_karyawan', [
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $today,
        ]);
    }

    public function test_admin_can_delete_assigned_schedule(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $jadwal = JadwalKerjaKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tanggal' => $today,
            'moda_kerja' => 'wfh',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.magang.jadwal.destroy', $jadwal->id));

        $response->assertRedirect(route('admin.magang.jadwal.index', $this->magangUser->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('jadwal_kerja_karyawan', [
            'id' => $jadwal->id,
        ]);
    }

    public function test_assigned_shift_in_jadwal_karyawan_is_applied_during_presensi(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Ambil shift 1 (Shift Reguler Magang 09:00 - 15:00)
        $shiftReguler = JadwalKerja::firstOrCreate(
            ['kode_shift' => 'pagi'],
            [
                'nama_shift' => 'Shift Reguler Magang (09:00 - 15:00)',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '15:00:00',
                'durasi_jam' => 6.0,
                'is_aktif' => true,
            ]
        );

        // Buat penugasan admin dengan shift reguler
        JadwalKerjaKaryawan::create([
            'user_id' => $this->magangUser->id,
            'tanggal' => $today,
            'moda_kerja' => 'wfh',
            'jadwal_kerja_id' => $shiftReguler->id,
            'keterangan' => 'Tugas shift reguler',
            'created_by' => $this->admin->id,
        ]);

        // Cek halaman foto presensi magang menampilkan shift reguler
        $responseFoto = $this->actingAs($this->magangUser)->get(route('magang.presensi.foto'));
        $responseFoto->assertStatus(200);
        $responseFoto->assertSee($shiftReguler->nama_shift);

        // Lakukan submit presensi masuk
        $file = UploadedFile::fake()->image('selfie_shift.jpg');
        $responseStore = $this->actingAs($this->magangUser)->post(route('magang.presensi.store'), [
            'mode' => 'mulai',
            'lokasi_presensi_id' => $this->lokasi->id,
            'foto' => $file,
            'lokasi' => '-6.930852,107.607463',
            'lokasi_akurasi' => 10,
        ]);

        $responseStore->assertRedirect(route('magang.dashboard'));

        $this->assertDatabaseHas('presensi_karyawan', [
            'user_id' => $this->magangUser->id,
            'tgl_presensi' => $today,
            'jadwal_kerja_id' => $shiftReguler->id,
            'is_wfh' => 1,
        ]);
    }
}
