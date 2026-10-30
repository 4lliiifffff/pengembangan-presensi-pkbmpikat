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
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'simpikat_id')) {
                    $table->unsignedBigInteger('simpikat_id')->nullable()->index()->after('id');
                }
                if (! Schema::hasColumn('users', 'username')) {
                    $table->string('username', 100)->nullable()->unique()->after('simpikat_id');
                }
            });
        }

        if (Schema::hasTable('murid')) {
            Schema::table('murid', function (Blueprint $table) {
                if (! Schema::hasColumn('murid', 'nik')) {
                    $table->string('nik', 30)->nullable()->after('nisn');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('murid')) {
            Schema::table('murid', function (Blueprint $table) {
                if (Schema::hasColumn('murid', 'nik')) {
                    $table->dropColumn('nik');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'username')) {
                    $table->dropUnique(['username']);
                    $table->dropColumn('username');
                }
                if (Schema::hasColumn('users', 'simpikat_id')) {
                    $table->dropIndex(['simpikat_id']);
                    $table->dropColumn('simpikat_id');
                }
            });
        }
    }
};
