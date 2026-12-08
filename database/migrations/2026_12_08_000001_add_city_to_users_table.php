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
        if (! Schema::hasColumn('users', 'city')) {
            Schema::table('users', function (Blueprint $table) {
                // Kota/wilayah kerja inspektur (atau kota domisili untuk pengguna lain).
                $table->string('city', 80)->nullable()->after('phone')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'city')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['city']);
                $table->dropColumn('city');
            });
        }
    }
};
