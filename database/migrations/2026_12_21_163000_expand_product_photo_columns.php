<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE produk MODIFY foto MEDIUMTEXT NULL');
            DB::statement('ALTER TABLE produk_foto MODIFY file_foto MEDIUMTEXT NOT NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE produk MODIFY foto VARCHAR(500) NULL');
            DB::statement('ALTER TABLE produk_foto MODIFY file_foto VARCHAR(500) NOT NULL');
        }
    }
};
