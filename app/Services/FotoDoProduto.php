<?php

namespace App\Services;

use App\Models\Produto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// A foto fica fora do domínio: é arquivo, não regra de estoque
class FotoDoProduto
{
    private const PASTA = 'produtos';

    public function trocar(Produto $produto, UploadedFile $arquivo): void
    {
        $fotoAntiga = $produto->foto;

        $produto->foto = $arquivo->store(self::PASTA, 'public');
        $produto->save();

        $this->apagarArquivo($fotoAntiga);
    }

    public function remover(Produto $produto): void
    {
        $this->apagarArquivo($produto->foto);

        $produto->foto = null;
        $produto->save();
    }

    private function apagarArquivo(?string $caminho): void
    {
        if ($caminho) {
            Storage::disk('public')->delete($caminho);
        }
    }
}
