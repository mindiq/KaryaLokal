<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS trg_produk_aktif');

        DB::statement('ALTER TABLE user_client MODIFY logo_toko TEXT NULL');

        DB::statement(
            "ALTER TABLE produk MODIFY status_produk
             ENUM('Pending','Aktif','Ditolak','Disembunyikan') NOT NULL DEFAULT 'Aktif'"
        );

        DB::statement(
            "UPDATE produk
             SET status_produk = 'Aktif',
                 disetujui_pada = COALESCE(disetujui_pada, NOW())
             WHERE status_produk = 'Pending'"
        );

        DB::statement(
            "UPDATE produk
             SET status_produk = 'Disembunyikan'
             WHERE status_produk = 'Ditolak'"
        );

        $constraint = DB::selectOne(
            "SELECT CONSTRAINT_NAME
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND TABLE_NAME = 'produk'
               AND CONSTRAINT_NAME = 'ck_produk_tolak'"
        );

        if ($constraint) {
            DB::statement('ALTER TABLE produk DROP CONSTRAINT ck_produk_tolak');
        }

        DB::statement(
            "ALTER TABLE produk MODIFY status_produk
             ENUM('Aktif','Disembunyikan') NOT NULL DEFAULT 'Aktif'"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(
            "ALTER TABLE produk MODIFY status_produk
             ENUM('Pending','Aktif','Ditolak','Disembunyikan') NOT NULL DEFAULT 'Aktif'"
        );
    }
};
