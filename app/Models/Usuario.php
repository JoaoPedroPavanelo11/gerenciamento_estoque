<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Override;

#[Hidden(['password', 'remember_token', 'chave_acesso'])]
class Usuario extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'usuarios';

    protected $fillable = [
        'nome',
        'email',
        'password',
        'telefone',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'password' => 'hashed',
        ];
    }

    // Todo usuario novo ja nasce com uma chave de acesso
    protected static function booted(): void
    {
        static::creating(function (Usuario $usuario) {
            $usuario->chave_acesso ??= self::gerarChaveAcesso();
        });
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class);
    }

    // Historico de cadastro, edição e exclusão dos produtos desse usuario
    public function historicoProdutos(): HasMany
    {
        return $this->hasMany(HistoricoProduto::class);
    }

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(Movimentacao::class);
    }

    public function relatorios(): HasMany
    {
        return $this->hasMany(Relatorio::class);
    }

    public function fornecedores(): HasMany
    {
        return $this->hasMany(Fornecedor::class);
    }

    // Gera uma chave no formato ABCDE-FGH23 (sem 0, O, 1 e I para ninguem confundir na hora de digitar)
    public static function gerarChaveAcesso(): string
    {
        $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $chave = '';
            for ($i = 0; $i < 10; $i++) {
                $chave .= $letras[random_int(0, strlen($letras) - 1)];
            }
            $chave = substr($chave, 0, 5).'-'.substr($chave, 5);
        } while (self::where('chave_acesso', $chave)->exists());

        return $chave;
    }

    public function trocarChaveAcesso(): void
    {
        $this->chave_acesso = self::gerarChaveAcesso();
        $this->save();
    }
}
