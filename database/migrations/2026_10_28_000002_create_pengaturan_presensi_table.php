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
        if (! Schema::hasTable('pengaturan_presensi')) {
            Schema::create('pengaturan_presensi', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('earliest_minutes')->default(30)->comment('Batas awal buka presensi masuk (menit sebelum jam jadwal/shift)');
                $table->unsignedSmallInteger('tolerance_minutes')->default(30)->comment('Toleransi keterlambatan presensi masuk (menit setelah jam jadwal/shift)');
                $table->unsignedSmallInteger('early_checkout_minutes')->default(10)->comment('Toleransi presensi pulang lebih awal (menit sebelum jam pulang jadwal/shift)');
                $table->unsignedSmallInteger('min_duration_minutes')->default(60)->comment('Durasi minimal mengajar/kehadiran dalam menit sejak jam masuk');
                $table->boolean('strict_schedule_gating')->default(true)->comment('Kunci presensi mandiri murid hanya jika ada jadwal aktif hari ini');
                $table->text('keterangan')->nullable()->comment('Catatan kebijakan presensi');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_presensi');
    }
};
