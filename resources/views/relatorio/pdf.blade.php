<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }}</title>
    <style>
        @page { margin: 36px 40px 70px; }

        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1f2937;
        }

        .faixa {
            margin: -36px -40px 0;
            background: #15803d;
            color: #ffffff;
            padding: 28px 40px 24px;
        }

        .faixa h1 {
            margin: 0 0 6px;
            font-size: 22px;
        }

        .faixa .emissao {
            font-size: 11px;
            color: #dcfce7;
        }

        .conteudo { padding-top: 24px; }

        .cliente {
            margin-bottom: 18px;
            font-size: 12px;
        }

        .cliente strong { color: #15803d; }

        .resumo { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 22px; }

        .resumo .espaco { width: 12px; }

        .resumo .cartao {
            width: 50%;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 12px 16px;
        }

        .resumo .rotulo {
            font-size: 10px;
            color: #4b5563;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .resumo .valor {
            font-size: 22px;
            font-weight: bold;
            color: #15803d;
        }

        .lista { width: 100%; border-collapse: collapse; }

        .lista th {
            background: #1f2937;
            color: #ffffff;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 9px 14px;
            text-align: left;
        }

        .lista td {
            padding: 11px 14px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
        }

        .lista tr:nth-child(even) td { background: #f9fafb; }

        .lista .num { width: 30px; color: #9ca3af; }

        .lista .qtd { width: 120px; text-align: right; }

        .lista .qtd strong { font-size: 14px; color: #111827; }

        .observacao {
            margin-top: 22px;
            padding: 12px 14px;
            background: #fefce8;
            border-left: 3px solid #eab308;
            font-size: 11px;
        }

        .rodape {
            position: fixed;
            bottom: -50px;
            left: 0;
            right: 0;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            font-size: 9px;
            color: #6b7280;
        }
    </style>
</head>

<body>
    <div class="faixa">
        <h1>{{ $titulo }}</h1>
        <div class="emissao">Emitido em {{ $emissao }}</div>
    </div>

    <div class="rodape">
        {{ $empresa }} &middot; Quantidades conferidas em {{ $emissao }}
    </div>

    <div class="conteudo">
        @if ($cliente)
            <div class="cliente">Preparado para: <strong>{{ $cliente }}</strong></div>
        @endif

        <table class="resumo">
            <tr>
                <td class="cartao">
                    <div class="rotulo">Total de produtos</div>
                    <div class="valor">{{ $totalProdutos }}</div>
                </td>
                <td class="espaco"></td>
                <td class="cartao">
                    <div class="rotulo">Total de unidades</div>
                    <div class="valor">{{ number_format($totalUnidades, 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>

        <table class="lista">
            <thead>
                <tr>
                    <th class="num">#</th>
                    <th>Produto</th>
                    <th class="qtd">Quantidade</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($produtos as $produto)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td>{{ $produto->nome }}</td>
                        <td class="qtd"><strong>{{ number_format($produto->quantidade, 0, ',', '.') }}</strong> un.</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($observacao)
            <div class="observacao">{!! nl2br(e($observacao)) !!}</div>
        @endif
    </div>
</body>

</html>
