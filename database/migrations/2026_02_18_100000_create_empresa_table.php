<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresa', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('razon_social', 255);
            $table->string('documento', 50);
            $table->string('telefono', 20)->nullable();
            $table->string('correo', 255)->nullable();
            $table->boolean('status')->default(true);
            $table->foreignId('pais_id')->nullable()->constrained('pais');
            $table->text('direccion')->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->decimal('latitud', 10, 7)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
