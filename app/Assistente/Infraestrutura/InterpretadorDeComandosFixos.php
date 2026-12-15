<?php

namespace App\Assistente\Infraestrutura;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\Comandos\Ajuste;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\Comandos\Exclusao;
use App\Assistente\Dominio\Comandos\Saida;
use App\Assistente\Dominio\MensagemNaoEntendida;
use App\Assistente\Dominio\Portas\InterpretadorDeMensagem;

// Entende frases num formato combinado, sem IA. Outro adapter (com IA) pode tomar o lugar deste
final class InterpretadorDeComandosFixos implements InterpretadorDeMensagem
{
    public const AJUDA = "Você pode usar:\n"
        ."• entrada 20 areia a 6,50\n"
        ."• saida 5 cimento a 42\n"
        ."• ajustar areia para 30\n"
        ."• cadastrar Areia fina, preço 10, custo 6,50, 8 unidades, categoria Material\n"
        .'• excluir Areia fina';

    private const QUANTIDADE = '(\d{1,7})\s+(?:(?:un\.?|unidades?)\s+)?(?:de\s+)?';

    private const VALOR = '(?:\s+(?:a|por)\s+(?:r\$\s*)?([\d.,]+))?';

    private const ENTRADA = '/^(?:entrada|adicionar|adiciona|somar|soma)\s+'.self::QUANTIDADE.'(.+?)'.self::VALOR.'$/iu';

    private const SAIDA = '/^(?:sa[ií]da|retirar|retira|remover|remove|vender|vendi)\s+'.self::QUANTIDADE.'(.+?)'.self::VALOR.'$/iu';

    private const AJUSTE = '/^(?:ajustar|ajusta)\s+(?:o\s+estoque\s+de\s+)?(.+?)\s+para\s+(\d{1,7})(?:\s+(?:un\.?|unidades?))?$/iu';

    private const EXCLUSAO = '/^(?:excluir|exclui|apagar|apaga|deletar)\s+(?:o\s+produto\s+)?(.+)$/iu';

    private const CADASTRO = '/^(?:cadastrar|cadastra|criar|cria)\s+(?:o\s+produto\s+)?(.+)$/iu';

    public function interpretar(string $mensagem): Comando
    {
        $mensagem = rtrim(trim(preg_replace('/\s+/u', ' ', $mensagem)), '.');

        if (preg_match('/^(ajuda|\?)$/iu', $mensagem)) {
            throw new MensagemNaoEntendida(self::AJUDA);
        }

        if (preg_match(self::ENTRADA, $mensagem, $partes)) {
            return new Entrada($partes[2], (int) $partes[1], $this->valorOuNulo($partes[3] ?? ''));
        }

        if (preg_match(self::SAIDA, $mensagem, $partes)) {
            return new Saida($partes[2], (int) $partes[1], $this->valorOuNulo($partes[3] ?? ''));
        }

        if (preg_match(self::AJUSTE, $mensagem, $partes)) {
            return new Ajuste($partes[1], (int) $partes[2]);
        }

        if (preg_match(self::EXCLUSAO, $mensagem, $partes)) {
            return new Exclusao($partes[1]);
        }

        if (preg_match(self::CADASTRO, $mensagem, $partes)) {
            return $this->cadastro($partes[1]);
        }

        throw new MensagemNaoEntendida("Não entendi. ".self::AJUDA);
    }

    // "Areia fina, preço 10, custo 6,50, 8 unidades, categoria Material".
    // Separa por vírgula seguida de espaço, para não cortar valores como 6,50
    private function cadastro(string $texto): Cadastro
    {
        $pedacos = preg_split('/\s*;\s*|,\s+/u', $texto);
        $nome = array_shift($pedacos);
        $campos = [];

        foreach ($pedacos as $pedaco) {
            match (true) {
                (bool) preg_match('/^pre[çc]o\s+(?:r\$\s*)?([\d.,]+)$/iu', $pedaco, $valor) => $campos['preco'] = $this->valor($valor[1]),
                (bool) preg_match('/^custo\s+(?:r\$\s*)?([\d.,]+)$/iu', $pedaco, $valor) => $campos['custo'] = $this->valor($valor[1]),
                (bool) preg_match('/^(\d{1,7})\s+(?:un\.?|unidades?)$/iu', $pedaco, $valor),
                (bool) preg_match('/^quantidade\s+(\d{1,7})$/iu', $pedaco, $valor) => $campos['quantidade'] = (int) $valor[1],
                (bool) preg_match('/^categoria\s+(.+)$/iu', $pedaco, $valor) => $campos['categoria'] = $valor[1],
                default => throw new MensagemNaoEntendida("Não entendi a parte \"{$pedaco}\" do cadastro. Exemplo: cadastrar Areia fina, preço 10, custo 6,50, 8 unidades, categoria Material"),
            };
        }

        $obrigatorios = ['preco' => 'preço', 'custo' => 'custo', 'categoria' => 'categoria'];
        $faltando = array_values(array_diff_key($obrigatorios, $campos));

        if ($faltando !== []) {
            throw new MensagemNaoEntendida('Para cadastrar, falta informar: '.implode(', ', $faltando).'. Exemplo: cadastrar Areia fina, preço 10, custo 6,50, 8 unidades, categoria Material');
        }

        return new Cadastro($nome, $campos['preco'], $campos['custo'], $campos['categoria'], $campos['quantidade'] ?? 0);
    }

    private function valorOuNulo(string $texto): ?float
    {
        return $texto === '' ? null : $this->valor($texto);
    }

    // Formato brasileiro: "1.500,90" -> 1500.9, "6,50" -> 6.5, "1.500" -> 1500
    private function valor(string $texto): float
    {
        $numero = $texto;

        if (str_contains($numero, ',')) {
            $numero = str_replace(['.', ','], ['', '.'], $numero);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $numero)) {
            $numero = str_replace('.', '', $numero);
        }

        if (! is_numeric($numero)) {
            throw new MensagemNaoEntendida("\"{$texto}\" não parece um valor em reais. Use, por exemplo, 6,50.");
        }

        return (float) $numero;
    }
}
