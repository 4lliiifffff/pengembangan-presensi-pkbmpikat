<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PengajuanLupaLapor;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanLupaLaporTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_can_submit_pengajuan_lupa_lapor(): void
    {
        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Paket A (Setara SD)', 'tingkat' => 'SD']);

        $siswa = Siswa::create([
            'no_absen' => 'TEST901',
            'nama_siswa' => 'Budi Santoso Test',
            'no_hp' => '08123456789',
            'nama_wali' => 'Wali Budi',
            'kelas_id' => $kelas->id,
        ]);

        $response = $this->actingAs($userTutor)->post('/tutor/lupa-lapor', [
            'siswa_id' => $siswa->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'alasan' => 'Lupa membawa smartphone saat sesi mengajar',
        ]);

        $response->assertRedirect(route('tutor.lupa-lapor'));
        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'status' => 'pending',
        ]);
    }

    public function test_kepsek_can_approve_pengajuan_and_auto_upsert_presensi(): void
    {
        $userKepsek = User::factory()->create(['role' => 'kepala_sekolah']);

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Kelas Paket C', 'tingkat' => 'SMA']);

        $siswa = Siswa::create([
            'no_absen' => 'TEST902',
            'nama_siswa' => 'Siti Nurhaliza Test',
            'no_hp' => '08987654321',
            'nama_wali' => 'Wali Siti',
            'kelas_id' => $kelas->id,
        ]);

        $pengajuan = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'siswa_id' => $siswa->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'alasan' => 'Kendala sinyal internet di lokasi mengajar',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($userKepsek)->patch('/kepsek/lupa-lapor/'.$pengajuan->id.'/setujui');

        $response->assertSessionHas('success');

        // Check pengajuan status updated to disetujui
        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $pengajuan->id,
            'status' => 'disetujui',
        ]);

        // Check auto-upsert into presensis table
        $this->assertDatabaseHas('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'tgl_presensi' => $pengajuan->tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'status' => 'hadir',
        ]);
    }

    public function test_admin_can_approve_pengajuan_lupa_lapor_and_auto_upsert_presensi(): void
    {
        $userAdmin = User::factory()->create(['role' => 'admin']);

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Kelas Paket B', 'tingkat' => 'SMP']);

        $siswa = Siswa::create([
            'no_absen' => 'TEST903',
            'nama_siswa' => 'Ahmad Dahlan Test',
            'no_hp' => '081234567890',
            'nama_wali' => 'Wali Ahmad',
            'kelas_id' => $kelas->id,
        ]);

        $pengajuan = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'siswa_id' => $siswa->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'alasan' => 'Baterai habis dan lupa absen pulang saat sesi selesai',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($userAdmin)->patch(route('admin.lupa-lapor.setujui', $pengajuan->id), [
            'catatan' => 'Disetujui oleh Administrator PKBM Pikat',
        ]);

        $response->assertSessionHas('success');

        // Check pengajuan status updated to disetujui
        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $pengajuan->id,
            'status' => 'disetujui',
            'catatan_kepsek' => 'Disetujui oleh Administrator PKBM Pikat',
        ]);

        // Check auto-upsert into presensis table
        $this->assertDatabaseHas('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'tgl_presensi' => $pengajuan->tanggal,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'status' => 'hadir',
        ]);
    }

    public function test_admin_can_reject_pengajuan_lupa_lapor(): void
    {
        $userAdmin = User::factory()->create(['role' => 'admin']);

        $userTutor = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $userTutor->id,
            'nik' => $userTutor->nik,
            'nama_lengkap' => $userTutor->nama_lengkap,
            'email' => $userTutor->email,
        ]);

        $kelas = Kelas::create(['nama_kelas' => 'Kelas Paket A', 'tingkat' => 'SD']);

        $siswa = Siswa::create([
            'no_absen' => 'TEST904',
            'nama_siswa' => 'Rina Nose Test',
            'no_hp' => '081234567891',
            'nama_wali' => 'Wali Rina',
            'kelas_id' => $kelas->id,
        ]);

        $pengajuan = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'siswa_id' => $siswa->id,
            'tanggal' => now()->subDays(2)->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'alasan' => 'Tidak sempat absen',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($userAdmin)->patch(route('admin.lupa-lapor.tolak', $pengajuan->id), [
            'catatan' => 'Bukti kegiatan tidak valid',
        ]);

        $response->assertSessionHas('warning');

        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $pengajuan->id,
            'status' => 'ditolak',
            'catatan_kepsek' => 'Bukti kegiatan tidak valid',
        ]);
    }
}
