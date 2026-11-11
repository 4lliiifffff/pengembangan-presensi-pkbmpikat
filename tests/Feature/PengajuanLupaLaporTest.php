<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PengajuanLupaLapor;
use App\Models\Presensi;
use App\Models\PresensiKaryawan;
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

    public function test_double_approve_lupa_lapor_by_different_users_shows_warning_and_prevents_double_sync(): void
    {
        $adminUser = User::factory()->create(['role' => 'admin']);
        $kepsekUser = User::factory()->create(['role' => 'kepala_sekolah']);
        $tutorUser = User::factory()->create(['role' => 'tutor']);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => 'TTR-LL-DBL',
            'nama_tutor' => 'Tutor LL Double',
            'nama_lengkap' => 'Tutor LL Double',
            'email' => 'll_dbl@test.com',
            'no_hp' => '081234567896',
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'Kelas LL Double', 'tingkat' => 'SMA']);
        $siswa = Siswa::create([
            'nama_siswa' => 'Murid LL Double',
            'tutor_id' => $tutor->id,
            'kelas_id' => $kelas->id,
            'no_absen' => '201',
            'no_hp' => '081234567896',
            'nama_wali' => 'Wali LL Double',
        ]);

        $pengajuan = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'tanggal' => '2026-10-28',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'alasan' => 'HP mati saat pulang mengajar.',
            'status' => 'pending',
        ]);

        // 1. Kepsek menyetujui terlebih dahulu
        $resFirst = $this->actingAs($kepsekUser)->patch(route('kepsek.lupa-lapor.setujui', $pengajuan->id), [
            'catatan_kepsek' => 'Disetujui Kepala Sekolah',
        ]);
        $resFirst->assertRedirect();
        $resFirst->assertSessionHas('success');

        // 2. Admin mencoba menyetujui pengajuan yang sama -> warning sopan & tidak double-sync
        $resSecond = $this->actingAs($adminUser)->patch(route('admin.lupa-lapor.setujui', $pengajuan->id), [
            'catatan' => 'Disetujui Admin menyusul',
        ]);
        $resSecond->assertRedirect();
        $resSecond->assertSessionHas('warning', 'Pengajuan Lupa Lapor ini sudah diverifikasi sebelumnya.');

        $this->assertDatabaseHas('pengajuan_lupa_lapor', [
            'id' => $pengajuan->id,
            'status' => 'disetujui',
            'verifikator_id' => $kepsekUser->id,
        ]);

        $this->assertSame(1, Presensi::where('tutor_id', $tutor->id)
            ->where('murid_id', $siswa->id)
            ->whereDate('tgl_presensi', '2026-10-28')
            ->count());

        $this->assertDatabaseHas('presensi', [
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'tgl_presensi' => '2026-10-28',
            'status' => 'hadir',
            'pengajuan_lupa_lapor_id' => $pengajuan->id,
        ]);
    }

    public function test_deleting_approved_lupa_lapor_reverts_synced_presensi_for_tutor_and_magang(): void
    {
        $adminUser = User::factory()->create(['role' => 'admin']);
        $tutorUser = User::factory()->create(['role' => 'tutor']);
        $magangUser = User::factory()->create(['role' => 'magang']);
        $tutor = Tutor::create([
            'user_id' => $tutorUser->id,
            'nik' => 'TTR-LL-REV',
            'nama_tutor' => 'Tutor LL Revert',
            'nama_lengkap' => 'Tutor LL Revert',
            'email' => 'll_rev@test.com',
            'no_hp' => '081234567897',
        ]);
        $kelas = Kelas::create(['nama_kelas' => 'Kelas LL Revert', 'tingkat' => 'SMA']);
        $siswa = Siswa::create([
            'nama_siswa' => 'Murid LL Revert',
            'tutor_id' => $tutor->id,
            'kelas_id' => $kelas->id,
            'no_absen' => '202',
            'no_hp' => '081234567897',
            'nama_wali' => 'Wali LL Revert',
        ]);

        $pengajuanTutor = PengajuanLupaLapor::create([
            'tutor_id' => $tutor->id,
            'murid_id' => $siswa->id,
            'tanggal' => '2026-10-29',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'alasan' => 'Lupa lapor tutor.',
            'status' => 'pending',
        ]);

        $pengajuanMagang = PengajuanLupaLapor::create([
            'user_id' => $magangUser->id,
            'role' => 'magang',
            'tanggal' => '2026-10-29',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'alasan' => 'Lupa lapor magang.',
            'status' => 'pending',
        ]);

        $this->actingAs($adminUser)->patch(route('admin.lupa-lapor.setujui', $pengajuanTutor->id));
        $this->actingAs($adminUser)->patch(route('admin.lupa-lapor.setujui', $pengajuanMagang->id));

        $this->assertSame(1, Presensi::where('pengajuan_lupa_lapor_id', $pengajuanTutor->id)->count());
        $this->assertSame(1, PresensiKaryawan::where('pengajuan_lupa_lapor_id', $pengajuanMagang->id)->count());

        // Hapus kedua pengajuan yang sudah disetujui
        $this->actingAs($adminUser)->delete(route('admin.lupa-lapor.destroy', $pengajuanTutor->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->actingAs($adminUser)->delete(route('admin.lupa-lapor.destroy', $pengajuanMagang->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, Presensi::where('tutor_id', $tutor->id)->count());
        $this->assertSame(0, PresensiKaryawan::where('user_id', $magangUser->id)->count());
    }
}
