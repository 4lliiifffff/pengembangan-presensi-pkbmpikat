<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel payroll_periods dan payroll_items untuk finalisasi, penguncian,
     * dan persistensi snapshot honorarium bulanan.
     *
     * PENTING (Safety):
     * - Tidak destruktif terhadap tabel/data eksisting.
     * - Sepenuhnya rollback-able via down().
     */
    public function up(): void
    {
        if (! Schema::hasTable('payroll_periods')) {
            Schema::create('payroll_periods', function (Blueprint $table) {
                $table->id();
                $table->string('periode_bulan', 7)->unique(); // Format YYYY-MM
                $table->enum('status', ['draft', 'review', 'terverifikasi', 'locked', 'published'])->default('draft');
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('diverifikasi_pada')->nullable();
                $table->foreignId('dikunci_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('dikunci_pada')->nullable();
                $table->foreignId('dipublikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('dipublikasi_pada')->nullable();
                $table->json('snapshot')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payroll_items')) {
            $tutorTable = Schema::hasTable('tutor') ? 'tutor' : 'tutors';
            $muridTable = Schema::hasTable('murid') ? 'murid' : 'siswa';

            Schema::create('payroll_items', function (Blueprint $table) use ($tutorTable, $muridTable) {
                $table->id();
                $table->foreignId('period_id')->constrained('payroll_periods')->cascadeOnDelete();
                $table->foreignId('tutor_id')->constrained($tutorTable)->cascadeOnDelete();
                $table->foreignId('murid_id')->nullable()->constrained($muridTable)->nullOnDelete();
                $table->string('kode_pertemuan')->nullable();
                $table->date('tgl_presensi');
                $table->string('kategori')->nullable();
                $table->unsignedInteger('jumlah_sesi')->default(1);
                $table->decimal('total_jam', 8, 2)->default(0);
                $table->decimal('tarif', 12, 2)->default(0);
                $table->decimal('nominal', 12, 2)->default(0);
                $table->json('snapshot')->nullable();
                $table->timestamps();

                $table->index(['period_id', 'tutor_id'], 'payroll_items_period_tutor_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_periods');
    }
};
