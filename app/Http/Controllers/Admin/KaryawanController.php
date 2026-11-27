<?php

namespace App\Http\Controllers\Admin;

use App\Exports\KaryawanExport;
use App\Exports\KaryawanTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\KaryawanImport;
use App\Models\Admin;
use App\Models\Kelas;
use App\Models\KepalaSekolah;
use App\Models\Magang;
use App\Models\Murid;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class KaryawanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search') ?? $request->input('q');
        $status = $request->query('status', 'semua');
        $role = $request->query('role', 'semua');

        $karyawanQuery = User::with(['murid.relKelas.jenjangPaket']);

        if ($role && $role !== 'semua') {
            if ($role === 'murid' || $role === 'siswa') {
                $karyawanQuery->whereIn('role', ['murid', 'siswa']);
            } else {
                $karyawanQuery->where('role', $role);
            }
        }

        if ($status !== 'semua' && Schema::hasColumn('users', 'is_active')) {
            $karyawanQuery->where('is_active', $status === 'aktif' ? 1 : 0);
        }

        if ($search) {
            $karyawanQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $karyawan = $karyawanQuery->latest('id')->paginate(15)->withQueryString();

        // Hitung statistik untuk badge dan tab peran secara efisien di level database
        $total = User::count();
        $aktif = User::where('is_active', 1)->count();
        $nonaktif = $total - $aktif;

        $roleCounts = User::selectRaw('role, count(*) as count')
            ->groupBy('role')
            ->pluck('count', 'role');

        $tutorCount = (int) ($roleCounts['tutor'] ?? 0);
        $muridCount = (int) (($roleCounts['murid'] ?? 0) + ($roleCounts['siswa'] ?? 0));
        $siswaCount = $muridCount;
        $magangCount = (int) ($roleCounts['magang'] ?? 0);
        $adminCount = (int) ($roleCounts['admin'] ?? 0);
        $kepsekCount = (int) ($roleCounts['kepala_sekolah'] ?? 0);

        return view('admin.karyawan.index', compact(
            'karyawan',
            'total',
            'aktif',
            'nonaktif',
            'tutorCount',
            'muridCount',
            'siswaCount',
            'magangCount',
            'adminCount',
            'kepsekCount',
            'status',
            'role'
        ));
    }

    public function resetPassword($id)
    {
        $user = User::findOrFail($id);
        $user->update([
            'password' => Hash::make('password123'),
        ]);

        return back()->with('success', "Password untuk akun {$user->nama_lengkap} ({$user->role}) berhasil direset menjadi 'password123'.");
    }

    public function create()
    {
        return view('admin.karyawan.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'username' => 'nullable|string|max:50|unique:users,username',
            'nik' => 'required|string|max:50|unique:users,nik',
            'email' => 'nullable|email|max:255|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,tutor,kepala_sekolah,murid,siswa,magang',
            'honor_harian' => 'nullable|numeric|min:0',
            'no_hp' => 'nullable|string|max:25',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $email = $request->email;
        if (empty($email)) {
            $nikClean = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $request->nik));
            $email = $nikClean.'@pkbmpikat.com';
        }

        $username = $request->filled('username') ? $request->username : $request->nik;

        $data = [
            'nama_lengkap' => $request->nama_lengkap,
            'username' => $username,
            'nik' => $request->nik,
            'email' => $email,
            'password' => bcrypt($request->password),
            'role' => $request->role,
            'honor_harian' => $request->filled('honor_harian') ? (float) $request->honor_harian : 25000.00,
            'is_active' => 1,
            'no_hp' => $request->no_hp,
        ];

        // Upload foto jika ada
        if ($request->hasFile('foto') && Schema::hasColumn('users', 'foto')) {
            $file = $request->file('foto');
            $ext = strtolower($file->extension() ?: 'jpg');
            $filename = 'foto_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $path = Storage::disk('public')->putFileAs('foto_karyawan', $file, $filename);
            $data['foto'] = $path;
        }

        // Hapus field yang tidak ada di kolom tabel users
        foreach (array_keys($data) as $key) {
            if (! Schema::hasColumn('users', $key)) {
                unset($data[$key]);
            }
        }

        $user = User::create($data);
        $this->syncProfileRole($user, $data);

        return redirect()->route('admin.karyawan.index')->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $data = User::with(['murid.relKelas', 'magang', 'tutor'])->findOrFail($id);

        return view('admin.karyawan.edit', ['karyawan' => $data]);
    }

    public function update(Request $request, $id)
    {
        $karyawan = User::findOrFail($id);

        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'username' => 'nullable|string|max:50|unique:users,username,'.$karyawan->id,
            'nik' => 'required|string|max:50|unique:users,nik,'.$karyawan->id,
            'email' => 'nullable|email|max:255|unique:users,email,'.$karyawan->id,
            'role' => 'required|in:admin,tutor,kepala_sekolah,murid,siswa,magang',
            'honor_harian' => 'nullable|numeric|min:0',
            'no_hp' => 'nullable|string|max:25',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $payload = $request->only(['nama_lengkap', 'username', 'nik', 'role', 'no_hp']);

        if ($request->filled('honor_harian')) {
            $payload['honor_harian'] = (float) $request->honor_harian;
        }

        if ($request->filled('email')) {
            $payload['email'] = $request->email;
        }

        if ($request->filled('password')) {
            $payload['password'] = bcrypt($request->password);
        }

        // Upload foto baru jika ada
        if ($request->hasFile('foto') && Schema::hasColumn('users', 'foto')) {
            // Hapus foto lama jika ada
            if ($karyawan->foto) {
                $cleanPath = ltrim(str_replace('storage/', '', $karyawan->foto), '/');
                if (Storage::disk('public')->exists($cleanPath)) {
                    Storage::disk('public')->delete($cleanPath);
                }
                if (File::exists(public_path($karyawan->foto))) {
                    File::delete(public_path($karyawan->foto));
                }
            }
            $file = $request->file('foto');
            $ext = strtolower($file->extension() ?: 'jpg');
            $filename = 'foto_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $path = Storage::disk('public')->putFileAs('foto_karyawan', $file, $filename);
            $payload['foto'] = $path;
        }

        foreach (array_keys($payload) as $key) {
            if (! Schema::hasColumn('users', $key)) {
                unset($payload[$key]);
            }
        }

        $karyawan->update($payload);
        $this->syncProfileRole($karyawan, $payload);

        return redirect()->route('admin.karyawan.index')->with('success', 'Data akun pengguna berhasil diperbarui.');
    }

    /**
     * Sinkronisasi profil tabel domain turunan berdasarkan role akun pengguna.
     */
    protected function syncProfileRole(User $user, array $data): void
    {
        $role = $user->role;

        if ($role === 'tutor') {
            if (Schema::hasTable('tutor') || Schema::hasTable('tutors')) {
                Tutor::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nik' => $user->nik,
                        'nama_lengkap' => $user->nama_lengkap,
                        'email' => $user->email,
                        'no_hp' => $user->no_hp,
                    ]
                );
            }
        } elseif ($role === 'kepala_sekolah') {
            if (Schema::hasTable('kepala_sekolah') || Schema::hasTable('kepala__sekolahs')) {
                KepalaSekolah::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nik' => $user->nik,
                        'nama_lengkap' => $user->nama_lengkap,
                        'email' => $user->email,
                        'no_hp' => $user->no_hp,
                    ]
                );
            }
        } elseif ($role === 'admin') {
            if (Schema::hasTable('admin') || Schema::hasTable('admins')) {
                Admin::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nik' => $user->nik,
                        'nama_lengkap' => $user->nama_lengkap,
                        'email' => $user->email,
                        'no_hp' => $user->no_hp,
                    ]
                );
            }
        } elseif ($role === 'magang') {
            if (Schema::hasTable('magang') || Schema::hasTable('magangs')) {
                Magang::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nama_lengkap' => $user->nama_lengkap,
                        'no_hp' => $user->no_hp,
                        'nim_nisn' => $user->nik,
                        'status' => 'aktif',
                    ]
                );
            }
        } elseif (in_array($role, ['murid', 'siswa'])) {
            if (Schema::hasTable('murid') || Schema::hasTable('siswas')) {
                $murid = $user->murid ?? $user->siswa;
                if ($murid) {
                    $murid->updateQuietly([
                        'nama_murid' => $user->nama_lengkap,
                        'no_hp' => $user->no_hp,
                        'nis' => $user->nik,
                        'status_murid' => 'aktif',
                    ]);
                } else {
                    $maxAbsen = (int) Murid::selectRaw('MAX(CAST(no_absen AS UNSIGNED)) as max_absen')->value('max_absen');
                    if ($maxAbsen <= 0) {
                        $maxAbsen = Murid::count();
                    }
                    $nextAbsen = $maxAbsen + 1;
                    while (Murid::where('no_absen', (string) $nextAbsen)->exists()) {
                        $nextAbsen++;
                    }

                    $namaDepan = explode(' ', trim($user->nama_lengkap))[0] ?? 'Murid';
                    $kelasId = Kelas::first()?->id ?? (Schema::hasTable('kelas') ? Kelas::create(['nama_kelas' => 'Umum', 'tingkat' => '1'])->id : null);

                    $nisMurid = $user->nik;
                    if (Murid::where('nis', $nisMurid)->exists()) {
                        $nisMurid = Murid::buatNomorInduk();
                    }

                    Murid::create([
                        'user_id' => $user->id,
                        'no_absen' => (string) $nextAbsen,
                        'nama_murid' => $user->nama_lengkap,
                        'nama_wali' => 'Bpk/Ibu Wali '.$namaDepan,
                        'no_hp' => $user->no_hp ?: '081234567890',
                        'kelas_id' => $kelasId,
                        'nis' => $nisMurid,
                        'nik' => $user->nik,
                        'status_murid' => 'aktif',
                    ]);
                }
            }
        }
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('warning', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $user->delete();

        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }

    public function status(Request $request, $id)
    {
        $data = User::findOrFail($id);

        if ((int) $data->id === (int) auth()->id()) {
            return redirect()
                ->route('admin.karyawan.index')
                ->with('warning', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang digunakan.');
        }

        if (! Schema::hasColumn('users', 'is_active')) {
            return redirect()
                ->route('admin.karyawan.index')
                ->with('warning', 'Kolom status (is_active) belum ada di tabel users. Status tidak bisa diubah.');
        }

        $newStatus = $request->has('is_active')
            ? (int) $request->is_active
            : ($data->is_active ? 0 : 1);

        $data->update(['is_active' => $newStatus]);

        if (! $newStatus && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $data->id)->delete();
        }

        $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', "Status karyawan {$data->name} berhasil {$statusText}.");
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(
            new KaryawanExport($request->all()),
            'Data_Akun_Pengguna_PKBM_Pikat_'.date('Ymd_His').'.xlsx'
        );
    }

    public function downloadTemplate()
    {
        return Excel::download(
            new KaryawanTemplateExport,
            'Template_Import_Akun_Pengguna_PKBM_Pikat.xlsx'
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file_excel.required' => 'Silakan pilih berkas spreadsheet Excel/CSV terlebih dahulu.',
            'file_excel.mimes' => 'Format berkas harus berekstensi .xlsx, .xls, atau .csv.',
            'file_excel.max' => 'Ukuran berkas maksimal adalah 5MB.',
        ]);

        $import = new KaryawanImport;
        Excel::import($import, $request->file('file_excel'));

        $detailRole = [];
        foreach ($import->roleStats as $rName => $rCount) {
            if ($rCount > 0) {
                $label = match ($rName) {
                    'admin' => 'Admin',
                    'kepala_sekolah' => 'Kepsek',
                    'tutor' => 'Tutor',
                    'magang' => 'Magang',
                    'murid' => 'Murid',
                    default => $rName,
                };
                $detailRole[] = "{$label}: {$rCount}";
            }
        }
        $roleSummary = ! empty($detailRole) ? ' ('.implode(', ', $detailRole).')' : '';

        return redirect()->route('admin.karyawan.index')->with(
            'success',
            "Impor akun pengguna berhasil: {$import->importedCount} akun baru dibuat, {$import->updatedCount} akun diperbarui{$roleSummary}, {$import->skippedCount} data dilewati."
        );
    }
}
