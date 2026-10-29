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
        $kategoriTable = Schema::hasTable('kategori_tutorial') ? 'kategori_tutorial' : 'kategori_tutorials';
        if (Schema::hasTable($kategoriTable)) {
            Schema::table($kategoriTable, function (Blueprint $table) use ($kategoriTable) {
                if (! Schema::hasColumn($kategoriTable, 'is_flat_pertemuan')) {
                    $table->boolean('is_flat_pertemuan')->default(false)->after('is_gabungan');
                }
            });
        }

        $presensiTable = Schema::hasTable('presensi') ? 'presensi' : 'presensis';
        if (Schema::hasTable($presensiTable)) {
            Schema::table($presensiTable, function (Blueprint $table) use ($presensiTable) {
                if (! Schema::hasColumn($presensiTable, 'kode_pertemuan')) {
                    $table->string('kode_pertemuan', 64)->nullable()->index()->after('jadwal_sesi_id');
                }
                if (! Schema::hasColumn($presensiTable, 'is_flat_pertemuan_snapshot')) {
                    $table->boolean('is_flat_pertemuan_snapshot')->nullable()->after('nominal_honor_snapshot');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $presensiTable = Schema::hasTable('presensi') ? 'presensi' : 'presensis';
        if (Schema::hasTable($presensiTable)) {
            Schema::table($presensiTable, function (Blueprint $table) use ($presensiTable) {
                $cols = [];
                if (Schema::hasColumn($presensiTable, 'kode_pertemuan')) {
                    $cols[] = 'kode_pertemuan';
                }
                if (Schema::hasColumn($presensiTable, 'is_flat_pertemuan_snapshot')) {
                    $cols[] = 'is_flat_pertemuan_snapshot';
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        $kategoriTable = Schema::hasTable('kategori_tutorial') ? 'kategori_tutorial' : 'kategori_tutorials';
        if (Schema::hasTable($kategoriTable) && Schema::hasColumn($kategoriTable, 'is_flat_pertemuan')) {
            Schema::table($kategoriTable, function (Blueprint $table) {
                $table->dropColumn('is_flat_pertemuan');
            });
        }
    }
};
