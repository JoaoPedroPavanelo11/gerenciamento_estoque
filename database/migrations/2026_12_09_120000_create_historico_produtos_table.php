<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada linha é uma ação feita num produto: cadastro, edição ou exclusão
        Schema::create('historico_produtos', function (Blueprint $table) {
            $table->id();

            // Dono do estoque. So ele ve esse historico
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();

            // Produto da ação. NAO é chave estrangeira de proposito: quando o produto é excluído
            // a linha dele some da tabela produtos, mas o historico precisa continuar existindo
            $table->unsignedBigInteger('produto_id')->index();

            // Nome do produto no momento da ação (continua aparecendo mesmo depois de excluido)
            $table->string('produto_nome');

            $table->string('acao', 20); // 'cadastrado', 'editado' ou 'excluido'

            // Dados do produto em JSON:
            //  cadastrado -> so "depois" (como ele foi cadastrado)
            //  editado    -> "antes" e "depois" so com os campos que mudaram
            //  excluido   -> so "antes" (como ele estava quando foi apagado)
            $table->json('antes')->nullable();
            $table->json('depois')->nullable();

            // Dia e hora da ação. Historico nao é editado, então nao precisa de updated_at
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_produtos');
    }
};
