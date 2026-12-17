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

        $password = Hash::make('karlok123');

        if (DB::table('admin')->where('username', 'admin.karlok')->exists()) {
            DB::table('admin')
                ->where('username', 'admin.karlok')
                ->update([
                    'password' => $password,
                    'nama' => 'Administrator Karlok',
                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('admin')->insert([
            'username' => 'admin.karlok',
            'password' => $password,
            'nama' => 'Administrator Karlok',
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
            DB::table('admin')->where('username', 'admin.karlok')->delete();
        }
    }
};
