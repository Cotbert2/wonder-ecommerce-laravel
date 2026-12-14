<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->unsignedBigInteger('numero')->nullable();
        });

        DB::statement('UPDATE pedidos SET numero = ordenados.numero FROM (
            SELECT id, ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY id) AS numero FROM pedidos
        ) AS ordenados WHERE pedidos.id = ordenados.id');

        Schema::table('pedidos', function (Blueprint $table) {
            $table->unsignedBigInteger('numero')->change();
            $table->unique(['user_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'numero']);
            $table->dropColumn('numero');
        });
    }
};
