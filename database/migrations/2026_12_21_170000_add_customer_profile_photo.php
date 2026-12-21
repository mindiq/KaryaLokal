<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pembeli') || Schema::hasColumn('pembeli', 'foto_pembeli')) {
            return;
        }

        Schema::table('pembeli', function (Blueprint $table): void {
            $table->text('foto_pembeli')->nullable();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE pembeli MODIFY foto_pembeli MEDIUMTEXT NULL');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('pembeli') || ! Schema::hasColumn('pembeli', 'foto_pembeli')) {
            return;
        }

        Schema::table('pembeli', function (Blueprint $table): void {
            $table->dropColumn('foto_pembeli');
        });
    }
};
