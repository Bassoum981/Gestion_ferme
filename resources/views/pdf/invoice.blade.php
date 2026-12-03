{{-- Facture PDF (dompdf) : CSS en ligne, police DejaVu Sans (accents, espaces insécables). --}}
@php($fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA')
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Facture {{ $sale->number }}</title>
    <style>
        @page { margin: 28px 36px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1c2a1c; }
        h1 { font-size: 20px; margin: 0; color: #101D10; }
        .muted { color: #6b7a6b; }
        .head td { vertical-align: top; }
        table { width: 100%; border-collapse: collapse; }
        .lines th { text-align: left; border-bottom: 2px solid #BC8E36; padding: 6px 4px; font-size: 10px; text-transform: uppercase; color: #6b7a6b; }
        .lines td { border-bottom: 1px solid #e5e9e2; padding: 6px 4px; }
        .num { text-align: right; white-space: nowrap; }
        .totals td { padding: 3px 4px; }
        .total { font-size: 13px; font-weight: bold; border-top: 2px solid #101D10; }
        .cancelled { color: #b91c1c; font-size: 16px; font-weight: bold; border: 2px solid #b91c1c; padding: 6px 10px; display: inline-block; }
        .footer { margin-top: 30px; font-size: 9px; text-align: center; color: #6b7a6b; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td style="width: 60%">
                @if ($logo)<img src="{{ $logo }}" alt="" style="height: 70px; margin-bottom: 6px;"><br>@endif
                <strong style="font-size: 14px;">{{ $farm->farm_name }}</strong><br>
                @if ($farm->address){{ $farm->address }}<br>@endif
                @if ($farm->phone)Tél. {{ $farm->phone }}<br>@endif
                @if ($farm->email){{ $farm->email }}<br>@endif
                @if ($farm->tax_id)NIF : {{ $farm->tax_id }}<br>@endif
                @if ($farm->trade_register)RCCM : {{ $farm->trade_register }}@endif
            </td>
            <td style="width: 40%; text-align: right;">
                <h1>FACTURE</h1>
                <p><strong>{{ $sale->number }}</strong><br>
                <span class="muted">Date : {{ $sale->date->format('d/m/Y') }}</span></p>
                <p><strong>{{ $sale->customer?->name ?? 'Client comptoir' }}</strong><br>
                @if ($sale->customer?->phone){{ $sale->customer->phone }}<br>@endif
                @if ($sale->customer?->address){{ $sale->customer->address }}@endif</p>
            </td>
        </tr>
    </table>

    @if ($sale->status === \App\Enums\SaleStatus::Cancelled)
        <p class="cancelled">ANNULÉE le {{ $sale->cancelled_at?->format('d/m/Y') }}</p>
    @endif

    <table class="lines" style="margin-top: 18px;">
        <thead>
            <tr><th>Désignation</th><th class="num">Quantité</th><th class="num">Prix unitaire</th><th class="num">Montant</th></tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->label }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ $fcfa($item->unit_price) }}</td>
                    <td class="num">{{ $fcfa($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="width: 45%; margin: 12px 0 0 auto;">
        <tr><td>Sous-total</td><td class="num">{{ $fcfa($sale->subtotal_amount) }}</td></tr>
        @if ($sale->discount_amount > 0)
            <tr><td>Remise</td><td class="num">− {{ $fcfa($sale->discount_amount) }}</td></tr>
        @endif
        <tr class="total"><td>Total</td><td class="num">{{ $fcfa($sale->total_amount) }}</td></tr>
        <tr><td>Déjà payé</td><td class="num">{{ $fcfa($sale->paid_amount) }}</td></tr>
        <tr><td><strong>Reste à payer</strong></td><td class="num"><strong>{{ $fcfa($sale->remainingAmount()) }}</strong></td></tr>
    </table>

    @if ($sale->payments->isNotEmpty())
        <p class="muted" style="margin-top: 16px;">Paiements :
            @foreach ($sale->payments as $payment)
                {{ $payment->date->format('d/m/Y') }} — {{ $payment->method->label() }} — {{ $fcfa($payment->amount) }}@if (! $loop->last) ; @endif
            @endforeach
        </p>
    @endif

    <p class="footer">{{ $farm->invoice_footer ?? 'Merci pour votre confiance.' }}</p>
</body>
</html>
