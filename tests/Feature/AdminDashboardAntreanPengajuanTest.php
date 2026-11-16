<?php

namespace Tests\Feature;

use App\Models\PengajuanIzinSakit;
use App\Models\PengajuanLupaLapor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardAntreanPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'nama_lengkap' => 'Super Administrator PKBM',
        ]);
    }

    public function test_dashboard_admin_memisahkan_kartu_izin_dan_lupa_lapor(): void
    {
        $tanggal = Carbon::yesterday('Asia/Jakarta')->toDateString();

        PengajuanIzinSakit::create([
            'user_id' => $this->adminUser->id,
            'role' => 'tutor',
            'jenis' => 'izin',
            'tgl_mulai' => $tanggal,
            'tgl_selesai' => $tanggal,
            'alasan' => 'Keperluan keluarga yang tidak dapat ditinggalkan',
            'status' => 'pending',
        ]);

        PengajuanLupaLapor::create([
            'user_id' => $this->adminUser->id,
            'role' => 'tutor',
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'alasan' => 'Lupa melakukan presensi pulang setelah sesi KBM',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Dua kartu antrean terpisah, bukan satu kartu gabungan.
        $response->assertSee('IZIN MENUNGGU');
        $response->assertSee('LUPA LAPOR MENUNGGU');
        $response->assertDontSee('PERLU VERIFIKASI');

        // Kartu & tombol banner menuju halaman yang sesuai.
        $response->assertSee(route('admin.izin.index'), false);
        $response->assertSee(route('admin.lupa-lapor.index'), false);
        $response->assertSee('Izin &amp; Sakit (1)', false);
        $response->assertSee('Lupa Lapor (1)', false);
    }

    public function test_tombol_banner_hanya_muncul_untuk_antrean_yang_ada(): void
    {
        PengajuanLupaLapor::create([
            'user_id' => $this->adminUser->id,
            'role' => 'tutor',
            'tanggal' => Carbon::yesterday('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'alasan' => 'Lupa presensi pulang sehingga sesi belum tercatat selesai',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Lupa Lapor (1)', false);
        $response->assertDontSee('Izin &amp; Sakit (0)', false);
        $response->assertDontSee('Izin &amp; Sakit (1)', false);
    }

    public function test_halaman_lupa_lapor_admin_tidak_lagi_menautkan_alias_pengajuan_izin(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.lupa-lapor.index'));

        $response->assertStatus(200);
        $response->assertSee(route('admin.izin.index'), false);
    }
}
