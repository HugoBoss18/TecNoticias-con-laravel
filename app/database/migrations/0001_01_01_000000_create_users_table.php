<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla nueva: reemplaza a tec_config para el login (tec_config no se modifica)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('usuario', 50)->unique();
            $table->string('password');
            $table->boolean('debe_cambiar_password')->default(false);

            // Créditos predeterminados de "Guardar defaults" (antes en tec_config)
            $table->string('editor', 60)->nullable();
            $table->string('redactor', 60)->nullable();
            $table->string('fotografo', 60)->nullable();
            $table->string('webmaster', 60)->nullable();

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
