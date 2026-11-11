<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom referensi pengajuan (pengajuan_izin_sakit_id & pengajuan_lupa_lapor_id)
     * pada tabel presensi dan presensi_karyawan agar presensi hasil persetujuan
     * dapat ditelusuri dan di-revert secara deterministik saat pengajuan dihapus/dibatalkan.
     */
    public function up(): void
    {
        $presensiTable = Schema::hasTable('presensi') ? 'presensi' : (Schema::hasTable('presensis') ? 'presensis' : null);
        if ($presensiTable) {
            Schema::table($presensiTable, function (Blueprint $table) use ($presensiTable) {
                if (! Schema::hasColumn($presensiTable, 'pengajuan_izin_sakit_id')) {
                    $table->foreignId('pengajuan_izin_sakit_id')
                        ->nullable()
                        ->after('jadwal_sesi_id')
                        ->constrained('pengajuan_izin_sakit')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn($presensiTable, 'pengajuan_lupa_lapor_id')) {
                    $table->foreignId('pengajuan_lupa_lapor_id')
                        ->nullable()
                        ->after('pengajuan_izin_sakit_id')
                        ->constrained('pengajuan_lupa_lapor')
                        ->nullOnDelete();
                }
            });
        }

        $pkTable = Schema::hasTable('presensi_karyawan') ? 'presensi_karyawan' : (Schema::hasTable('presensi_karyawans') ? 'presensi_karyawans' : null);
        if ($pkTable) {
            Schema::table($pkTable, function (Blueprint $table) use ($pkTable) {
                if (! Schema::hasColumn($pkTable, 'pengajuan_lupa_lapor_id')) {
                    $table->foreignId('pengajuan_lupa_lapor_id')
                        ->nullable()
                        ->after('jadwal_kerja_id')
                        ->constrained('pengajuan_lupa_lapor')
                        ->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $pkTable = Schema::hasTable('presensi_karyawan') ? 'presensi_karyawan' : (Schema::hasTable('presensi_karyawans') ? 'presensi_karyawans' : null);
        if ($pkTable) {
            Schema::table($pkTable, function (Blueprint $table) use ($pkTable) {
                if (Schema::hasColumn($pkTable, 'pengajuan_lupa_lapor_id')) {
                    $table->dropConstrainedForeignId('pengajuan_lupa_lapor_id');
                }
            });
        }

        $presensiTable = Schema::hasTable('presensi') ? 'presensi' : (Schema::hasTable('presensis') ? 'presensis' : null);
        if ($presensiTable) {
            Schema::table($presensiTable, function (Blueprint $table) use ($presensiTable) {
                if (Schema::hasColumn($presensiTable, 'pengajuan_lupa_lapor_id')) {
                    $table->dropConstrainedForeignId('pengajuan_lupa_lapor_id');
                }

                if (Schema::hasColumn($presensiTable, 'pengajuan_izin_sakit_id')) {
                    $table->dropConstrainedForeignId('pengajuan_izin_sakit_id');
                }
            });
        }
    }
};
