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
        // 1. Tambah kolom honor_harian pada tabel users (default Rp 25.000 / hari)
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'honor_harian')) {
            Schema::table('users', function (Blueprint $table) {
                $table->decimal('honor_harian', 12, 2)->default(25000.00)->after('role');
            });
        }

        // 2. Buat tabel kategori_lembur (master tarif flat per sesi pertemuan/kegiatan)
        if (! Schema::hasTable('kategori_lembur')) {
            Schema::create('kategori_lembur', function (Blueprint $table) {
                $table->id();
                $table->string('kode_kategori', 50)->unique();
                $table->string('nama_kategori', 150);
                $table->decimal('nominal_default', 12, 2)->default(50000.00);
                $table->text('keterangan')->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        // 3. Buat tabel kegiatan_lembur (agenda rapat bersama atau agenda lembur)
        if (! Schema::hasTable('kegiatan_lembur')) {
            Schema::create('kegiatan_lembur', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kategori_lembur_id')->constrained('kategori_lembur')->cascadeOnDelete();
                $table->foreignId('penyelenggara_id')->constrained('users')->cascadeOnDelete();
                $table->string('judul_kegiatan', 200);
                $table->text('deskripsi')->nullable();
                $table->date('tgl_kegiatan');
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->string('tipe_kegiatan', 30)->default('rapat'); // 'rapat', 'lembur_mandiri', 'piket', 'acara'
                $table->decimal('nominal_per_sesi', 12, 2)->default(50000.00);
                $table->string('status', 30)->default('terjadwal'); // 'draft', 'terjadwal', 'selesai', 'dibatalkan'
                $table->timestamps();
            });
        }

        // 4. Buat tabel presensi_lembur (kehadiran rapat/lembur per user)
        if (! Schema::hasTable('presensi_lembur')) {
            Schema::create('presensi_lembur', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kegiatan_lembur_id')->nullable()->constrained('kegiatan_lembur')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('tgl_presensi');
                $table->time('jam_masuk')->nullable();
                $table->time('jam_keluar')->nullable();
                $table->decimal('nominal_honor_sesi', 12, 2)->default(50000.00);
                $table->string('foto_bukti', 255)->nullable();
                $table->text('catatan_kegiatan')->nullable();
                $table->string('status_verifikasi', 20)->default('menunggu'); // 'menunggu', 'disetujui', 'ditolak'
                $table->foreignId('verifikator_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('diverifikasi_pada')->nullable();
                $table->text('catatan_verifikator')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'tgl_presensi'], 'presensi_lembur_user_tgl_idx');
            });
        }

        // 5. Perluas tabel payroll_items untuk multi-peran dan lembur
        if (Schema::hasTable('payroll_items')) {
            Schema::table('payroll_items', function (Blueprint $table) {
                if (! Schema::hasColumn('payroll_items', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->after('period_id')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('payroll_items', 'jenis_item')) {
                    $table->string('jenis_item', 30)->default('kbm')->after('user_id');
                }
                if (! Schema::hasColumn('payroll_items', 'presensi_lembur_id')) {
                    $table->foreignId('presensi_lembur_id')->nullable()->after('murid_id')->constrained('presensi_lembur')->nullOnDelete();
                }
                if (! Schema::hasColumn('payroll_items', 'keterangan')) {
                    $table->string('keterangan', 255)->nullable()->after('nominal');
                }

                $table->foreignId('tutor_id')->nullable()->change();
                $table->date('tgl_presensi')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('payroll_items')) {
            Schema::table('payroll_items', function (Blueprint $table) {
                if (Schema::hasColumn('payroll_items', 'presensi_lembur_id')) {
                    $table->dropForeign(['presensi_lembur_id']);
                    $table->dropColumn('presensi_lembur_id');
                }
                if (Schema::hasColumn('payroll_items', 'user_id')) {
                    $table->dropForeign(['user_id']);
                    $table->dropColumn('user_id');
                }
                if (Schema::hasColumn('payroll_items', 'jenis_item')) {
                    $table->dropColumn('jenis_item');
                }
                if (Schema::hasColumn('payroll_items', 'keterangan')) {
                    $table->dropColumn('keterangan');
                }
            });
        }

        Schema::dropIfExists('presensi_lembur');
        Schema::dropIfExists('kegiatan_lembur');
        Schema::dropIfExists('kategori_lembur');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'honor_harian')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('honor_harian');
            });
        }
    }
};
