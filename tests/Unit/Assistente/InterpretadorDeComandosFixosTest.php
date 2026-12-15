<?php

namespace Tests\Unit\Assistente;

use App\Assistente\Dominio\Comandos\Ajuste;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\Comandos\Exclusao;
use App\Assistente\Dominio\Comandos\Saida;
use App\Assistente\Dominio\MensagemNaoEntendida;
use App\Assistente\Infraestrutura\InterpretadorDeComandosFixos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InterpretadorDeComandosFixosTest extends TestCase
{
    private InterpretadorDeComandosFixos $interpretador;

    protected function setUp(): void
    {
        $this->interpretador = new InterpretadorDeComandosFixos;
    }

    public static function entradas(): array
    {
        return [
            'com custo' => ['entrada 20 areia a 6,50', new Entrada('areia', 20, 6.5)],
            'sem custo' => ['adicionar 3 Cimento CP-II', new Entrada('Cimento CP-II', 3)],
            'com unidades e "de"' => ['Entrada 10 unidades de areia fina por R$ 1.500,90', new Entrada('areia fina', 10, 1500.9)],
            'nome com "a" no meio' => ['soma 2 cola a base de água a 12', new Entrada('cola a base de água', 2, 12.0)],
        ];
    }

    #[DataProvider('entradas')]
    public function test_entende_entrada(string $mensagem, Entrada $esperada): void
    {
        $this->assertEquals($esperada, $this->interpretador->interpretar($mensagem));
    }

    public static function saidas(): array
    {
        return [
            'com valor' => ['saida 5 cimento a 42', new Saida('cimento', 5, 42.0)],
            'com acento e sem valor' => ['Saída 1 martelo', new Saida('martelo', 1)],
            'vendi' => ['vendi 4 sacos de cimento por 40,00', new Saida('sacos de cimento', 4, 40.0)],
            'retirar' => ['retirar 2 un. de areia', new Saida('areia', 2)],
        ];
    }

    #[DataProvider('saidas')]
    public function test_entende_saida(string $mensagem, Saida $esperada): void
    {
        $this->assertEquals($esperada, $this->interpretador->interpretar($mensagem));
    }

    public function test_entende_ajuste(): void
    {
        $this->assertEquals(new Ajuste('areia', 30), $this->interpretador->interpretar('ajustar areia para 30'));
        $this->assertEquals(new Ajuste('Areia fina', 0), $this->interpretador->interpretar('Ajusta o estoque de Areia fina para 0 unidades.'));
    }

    public function test_entende_exclusao(): void
    {
        $this->assertEquals(new Exclusao('Areia fina'), $this->interpretador->interpretar('excluir o produto Areia fina'));
        $this->assertEquals(new Exclusao('martelo'), $this->interpretador->interpretar('apagar martelo'));
    }

    public function test_entende_cadastro_com_os_campos_em_qualquer_ordem(): void
    {
        $this->assertEquals(
            new Cadastro('Areia fina', 10.0, 6.5, 'Material', 8),
            $this->interpretador->interpretar('cadastrar Areia fina, preço 10, custo 6,50, 8 unidades, categoria Material'),
        );

        $this->assertEquals(
            new Cadastro('Prego 18x27', 0.5, 0.2, 'ferramentas', 0),
            $this->interpretador->interpretar('criar Prego 18x27, categoria ferramentas, custo 0,20, preco R$ 0,50'),
        );
    }

    public function test_cadastro_avisa_o_que_falta(): void
    {
        $this->expectException(MensagemNaoEntendida::class);
        $this->expectExceptionMessage('falta informar: custo, categoria');

        $this->interpretador->interpretar('cadastrar Areia fina, preço 10');
    }

    public function test_cadastro_avisa_a_parte_que_nao_entendeu(): void
    {
        $this->expectException(MensagemNaoEntendida::class);
        $this->expectExceptionMessage('Não entendi a parte "cor azul"');

        $this->interpretador->interpretar('cadastrar Tinta, preço 10, cor azul');
    }

    public function test_valor_invalido_e_recusado(): void
    {
        $this->expectException(MensagemNaoEntendida::class);
        $this->expectExceptionMessage('não parece um valor em reais');

        $this->interpretador->interpretar('entrada 2 areia a 1,2,3');
    }

    public function test_mensagem_desconhecida_mostra_a_ajuda(): void
    {
        $this->expectException(MensagemNaoEntendida::class);
        $this->expectExceptionMessage('Não entendi. Você pode usar:');

        $this->interpretador->interpretar('bom dia');
    }

    public function test_ajuda_lista_os_comandos(): void
    {
        $this->expectException(MensagemNaoEntendida::class);
        $this->expectExceptionMessage(InterpretadorDeComandosFixos::AJUDA);

        $this->interpretador->interpretar('ajuda');
    }
}
