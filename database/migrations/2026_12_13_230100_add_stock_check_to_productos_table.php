<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite cannot add constraints to an existing table, so the guard lives in PostgreSQL only.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE productos ADD CONSTRAINT productos_stock_no_negativo CHECK (stock >= 0)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE productos DROP CONSTRAINT productos_stock_no_negativo');
        }
    }
};
