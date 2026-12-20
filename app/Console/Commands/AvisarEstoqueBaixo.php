<?php

namespace App\Console\Commands;

use App\Mail\AvisoEstoqueBaixo;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class AvisarEstoqueBaixo extends Command
{
    protected $signature = 'estoque:avisar-estoque-baixo';

    protected $description = 'Manda um e-mail para cada empresa com os produtos que precisam de reposição';

    public function handle(): int
    {
        $avisados = 0;

        // "Abaixo do mínimo" pega os dois casos: estoque baixo e esgotado.
        // chunkById busca as empresas de 100 em 100 para não carregar todas na memória
        Usuario::whereHas('produtos', fn ($produtos) => $produtos->whereColumn('quantidade', '<', 'estoque_minimo'))
            ->chunkById(100, function ($usuarios) use (&$avisados) {
                foreach ($usuarios as $usuario) {
                    $acabando = $usuario->produtos()->estoqueBaixo()->orderBy('quantidade')->orderBy('nome')->get();
                    $esgotados = $usuario->produtos()->where('quantidade', 0)->where('estoque_minimo', '>', 0)->orderBy('nome')->get();

                    Mail::to($usuario->email)->send(new AvisoEstoqueBaixo($usuario->nome, $acabando, $esgotados));
                    $avisados++;
                }
            });

        $this->info("Aviso enviado para {$avisados} ".($avisados === 1 ? 'empresa.' : 'empresas.'));

        return self::SUCCESS;
    }
}
