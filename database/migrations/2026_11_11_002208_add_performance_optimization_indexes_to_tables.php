<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Indeks Performa Presensi KBM & Tutor
        if (Schema::hasTable('presensi')) {
            Schema::table('presensi', function (Blueprint $table) {
                $table->index('tgl_presensi', 'idx_presensi_tgl');
                $table->index(['tutor_id', 'tgl_presensi'], 'idx_presensi_tutor_tgl');
                $table->index(['status', 'tgl_presensi'], 'idx_presensi_status_tgl');
                if (Schema::hasColumn('presensi', 'murid_id')) {
                    $table->index(['murid_id', 'tgl_presensi'], 'idx_presensi_murid_tgl');
                }
            });
        }

        // 2. Indeks Performa Presensi Karyawan & Magang
        if (Schema::hasTable('presensi_karyawan')) {
            Schema::table('presensi_karyawan', function (Blueprint $table) {
                $table->index('tgl_presensi', 'idx_pk_tgl');
                $table->index(['user_id', 'tgl_presensi'], 'idx_pk_user_tgl');
                $table->index(['status', 'tgl_presensi'], 'idx_pk_status_tgl');
            });
        }

        // 3. Indeks Performa Jadwal Sesi KBM
        if (Schema::hasTable('jadwal_sesi')) {
            Schema::table('jadwal_sesi', function (Blueprint $table) {
                $table->index('tanggal_rencana', 'idx_js_tgl_rencana');
                $table->index(['tanggal_rencana', 'tutor_id'], 'idx_js_tgl_tutor');
                $table->index(['tanggal_rencana', 'status'], 'idx_js_tgl_status');
                if (Schema::hasColumn('jadwal_sesi', 'murid_id')) {
                    $table->index(['murid_id', 'tanggal_rencana'], 'idx_js_murid_tgl');
                }
            });
        }

        // 4. Indeks Performa Pengajuan Lupa Lapor
        if (Schema::hasTable('pengajuan_lupa_lapor')) {
            Schema::table('pengajuan_lupa_lapor', function (Blueprint $table) {
                $table->index('status', 'idx_pll_status');
                $table->index(['user_id', 'status'], 'idx_pll_user_status');
                $table->index(['tutor_id', 'status'], 'idx_pll_tutor_status');
                $table->index('tanggal', 'idx_pll_tanggal');
            });
        }

        // 5. Indeks Performa Pengajuan Izin & Sakit
        if (Schema::hasTable('pengajuan_izin_sakit')) {
            Schema::table('pengajuan_izin_sakit', function (Blueprint $table) {
                $table->index('status', 'idx_pis_status');
                $table->index(['tutor_id', 'status'], 'idx_pis_tutor_status');
                $table->index('tgl_mulai', 'idx_pis_tgl_mulai');
            });
        }

        // 6. Indeks Performa Presensi Mandiri Murid
        $pmmTable = Schema::hasTable('presensi_mandiri_murid') ? 'presensi_mandiri_murid' : (Schema::hasTable('presensi_mandiri_siswa') ? 'presensi_mandiri_siswa' : null);
        if ($pmmTable) {
            Schema::table($pmmTable, function (Blueprint $table) {
                $table->index('tgl_presensi', 'idx_pmm_tgl_presensi');
                $table->index(['status', 'tgl_presensi'], 'idx_pmm_status_tgl');
            });
        }

        // 7. Indeks Performa Murid
        $muridTable = Schema::hasTable('murid') ? 'murid' : (Schema::hasTable('siswa') ? 'siswa' : null);
        if ($muridTable) {
            Schema::table($muridTable, function (Blueprint $table) use ($muridTable) {
                if (Schema::hasColumn($muridTable, 'status_murid')) {
                    $table->index(['status_murid', 'tutor_id'], 'idx_murid_status_tutor');
                }
                $table->index('kelas_id', 'idx_murid_kelas');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $muridTable = Schema::hasTable('murid') ? 'murid' : (Schema::hasTable('siswa') ? 'siswa' : null);
        if ($muridTable) {
            Schema::table($muridTable, function (Blueprint $table) use ($muridTable) {
                if (Schema::hasColumn($muridTable, 'status_murid')) {
                    $table->dropIndex('idx_murid_status_tutor');
                }
                $table->dropIndex('idx_murid_kelas');
            });
        }

        $pmmTable = Schema::hasTable('presensi_mandiri_murid') ? 'presensi_mandiri_murid' : (Schema::hasTable('presensi_mandiri_siswa') ? 'presensi_mandiri_siswa' : null);
        if ($pmmTable) {
            Schema::table($pmmTable, function (Blueprint $table) {
                $table->dropIndex('idx_pmm_tgl_presensi');
                $table->dropIndex('idx_pmm_status_tgl');
            });
        }

        if (Schema::hasTable('pengajuan_izin_sakit')) {
            Schema::table('pengajuan_izin_sakit', function (Blueprint $table) {
                $table->dropIndex('idx_pis_status');
                $table->dropIndex('idx_pis_tutor_status');
                $table->dropIndex('idx_pis_tgl_mulai');
            });
        }

        if (Schema::hasTable('pengajuan_lupa_lapor')) {
            Schema::table('pengajuan_lupa_lapor', function (Blueprint $table) {
                $table->dropIndex('idx_pll_status');
                $table->dropIndex('idx_pll_user_status');
                $table->dropIndex('idx_pll_tutor_status');
                $table->dropIndex('idx_pll_tanggal');
            });
        }

        if (Schema::hasTable('jadwal_sesi')) {
            Schema::table('jadwal_sesi', function (Blueprint $table) {
                $table->dropIndex('idx_js_tgl_rencana');
                $table->dropIndex('idx_js_tgl_tutor');
                $table->dropIndex('idx_js_tgl_status');
                if (Schema::hasColumn('jadwal_sesi', 'murid_id')) {
                    $table->dropIndex('idx_js_murid_tgl');
                }
            });
        }

        if (Schema::hasTable('presensi_karyawan')) {
            Schema::table('presensi_karyawan', function (Blueprint $table) {
                $table->dropIndex('idx_pk_tgl');
                $table->dropIndex('idx_pk_user_tgl');
                $table->dropIndex('idx_pk_status_tgl');
            });
        }

        if (Schema::hasTable('presensi')) {
            Schema::table('presensi', function (Blueprint $table) {
                $table->dropIndex('idx_presensi_tgl');
                $table->dropIndex('idx_presensi_tutor_tgl');
                $table->dropIndex('idx_presensi_status_tgl');
                if (Schema::hasColumn('presensi', 'murid_id')) {
                    $table->dropIndex('idx_presensi_murid_tgl');
                }
            });
        }
    }
};
