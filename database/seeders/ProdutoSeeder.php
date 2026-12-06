<?php

namespace Database\Seeders;

use App\Models\Produto;
use Illuminate\Database\Seeder;

class ProdutoSeeder extends Seeder
{
    public function run(): void
    {
        $produtos = [
            ['nome' => 'Notebook Dell Inspiron 15', 'descricao' => 'Notebook com processador Intel Core i5, 8GB de RAM e SSD de 256GB.', 'preco' => 3499.90, 'quantidade' => 12],
            ['nome' => 'Mouse Logitech M170', 'descricao' => 'Mouse sem fio com receptor USB e pilha inclusa.', 'preco' => 59.90, 'quantidade' => 85],
            ['nome' => 'Teclado Mecânico Redragon Kumara', 'descricao' => 'Teclado mecânico ABNT2 com switches Outemu Blue e iluminação vermelha.', 'preco' => 229.00, 'quantidade' => 34],
            ['nome' => 'Monitor LG 24" Full HD', 'descricao' => 'Monitor IPS de 24 polegadas, 75Hz, com entradas HDMI e VGA.', 'preco' => 799.99, 'quantidade' => 20],
            ['nome' => 'Headset HyperX Cloud Stinger', 'descricao' => 'Headset gamer com microfone giratório e controle de volume no fone.', 'preco' => 289.50, 'quantidade' => 47],
            ['nome' => 'SSD Kingston A400 480GB', 'descricao' => 'SSD SATA de 2,5 polegadas com leitura de até 500MB/s.', 'preco' => 249.90, 'quantidade' => 63],
            ['nome' => 'Webcam Logitech C920', 'descricao' => 'Webcam Full HD 1080p com microfone estéreo embutido.', 'preco' => 449.00, 'quantidade' => 8],
            ['nome' => 'Cadeira Gamer ThunderX3', 'descricao' => 'Cadeira ergonômica reclinável com apoio lombar e de pescoço.', 'preco' => 1199.00, 'quantidade' => 5],
        ];

        foreach ($produtos as $produto) {
            Produto::create($produto);
        }
    }
}
