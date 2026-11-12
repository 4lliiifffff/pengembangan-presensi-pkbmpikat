<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MuridSeeder extends Seeder
{
    /**
     * Run the database seeds for Peserta Didik PKBM Pintar Berbakat.
     */
    public function run(): void
    {
        // 1. Ambil Cache / Map Tutor ID berdasarkan kata kunci nama
        $tutorSendi = Tutor::where('nama_lengkap', 'like', '%Sendi%')->first()?->id;
        $tutorTary = Tutor::where('nama_lengkap', 'like', '%Lestary%')->first()?->id;
        $tutorInka = Tutor::where('nama_lengkap', 'like', '%Inka%')->first()?->id;
        $tutorWina = Tutor::where('nama_lengkap', 'like', '%Wina%')->first()?->id;
        $tutorNailul = Tutor::where('nama_lengkap', 'like', '%Nailul%')->first()?->id;
        $tutorDani = Tutor::where('nama_lengkap', 'like', '%Dani%')->first()?->id;
        $tutorMaura = Tutor::where('nama_lengkap', 'like', '%Maura%')->first()?->id;
        $tutorNova = Tutor::where('nama_lengkap', 'like', '%Nova%')->first()?->id;

        // 2. Ambil Map Kelas ID berdasarkan tingkat
        $kelasMap = Kelas::all()->pluck('id', 'tingkat')->toArray();

        // 3. Daftar Peserta Didik (Tahun Ajaran 2026/2027)
        $muridList = [
            // --- DATA 25 PESERTA DIDIK UTAMA ---
            // Paket A
            [
                'no_absen' => 1,
                'nama_murid' => 'Ari Tri Agusta',
                'tingkat' => '1',
                'tutor_id' => $tutorSendi,
                'nis' => '26010101',
                'nisn' => '3191000001',
                'is_abk' => true,
            ],
            [
                'no_absen' => 2,
                'nama_murid' => 'Rafardhan Izzatul Ibad Barliant',
                'tingkat' => '2',
                'tutor_id' => $tutorTary,
                'nis' => '25070090',
                'nisn' => '3174248579',
                'is_abk' => false,
            ],
            [
                'no_absen' => 3,
                'nama_murid' => 'Reiya Arfan Faizan',
                'tingkat' => '2',
                'tutor_id' => $tutorTary,
                'nis' => '26040106',
                'nisn' => '3183215853',
                'is_abk' => false,
            ],
            [
                'no_absen' => 4,
                'nama_murid' => 'Gelvan Purwo Yonanta',
                'tingkat' => '3',
                'tutor_id' => $tutorTary,
                'nis' => '26040107',
                'nisn' => '3180297643',
                'is_abk' => false,
            ],
            [
                'no_absen' => 5,
                'nama_murid' => 'Zefa Aryan Pranata Indra',
                'tingkat' => '3',
                'tutor_id' => $tutorTary,
                'nis' => '25090097',
                'nisn' => '3167270518',
                'is_abk' => false,
            ],
            [
                'no_absen' => 6,
                'nama_murid' => 'Muhammad Rianza Fariz',
                'tingkat' => '4',
                'tutor_id' => $tutorInka, // Tutor pengampu: Kak Inka
                'nis' => '23070080',
                'nisn' => '3167684838',
                'is_abk' => false,
            ],
            [
                'no_absen' => 7,
                'nama_murid' => 'Ratu Hazel Kevamouza',
                'tingkat' => '4',
                'tutor_id' => $tutorSendi,
                'nis' => '26040108',
                'nisn' => '3170169549',
                'is_abk' => false,
            ],
            [
                'no_absen' => 8,
                'nama_murid' => 'Treivenn Wee',
                'tingkat' => '4',
                'tutor_id' => $tutorInka,
                'nis' => '26010105',
                'nisn' => '3168612555',
                'is_abk' => false,
            ],
            [
                'no_absen' => 9,
                'nama_murid' => 'Violeta Yasmin',
                'tingkat' => '5',
                'tutor_id' => $tutorWina,
                'nis' => '26100109',
                'nisn' => '3141214948',
                'is_abk' => false,
            ],
            [
                'no_absen' => 10,
                'nama_murid' => 'Muhammad Gibran Al Mughni',
                'tingkat' => '6',
                'tutor_id' => $tutorWina,
                'nis' => '24070082',
                'nisn' => '3134281675',
                'is_abk' => false,
            ],

            // Paket B
            [
                'no_absen' => 11,
                'nama_murid' => 'Raeesa Qamra Ramandita',
                'tingkat' => '8',
                'tutor_id' => $tutorTary,
                'nis' => '26010104',
                'nisn' => '0124567890',
                'is_abk' => true,
            ],
            [
                'no_absen' => 12,
                'nama_murid' => 'Audric Sebastian Tiago',
                'tingkat' => '9',
                'tutor_id' => $tutorSendi, // Tutor pengampu: Kak Sendi
                'nis' => '25090096',
                'nisn' => '0113131545',
                'is_abk' => false,
            ],

            // Paket C
            [
                'no_absen' => 13,
                'nama_murid' => 'Andrean Nur Rauf',
                'tingkat' => '10',
                'tutor_id' => null, // Program Mandiri
                'nis' => '25010088',
                'nisn' => '0095161665',
                'is_abk' => false,
            ],
            [
                'no_absen' => 14,
                'nama_murid' => 'Muhammad Labibul Akmal',
                'tingkat' => '10',
                'tutor_id' => $tutorNailul,
                'nis' => '25070092',
                'nisn' => '0095569642',
                'is_abk' => false,
            ],
            [
                'no_absen' => 15,
                'nama_murid' => 'Sandi Agung Pamungkas',
                'tingkat' => '10',
                'tutor_id' => null, // Program Mandiri
                'nis' => '25010089',
                'nisn' => '9987568925',
                'is_abk' => false,
            ],
            [
                'no_absen' => 16,
                'nama_murid' => 'Arini Ulvy Khairunnisa',
                'tingkat' => '11',
                'tutor_id' => $tutorWina,
                'nis' => '25080095',
                'nisn' => '0093023125',
                'is_abk' => false,
            ],
            [
                'no_absen' => 17,
                'nama_murid' => 'Najmi Abyakta Wiguna',
                'tingkat' => '11',
                'tutor_id' => $tutorInka,
                'nis' => '26010103',
                'nisn' => '0091949940',
                'is_abk' => false,
            ],
            [
                'no_absen' => 18,
                'nama_murid' => 'Raihan Bestari Putra',
                'tingkat' => '11',
                'tutor_id' => $tutorNailul,
                'nis' => '23020061',
                'nisn' => '0079455858',
                'is_abk' => false,
            ],
            [
                'no_absen' => 19,
                'nama_murid' => 'Shakira Aurasatriani Muhaimin',
                'tingkat' => '11',
                'tutor_id' => $tutorTary,
                'nis' => '25060089',
                'nisn' => '0107082312',
                'is_abk' => false,
            ],
            [
                'no_absen' => 20,
                'nama_murid' => 'Alika Futhri Azkiatunnisa',
                'tingkat' => '12',
                'tutor_id' => $tutorInka,
                'nis' => '25070091',
                'nisn' => '0097796769',
                'is_abk' => false,
            ],
            [
                'no_absen' => 21,
                'nama_murid' => 'Felicia Nuni Morozin',
                'tingkat' => '12',
                'tutor_id' => $tutorTary,
                'nis' => '24070081',
                'nisn' => '3087962498',
                'is_abk' => false,
            ],
            [
                'no_absen' => 22,
                'nama_murid' => 'Melody Saisha Galenina Satyanagh',
                'tingkat' => '12',
                'tutor_id' => $tutorSendi,
                'nis' => '24070084',
                'nisn' => '0086828897',
                'is_abk' => false,
            ],
            [
                'no_absen' => 23,
                'nama_murid' => 'Muhammad Akasyah Nur Zaidan',
                'tingkat' => '12',
                'tutor_id' => $tutorInka,
                'nis' => '22120059',
                'nisn' => '0074596517',
                'is_abk' => false,
            ],
            [
                'no_absen' => 24,
                'nama_murid' => 'Thalyta Nayla Putri Nugraha',
                'tingkat' => '12',
                'tutor_id' => $tutorInka,
                'nis' => '25060088',
                'nisn' => '0085845008',
                'is_abk' => false,
            ],
            [
                'no_absen' => 25,
                'nama_murid' => 'Zahira Fatina Putri Erwina',
                'tingkat' => '12',
                'tutor_id' => $tutorDani,
                'nis' => '24070085',
                'nisn' => '3096843185',
                'is_abk' => false,
            ],

            // --- DAFTAR MURID PROGRAM PEMBELAJARAN MASYARAKAT KECAMATAN REGOL ---
            // 1. Paket A (Jumlah: 2 Orang)
            ['no_absen' => 26, 'nama_murid' => 'Mia Angelina', 'tingkat' => '6', 'tutor_id' => $tutorMaura, 'nis' => '26100110', 'is_abk' => false],
            ['no_absen' => 27, 'nama_murid' => 'Muhamad Arsyakara', 'tingkat' => '6', 'tutor_id' => $tutorMaura, 'nis' => '26100111', 'is_abk' => false],

            // 2. Paket B (Jumlah: 8 Orang)
            ['no_absen' => 28, 'nama_murid' => 'Anne Denia Agustina', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100112', 'is_abk' => false],
            ['no_absen' => 29, 'nama_murid' => 'Faisal Azhar', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100113', 'is_abk' => false],
            ['no_absen' => 30, 'nama_murid' => 'Fitria Putri Hidayanti', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100114', 'is_abk' => false],
            ['no_absen' => 31, 'nama_murid' => 'Fitriani Aulianisa', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100115', 'is_abk' => false],
            ['no_absen' => 32, 'nama_murid' => 'Hendru Gunawan Septian', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100116', 'is_abk' => false],
            ['no_absen' => 33, 'nama_murid' => 'Maman Sulaeman', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100117', 'is_abk' => false],
            ['no_absen' => 34, 'nama_murid' => 'Meriska Tri Aulia', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100118', 'is_abk' => false],
            ['no_absen' => 35, 'nama_murid' => 'Patimah', 'tingkat' => '9', 'tutor_id' => $tutorMaura, 'nis' => '26100119', 'is_abk' => false],

            // 3. Paket C (Jumlah: 35 Orang)
            ['no_absen' => 36, 'nama_murid' => 'Am Ridwan', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100120', 'is_abk' => false],
            ['no_absen' => 37, 'nama_murid' => 'Angga Rizki Maulana', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100121', 'is_abk' => false],
            ['no_absen' => 38, 'nama_murid' => 'Anwar Haryanto', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100122', 'is_abk' => false],
            ['no_absen' => 39, 'nama_murid' => 'Ardiyansah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100123', 'is_abk' => false],
            ['no_absen' => 40, 'nama_murid' => 'Ari Kurnia', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100124', 'is_abk' => false],
            ['no_absen' => 41, 'nama_murid' => 'Asep Ugan Suhara', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100125', 'is_abk' => false],
            ['no_absen' => 42, 'nama_murid' => 'Azidjah Noer Djannah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100126', 'is_abk' => false],
            ['no_absen' => 43, 'nama_murid' => 'Christina Winata Suryanata', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100127', 'is_abk' => false],
            ['no_absen' => 44, 'nama_murid' => 'Dhea Putri Rahmawati', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100128', 'is_abk' => false],
            ['no_absen' => 45, 'nama_murid' => 'Fahriz Febriansyah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100129', 'is_abk' => false],
            ['no_absen' => 46, 'nama_murid' => 'Felmy Febrian Alpiko', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100130', 'is_abk' => false],
            ['no_absen' => 47, 'nama_murid' => 'Fizky Bilqist Azzahra', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100131', 'is_abk' => false],
            ['no_absen' => 48, 'nama_murid' => 'Ghaida Khansa Nabalah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100132', 'is_abk' => false],
            ['no_absen' => 49, 'nama_murid' => 'Halimah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100133', 'is_abk' => false],
            ['no_absen' => 50, 'nama_murid' => 'Hasanah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100134', 'is_abk' => false],
            ['no_absen' => 51, 'nama_murid' => 'Indra Nurdiansyah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100135', 'is_abk' => false],
            ['no_absen' => 52, 'nama_murid' => 'Iyus Yusilah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100136', 'is_abk' => false],
            ['no_absen' => 53, 'nama_murid' => 'Kelvin Hidayat', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100137', 'is_abk' => false],
            ['no_absen' => 54, 'nama_murid' => 'Lilis Kurniawati', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100138', 'is_abk' => false],
            ['no_absen' => 55, 'nama_murid' => 'Muhamad Baihaqi Faridz', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100139', 'is_abk' => false],
            ['no_absen' => 56, 'nama_murid' => 'Nuri Kartini', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100140', 'is_abk' => false],
            ['no_absen' => 57, 'nama_murid' => 'Raimadhan Ibrahim', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100141', 'is_abk' => false],
            ['no_absen' => 58, 'nama_murid' => 'Reza Aditya Rachman', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100142', 'is_abk' => false],
            ['no_absen' => 59, 'nama_murid' => 'Risma Yanti Apriella', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100143', 'is_abk' => false],
            ['no_absen' => 60, 'nama_murid' => 'Rizki Kustiana', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100144', 'is_abk' => false],
            ['no_absen' => 61, 'nama_murid' => 'Rizki Ruskandi', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100145', 'is_abk' => false],
            ['no_absen' => 62, 'nama_murid' => 'Rizky Ardiansah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100146', 'is_abk' => false],
            ['no_absen' => 63, 'nama_murid' => 'Rizky Muhammad Ikbar', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100147', 'is_abk' => false],
            ['no_absen' => 64, 'nama_murid' => 'Salma Nurhaerani', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100148', 'is_abk' => false],
            ['no_absen' => 65, 'nama_murid' => 'Sri Maryani', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100149', 'is_abk' => false],
            ['no_absen' => 66, 'nama_murid' => 'Sri Suminarsih', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100150', 'is_abk' => false],
            ['no_absen' => 67, 'nama_murid' => 'Sumarni', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100151', 'is_abk' => false],
            ['no_absen' => 68, 'nama_murid' => 'Suningsih', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100152', 'is_abk' => false],
            ['no_absen' => 69, 'nama_murid' => 'Taufan Krisna Rizyansyah', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100153', 'is_abk' => false],
            ['no_absen' => 70, 'nama_murid' => 'Viky Rizkyaldy', 'tingkat' => '12', 'tutor_id' => $tutorMaura, 'nis' => '26100154', 'is_abk' => false],
        ];

        $defaultPasswordHash = Hash::make('password123');

        Murid::withoutEvents(function () use ($muridList, $kelasMap, $defaultPasswordHash) {
            foreach ($muridList as $data) {
                $kelasId = $kelasMap[$data['tingkat']] ?? null;
                $noAbsen = (int) $data['no_absen'];
                $defaultHp = '0813'.str_pad((string) (20000000 + $noAbsen), 8, '0', STR_PAD_LEFT);
                $namaDepan = explode(' ', trim($data['nama_murid']))[0];
                $defaultWali = 'Bpk/Ibu Wali '.$namaDepan;
                $cleanNo = preg_replace('/[^a-zA-Z0-9]/', '', (string) $data['no_absen']);
                $mrdNik = 'MRD'.str_pad($cleanNo, 4, '0', STR_PAD_LEFT);
                $emailMurid = Murid::generateOfficialEmail($data['nama_murid'], $data['nis'] ?? null, $noAbsen);

                $murid = Murid::withTrashed()->updateOrCreate(
                    ['no_absen' => $data['no_absen']],
                    [
                        'nama_murid' => $data['nama_murid'],
                        'nis' => $data['nis'] ?? null,
                        'nisn' => $data['nisn'] ?? null,
                        'nik' => $mrdNik,
                        'kelas_id' => $kelasId,
                        'tutor_id' => $data['tutor_id'],
                        'is_abk' => $data['is_abk'],
                        'no_hp' => $data['no_hp'] ?? $defaultHp,
                        'nama_wali' => $data['nama_wali'] ?? $defaultWali,
                        'status_murid' => 'aktif',
                        'deleted_at' => null,
                    ]
                );

                // Standarisasi Akun Pengguna Murid (Username, NIK, & Email namadepan.nis@pkbmpikat.com)
                $nisVal = $data['nis'] ?? null;
                $matchedUsers = User::where(function ($query) use ($murid, $emailMurid, $mrdNik, $nisVal) {
                    if ($murid->user_id) {
                        $query->orWhere('id', $murid->user_id);
                    }
                    $query->orWhere('email', $emailMurid)
                        ->orWhere('nik', $mrdNik)
                        ->orWhere('username', $mrdNik);

                    if ($nisVal) {
                        $query->orWhere('nik', $nisVal)
                            ->orWhere('username', $nisVal);
                    }
                })
                    ->orderByRaw(
                        'CASE WHEN id = ? THEN 0 WHEN nik = ? THEN 1 WHEN email = ? THEN 2 ELSE 3 END',
                        [(int) $murid->user_id, $mrdNik, $emailMurid]
                    )
                    ->get();

                $user = $matchedUsers->first();

                if ($matchedUsers->count() > 1) {
                    foreach ($matchedUsers->slice(1) as $duplicateUser) {
                        if (in_array($duplicateUser->role, ['murid', 'siswa'], true)) {
                            Murid::withTrashed()
                                ->where('user_id', $duplicateUser->id)
                                ->where('id', '!=', $murid->id)
                                ->update(['user_id' => null]);
                            $duplicateUser->delete();
                        }
                    }
                }

                if ($user) {
                    $user->update([
                        'nama_lengkap' => $data['nama_murid'],
                        'username' => $mrdNik,
                        'nik' => $mrdNik,
                        'email' => $emailMurid,
                        'role' => 'murid',
                        'no_hp' => $data['no_hp'] ?? $defaultHp,
                        'is_active' => 1,
                    ]);
                } else {
                    $user = User::create([
                        'nama_lengkap' => $data['nama_murid'],
                        'username' => $mrdNik,
                        'nik' => $mrdNik,
                        'email' => $emailMurid,
                        'password' => $defaultPasswordHash,
                        'role' => 'murid',
                        'no_hp' => $data['no_hp'] ?? $defaultHp,
                        'is_active' => 1,
                    ]);
                }

                Murid::withTrashed()
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $murid->id)
                    ->update(['user_id' => null]);

                if ($murid->user_id !== $user->id || $murid->nik !== $mrdNik) {
                    $murid->updateQuietly([
                        'user_id' => $user->id,
                        'nik' => $mrdNik,
                    ]);
                }
            }
        });

        // Hapus murid & user yang tidak lagi terdaftar dalam 70 peserta didik resmi
        $validAbsen = array_column($muridList, 'no_absen');
        $obsoleteMurids = Murid::withTrashed()->whereNotIn('no_absen', $validAbsen)->get();
        foreach ($obsoleteMurids as $obsolete) {
            if ($obsolete->user_id) {
                User::where('id', $obsolete->user_id)->delete();
            }
            $obsolete->forceDelete();
        }
    }
}
