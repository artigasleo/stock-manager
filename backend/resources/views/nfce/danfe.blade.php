<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DANFE NFC-e {{ str_pad($nfce->numero, 9, '0', STR_PAD_LEFT) }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            width: 300px;
            margin: 0 auto;
            padding: 10px;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .small { font-size: 10px; }
        hr { border: none; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 1px 0; vertical-align: top; }
        .chave { word-break: break-all; letter-spacing: 1px; }
        .qrcode { margin: 10px 0; }
        .qrcode svg { width: 160px; height: 160px; }
        .print-bar {
            text-align: center;
            margin-bottom: 12px;
        }
        .print-bar button {
            font-family: inherit;
            font-size: 13px;
            padding: 6px 16px;
            cursor: pointer;
        }
        @media print {
            .print-bar { display: none; }
            body { width: auto; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="print-bar">
        <button type="button" onclick="window.print()">Imprimir</button>
    </div>

    @if ($nfce->environment === 'homologacao')
        <p class="center bold">EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO<br>SEM VALOR FISCAL</p>
        <hr>
    @endif

    @php
        $cnpj = preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $emitente['cnpj']);
        $chaveGrupos = implode(' ', str_split($nfce->chave_acesso, 4));
        $consultaBase = $nfce->qrcode_url ? strtok($nfce->qrcode_url, '?') : null;
        $grossTotal = $sale->items->sum(fn ($item) => $item->quantity * $item->unit_price);
        $descontoTotal = round($grossTotal - $sale->total, 2);
        $autorizadoEm = $nfce->autorizado_em ?? $nfce->updated_at;
    @endphp

    <div class="center">
        <p class="bold">{{ $emitente['razao_social'] }}</p>
        <p class="small">
            {{ $emitente['endereco']['logradouro'] }}, {{ $emitente['endereco']['numero'] }} - {{ $emitente['endereco']['bairro'] }}<br>
            {{ $emitente['endereco']['municipio'] }}/{{ $emitente['endereco']['uf'] }} - CEP {{ $emitente['endereco']['cep'] }}<br>
            CNPJ: {{ $cnpj }} IE: {{ $emitente['ie'] }}
        </p>
    </div>

    <hr>

    <p class="center bold small">
        DANFE NFC-e - Documento Auxiliar da Nota Fiscal<br>de Consumidor Eletrônica
    </p>
    <p class="center small">Não permite aproveitamento de crédito de ICMS</p>

    <hr>

    <table class="small">
        <thead>
            <tr>
                <th class="bold">Item</th>
                <th class="bold">Qtd</th>
                <th class="bold right">Vl Unit</th>
                <th class="bold right">Vl Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                @php
                    $itemGross = round($item->quantity * $item->unit_price, 2);
                    $itemTotal = round($itemGross * (1 - $item->discount_percent / 100), 2);
                @endphp
                <tr>
                    <td colspan="4">{{ $item->product?->name ?? 'Produto removido' }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>{{ $item->quantity }}</td>
                    <td class="right">{{ number_format($item->unit_price, 2, ',', '.') }}</td>
                    <td class="right">{{ number_format($itemTotal, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <hr>

    <table class="small">
        <tr>
            <td>Qtd. total de itens</td>
            <td class="right">{{ $sale->items->count() }}</td>
        </tr>
        <tr>
            <td>Valor total R$</td>
            <td class="right">{{ number_format($grossTotal, 2, ',', '.') }}</td>
        </tr>
        @if ($descontoTotal > 0)
            <tr>
                <td>Desconto R$</td>
                <td class="right">{{ number_format($descontoTotal, 2, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="bold">
            <td>Valor a pagar R$</td>
            <td class="right">{{ number_format($sale->total, 2, ',', '.') }}</td>
        </tr>
    </table>

    <hr>

    <table class="small">
        <thead>
            <tr>
                <th class="bold">Forma de pagamento</th>
                <th class="bold right">Valor pago</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->payments as $payment)
                <tr>
                    <td>{{ $paymentLabels[$payment->payment_method] ?? $payment->payment_method }}</td>
                    <td class="right">{{ number_format($payment->amount, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <hr>

    <p class="small">
        @if ($sale->customer)
            CONSUMIDOR: {{ $sale->customer->document }} {{ $sale->customer->name }}
        @else
            CONSUMIDOR NÃO IDENTIFICADO
        @endif
    </p>

    <hr>

    <p class="center small">
        NFC-e nº {{ str_pad($nfce->numero, 9, '0', STR_PAD_LEFT) }} Série {{ str_pad($nfce->serie, 3, '0', STR_PAD_LEFT) }}<br>
        Emissão: {{ $sale->created_at->format('d/m/Y H:i:s') }}
    </p>

    <div class="center qrcode">
        {!! $qrCodeSvg !!}
    </div>

    <p class="center small">
        Consulte pela Chave de Acesso em<br>
        @if ($consultaBase)
            {{ $consultaBase }}
        @endif
    </p>

    <p class="center small chave">{{ $chaveGrupos }}</p>

    <hr>

    <p class="center small">
        Protocolo de autorização: {{ $nfce->protocolo_autorizacao }}<br>
        {{ $autorizadoEm->format('d/m/Y H:i:s') }}
    </p>
</body>
</html>
