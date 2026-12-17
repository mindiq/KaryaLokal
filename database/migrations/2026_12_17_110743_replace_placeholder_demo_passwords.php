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
        $password = Hash::make('password');

        foreach (['admin', 'pembeli', 'user_client'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'password')) {
                continue;
            }

            DB::table($table)
                ->where('password', 'like', '%PLACEHOLDER_HASH%')
                ->update(['password' => $password]);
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
