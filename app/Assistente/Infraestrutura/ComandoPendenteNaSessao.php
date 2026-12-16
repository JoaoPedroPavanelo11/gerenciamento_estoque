<?php

namespace App\Assistente\Infraestrutura;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\Comandos\Ajuste;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Edicao;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\Comandos\Exclusao;
use App\Assistente\Dominio\Comandos\Saida;
use App\Assistente\Dominio\Portas\ComandoPendente;
use Illuminate\Contracts\Session\Session;

// A sessão guarda os dados em JSON, então o comando vira um array com o tipo.
// Só os tipos desta lista são recriados ao ler de volta
final class ComandoPendenteNaSessao implements ComandoPendente
{
    private const CHAVE = 'assistente.comando_pendente';

    private const TIPOS = [
        'entrada' => Entrada::class,
        'saida' => Saida::class,
        'ajuste' => Ajuste::class,
        'cadastro' => Cadastro::class,
        'edicao' => Edicao::class,
        'exclusao' => Exclusao::class,
    ];

    public function __construct(
        private Session $sessao,
    ) {}

    public function guardar(Comando $comando): void
    {
        $this->sessao->put(self::CHAVE, [
            'tipo' => array_search($comando::class, self::TIPOS, true),
            'dados' => get_object_vars($comando),
        ]);
    }

    public function pegar(): ?Comando
    {
        $guardado = $this->sessao->get(self::CHAVE);
        $classe = self::TIPOS[$guardado['tipo'] ?? ''] ?? null;

        if ($classe === null) {
            return null;
        }

        // Os campos não batem quando o comando foi guardado por uma versão antiga do assistente
        try {
            return new $classe(...$guardado['dados']);
        } catch (\Error) {
            return null;
        }
    }

    public function descartar(): void
    {
        $this->sessao->forget(self::CHAVE);
    }
}
