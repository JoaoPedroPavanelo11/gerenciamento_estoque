<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimentacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();

            // Sem chave estrangeira: a movimentação continua no log depois que o produto é excluído
            $table->unsignedBigInteger('produto_id')->index();
            $table->string('produto_nome');

            $table->string('tipo', 10);
            $table->string('motivo', 30);
            $table->unsignedInteger('quantidade');
            $table->unsignedBigInteger('saldo_anterior');
            $table->unsignedBigInteger('saldo_posterior');

            $table->decimal('custo_unitario', 12, 4)->default(0);
            $table->decimal('valor_unitario', 10, 2)->nullable();
            $table->text('observacao')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['usuario_id', 'created_at']);
        });

        $this->criarEstoqueInicialDosProdutosExistentes();
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentacoes');
    }

    private function criarEstoqueInicialDosProdutosExistentes(): void
    {
        DB::table('produtos')
            ->whereNotNull('usuario_id')
            ->where('quantidade', '>', 0)
            ->orderBy('id')
            ->each(function ($produto) {
                DB::table('movimentacoes')->insert([
                    'usuario_id' => $produto->usuario_id,
                    'produto_id' => $produto->id,
                    'produto_nome' => $produto->nome,
                    'tipo' => 'entrada',
                    'motivo' => 'estoque_inicial',
                    'quantidade' => $produto->quantidade,
                    'saldo_anterior' => 0,
                    'saldo_posterior' => $produto->quantidade,
                    'custo_unitario' => 0,
                ]);
            });
    }
};
