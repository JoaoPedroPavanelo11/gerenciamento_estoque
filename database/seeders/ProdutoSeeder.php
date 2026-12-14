<?php

namespace Database\Seeders;

use App\Models\Usuario;
use App\Services\MovimentacaoEstoque;
use Illuminate\Database\Seeder;

class ProdutoSeeder extends Seeder
{
    public function run(Usuario $dono, MovimentacaoEstoque $estoque): void
    {
        $produtos = [
            ['nome' => 'Notebook Dell Inspiron 15', 'descricao' => 'Notebook com processador Intel Core i5, 8GB de RAM e SSD de 256GB.', 'preco' => 3499.90, 'custo' => 2800.00, 'quantidade' => 12],
            ['nome' => 'Mouse Logitech M170', 'descricao' => 'Mouse sem fio com receptor USB e pilha inclusa.', 'preco' => 59.90, 'custo' => 32.00, 'quantidade' => 85],
            ['nome' => 'Teclado Mecânico Redragon Kumara', 'descricao' => 'Teclado mecânico ABNT2 com switches Outemu Blue e iluminação vermelha.', 'preco' => 229.00, 'custo' => 150.00, 'quantidade' => 34],
            ['nome' => 'Monitor LG 24" Full HD', 'descricao' => 'Monitor IPS de 24 polegadas, 75Hz, com entradas HDMI e VGA.', 'preco' => 799.99, 'custo' => 590.00, 'quantidade' => 20],
            ['nome' => 'Headset HyperX Cloud Stinger', 'descricao' => 'Headset gamer com microfone giratório e controle de volume no fone.', 'preco' => 289.50, 'custo' => 190.00, 'quantidade' => 47],
            ['nome' => 'SSD Kingston A400 480GB', 'descricao' => 'SSD SATA de 2,5 polegadas com leitura de até 500MB/s.', 'preco' => 249.90, 'custo' => 170.00, 'quantidade' => 63],
            ['nome' => 'Webcam Logitech C920', 'descricao' => 'Webcam Full HD 1080p com microfone estéreo embutido.', 'preco' => 449.00, 'custo' => 310.00, 'quantidade' => 8],
            ['nome' => 'Cadeira Gamer ThunderX3', 'descricao' => 'Cadeira ergonômica reclinável com apoio lombar e de pescoço.', 'preco' => 1199.00, 'custo' => 850.00, 'quantidade' => 5],
            ['nome' => 'Mousepad Gamer Grande', 'descricao' => 'Mousepad 90x40cm com base emborrachada.', 'preco' => 79.90, 'custo' => 35.00, 'quantidade' => 0],
        ];

        $cadastrados = [];

        foreach ($produtos as $dados) {
            $produto = $dono->produtos()->make(collect($dados)->except('custo')->all());
            $produto->custo_medio = $dados['custo'];
            $produto->save();

            if ($produto->quantidade > 0) {
                $estoque->estoqueInicial($produto, $dados['custo']);
            }

            $cadastrados[$dados['nome']] = $produto;
        }

        // Algumas vendas e uma compra para o dashboard e o extrato não começarem vazios
        $estoque->saida($cadastrados['Mouse Logitech M170'], 12, 'venda', 59.90);
        $estoque->saida($cadastrados['SSD Kingston A400 480GB'], 8, 'venda', 249.90);
        $estoque->saida($cadastrados['Webcam Logitech C920'], 2, 'venda', 449.00);
        $estoque->entrada($cadastrados['Teclado Mecânico Redragon Kumara'], 10, 'compra', 145.00);
    }
}
