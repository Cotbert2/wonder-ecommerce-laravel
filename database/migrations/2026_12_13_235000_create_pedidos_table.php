<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('direccion');
            $table->timestamps();
        });

        // Each purchase row stays a line of its order, so movements, history and receipts keep working unchanged.
        Schema::table('compras', function (Blueprint $table) {
            $table->foreignId('pedido_id')->nullable()->after('user_id')->constrained('pedidos')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pedido_id');
        });

        Schema::dropIfExists('pedidos');
    }
};
