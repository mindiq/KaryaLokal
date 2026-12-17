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
            $now = now();

            if (DB::table('admin')->where('username', $username)->exists()) {
                DB::table('admin')
                    ->where('username', $username)
                    ->update([
                        'password' => Hash::make($account['password']),
                        'nama' => $account['nama'],
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('admin')->insert([
                    'username' => $username,
                    'password' => Hash::make($account['password']),
                    'nama' => $account['nama'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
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
