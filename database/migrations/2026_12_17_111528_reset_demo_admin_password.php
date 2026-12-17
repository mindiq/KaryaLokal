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

        if (Schema::hasTable('admin') && Schema::hasColumn('admin', 'username')) {
            DB::table('admin')
                ->where('username', 'admin.dewi')
                ->update(['password' => $password]);
        }

        if (Schema::hasTable('pembeli') && Schema::hasColumn('pembeli', 'email')) {
            DB::table('pembeli')
                ->whereIn('email', [
                    'nadia.amalia@email.com',
                    'aulia@email.contoh',
                    'dimas@email.contoh',
                ])
                ->update(['password' => $password]);
        }

        if (Schema::hasTable('user_client') && Schema::hasColumn('user_client', 'email')) {
            DB::table('user_client')
                ->whereIn('email', [
                    'rani@effio.contoh.id',
                    'ayu@rangkai.contoh.id',
                    'bima@rupa.contoh.id',
                    'lina@pita.contoh.id',
                    'sinta@laras.contoh.id',
                    'ruangbunga@contoh.id',
                    'bingkisan@contoh.id',
                    'ruanghadiah@contoh.id',
                ])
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
