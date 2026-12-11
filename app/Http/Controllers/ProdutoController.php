<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produto;
use App\Models\Usuario;
use App\Services\MovimentacaoEstoque;
use Illuminate\Support\Facades\DB;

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

    public function store(Request $request, MovimentacaoEstoque $movimentacao)
    {
        $validated = $this->validarProduto($request);

        $quantidade = $validated['quantidade'];
        unset($validated['quantidade']);

        $produto = DB::transaction(function () use ($request, $validated, $quantidade, $movimentacao){
            $produto = $request->user()->produtos()->create($validated);

            if($quantidade > 0){
                $movimentacao->entrada($produto, $quantidade, 'estoque_inicial');
            }

            return $produto;
        });

        if($request->input('acao') === 'salvar_e_novo'){
            return redirect('/produtos/create')
                ->with('msg', "\"{$produto->nome}\" cadastrado! Cadastre o próximo.");
        }

        return redirect('/produtos')->with('msg', 'Produto cadastrado com sucesso!');
    }

    // Abre o formulario de edição ja preenchido com os dados atuais do produto
    public function edit(Request $request, int $id)
    {
        //Procura o produto pelo ID, mas so entre os produtos do usuario logado
        //Se for de outro usuario (ou nao existir) retorna uma pagina de erro 404
        $produto = $request->user()->produtos()->findOrFail($id);

        return view('produtos.edit', compact('produto'));
    }

    public function update(Request $request, int $id)
    {
        //Busca antes de validar: se o produto nao for do usuario, nem chega a validar
        $produto = $request->user()->produtos()->findOrFail($id);

        $validated = $this->validarProduto($request);

        //So chega aqui se tudo passou na validação.
        //Se der erro, o Laravel volta para o formulario e o produto continua como estava no banco
        $produto->update($validated);

        return redirect('/produtos')->with('msg', "\"{$produto->nome}\" foi alterado com sucesso!");
    }

    // Exclui o produto de vez. A confirmação ("Sim, excluir") acontece antes, no aviso da tela
    public function destroy(Request $request, int $id)
    {
        //Mesma regra do edit/update: so acha o produto se ele for do usuario logado
        //Produto de outro usuario (ou que nao existe) retorna 404 e nada é apagado
        $produto = $request->user()->produtos()->findOrFail($id);

        $produto->delete();

        //O objeto continua na memoria depois do delete, então ainda da para usar o nome na mensagem
        return redirect('/produtos')->with('msg', "\"{$produto->nome}\" foi excluído permanentemente.");
    }

    // Regras usadas no cadastro (store) e na edição (update), assim as duas ficam sempre iguais
    private function validarProduto(Request $request): array
    {
        //O formulario manda o preço no formato brasileiro (ex: "1.500,90"), o banco precisa de "1500.90"
        $request->merge(['preco' => $this->precoParaNumero($request->input('preco'))]);

        return $request->validate(
            [
                'nome' => 'required|string|max:255',
                'preco' => 'required|numeric|min:0',
                'descricao' => 'nullable|string',
                'quantidade' => 'required|integer|min:0',
            ],
            [
                //Isso aqui é para as mensagens de erro do formulario terem uma especificação
                'nome.required' => 'Informe o nome do produto.',
                'nome.max' => 'O nome pode ter no máximo 255 caracteres.',

                'preco.required' => 'Informe o preço.',
                'preco.numeric' => 'O preço precisa ser um valor válido (ex: 10,50).',
                'preco.min' => 'O preço não pode ser negativo.',

                'quantidade.required' => 'Informe a quantidade.',
                'quantidade.integer' => 'A quantidade precisa ser um número inteiro.',
                'quantidade.min' => 'A quantidade não pode ser negativa.',
            ]
        );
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

        // O slider de preço vai de 0 até o produto mais caro desse estoque.
        // Slider no final = "sem limite": so filtra quando o valor escolhido fica ABAIXO do teto.
        // (antes o slider parava em 5000 e escondia os produtos mais caros mesmo sem mexer nele)
        $precoTeto = $this->precoTeto($dono);
        $precoMax = $request->input('preco_max');
        $filtrandoPreco = is_numeric($precoMax) && $precoMax < $precoTeto;

        if ($filtrandoPreco) {
            $query->where('preco', '<=', $precoMax);
        }

        // Ordenação escolhida no select "Ordenar por" (padrao: mais recentes).
        // Filtrando por preço, o padrao passa a ser do menor para o maior preço.
        $ordem = $request->input('ordem', 'recentes');

        if ($filtrandoPreco && $ordem === 'recentes') {
            $ordem = 'menor_preco';
        }

        match ($ordem) {
            'menor_preco' => $query->orderBy('preco'),
            'nome' => $query->orderBy('nome'),
            default => $query->latest(),
        };

        $produtos = $query->get();

        // Empresas que o usuario ja desbloqueou nessa sessão (com a chave ainda valida)
        $empresasLiberadas = Usuario::whereIn('id', array_keys($request->session()->get('acessos', [])))
            ->get()
            ->filter(fn (Usuario $empresa) => $this->temAcesso($request, $empresa));

        // Posição do slider na tela: o valor filtrado, ou o final dele (sem limite)
        $precoSlider = $filtrandoPreco ? $precoMax : $precoTeto;

        return view('produtos.index', compact(
            'produtos', 'dono', 'ehDono', 'empresasLiberadas', 'precoTeto', 'precoSlider', 'ordem'
        ));

        // compact('produtos') pega a variavel $produtos e envia para view
    }

    // Converte o preço do formato brasileiro para o formato do banco
    //   "1.500,90" -> "1500.90"   "10,5" -> "10.5"   "1.500" -> "1500"   "10" -> "10"
    // Se vier algo que nao é numero, devolve como veio e a validação (numeric) acusa o erro
    private function precoParaNumero(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        $valor = str_replace(['R$', ' '], '', $valor);

        if (str_contains($valor, ',')) {
            // Tem virgula: os pontos sao de milhar e a virgula separa os centavos
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $valor)) {
            // So pontos de milhar, sem centavos (ex: 1.500)
            $valor = str_replace('.', '', $valor);
        }

        return $valor;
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
