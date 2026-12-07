<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produto;
use App\Models\Usuario;

class ProdutoController extends Controller
{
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

    public function create()
    {
        return view('produtos.create');
    }

    public function store(Request $request)
    {
        //Validação para pegar os dados do formulario
        $validated = $request->validate(
            [
                'nome' => 'required|string|max:255',
                'preco' => 'required|numeric|min:0',
                'descricao' => 'nullable|string',
                'quantidade' => 'required|integer|min:0',
            ],
            [
                //Isso aqui é para as mensagens de erro do formulario terem uma especificação
                'nome.required' => 'O campo deve ter um nome!',
                'preco.required' => 'Deve informar um preço!',
                'quantidade.required' => 'Deve informar uma quantidade!',

                'nome.max' => 'The nome field must not be greater than 255 characters.',
                'preco.numeric' => 'The preco field must be a number.',
                'preco.min' => 'Preço minimo maior que 0!',
                'quantidade.integer' => 'The quantidade field must be a integer.',
                'quantidade.min' => 'The quantidade field must be at least 0.'
            ]
        );

        //Cria o produto ja ligado ao usuario logado (ele vira o dono do produto)
        $produtos = new Produto();

        //Pega todos os dados do formulario e passa para salvar no model
        $produtos->nome = $request->input('nome');
        $produtos->descricao = $request->input('descricao');
        $produtos->preco = $request->input('preco');
        $produtos->quantidade = $request->input('quantidade');

        //Salva tudo
        $request->user()->produtos()->save($produtos);

        //Redireciona para lista e tambem uma mensagem falando que foi criado com sucesso
        return redirect('/produtos')->with('msg', 'Produto cadastrado com sucesso!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nome' => 'required|string|max:255',
            'preco' => 'required|numeric|min:0',
            'quantidade' => 'required|integer|min:0',
            'descricao' => 'nullable|string'
        ]);

        //Procura o produto pelo ID, mas so entre os produtos do usuario logado
        //Se for de outro usuario (ou nao existir) retorna uma pagina de erro 404
        $produto = $request->user()->produtos()->findOrFail($id);

        $produto->nome = $request->input('nome');
        $produto->descricao = $request->input('descricao');
        $produto->preco = $request->input('preco');
        $produto->quantidade = $request->input('quantidade');
        $produto->save();

        return redirect('/produtos')->with('msg', 'Produto atualizado!');
    }

    // Monta a tela de produtos de um dono (o proprio usuario ou outra empresa)
    private function listar(Request $request, Usuario $dono, bool $ehDono)
    {
        $query = $dono->produtos();

        if($request->filled('busca')){
            // Deixa os dois lados em minusculo, assim "ARROZ", "arroz" e "Arroz" acham o mesmo produto
            // (no PostgreSQL o LIKE diferencia maiuscula de minuscula)
            $busca = mb_strtolower($request->input('busca'));
            $query->whereRaw('LOWER(nome) LIKE ?', ['%' . $busca . '%']);
        }

        $situacao = $request->input('situacao', []);
        //Função para filtrar o produto , ele precisa bater com pelo menos 1 situação marcada
        $query->where(function ($q) use ($situacao) {

            if(in_array('esgotado', $situacao)){
                $q->orWhere('quantidade', 0);
            }

            if(in_array('em_estoque', $situacao)){
                $q->orWhere('quantidade', '>=', Produto::ESTOQUE_MINIMO);
            }

            if(in_array('baixo', $situacao)){
                $q->orWhereBetween('quantidade', [1, Produto::ESTOQUE_MINIMO - 1]);
            }
        });

        if($request->filled('preco_max')){
            $query->where('preco', '<=', $request->input('preco_max'));
        }

        // Ordenação escolhida no select "Ordenar por" (padrao: mais recentes)
        match ($request->input('ordem')) {
            'menor_preco' => $query->orderBy('preco'),
            'nome' => $query->orderBy('nome'),
            default => $query->latest(),
        };

        $produtos = $query->get();

        // Empresas que o usuario ja desbloqueou nessa sessão (com a chave ainda valida)
        $empresasLiberadas = Usuario::whereIn('id', array_keys($request->session()->get('acessos', [])))
            ->get()
            ->filter(fn (Usuario $empresa) => $this->temAcesso($request, $empresa));

        return view('produtos.index', compact('produtos', 'dono', 'ehDono', 'empresasLiberadas'));

        // compact('produtos') pega a variavel $produtos e envia para view
    }

    private function temAcesso(Request $request, Usuario $empresa): bool
    {
        $chave = $request->session()->get("acessos.{$empresa->id}");

        return is_string($chave) && hash_equals((string) $empresa->chave_acesso, $chave);
    }
}
