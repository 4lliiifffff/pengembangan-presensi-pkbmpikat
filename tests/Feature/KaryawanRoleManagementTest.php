<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KaryawanRoleManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => 1,
        ]);
    }

    public function test_edit_view_contains_murid_and_magang_role_options(): void
    {
        $muridUser = User::factory()->create([
            'role' => 'murid',
            'nama_lengkap' => 'Siswa Test Edit',
            'nik' => 'TEST_MRD_001',
            'is_active' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.karyawan.edit', $muridUser->id));

        $response->assertStatus(200);
        $response->assertSee('Murid / Peserta Didik');
        $response->assertSee('Mahasiswa Magang');
        $response->assertSee('value="murid" selected', false);
    }

    public function test_admin_can_update_user_with_murid_role(): void
    {
        $user = User::factory()->create([
            'role' => 'tutor',
            'nama_lengkap' => 'Calon Murid',
            'nik' => 'TEST_NIK_999',
            'is_active' => 1,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.karyawan.update', $user->id), [
            'nama_lengkap' => 'Nama Murid Terupdate',
            'nik' => 'TEST_NIK_999',
            'role' => 'murid',
            'no_hp' => '081234567899',
        ]);

        $response->assertRedirect(route('admin.karyawan.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'murid',
            'nama_lengkap' => 'Nama Murid Terupdate',
        ]);

        $this->assertDatabaseHas('murid', [
            'user_id' => $user->id,
            'nama_murid' => 'Nama Murid Terupdate',
        ]);
    }

    public function test_admin_can_create_user_with_murid_role(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.karyawan.store'), [
            'nama_lengkap' => 'Murid Baru Created',
            'nik' => 'TEST_NIK_NEW_MRD',
            'email' => 'murid_new_test@pkbmpikat.com',
            'role' => 'murid',
            'no_hp' => '081234567888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('admin.karyawan.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'nik' => 'TEST_NIK_NEW_MRD',
            'role' => 'murid',
        ]);

        $this->assertDatabaseHas('murid', [
            'nama_murid' => 'Murid Baru Created',
            'nis' => 'TEST_NIK_NEW_MRD',
        ]);
    }
}
