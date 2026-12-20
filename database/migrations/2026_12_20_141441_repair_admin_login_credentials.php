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

        $accounts = [
            'admin.dewi' => ['password' => 'password', 'nama' => 'Dewi'],
            'admin.karyalokal' => ['password' => 'password123', 'nama' => 'Administrator KaryaLokal'],
            'admin.karlok' => ['password' => 'karlok123', 'nama' => 'Administrator Karlok'],
        ];

        foreach ($accounts as $username => $account) {
            $attributes = [
                'password' => Hash::make($account['password']),
                'nama' => $account['nama'],
                'updated_at' => now(),
            ];

            if (DB::table('admin')->where('username', $username)->exists()) {
                DB::table('admin')->where('username', $username)->update($attributes);
                continue;
            }

            DB::table('admin')->insert([
                'username' => $username,
                'password' => $attributes['password'],
                'nama' => $attributes['nama'],
                'created_at' => now(),
                'updated_at' => $attributes['updated_at'],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
