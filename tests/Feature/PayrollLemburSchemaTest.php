<?php

namespace Tests\Feature;

use App\Models\KategoriLembur;
use App\Models\KegiatanLembur;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\PresensiLembur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PayrollLemburSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_honor_harian_column(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'honor_harian'));

        $user = User::factory()->create([
            'role' => 'admin',
            'honor_harian' => 25000,
        ]);

        $this->assertEquals(25000, $user->honor_harian);
    }

    public function test_kategori_lembur_table_and_model_work(): void
    {
        $this->assertTrue(Schema::hasTable('kategori_lembur'));
        $this->assertTrue(Schema::hasColumns('kategori_lembur', [
            'id', 'kode_kategori', 'nama_kategori', 'nominal_default', 'keterangan', 'is_aktif',
        ]));

        $kategori = KategoriLembur::create([
            'kode_kategori' => 'rapat_dewan_guru',
            'nama_kategori' => 'Rapat Dewan Guru & Pengurus',
            'nominal_default' => 50000,
            'keterangan' => 'Rapat koordinasi bulanan',
            'is_aktif' => true,
        ]);

        $this->assertDatabaseHas('kategori_lembur', [
            'kode_kategori' => 'rapat_dewan_guru',
            'nominal_default' => 50000,
        ]);
        $this->assertTrue($kategori->is_aktif);
    }

    public function test_kegiatan_lembur_and_presensi_lembur_tables_and_relationships_work(): void
    {
        $this->assertTrue(Schema::hasTable('kegiatan_lembur'));
        $this->assertTrue(Schema::hasTable('presensi_lembur'));

        $admin = User::factory()->create(['role' => 'admin']);
        $tutorUser = User::factory()->create(['role' => 'tutor']);

        $kategori = KategoriLembur::create([
            'kode_kategori' => 'lembur_akreditasi',
            'nama_kategori' => 'Lembur Penyiapan Akreditasi',
            'nominal_default' => 35000,
            'is_aktif' => true,
        ]);

        $kegiatan = KegiatanLembur::create([
            'kategori_lembur_id' => $kategori->id,
            'penyelenggara_id' => $admin->id,
            'judul_kegiatan' => 'Rapat Persiapan Akreditasi PKBM',
            'deskripsi' => 'Pembagian tugas borang akreditasi',
            'tgl_kegiatan' => '2026-11-20',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'tipe_kegiatan' => 'rapat',
            'nominal_per_sesi' => 35000,
            'status' => 'terjadwal',
        ]);

        $presensi = PresensiLembur::create([
            'kegiatan_lembur_id' => $kegiatan->id,
            'user_id' => $tutorUser->id,
            'tgl_presensi' => '2026-11-20',
            'jam_masuk' => '13:00:00',
            'jam_keluar' => '15:00:00',
            'nominal_honor_sesi' => 35000,
            'catatan_kegiatan' => 'Hadir pembahasan borang',
            'status_verifikasi' => 'disetujui',
            'verifikator_id' => $admin->id,
            'diverifikasi_pada' => now(),
        ]);

        $this->assertDatabaseHas('kegiatan_lembur', ['judul_kegiatan' => 'Rapat Persiapan Akreditasi PKBM']);
        $this->assertDatabaseHas('presensi_lembur', ['user_id' => $tutorUser->id, 'nominal_honor_sesi' => 35000]);

        $this->assertEquals($kategori->id, $kegiatan->kategoriLembur->id);
        $this->assertEquals($kegiatan->id, $presensi->kegiatanLembur->id);
        $this->assertEquals($tutorUser->id, $presensi->user->id);
        $this->assertEquals($admin->id, $presensi->verifikator->id);
    }

    public function test_payroll_items_table_supports_multi_role_and_lembur_items(): void
    {
        $this->assertTrue(Schema::hasColumns('payroll_items', [
            'user_id', 'jenis_item', 'presensi_lembur_id', 'keterangan',
        ]));

        $period = PayrollPeriod::create([
            'periode_bulan' => '2026-11',
            'status' => 'draft',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        // Item kehadiran harian admin
        $itemHarian = PayrollItem::create([
            'period_id' => $period->id,
            'user_id' => $admin->id,
            'jenis_item' => 'kehadiran_harian',
            'jumlah_sesi' => 20, // 20 hari
            'tarif' => 25000,
            'nominal' => 500000,
            'keterangan' => 'Honor Kehadiran Harian (20 Hari)',
        ]);

        $this->assertDatabaseHas('payroll_items', [
            'id' => $itemHarian->id,
            'jenis_item' => 'kehadiran_harian',
            'nominal' => 500000,
            'user_id' => $admin->id,
        ]);
        $this->assertNull($itemHarian->tutor_id);
    }
}
