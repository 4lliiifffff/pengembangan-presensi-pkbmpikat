<?php

namespace App\Imports;

use App\Models\JenjangPaket;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Tutor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class MuridImport implements ToCollection, WithHeadingRow, WithValidation
{
    public int $importedCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $noAbsen = trim((string) ($row['nomor_absen_nis_wajib'] ?? ($row['nomor_absen_nis'] ?? ($row['no_absen'] ?? ''))));
                $nis = trim((string) ($row['nis_8_digit_opsional'] ?? ($row['nis'] ?? ($row['nomor_induk_siswa'] ?? ''))));
                $nisn = trim((string) ($row['nisn_dapodik_opsional'] ?? ($row['nisn'] ?? ($row['nomor_induk_siswa_nasional'] ?? ''))));
                $nik = trim((string) ($row['nik_ktp_kk_simpikat_opsional'] ?? ($row['nik_ktp_kk'] ?? ($row['nik'] ?? ''))));
                $username = trim((string) ($row['username_akun_login_opsional'] ?? ($row['username'] ?? '')));
                $namaMurid = trim((string) ($row['nama_murid_wajib'] ?? ($row['nama_murid'] ?? ($row['nama_siswa_wajib'] ?? ($row['nama_siswa'] ?? '')))));
                $namaWali = trim((string) ($row['nama_wali_murid_wajib'] ?? ($row['nama_wali_murid'] ?? ($row['nama_wali'] ?? ''))));
                $noHp = trim((string) ($row['no_whatsapp_wali_wajib'] ?? ($row['no_whatsapp_wali'] ?? ($row['no_hp'] ?? ''))));
                $namaKelas = trim((string) ($row['nama_kelas_rombel_wajib'] ?? ($row['nama_kelas_rombel'] ?? ($row['nama_kelas'] ?? ''))));
                $nikTutor = trim((string) ($row['nik_tutor_pembimbing_opsional'] ?? ($row['nik_tutor_pembimbing'] ?? ($row['nik_tutor'] ?? ''))));
                $rawAbk = strtolower(trim((string) ($row['status_abk_opsional'] ?? ($row['status_abk'] ?? ($row['is_abk'] ?? '')))));
                $rawStatus = strtolower(trim((string) ($row['status_siklus_belajar_opsional'] ?? ($row['status_murid'] ?? ($row['status'] ?? 'aktif')))));
                $statusMurid = in_array($rawStatus, ['aktif', 'alumni', 'cuti', 'nonaktif']) ? $rawStatus : 'aktif';

                if (! $noAbsen || ! $namaMurid) {
                    $this->skippedCount++;

                    continue;
                }

                if (empty($nik)) {
                    $cleanNo = preg_replace('/[^a-zA-Z0-9]/', '', (string) $noAbsen);
                    $nik = 'MRD'.str_pad($cleanNo, 4, '0', STR_PAD_LEFT);
                }

                // Cari atau buat Kelas
                $kelasId = 1;
                if ($namaKelas) {
                    $jpId = JenjangPaket::firstOrCreate(['kode' => 'paket_a'], ['nama_jenjang' => 'Paket A'])->id;
                    $kelas = Kelas::firstOrCreate(['nama_kelas' => $namaKelas], ['jenjang_paket_id' => $jpId, 'tingkat' => '1']);
                    $kelasId = $kelas->id;
                } else {
                    $firstKelas = Kelas::first();
                    if ($firstKelas) {
                        $kelasId = $firstKelas->id;
                    }
                }

                // Cari Tutor jika diisi
                $tutorId = null;
                if ($nikTutor) {
                    $tutor = Tutor::where('nik', $nikTutor)->first();
                    if ($tutor) {
                        $tutorId = $tutor->id;
                    }
                }

                $isAbk = str_contains($rawAbk, 'abk') || in_array($rawAbk, ['1', 'true', 'ya', 'yes']);

                $existingMurid = Murid::where('no_absen', $noAbsen)->first();
                if ($existingMurid) {
                    $existingMurid->update([
                        'nama_murid' => $namaMurid,
                        'nis' => $nis ?: $existingMurid->nis,
                        'nisn' => $nisn ?: $existingMurid->nisn,
                        'nik' => $nik ?: $existingMurid->nik,
                        'is_abk' => $isAbk,
                        'nama_wali' => $namaWali ?: $existingMurid->nama_wali,
                        'no_hp' => $noHp ?: $existingMurid->no_hp,
                        'kelas_id' => $kelasId,
                        'tutor_id' => $tutorId ?: $existingMurid->tutor_id,
                        'status_murid' => $statusMurid,
                    ]);

                    if (! empty($username) && $existingMurid->user) {
                        $existingMurid->user->updateQuietly(['username' => $username]);
                    }

                    $this->updatedCount++;
                } else {
                    $muridBaru = Murid::create([
                        'no_absen' => $noAbsen,
                        'nama_murid' => $namaMurid,
                        'nis' => $nis ?: Murid::buatNomorInduk(),
                        'nisn' => $nisn ?: null,
                        'nik' => $nik,
                        'is_abk' => $isAbk,
                        'nama_wali' => $namaWali ?: '-',
                        'no_hp' => $noHp ?: '-',
                        'kelas_id' => $kelasId,
                        'tutor_id' => $tutorId,
                        'status_murid' => $statusMurid,
                    ]);

                    if (! empty($username) && $muridBaru->user) {
                        $muridBaru->user->updateQuietly(['username' => $username]);
                    }

                    $this->importedCount++;
                }
            }
        });
    }

    public function rules(): array
    {
        return [
            '*.nomor_absen_nis_wajib' => ['nullable'],
            '*.nama_murid_wajib' => ['nullable'],
        ];
    }
}
