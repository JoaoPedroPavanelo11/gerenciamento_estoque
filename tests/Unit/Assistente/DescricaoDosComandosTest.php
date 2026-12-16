<?php

namespace Tests\Unit\Assistente;

use App\Assistente\Dominio\Comandos\Ajuste;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Edicao;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\Comandos\Exclusao;
use App\Assistente\Dominio\Comandos\Saida;
use PHPUnit\Framework\TestCase;

class DescricaoDosComandosTest extends TestCase
{
    public function test_entrada_com_e_sem_custo(): void
    {
        $this->assertSame('Registrar a entrada de 20 un. de Areia, a R$ 1.500,90 cada.', (new Entrada(1, 'Areia', 20, 1500.9))->descrever());
        $this->assertSame('Registrar a entrada de 3 un. de Areia, pelo custo médio atual.', (new Entrada(1, 'Areia', 3))->descrever());
    }

    public function test_saida_com_e_sem_valor(): void
    {
        $this->assertSame('Registrar a saída (venda) de 5 un. de Cimento, vendidas a R$ 42,00 cada.', (new Saida(2, 'Cimento', 5, 42.0))->descrever());
        $this->assertSame('Registrar a saída (venda) de 5 un. de Cimento, sem valor de venda.', (new Saida(2, 'Cimento', 5))->descrever());
    }

    public function test_ajuste_exclusao_cadastro_e_edicao(): void
    {
        $this->assertSame('Ajustar o estoque de Areia para 0 un.', (new Ajuste(1, 'Areia', 0))->descrever());
        $this->assertSame('Excluir o produto Areia permanentemente. Isso não pode ser desfeito.', (new Exclusao(1, 'Areia'))->descrever());
        $this->assertSame(
            'Cadastrar o produto Brita: preço R$ 12,00, custo R$ 7,50, 8 un., categoria Material.',
            (new Cadastro('Brita', 8, 12.0, 7.5, 3, 'Material'))->descrever(),
        );
        $this->assertSame(
            'Editar o produto Areia: nome Areia fina, preço R$ 11,00, categoria Material.',
            (new Edicao(1, 'Areia', 'Areia fina', 11.0, 3, 'Material'))->descrever(),
        );
    }
}
