<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const CATEGORIAS = [
        'Alimentos e bebidas',
        'Automotivos',
        'Beleza e higiene',
        'Domésticos',
        'Eletrônicos',
        'Embalagem',
        'Escritório/papelaria',
        'Esportes',
        'Ferramentas',
        'Jardinagem',
        'Limpeza',
        'Material',
        'Móveis',
        'Saúde',
        'Vestuário',
        'Outros',
    ];

    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        $agora = now();

        DB::table('categorias')->insert(array_map(fn (string $nome) => [
            'nome' => $nome,
            'slug' => Str::slug(str_replace('/', ' ', $nome)),
            'created_at' => $agora,
            'updated_at' => $agora,
        ], self::CATEGORIAS));
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
