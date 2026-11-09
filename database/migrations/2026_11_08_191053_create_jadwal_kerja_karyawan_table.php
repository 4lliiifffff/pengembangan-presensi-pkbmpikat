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
        if (! Schema::hasTable('jadwal_kerja_karyawan')) {
            Schema::create('jadwal_kerja_karyawan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->date('tanggal')->index();
                $table->string('moda_kerja', 20)->default('wfo')->comment('wfo | wfh');

                $jadwalKerjaTable = Schema::hasTable('jadwal_kerja') ? 'jadwal_kerja' : (Schema::hasTable('jadwal_kerjas') ? 'jadwal_kerjas' : null);
                if ($jadwalKerjaTable) {
                    $table->foreignId('jadwal_kerja_id')->nullable()->constrained($jadwalKerjaTable)->nullOnDelete();
                } else {
                    $table->unsignedBigInteger('jadwal_kerja_id')->nullable();
                }

                $table->string('keterangan', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'tanggal'], 'unique_user_tanggal_jadwal');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_kerja_karyawan');
    }
};
