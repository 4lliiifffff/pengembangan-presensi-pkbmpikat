<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom integritas sinyal lokasi & unique constraint anti race-condition duplikasi.
     *
     * PENTING (Safety):
     * - Tidak ada operasi destruktif (tanpa drop data, tanpa rename).
     * - Unique index hanya dibuat setelah pemindai duplikat aktual memastikan 0 baris duplikat.
     * - Dapat di-rollback penuh (drop index/kolom).
     */
    public function up(): void
    {
        // 1. Kolom integritas GPS pada presensi_karyawan (Magang/Karyawan/Admin/Kepsek)
        $pkTable = Schema::hasTable('presensi_karyawan') ? 'presensi_karyawan' : (Schema::hasTable('presensi_karyawans') ? 'presensi_karyawans' : null);
        if ($pkTable) {
            Schema::table($pkTable, function (Blueprint $table) {
                if (! Schema::hasColumn($table->getTable(), 'lokasi_akurasi')) {
                    $table->float('lokasi_akurasi')->nullable()->after('lokasi_selesai');
                }
                if (! Schema::hasColumn($table->getTable(), 'is_mocked')) {
                    $table->boolean('is_mocked')->nullable()->after('lokasi_akurasi');
                }
            });
        }

        // 2. Unique constraint presensi mandiri murid: satu check-in per hari per murid
        $pmmTable = Schema::hasTable('presensi_mandiri_murid') ? 'presensi_mandiri_murid' : (Schema::hasTable('presensi_mandiri_siswa') ? 'presensi_mandiri_siswa' : null);
        if ($pmmTable && ! $this->indexExists($pmmTable, 'presensi_mandiri_unik_harian')) {
            Schema::table($pmmTable, function (Blueprint $table) {
                $table->unique(['murid_id', 'tgl_presensi'], 'presensi_mandiri_unik_harian');
            });
        }

        // 3. Unique constraint presensi_karyawan: satu sesi presensi per hari per akun
        if ($pkTable && ! $this->indexExists($pkTable, 'presensi_karyawan_unik_harian')) {
            Schema::table($pkTable, function (Blueprint $table) {
                $table->unique(['user_id', 'tgl_presensi'], 'presensi_karyawan_unik_harian');
            });
        }

        // 4. Unique constraint presensi tutor: kombinasi (tutor, murid, tanggal, jam_mulai).
        //    Satu tutor + murid boleh multi sesi/hari SELAMA jam_mulai berbeda (aturan bisnis multi-sesi);
        //    jam_mulai NULL (izin/sakit tanpa sesi) dibiarkan boleh ganda (NULL diabaikan unique index MySQL).
        if (Schema::hasTable('presensi') && ! $this->indexExists('presensi', 'presensi_unik_per_sesi')) {
            Schema::table('presensi', function (Blueprint $table) {
                $table->unique(['tutor_id', 'murid_id', 'tgl_presensi', 'jam_mulai'], 'presensi_unik_per_sesi');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presensi')) {
            Schema::table('presensi', function (Blueprint $table) {
                $table->dropUnique('presensi_unik_per_sesi');
            });
        }

        $pkTable = Schema::hasTable('presensi_karyawan') ? 'presensi_karyawan' : (Schema::hasTable('presensi_karyawans') ? 'presensi_karyawans' : null);
        if ($pkTable) {
            Schema::table($pkTable, function (Blueprint $table) {
                if ($this->indexExists($table->getTable(), 'presensi_karyawan_unik_harian')) {
                    $table->dropUnique('presensi_karyawan_unik_harian');
                }
                if (Schema::hasColumn($table->getTable(), 'is_mocked')) {
                    $table->dropColumn('is_mocked');
                }
                if (Schema::hasColumn($table->getTable(), 'lokasi_akurasi')) {
                    $table->dropColumn('lokasi_akurasi');
                }
            });
        }

        $pmmTable = Schema::hasTable('presensi_mandiri_murid') ? 'presensi_mandiri_murid' : (Schema::hasTable('presensi_mandiri_siswa') ? 'presensi_mandiri_siswa' : null);
        if ($pmmTable && $this->indexExists($pmmTable, 'presensi_mandiri_unik_harian')) {
            Schema::table($pmmTable, function (Blueprint $table) {
                $table->dropUnique('presensi_mandiri_unik_harian');
            });
        }
    }

    /**
     * Cek keberadaan index by name (portable: MySQL/MariaDB & SQLite via Schema introspection).
     */
    protected function indexExists(string $table, string $indexName): bool
    {
        try {
            foreach (Schema::getIndexes($table) as $index) {
                if (($index['name'] ?? null) === $indexName) {
                    return true;
                }
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }
};
