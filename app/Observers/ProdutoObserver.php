<?php

namespace App\Observers;

use App\Models\HistoricoProduto;
use App\Models\Produto;

// O Observer "escuta" o model Produto: toda vez que um produto é cadastrado, editado ou excluído,
// o Laravel chama o metodo com o mesmo nome do evento aqui. Assim o historico é gravado sozinho,
// sem o controller precisar lembrar de fazer isso.
class ProdutoObserver
{
    public function created(Produto $produto): void
    {
        $this->registrar($produto, 'cadastrado', antes: null, depois: $this->campos($produto));
    }

    public function updated(Produto $produto): void
    {
        // getChanges() = campos que realmente mudaram nesse save (ignora updated_at e o que nao é do produto)
        $mudou = array_intersect_key($produto->getChanges(), HistoricoProduto::CAMPOS);

        // Salvou sem mudar nada? Nao tem o que registrar
        if (empty($mudou)) {
            return;
        }

        $antes = [];
        $depois = [];

        foreach (array_keys($mudou) as $campo) {
            $antes[$campo] = $produto->getOriginal($campo); // valor de antes do save
            $depois[$campo] = $produto->{$campo};           // valor novo
        }

        $this->registrar($produto, 'editado', $antes, $depois);
    }

    // Roda nas duas exclusões: quando vai para a lixeira e quando é apagado de vez
    public function deleted(Produto $produto): void
    {
        $acao = $produto->isForceDeleting() ? 'excluido_definitivo' : 'excluido';

        $this->registrar($produto, $acao, antes: $this->campos($produto), depois: null);
    }

    public function restored(Produto $produto): void
    {
        $this->registrar($produto, 'restaurado', antes: null, depois: $this->campos($produto));
    }

    private function registrar(Produto $produto, string $acao, ?array $antes, ?array $depois): void
    {
        // Produto sem dono (ex: criado pelo seeder) nao tem historico de ninguem para entrar
        if (! $produto->usuario_id) {
            return;
        }

        $registro = new HistoricoProduto([
            'produto_id' => $produto->id,
            'produto_nome' => $produto->nome,
            'acao' => $acao,
            'antes' => $antes,
            'depois' => $depois,
        ]);

        // O dono do historico é o dono do produto (fica fora do fillable para ninguem trocar pelo formulario)
        $registro->usuario_id = $produto->usuario_id;
        $registro->save();
    }

    // Especificações do produto que vao para o historico
    private function campos(Produto $produto): array
    {
        return $produto->only(array_keys(HistoricoProduto::CAMPOS));
    }
}
