<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relatorios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('nome_arquivo', 60);
            $table->string('titulo', 80);
            $table->string('cliente', 80)->nullable();
            $table->string('observacao', 300)->nullable();
            $table->json('itens');
            $table->string('status', 10)->default('pendente');
            $table->string('caminho')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relatorios');
    }
};
