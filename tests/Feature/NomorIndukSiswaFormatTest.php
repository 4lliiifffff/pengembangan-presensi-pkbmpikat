<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Murid;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NomorIndukSiswaFormatTest extends TestCase
{
    use DatabaseTransactions;

    protected Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelas = Kelas::create([
            'nama_kelas' => 'Kelas Uji NIS',
        ]);
    }

    public function test_buat_nomor_induk_menghasilkan_format_8_digit_tahun_bulan_dan_nomor_urut(): void
    {
        // Tetapkan waktu simulasi Oktober 2026
        Carbon::setTestNow(Carbon::create(2026, 10, 30, 10, 0, 0));

        // Buat dummy murid dengan urutan 900
        Murid::create([
            'no_absen' => 'TEST-900',
            'nis' => '26040900',
            'nama_murid' => 'Murid 900',
            'nama_wali' => 'Wali 900',
            'no_hp' => '08123456781',
            'kelas_id' => $this->kelas->id,
            'status_murid' => 'aktif',
        ]);

        $nisBaru = Murid::buatNomorInduk();

        // 2 digit awal = 26, digit 3-4 = 10, 4 digit akhir = 0901 -> 26100901
        $this->assertEquals('26100901', $nisBaru);
        $this->assertSame(8, strlen($nisBaru));
        $this->assertMatchesRegularExpression('/^\d{8}$/', $nisBaru);

        // Reset waktu uji
        Carbon::setTestNow();
    }

    public function test_buat_nomor_induk_dengan_tanggal_spesifik(): void
    {
        $tanggalPendaftaran = Carbon::create(2026, 10, 15);
        $nis = Murid::buatNomorInduk($tanggalPendaftaran);

        $this->assertSame(8, strlen($nis));
        $this->assertStringStartsWith('2610', $nis);
    }

    public function test_admin_store_murid_tanpa_nis_otomatis_mengisi_nis_resmi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 30, 10, 0, 0));

        $admin = User::create([
            'nama_lengkap' => 'Admin Uji NIS',
            'email' => 'admin.nis@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'nik' => '9999888877776666',
            'is_active' => 1,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.murid.store'), [
            'no_absen' => 'TEST-999',
            'nis' => '', // kosongkan agar auto-generate
            'nama_murid' => 'Bintang Baru Pikat',
            'nama_wali' => 'Wali Bintang',
            'no_hp' => '08123456789',
            'kelas_id' => $this->kelas->id,
            'status_murid' => 'aktif',
        ]);

        $response->assertRedirect(route('admin.murid.index'));

        $murid = Murid::where('no_absen', 'TEST-999')->first();
        $this->assertNotNull($murid);
        $this->assertNotNull($murid->nis);
        $this->assertSame(8, strlen($murid->nis));
        $this->assertStringStartsWith('2610', $murid->nis);

        Carbon::setTestNow();
    }
}
