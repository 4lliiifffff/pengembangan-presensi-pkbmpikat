<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('presensi_lembur')) {
            Schema::table('presensi_lembur', function (Blueprint $table) {
                $table->unique(['kegiatan_lembur_id', 'user_id'], 'presensi_lembur_kegiatan_user_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presensi_lembur')) {
            Schema::table('presensi_lembur', function (Blueprint $table) {
                $table->dropUnique('presensi_lembur_kegiatan_user_unique');
            });
        }
    }
};
