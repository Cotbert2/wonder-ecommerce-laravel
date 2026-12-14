<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imagenes_producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->string('url', 2048);
            $table->integer('orden');
            $table->timestamps();

            $table->unique(['producto_id', 'orden']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE imagenes_producto ADD CONSTRAINT imagenes_producto_url_web CHECK (url ~ '^https?://')");
            DB::statement('ALTER TABLE imagenes_producto ADD CONSTRAINT imagenes_producto_orden_no_negativo CHECK (orden >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('imagenes_producto');
    }
};
