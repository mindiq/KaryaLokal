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
        Schema::table('pembeli', function (Blueprint $table) {
            if (! Schema::hasColumn('pembeli', 'alamat')) {
                $table->string('alamat', 300)->nullable();
            }
            if (! Schema::hasColumn('pembeli', 'kota_kecamatan')) {
                $table->string('kota_kecamatan', 120)->nullable();
            }
            if (! Schema::hasColumn('pembeli', 'kode_pos')) {
                $table->string('kode_pos', 5)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembeli', function (Blueprint $table) {
            $table->dropColumn(['alamat', 'kota_kecamatan', 'kode_pos']);
        });
    }
};
