<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('compra_id')->nullable()->constrained('compras')->restrictOnDelete();
            $table->string('tipo');
            $table->integer('cantidad');
            $table->integer('stock_resultante');
            $table->string('motivo');
            $table->timestamps();

            $table->index('created_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE movimientos_stock ADD CONSTRAINT movimientos_stock_tipo_valido CHECK (tipo IN ('reposicion', 'retiro', 'venta'))");
            DB::statement('ALTER TABLE movimientos_stock ADD CONSTRAINT movimientos_stock_cantidad_positiva CHECK (cantidad > 0)');
            DB::statement('ALTER TABLE movimientos_stock ADD CONSTRAINT movimientos_stock_resultante_no_negativo CHECK (stock_resultante >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_stock');
    }
};
