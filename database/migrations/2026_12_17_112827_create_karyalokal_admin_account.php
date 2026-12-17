<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('admin')) {
            return;
        }

        $password = Hash::make('password123');

        if (DB::table('admin')->where('username', 'admin.karyalokal')->exists()) {
            DB::table('admin')
                ->where('username', 'admin.karyalokal')
                ->update([
                    'password' => $password,
                    'nama' => 'Administrator KaryaLokal',
                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('admin')->insert([
            'username' => 'admin.karyalokal',
            'password' => $password,
            'nama' => 'Administrator KaryaLokal',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('admin')) {
            DB::table('admin')->where('username', 'admin.karyalokal')->delete();
        }
    }
};
