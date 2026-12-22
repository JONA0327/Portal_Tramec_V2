<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('manuales_subidos')) {
            return;
        }

        Schema::create('manuales_subidos', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();  // la ruta estable: /manuales/archivo/{slug} (igual al de config/manuales.php si reemplaza uno existente)
            $table->string('seccion');
            $table->string('grupo');
            $table->string('titulo');
            $table->string('archivo');          // ruta en el disco local (storage/app/private)
            $table->string('nombre_original');
            $table->unsignedBigInteger('tamano'); // bytes
            $table->unsignedBigInteger('user_id')->nullable(); // sin FK: users.id no es del mismo tipo en todas las bases
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manuales_subidos');
    }
};
