<?php

namespace Tests\Feature;

use App\Models\Movimentacao;
use App\Models\Usuario;
use App\Services\ResumoEstoque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumoEstoqueTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = $this->criarUsuario('loja@teste.com');
    }

    private function criarUsuario(string $email): Usuario
    {
        return Usuario::create(['nome' => 'Loja', 'email' => $email, 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function criarProduto(string $nome, int $quantidade, ?Usuario $dono = null): void
    {
        ($dono ?? $this->usuario)->produtos()->create(['nome' => $nome, 'preco' => 10, 'quantidade' => $quantidade]);
    }

    private function movimentar(string $tipo, int $quantidade, string $quandoEmUtc, string $motivo = 'compra', ?Usuario $dono = null): void
    {
        $movimentacao = new Movimentacao([
            'produto_id' => 1,
            'produto_nome' => 'Qualquer',
            'tipo' => $tipo,
            'motivo' => $motivo,
            'quantidade' => $quantidade,
            'saldo_anterior' => 0,
            'saldo_posterior' => 0,
        ]);
        $movimentacao->usuario_id = ($dono ?? $this->usuario)->id;
        $movimentacao->created_at = $quandoEmUtc;
        $movimentacao->save();
    }

    public function test_conta_produtos_unidades_e_situacoes(): void
    {
        $this->criarProduto('Esgotado', 0);
        $this->criarProduto('Baixo', 3);
        $this->criarProduto('Quase', 9);
        $this->criarProduto('Cheio', 10);
        $this->criarProduto('Muito', 50);

        $resumo = ResumoEstoque::de($this->usuario);

        $this->assertSame(5, $resumo->totalProdutos);
        $this->assertSame(72, $resumo->totalUnidades);
        $this->assertSame(['em_estoque' => 2, 'baixo' => 2, 'esgotado' => 1], $resumo->porSituacao);
    }

    public function test_estoque_vazio_vem_todo_zerado(): void
    {
        $resumo = ResumoEstoque::de($this->usuario);

        $this->assertSame(0, $resumo->totalProdutos);
        $this->assertSame(0, $resumo->totalUnidades);
        $this->assertSame(['em_estoque' => 0, 'baixo' => 0, 'esgotado' => 0], $resumo->porSituacao);
        $this->assertSame(['hoje' => 0, 'semana' => 0, 'mes' => 0], $resumo->entradas);
        $this->assertSame(['hoje' => 0, 'semana' => 0, 'mes' => 0], $resumo->saidas);
    }

    public function test_acabando_lista_ate_cinco_do_menor_para_o_maior_saldo(): void
    {
        foreach (['A' => 8, 'B' => 2, 'C' => 5, 'D' => 1, 'E' => 9, 'F' => 4, 'Esgotado' => 0, 'Cheio' => 30] as $nome => $quantidade) {
            $this->criarProduto($nome, $quantidade);
        }

        $nomes = ResumoEstoque::de($this->usuario)->acabando->pluck('nome')->all();

        $this->assertSame(['D', 'B', 'F', 'C', 'A'], $nomes);
    }

    public function test_entradas_e_saidas_caem_no_periodo_certo(): void
    {
        // Quarta-feira, 16/12/2026 às 10h em Brasília (13h UTC). A semana começou na segunda, 14/12
        $this->travelTo('2026-12-16 13:00:00');

        $this->movimentar('entrada', 5, '2026-12-16 12:00:00');  // hoje
        $this->movimentar('entrada', 7, '2026-12-14 15:00:00');  // segunda: semana e mês
        $this->movimentar('entrada', 11, '2026-12-02 15:00:00'); // só mês
        $this->movimentar('entrada', 100, '2026-11-20 15:00:00'); // mês passado: fora
        $this->movimentar('saida', 3, '2026-12-16 12:30:00', 'venda');
        $this->movimentar('saida', 4, '2026-12-10 12:30:00', 'venda');

        $resumo = ResumoEstoque::de($this->usuario);

        $this->assertSame(['hoje' => 5, 'semana' => 12, 'mes' => 23], $resumo->entradas);
        $this->assertSame(['hoje' => 3, 'semana' => 3, 'mes' => 7], $resumo->saidas);
    }

    public function test_dia_comeca_a_meia_noite_de_brasilia(): void
    {
        $this->travelTo('2026-12-16 13:00:00');

        // 02:30 UTC do dia 16 ainda é 23:30 do dia 15 em Brasília
        $this->movimentar('saida', 6, '2026-12-16 02:30:00', 'venda');
        // 03:00 UTC do dia 16 já é meia-noite do dia 16 em Brasília
        $this->movimentar('saida', 2, '2026-12-16 03:00:00', 'venda');

        $this->assertSame(['hoje' => 2, 'semana' => 8, 'mes' => 8], ResumoEstoque::de($this->usuario)->saidas);
    }

    public function test_semana_que_comecou_no_mes_anterior(): void
    {
        // Sexta-feira, 01/01/2027. A semana começou na segunda, 28/12/2026
        $this->travelTo('2027-01-01 15:00:00');

        $this->movimentar('entrada', 4, '2026-12-29 15:00:00');
        $this->movimentar('entrada', 1, '2027-01-01 14:00:00');

        $this->assertSame(['hoje' => 1, 'semana' => 5, 'mes' => 1], ResumoEstoque::de($this->usuario)->entradas);
    }

    public function test_ajustes_e_estoque_inicial_entram_na_conta(): void
    {
        $this->travelTo('2026-12-16 13:00:00');

        $this->movimentar('entrada', 10, '2026-12-16 12:00:00', 'estoque_inicial');
        $this->movimentar('entrada', 2, '2026-12-16 12:00:00', 'ajuste');
        $this->movimentar('saida', 1, '2026-12-16 12:00:00', 'ajuste');

        $resumo = ResumoEstoque::de($this->usuario);

        $this->assertSame(12, $resumo->entradas['hoje']);
        $this->assertSame(1, $resumo->saidas['hoje']);
    }

    public function test_numeros_de_outro_usuario_nao_entram(): void
    {
        $this->travelTo('2026-12-16 13:00:00');
        $outro = $this->criarUsuario('outra@teste.com');

        $this->criarProduto('Meu', 5);
        $this->criarProduto('Dele', 40, $outro);
        $this->movimentar('entrada', 40, '2026-12-16 12:00:00', dono: $outro);

        $resumo = ResumoEstoque::de($this->usuario);

        $this->assertSame(1, $resumo->totalProdutos);
        $this->assertSame(5, $resumo->totalUnidades);
        $this->assertSame(0, $resumo->entradas['hoje']);
    }

    public function test_conta_produtos_por_categoria_da_maior_para_a_menor_com_sem_categoria_no_final(): void
    {
        $limpeza = $this->categoriaId('limpeza');
        $ferramentas = $this->categoriaId('ferramentas');

        $this->usuario->produtos()->create(['nome' => 'Sabão', 'preco' => 1, 'quantidade' => 1, 'categoria_id' => $limpeza]);
        $this->usuario->produtos()->create(['nome' => 'Martelo', 'preco' => 1, 'quantidade' => 0, 'categoria_id' => $ferramentas]);
        $this->usuario->produtos()->create(['nome' => 'Serrote', 'preco' => 1, 'quantidade' => 2, 'categoria_id' => $ferramentas]);
        $this->criarProduto('Antigo', 5);
        $this->criarProduto('Da outra loja', 5, $this->criarUsuario('outra@teste.com'));

        $resumo = ResumoEstoque::de($this->usuario);

        $this->assertSame([
            ['slug' => 'ferramentas', 'nome' => 'Ferramentas', 'quantidade' => 2],
            ['slug' => 'limpeza', 'nome' => 'Limpeza', 'quantidade' => 1],
            ['slug' => 'sem-categoria', 'nome' => 'Sem categoria', 'quantidade' => 1],
        ], $resumo->porCategoria->all());
    }

    public function test_estoque_vazio_nao_tem_categoria(): void
    {
        $this->assertTrue(ResumoEstoque::de($this->usuario)->porCategoria->isEmpty());
    }
}
