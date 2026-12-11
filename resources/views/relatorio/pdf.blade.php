<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }}</title>
    <style>
        @page { margin: 44px 56px 60px; }

        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.45;
            color: #2b2b2b;
        }

        .serif { font-family: 'DejaVu Serif', serif; }

        .cabecalho { width: 100%; border-collapse: collapse; }

        .cabecalho td { vertical-align: bottom; padding: 0; }

        .empresa {
            font-size: 20px;
            color: #1c3d2e;
        }

        .documento {
            margin-top: 2px;
            font-size: 10px;
            color: #7a7a7a;
        }

        .dados { text-align: right; font-size: 9.5px; color: #5c5c5c; }

        .dados strong { color: #2b2b2b; font-weight: normal; }

        .linha-grossa { height: 2px; background: #1c3d2e; margin: 14px 0 0; }

        .linha-fina { height: 1px; background: #1c3d2e; margin: 2px 0 18px; }

        .destinatario { margin-bottom: 14px; font-size: 9.5px; color: #7a7a7a; }

        .destinatario .nome { font-size: 13px; color: #2b2b2b; }

        .lista { width: 100%; border-collapse: collapse; }

        .lista tr { page-break-inside: avoid; }

        .lista th {
            font-size: 9px;
            font-weight: normal;
            color: #7a7a7a;
            text-align: left;
            padding: 0 0 6px;
            border-bottom: 1px solid #2b2b2b;
        }

        .lista td {
            padding: 3px 0;
            border-bottom: 1px solid #e4e2dc;
            font-size: 10px;
            line-height: 1.35;
        }

        .lista .item { width: 34px; color: #a3a3a3; }

        .lista .qtd { width: 110px; text-align: right; }

        .lista .unidade { color: #8a8a8a; font-size: 9px; }

        .lista tfoot td {
            border-bottom: none;
            border-top: 1px solid #2b2b2b;
            padding-top: 8px;
            font-size: 10px;
        }

        .lista tfoot .total { font-size: 13px; color: #1c3d2e; }

        .observacao {
            margin-top: 28px;
            font-size: 9.5px;
            color: #5c5c5c;
        }

        .observacao .rotulo { font-size: 9px; color: #7a7a7a; margin-bottom: 3px; }

        .rodape {
            position: fixed;
            bottom: -36px;
            left: 0;
            right: 0;
            font-size: 8px;
            color: #9a9a9a;
        }

    </style>
</head>

<body>
    <div class="rodape">
        {{ $empresa }} &middot; {{ $titulo }} &middot; {{ $emissao->format('d/m/Y H:i') }}
    </div>

    <table class="cabecalho">
        <tr>
            <td>
                <div class="empresa serif">{{ $empresa }}</div>
                <div class="documento">{{ $titulo }}</div>
            </td>
            <td class="dados">
                Emitido em <strong>{{ $emissao->translatedFormat('j \d\e F \d\e Y') }}</strong>, às {{ $emissao->format('H:i') }}<br>
                <strong>{{ $totalProdutos }}</strong> {{ $totalProdutos === 1 ? 'produto' : 'produtos' }}
                &middot;
                <strong>{{ number_format($totalUnidades, 0, ',', '.') }}</strong> {{ $totalUnidades === 1 ? 'unidade' : 'unidades' }}
            </td>
        </tr>
    </table>

    <div class="linha-grossa"></div>
    <div class="linha-fina"></div>

    @if ($cliente)
        <div class="destinatario">Preparado para <span class="nome serif">{{ $cliente }}</span></div>
    @endif

    <table class="lista">
        <thead>
            <tr>
                <th class="item">Item</th>
                <th>Produto</th>
                <th class="qtd">Em estoque</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($produtos as $produto)
                <tr>
                    <td class="item">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                    <td>{{ $produto->nome }}</td>
                    <td class="qtd">
                        {{ number_format($produto->quantidade, 0, ',', '.') }}
                        <span class="unidade">{{ $produto->quantidade === 1 ? 'unidade' : 'unidades' }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td></td>
                <td>Total &middot; {{ $totalProdutos }} {{ $totalProdutos === 1 ? 'produto' : 'produtos' }}</td>
                <td class="qtd">
                    <span class="total serif">{{ number_format($totalUnidades, 0, ',', '.') }}</span>
                    <span class="unidade">{{ $totalUnidades === 1 ? 'unidade' : 'unidades' }}</span>
                </td>
            </tr>
        </tfoot>
    </table>

    @if ($observacao)
        <div class="observacao">
            <div class="rotulo">Observação</div>
            {!! nl2br(e($observacao)) !!}
        </div>
    @endif
</body>

</html>
