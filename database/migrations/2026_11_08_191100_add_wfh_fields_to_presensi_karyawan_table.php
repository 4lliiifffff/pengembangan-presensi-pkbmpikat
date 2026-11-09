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
        $targetTable = Schema::hasTable('presensi_karyawan') ? 'presensi_karyawan' : (Schema::hasTable('presensi_karyawans') ? 'presensi_karyawans' : null);
        if ($targetTable && ! Schema::hasColumn($targetTable, 'is_wfh')) {
            Schema::table($targetTable, function (Blueprint $table) use ($targetTable) {
                $table->boolean('is_wfh')->default(false)->after(Schema::hasColumn($targetTable, 'status') ? 'status' : 'id');
                $table->string('catatan_wfh', 255)->nullable()->after('is_wfh');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $targetTable = Schema::hasTable('presensi_karyawan') ? 'presensi_karyawan' : (Schema::hasTable('presensi_karyawans') ? 'presensi_karyawans' : null);
        if ($targetTable && Schema::hasColumn($targetTable, 'is_wfh')) {
            Schema::table($targetTable, function (Blueprint $table) {
                $table->dropColumn(['is_wfh', 'catatan_wfh']);
            });
        }
    }
};
