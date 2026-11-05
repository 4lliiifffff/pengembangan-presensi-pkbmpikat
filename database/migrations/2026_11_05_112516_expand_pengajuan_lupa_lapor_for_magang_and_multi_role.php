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
        if (Schema::hasTable('pengajuan_lupa_lapor')) {
            Schema::table('pengajuan_lupa_lapor', function (Blueprint $table) {
                if (! Schema::hasColumn('pengajuan_lupa_lapor', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('pengajuan_lupa_lapor', 'role')) {
                    $table->string('role', 20)->default('tutor')->after('user_id');
                }
                if (! Schema::hasColumn('pengajuan_lupa_lapor', 'foto_bukti')) {
                    $table->string('foto_bukti')->nullable()->after('alasan');
                }
                if (! Schema::hasColumn('pengajuan_lupa_lapor', 'verifikator_id')) {
                    $table->foreignId('verifikator_id')->nullable()->after('catatan_kepsek')->constrained('users')->nullOnDelete();
                }

                $table->unsignedBigInteger('tutor_id')->nullable()->change();
                $table->unsignedBigInteger('murid_id')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengajuan_lupa_lapor')) {
            Schema::table('pengajuan_lupa_lapor', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_lupa_lapor', 'verifikator_id')) {
                    $table->dropConstrainedForeignId('verifikator_id');
                }
                if (Schema::hasColumn('pengajuan_lupa_lapor', 'user_id')) {
                    $table->dropConstrainedForeignId('user_id');
                }
                if (Schema::hasColumn('pengajuan_lupa_lapor', 'role')) {
                    $table->dropColumn('role');
                }
                if (Schema::hasColumn('pengajuan_lupa_lapor', 'foto_bukti')) {
                    $table->dropColumn('foto_bukti');
                }
            });
        }
    }
};
