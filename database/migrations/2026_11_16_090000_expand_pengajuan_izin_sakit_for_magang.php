<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perluas tabel pengajuan_izin_sakit agar dapat menampung pengajuan izin/sakit
 * dari peserta magang (berbasis user_id + role), sekaligus menambahkan kolom
 * referensi pengajuan pada presensi_karyawan agar sinkronisasi & revert
 * presensi izin/sakit magang dapat ditelusuri secara deterministik.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_izin_sakit')) {
            Schema::table('pengajuan_izin_sakit', function (Blueprint $table) {
                if (! Schema::hasColumn('pengajuan_izin_sakit', 'user_id')) {
                    $table->foreignId('user_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('pengajuan_izin_sakit', 'role')) {
                    $table->string('role', 20)->default('tutor')->after('user_id');
                }
            });

            if (Schema::hasColumn('pengajuan_izin_sakit', 'tutor_id')) {
                Schema::table('pengajuan_izin_sakit', function (Blueprint $table) {
                    $table->unsignedBigInteger('tutor_id')->nullable()->change();
                });
            }
        }

        if (Schema::hasTable('presensi_karyawan') && ! Schema::hasColumn('presensi_karyawan', 'pengajuan_izin_sakit_id')) {
            Schema::table('presensi_karyawan', function (Blueprint $table) {
                $table->foreignId('pengajuan_izin_sakit_id')
                    ->nullable()
                    ->after('pengajuan_lupa_lapor_id')
                    ->constrained('pengajuan_izin_sakit')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presensi_karyawan') && Schema::hasColumn('presensi_karyawan', 'pengajuan_izin_sakit_id')) {
            Schema::table('presensi_karyawan', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pengajuan_izin_sakit_id');
            });
        }

        if (Schema::hasTable('pengajuan_izin_sakit')) {
            Schema::table('pengajuan_izin_sakit', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_izin_sakit', 'role')) {
                    $table->dropColumn('role');
                }

                if (Schema::hasColumn('pengajuan_izin_sakit', 'user_id')) {
                    $table->dropConstrainedForeignId('user_id');
                }
            });
        }
    }
};
