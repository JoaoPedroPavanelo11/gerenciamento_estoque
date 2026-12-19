<?php

namespace App\Http\Controllers;

use App\Estoque\Aplicacao\CadastrarProduto;
use App\Estoque\Aplicacao\EditarProduto;
use App\Estoque\Aplicacao\ExcluirProduto;
use App\Estoque\Aplicacao\InformarCusto;
use App\Models\Categoria;
use App\Models\HistoricoProduto;
use App\Models\Produto;
use App\Models\Usuario;
use App\Services\FotoDoProduto;
use App\Services\ResumoEstoque;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ProdutoController extends Controller
{
    private const SITUACOES = [
        'em_estoque' => 'Em estoque',
        'baixo' => 'Estoque baixo',
        'esgotado' => 'Esgotado',
    ];

    // Estoque do proprio usuario logado
    public function index(Request $request)
    {
        return $this->listar($request, $request->user(), true);
    }

    // Estoque de outro usuario (outra empresa), so abre com a chave de acesso
    public function empresa(Request $request, Usuario $usuario)
    {
        if ($usuario->id === $request->user()->id) {
            return redirect('/produtos');
        }

        if (! $this->temAcesso($request, $usuario)) {
            return redirect('/produtos')
                ->withErrors(['chave' => 'Você precisa da chave de acesso para ver esse estoque.']);
        }

        return $this->listar($request, $usuario, false);
    }

    // Recebe a chave digitada e libera o estoque do dono dela
    public function acessar(Request $request)
    {
        $request->validate(
            ['chave' => 'required|string'],
            ['chave.required' => 'Digite a chave de acesso.']
        );

        $chave = strtoupper(trim($request->input('chave')));
        $dono = Usuario::where('chave_acesso', $chave)->first();

        if (! $dono) {
            return back()->withErrors(['chave' => 'Chave de acesso inválida.']);
        }

        if ($dono->id === $request->user()->id) {
            return redirect('/produtos')->withErrors(['chave' => 'Essa é a sua própria chave.']);
        }

        // Guarda na sessão a chave usada. Se o dono trocar a chave, o acesso cai sozinho
        $request->session()->put("acessos.{$dono->id}", $chave);

        return redirect("/empresas/{$dono->id}/produtos");
    }

    // O dono gera uma chave nova, quem tinha a antiga perde o acesso
    public function trocarChave(Request $request)
    {
        $request->user()->trocarChaveAcesso();

        return redirect('/produtos')->with('msg', 'Chave de acesso trocada. A chave antiga não funciona mais.');
    }

    // Baixa os produtos da tela em CSV, com os mesmos filtros que estão aplicados
    public function exportar(Request $request)
    {
        $dono = $request->user();
        $produtos = $this->produtosFiltrados($dono, $this->filtrosDaTela($request, $dono));
        $nomeArquivo = 'produtos-'.now(HistoricoProduto::FUSO)->format('d-m-Y').'.csv';

        return response()->streamDownload(function () use ($produtos) {
            $arquivo = fopen('php://output', 'w');

            // BOM: sem ele o Excel abre os acentos errado
            fwrite($arquivo, "\u{FEFF}");

            fputcsv($arquivo, ['Nome', 'Categoria', 'Fornecedor', 'Descrição', 'Preço', 'Quantidade', 'Estoque mínimo', 'Situação', 'Custo médio'], ';');

            // cursor(): lê um produto por vez, sem carregar o estoque inteiro na memória
            foreach ($produtos->cursor() as $produto) {
                fputcsv($arquivo, [
                    $produto->nome,
                    $produto->categoria?->nome ?? 'Sem categoria',
                    $produto->fornecedor?->nome,
                    $produto->descricao,
                    number_format($produto->preco, 2, ',', ''),
                    $produto->quantidade,
                    $produto->estoque_minimo,
                    self::SITUACOES[$produto->situacao()],
                    number_format($produto->custo_medio, 2, ',', ''),
                ], ';');
            }

            fclose($arquivo);
        }, $nomeArquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request)
    {
        return view('produtos.create', [
            'categorias' => Categoria::todas(),
            'fornecedores' => $request->user()->fornecedores()->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request, CadastrarProduto $cadastrar, FotoDoProduto $foto)
    {
        $dados = $this->validarProduto($request, comQuantidade: true);

        $produto = $cadastrar->executar(
            usuarioId: $request->user()->id,
            nome: $dados['nome'],
            preco: (float) $dados['preco'],
            categoriaId: (int) $dados['categoria_id'],
            descricao: $dados['descricao'] ?? null,
            quantidade: (int) $dados['quantidade'],
            custo: (float) $dados['custo_unitario'],
            estoqueMinimo: (int) ($dados['estoque_minimo'] ?? Produto::ESTOQUE_MINIMO),
            fornecedorId: isset($dados['fornecedor_id']) ? (int) $dados['fornecedor_id'] : null,
        );

        if ($request->hasFile('foto')) {
            $foto->trocar(Produto::findOrFail($produto->id()), $request->file('foto'));
        }

        if ($request->input('acao') === 'salvar_e_novo') {
            return redirect('/produtos/create')
                ->with('msg', "\"{$produto->nome()}\" cadastrado! Cadastre o próximo.");
        }

        return redirect('/produtos')->with('msg', 'Produto cadastrado com sucesso!');
    }

    // Abre o formulario de edição ja preenchido com os dados atuais do produto
    public function edit(Request $request, int $id)
    {
        // Procura o produto pelo ID, mas so entre os produtos do usuario logado
        // Se for de outro usuario (ou nao existir) retorna uma pagina de erro 404
        $produto = $request->user()->produtos()->findOrFail($id);

        return view('produtos.edit', [
            'produto' => $produto,
            'categorias' => Categoria::todas(),
            'fornecedores' => $request->user()->fornecedores()->orderBy('nome')->get(),
        ]);
    }

    public function update(Request $request, int $id, EditarProduto $editar, FotoDoProduto $foto)
    {
        // Busca antes de validar: se o produto nao for do usuario, nem chega a validar
        $produto = $request->user()->produtos()->findOrFail($id);

        $dados = $this->validarProduto($request, comQuantidade: false);

        $editado = $editar->executar(
            produtoId: $produto->id,
            nome: $dados['nome'],
            preco: (float) $dados['preco'],
            categoriaId: (int) $dados['categoria_id'],
            descricao: array_key_exists('descricao', $dados) ? $dados['descricao'] : $produto->descricao,
            estoqueMinimo: (int) ($dados['estoque_minimo'] ?? $produto->estoque_minimo),
            fornecedorId: array_key_exists('fornecedor_id', $dados) ? ($dados['fornecedor_id'] ? (int) $dados['fornecedor_id'] : null) : $produto->fornecedor_id,
        );

        if ($request->hasFile('foto')) {
            $foto->trocar($produto->refresh(), $request->file('foto'));
        } elseif ($request->boolean('remover_foto')) {
            $foto->remover($produto->refresh());
        }

        return redirect('/produtos')->with('msg', "\"{$editado->nome()}\" foi alterado com sucesso!");
    }

    // Exclui o produto de vez. A confirmação ("Sim, excluir") acontece antes, no aviso da tela
    public function destroy(Request $request, int $id, ExcluirProduto $excluir, FotoDoProduto $foto)
    {
        // Mesma regra do edit/update: so acha o produto se ele for do usuario logado
        // Produto de outro usuario (ou que nao existe) retorna 404 e nada é apagado
        $produto = $request->user()->produtos()->findOrFail($id);

        $excluir->executar($produto->id);
        $foto->apagarArquivo($produto->foto);

        return redirect('/produtos')->with('msg', "\"{$produto->nome}\" foi excluído permanentemente.");
    }

    // Produto antigo que entrou com custo 0: o dono informa o custo real das unidades em estoque
    public function informarCusto(Request $request, int $id, InformarCusto $informarCusto)
    {
        $produto = $request->user()->produtos()->where('custo_pendente', true)->findOrFail($id);

        $request->merge(['custo' => $this->precoParaNumero($request->input('custo'))]);

        // Bag própria: o erro aparece no aviso de custo, e não no formulário de movimentação da mesma tela
        $dados = $request->validateWithBag('custo',
            ['custo' => 'required|numeric|min:0'],
            [
                'custo.required' => 'Informe quanto você pagou por unidade.',
                'custo.numeric' => 'O custo precisa ser um valor válido (ex: 10,50).',
                'custo.min' => 'O custo não pode ser negativo.',
            ]
        );

        $informarCusto->executar($produto->id, (float) $dados['custo']);

        return redirect("/produtos/{$produto->id}/movimentacoes")
            ->with('msg', 'Custo informado. O lucro das próximas vendas já usa esse valor.');
    }

    // Regras usadas no cadastro (store) e na edição (update), assim as duas ficam sempre iguais.
    // So o cadastro recebe quantidade (o estoque inicial)
    private function validarProduto(Request $request, bool $comQuantidade): array
    {
        // O formulario manda o preço no formato brasileiro (ex: "1.500,90"), o banco precisa de "1500.90"
        $request->merge([
            'preco' => $this->precoParaNumero($request->input('preco')),
            'custo_unitario' => $this->precoParaNumero($request->input('custo_unitario')),
        ]);

        $regras = [
            'nome' => 'required|string|max:255',
            'categoria_id' => 'required|integer|exists:categorias,id',
            'preco' => 'required|numeric|min:0',
            'descricao' => 'nullable|string',
            'estoque_minimo' => 'nullable|integer|min:0|max:1000000',
            // Só aceita fornecedor do próprio usuário
            'fornecedor_id' => ['nullable', 'integer', Rule::exists('fornecedores', 'id')->where('usuario_id', $request->user()->id)],
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];

        if ($comQuantidade) {
            $regras['quantidade'] = 'required|integer|min:0';
            $regras['custo_unitario'] = 'required|numeric|min:0';
        }

        return $request->validate(
            $regras,
            [
                // Isso aqui é para as mensagens de erro do formulario terem uma especificação
                'nome.required' => 'Informe o nome do produto.',
                'nome.max' => 'O nome pode ter no máximo 255 caracteres.',

                'categoria_id.required' => 'Escolha a categoria do produto.',
                'categoria_id.integer' => 'Escolha uma categoria da lista.',
                'categoria_id.exists' => 'Escolha uma categoria da lista.',

                'preco.required' => 'Informe o preço.',
                'preco.numeric' => 'O preço precisa ser um valor válido (ex: 10,50).',
                'preco.min' => 'O preço não pode ser negativo.',

                'quantidade.required' => 'Informe a quantidade.',
                'quantidade.integer' => 'A quantidade precisa ser um número inteiro.',
                'quantidade.min' => 'A quantidade não pode ser negativa.',

                'custo_unitario.required' => 'Informe quanto você pagou por unidade.',
                'custo_unitario.numeric' => 'O custo precisa ser um valor válido (ex: 10,50).',
                'custo_unitario.min' => 'O custo não pode ser negativo.',

                'estoque_minimo.integer' => 'O estoque mínimo precisa ser um número inteiro.',
                'estoque_minimo.min' => 'O estoque mínimo não pode ser negativo.',
                'estoque_minimo.max' => 'O estoque mínimo pode ser no máximo 1.000.000.',

                'fornecedor_id.integer' => 'Escolha um fornecedor da lista.',
                'fornecedor_id.exists' => 'Escolha um fornecedor da lista.',

                'foto.image' => 'A foto precisa ser uma imagem.',
                'foto.mimes' => 'A foto precisa ser JPG, PNG ou WEBP.',
                'foto.max' => 'A foto pode ter no máximo 2 MB.',
            ]
        );
    }

    // Monta a tela de produtos de um dono (o proprio usuario ou outra empresa)
    private function listar(Request $request, Usuario $dono, bool $ehDono)
    {
        $filtros = $this->filtrosDaTela($request, $dono);

        $produtos = $this->produtosFiltrados($dono, $filtros)->get();

        // Empresas que o usuario ja desbloqueou nessa sessão (com a chave ainda valida)
        $empresasLiberadas = Usuario::whereIn('id', array_keys($request->session()->get('acessos', [])))
            ->get()
            ->filter(fn (Usuario $empresa) => $this->temAcesso($request, $empresa));

        // Posição do slider na tela: o valor filtrado, ou o final dele (sem limite)
        $precoTeto = $filtros['precoTeto'];
        $precoSlider = $filtros['precoMax'] ?? $precoTeto;

        // Conta no estoque inteiro, sem os filtros da tela
        $produtosSemCusto = $ehDono ? $dono->produtos()->where('custo_pendente', true)->count() : 0;
        $produtosSemCategoria = $ehDono ? $dono->produtos()->semCategoriaComEstoque()->count() : 0;

        $resumo = ResumoEstoque::de($dono);

        $categorias = Categoria::todas();

        return view('produtos.index', [
            ...compact('produtos', 'dono', 'ehDono', 'empresasLiberadas', 'precoTeto', 'precoSlider', 'produtosSemCusto', 'produtosSemCategoria', 'resumo', 'categorias'),
            'ordem' => $filtros['ordem'],
            'situacao' => $filtros['situacao'],
            'busca' => $filtros['busca'],
            'categoria' => $filtros['categoria'],
        ]);
    }

    // Lê os filtros da URL uma vez só. A tela e o CSV usam o mesmo resultado
    private function filtrosDaTela(Request $request, Usuario $dono): array
    {
        // O slider de preço vai de 0 até o produto mais caro desse estoque.
        // Slider no final = "sem limite": so filtra quando o valor escolhido fica ABAIXO do teto.
        $precoTeto = $this->precoTeto($dono);
        $precoMax = $request->input('preco_max');
        $filtrandoPreco = is_numeric($precoMax) && $precoMax < $precoTeto;

        // Filtrando por preço, o padrao passa a ser do menor para o maior preço
        $ordem = $request->input('ordem', 'recentes');

        if ($filtrandoPreco && $ordem === 'recentes') {
            $ordem = 'menor_preco';
        }

        return [
            'busca' => is_string($request->input('busca')) ? $request->input('busca') : '',
            'situacao' => $this->situacoesEscolhidas($request),
            'categoria' => $this->categoriasEscolhidas($request),
            'precoTeto' => $precoTeto,
            'precoMax' => $filtrandoPreco ? $precoMax : null,
            'ordem' => $ordem,
        ];
    }

    private function produtosFiltrados(Usuario $dono, array $filtros): HasMany
    {
        $query = $dono->produtos()->with(['categoria', 'fornecedor']);

        if ($filtros['busca'] !== '') {
            // Deixa os dois lados em minusculo, assim "ARROZ", "arroz" e "Arroz" acham o mesmo produto
            // (no PostgreSQL o LIKE diferencia maiuscula de minuscula)
            $query->whereRaw('LOWER(nome) LIKE ?', ['%'.mb_strtolower($filtros['busca']).'%']);
        }

        $situacao = $filtros['situacao'];
        // O produto precisa bater com pelo menos 1 situação marcada
        $query->where(function ($q) use ($situacao) {

            if (in_array('esgotado', $situacao)) {
                $q->orWhere('quantidade', 0);
            }

            if (in_array('em_estoque', $situacao)) {
                $q->orWhere(fn ($emEstoque) => $emEstoque->where('quantidade', '>', 0)->whereColumn('quantidade', '>=', 'estoque_minimo'));
            }

            if (in_array('baixo', $situacao)) {
                $q->orWhere(fn ($baixo) => $baixo->estoqueBaixo());
            }
        });

        $categoria = $filtros['categoria'];

        $query->where(function ($q) use ($categoria) {
            $ids = Categoria::todas()->whereIn('slug', $categoria)->pluck('id');

            if ($ids->isNotEmpty()) {
                $q->orWhereIn('categoria_id', $ids);
            }

            if (in_array(Categoria::SEM_CATEGORIA, $categoria)) {
                $q->orWhereNull('categoria_id');
            }
        });

        if ($filtros['precoMax'] !== null) {
            $query->where('preco', '<=', $filtros['precoMax']);
        }

        match ($filtros['ordem']) {
            'menor_preco' => $query->orderBy('preco'),
            'nome' => $query->orderBy('nome'),
            default => $query->latest(),
        };

        return $query;
    }

    // Aceita ?situacao=baixo e ?situacao[]=baixo; qualquer outro valor é ignorado
    private function situacoesEscolhidas(Request $request): array
    {
        $escolhidas = array_filter(Arr::wrap($request->input('situacao')), 'is_string');

        return array_values(array_intersect(['em_estoque', 'baixo', 'esgotado'], $escolhidas));
    }

    // Mesma blindagem da situação: só passam slugs que existem (e o "sem-categoria")
    private function categoriasEscolhidas(Request $request): array
    {
        $escolhidas = array_filter(Arr::wrap($request->input('categoria')), 'is_string');
        $validas = Categoria::todas()->pluck('slug')->push(Categoria::SEM_CATEGORIA)->all();

        return array_values(array_intersect($validas, $escolhidas));
    }

    // Final do slider de preço: o produto mais caro do estoque, arredondado para cima
    // de 50 em 50 (o passo do slider). Ex: 6.012,90 -> 6.050. Estoque vazio -> 50.
    private function precoTeto(Usuario $dono): int
    {
        $maisCaro = (float) $dono->produtos()->max('preco');

        return max(50, (int) ceil($maisCaro / 50) * 50);
    }

    private function temAcesso(Request $request, Usuario $empresa): bool
    {
        $chave = $request->session()->get("acessos.{$empresa->id}");

        return is_string($chave) && hash_equals((string) $empresa->chave_acesso, $chave);
    }
}
