<?php

namespace App\Estoque\Dominio;

class Produto
{
    public const ESTOQUE_MINIMO_PADRAO = 10;

    public function __construct(
        private ?int $id,
        private int $usuarioId,
        private string $nome,
        private int $quantidade,
        private float $custoMedio,
        private bool $custoPendente = false,
        private float $preco = 0.0,
        private ?string $descricao = null,
        private ?int $categoriaId = null,
        private int $estoqueMinimo = self::ESTOQUE_MINIMO_PADRAO,
        private ?int $fornecedorId = null,
    ) {}

    public static function cadastrar(int $usuarioId, string $nome, float $preco, int $categoriaId, ?string $descricao, int $quantidade, float $custo, int $estoqueMinimo = self::ESTOQUE_MINIMO_PADRAO, ?int $fornecedorId = null): self
    {
        if ($quantidade < 0) {
            throw new \InvalidArgumentException('A quantidade não pode ser negativa.');
        }

        if ($custo < 0) {
            throw new \InvalidArgumentException('O custo não pode ser negativo.');
        }

        self::validarDados($nome, $preco, $estoqueMinimo);

        return new self(null, $usuarioId, $nome, $quantidade, $custo, false, $preco, $descricao, $categoriaId, $estoqueMinimo, $fornecedorId);
    }

    // Getters
    public function id(): int
    {
        return $this->id ?? throw new \LogicException('O produto ainda não foi salvo.');
    }

    public function usuarioId(): int
    {
        return $this->usuarioId;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function preco(): float
    {
        return $this->preco;
    }

    public function descricao(): ?string
    {
        return $this->descricao;
    }

    public function categoriaId(): ?int
    {
        return $this->categoriaId;
    }

    public function temCategoria(): bool
    {
        return $this->categoriaId !== null;
    }

    public function quantidade(): int
    {
        return $this->quantidade;
    }

    public function estoqueMinimo(): int
    {
        return $this->estoqueMinimo;
    }

    public function fornecedorId(): ?int
    {
        return $this->fornecedorId;
    }

    public function estoqueBaixo(): bool
    {
        return $this->quantidade > 0 && $this->quantidade < $this->estoqueMinimo;
    }

    public function custoMedio(): float
    {
        return $this->custoMedio;
    }

    public function custoPendente(): bool
    {
        return $this->custoPendente;
    }

    // A quantidade fica de fora: o estoque só muda por movimentação
    public function editar(string $nome, float $preco, int $categoriaId, ?string $descricao, int $estoqueMinimo, ?int $fornecedorId): void
    {
        self::validarDados($nome, $preco, $estoqueMinimo);

        $this->nome = $nome;
        $this->preco = $preco;
        $this->categoriaId = $categoriaId;
        $this->descricao = $descricao;
        $this->estoqueMinimo = $estoqueMinimo;
        $this->fornecedorId = $fornecedorId;
    }

    public function informarCusto(float $custo): void
    {
        if (! $this->custoPendente) {
            throw new CustoJaInformado("O custo de {$this->nome} já foi informado.");
        }

        if ($custo < 0) {
            throw new \InvalidArgumentException('O custo não pode ser negativo.');
        }

        $this->custoMedio = $custo;
        $this->custoPendente = false;
    }

    public function definirCategoria(int $categoriaId): void
    {
        if ($this->temCategoria()) {
            throw new \DomainException("{$this->nome} já tem categoria.");
        }

        $this->categoriaId = $categoriaId;
    }

    public function entrada(int $quantidade, Motivo $motivo, ?float $custoUnitario = null, ?string $observacao = null): Movimentacao
    {
        if ($quantidade <= 0) {
            throw new \InvalidArgumentException('A quantidade precisa ser maior que zero.');
        }

        $custoUnitario ??= $this->custoMedio;
        $saldoAnterior = $this->quantidade;

        $this->custoMedio = $this->calculoCustoMedio($quantidade, $custoUnitario);
        $this->quantidade = $this->quantidade + $quantidade;

        return $this->movimentacao(TipoMovimentacao::Entrada, $motivo, $quantidade, $saldoAnterior, $custoUnitario, null, $observacao);
    }

    public function saida(int $quantidade, Motivo $motivo, ?float $valorUnitario = null, ?string $observacao = null): Movimentacao
    {
        if ($quantidade <= 0) {
            throw new \InvalidArgumentException('A quantidade precisa ser maior que zero.');
        } elseif ($quantidade > $this->quantidade) {
            throw new SaldoInsuficiente("Saldo insuficiente: há apenas {$this->quantidade} unidades.");
        }

        $saldoAnterior = $this->quantidade;

        $this->quantidade = $this->quantidade - $quantidade;
        if ($this->quantidade === 0) {
            $this->custoPendente = false;
        }

        return $this->movimentacao(TipoMovimentacao::Saida, $motivo, $quantidade, $saldoAnterior, $this->custoMedio, $valorUnitario, $observacao);
    }

    public function ajustarPara(int $saldoContado, ?string $observacao = null): ?Movimentacao
    {
        if ($saldoContado < 0) {
            throw new \InvalidArgumentException('O saldo contado não pode ser negativo.');
        }

        $diferenca = $saldoContado - $this->quantidade;

        if ($diferenca > 0) {
            return $this->entrada($diferenca, Motivo::Ajuste, observacao: $observacao);
        }

        if ($diferenca < 0) {
            return $this->saida(abs($diferenca), Motivo::Ajuste, observacao: $observacao);
        }

        return null;
    }

    // O produto já foi cadastrado com a quantidade: aqui só fica registrado de onde ela veio, sem somar de novo
    public function estoqueInicial(): Movimentacao
    {
        if ($this->quantidade <= 0) {
            throw new \InvalidArgumentException('Produto sem quantidade não tem estoque inicial.');
        }

        return $this->movimentacao(TipoMovimentacao::Entrada, Motivo::EstoqueInicial, $this->quantidade, 0, $this->custoMedio, null, null);
    }

    private function calculoCustoMedio(int $quantidade, float $custoUnitario): float
    {
        $valorEmEstoque = $this->quantidade * $this->custoMedio;
        $valorDaEntrada = $quantidade * $custoUnitario;

        return ($valorEmEstoque + $valorDaEntrada) / ($quantidade + $this->quantidade);
    }

    private function movimentacao(TipoMovimentacao $tipo, Motivo $motivo, int $quantidade, int $saldoAnterior, float $custoUnitario, ?float $valorUnitario, ?string $observacao): Movimentacao
    {
        return new Movimentacao(
            $this->id(),
            $this->usuarioId,
            $this->nome,
            $tipo,
            $motivo,
            $quantidade,
            $saldoAnterior,
            $this->quantidade,
            $custoUnitario,
            $valorUnitario,
            $observacao,
        );
    }

    private static function validarDados(string $nome, float $preco, int $estoqueMinimo): void
    {
        if (trim($nome) === '') {
            throw new \InvalidArgumentException('Informe o nome do produto.');
        }

        if ($preco < 0) {
            throw new \InvalidArgumentException('O preço não pode ser negativo.');
        }

        if ($estoqueMinimo < 0) {
            throw new \InvalidArgumentException('O estoque mínimo não pode ser negativo.');
        }
    }
}
