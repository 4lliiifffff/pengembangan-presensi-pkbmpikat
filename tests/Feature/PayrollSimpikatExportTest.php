<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Database\Seeders\KategoriTutorialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollSimpikatExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new KategoriTutorialSeeder)->run();
    }

    public function test_admin_can_export_simpikat_json(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_tutor' => 'Tutor Test Simpikat',
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
            'no_hp' => '081234567899',
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Paket C - Kelas 10', 'jenjang_paket' => 'paket_c', 'tingkat' => 10]);
        $siswa = Siswa::create([
            'nama_siswa' => 'Siswa Test',
            'is_abk' => false,
            'tutor_id' => $tutor->id,
            'kelas_id' => $kelas->id,
            'no_absen' => '101',
            'no_hp' => '081234567890',
            'nama_wali' => 'Wali Test',
        ]);

        Presensi::create([
            'tutor_id' => $tutor->id,
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-10-15',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'hadir',
            'moda' => 'offline',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.payroll.export-simpikat-json', [
            $tutor->id,
            'bulan' => 10,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json');
        $json = $response->json();

        $this->assertEquals('presensi-pikat-v2', $json['sumber']);
        $this->assertEquals($tutor->id, $json['tutor']['id']);
        $this->assertCount(1, $json['data']);
        $this->assertEquals(75000, $json['data'][0]['nominal_honor']);
        $this->assertEquals('komunitas', $json['data'][0]['jenis']);
    }

    public function test_admin_can_export_simpikat_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_tutor' => 'Tutor Test Simpikat CSV',
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
            'no_hp' => '081234567898',
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Paket C - Kelas 10', 'jenjang_paket' => 'paket_c', 'tingkat' => 10]);
        $siswa = Siswa::create([
            'nama_siswa' => 'Siswa Test CSV',
            'is_abk' => false,
            'tutor_id' => $tutor->id,
            'kelas_id' => $kelas->id,
            'no_absen' => '102',
            'no_hp' => '081234567891',
            'nama_wali' => 'Wali CSV',
        ]);

        Presensi::create([
            'tutor_id' => $tutor->id,
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-10-15',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'hadir',
            'moda' => 'offline',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.payroll.export-simpikat-csv', [
            $tutor->id,
            'bulan' => 10,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();

        $this->assertStringContainsString('tanggal,jenis,durasi_menit,is_abk,jumlah_rombel,keterangan,nominal_honor,kategori_nama', $content);
        $this->assertStringContainsString('2026-10-15,komunitas,120,0,1,"Siswa Test CSV",75000', $content);
    }
}
