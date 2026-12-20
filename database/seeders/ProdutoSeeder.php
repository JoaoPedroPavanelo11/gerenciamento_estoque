<?php

namespace Database\Seeders;

use App\Estoque\Aplicacao\CadastrarProduto;
use App\Estoque\Aplicacao\RegistrarEntrada;
use App\Estoque\Aplicacao\RegistrarSaida;
use App\Estoque\Dominio\Motivo;
use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class ProdutoSeeder extends Seeder
{
    public function run(Usuario $dono, CadastrarProduto $cadastrar, RegistrarEntrada $entrada, RegistrarSaida $saida): void
    {
        $produtos = [
            ['categoria' => 'eletronicos', 'nome' => 'Notebook Dell Inspiron 15', 'descricao' => 'Notebook com processador Intel Core i5, 8GB de RAM e SSD de 256GB.', 'preco' => 3499.90, 'custo' => 2800.00, 'quantidade' => 12],
            ['categoria' => 'eletronicos', 'nome' => 'Mouse Logitech M170', 'descricao' => 'Mouse sem fio com receptor USB e pilha inclusa.', 'preco' => 59.90, 'custo' => 32.00, 'quantidade' => 85],
            ['categoria' => 'eletronicos', 'nome' => 'Teclado Mecânico Redragon Kumara', 'descricao' => 'Teclado mecânico ABNT2 com switches Outemu Blue e iluminação vermelha.', 'preco' => 229.00, 'custo' => 150.00, 'quantidade' => 34],
            ['categoria' => 'eletronicos', 'nome' => 'Monitor LG 24" Full HD', 'descricao' => 'Monitor IPS de 24 polegadas, 75Hz, com entradas HDMI e VGA.', 'preco' => 799.99, 'custo' => 590.00, 'quantidade' => 20],
            ['categoria' => 'eletronicos', 'nome' => 'Headset HyperX Cloud Stinger', 'descricao' => 'Headset gamer com microfone giratório e controle de volume no fone.', 'preco' => 289.50, 'custo' => 190.00, 'quantidade' => 47],
            ['categoria' => 'eletronicos', 'nome' => 'SSD Kingston A400 480GB', 'descricao' => 'SSD SATA de 2,5 polegadas com leitura de até 500MB/s.', 'preco' => 249.90, 'custo' => 170.00, 'quantidade' => 63],
            ['categoria' => 'eletronicos', 'nome' => 'Webcam Logitech C920', 'descricao' => 'Webcam Full HD 1080p com microfone estéreo embutido.', 'preco' => 449.00, 'custo' => 310.00, 'quantidade' => 8],
            ['categoria' => 'moveis', 'nome' => 'Cadeira Gamer ThunderX3', 'descricao' => 'Cadeira ergonômica reclinável com apoio lombar e de pescoço.', 'preco' => 1199.00, 'custo' => 850.00, 'quantidade' => 5],
            ['categoria' => 'escritorio-papelaria', 'nome' => 'Resma de Papel A4 Chamex', 'descricao' => 'Pacote com 500 folhas de 75g/m².', 'preco' => 32.90, 'custo' => 21.00, 'quantidade' => 40],
            ['categoria' => 'embalagem', 'nome' => 'Caixa de Papelão 40x30x20', 'descricao' => 'Caixa de papelão ondulado para envio de pedidos.', 'preco' => 6.50, 'custo' => 3.20, 'quantidade' => 150],
            ['categoria' => 'limpeza', 'nome' => 'Álcool 70% 1L', 'descricao' => 'Álcool etílico líquido para limpeza de superfícies.', 'preco' => 12.90, 'custo' => 7.50, 'quantidade' => 6],
            ['categoria' => 'eletronicos', 'nome' => 'Mousepad Gamer Grande', 'descricao' => 'Mousepad 90x40cm com base emborrachada.', 'preco' => 79.90, 'custo' => 35.00, 'quantidade' => 0],
        ];

        $categorias = Categoria::pluck('id', 'slug');
        $cadastrados = [];

        $informatica = $dono->fornecedores()->create(['nome' => 'Distribuidora InfoTech', 'cnpj' => '12345678000190', 'telefone' => '(14) 3222-1000', 'email' => 'vendas@infotech.test']);
        $atacado = $dono->fornecedores()->create(['nome' => 'Atacado Central', 'telefone' => '(14) 3333-2000']);
        $fornecedorDaCategoria = ['eletronicos' => $informatica->id, 'moveis' => $informatica->id];

        foreach ($produtos as $dados) {
            $cadastrados[$dados['nome']] = $cadastrar->executar(
                usuarioId: $dono->id,
                nome: $dados['nome'],
                preco: $dados['preco'],
                categoriaId: $categorias[$dados['categoria']],
                descricao: $dados['descricao'],
                quantidade: $dados['quantidade'],
                custo: $dados['custo'],
                fornecedorId: $fornecedorDaCategoria[$dados['categoria']] ?? $atacado->id,
            );
        }

        // Algumas vendas e uma compra para o dashboard e o extrato não começarem vazios
        $saida->executar($cadastrados['Mouse Logitech M170']->id(), 12, Motivo::Venda, 59.90);
        $saida->executar($cadastrados['SSD Kingston A400 480GB']->id(), 8, Motivo::Venda, 249.90);
        $saida->executar($cadastrados['Webcam Logitech C920']->id(), 2, Motivo::Venda, 449.00);
        $entrada->executar($cadastrados['Teclado Mecânico Redragon Kumara']->id(), 10, Motivo::Compra, 145.00);
    }
}
