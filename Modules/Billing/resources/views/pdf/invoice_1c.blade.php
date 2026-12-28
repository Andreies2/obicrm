<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Счет на оплату № {{ $invoice->number }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #000; line-height: 1.35; }
        table { width: 100%; border-collapse: collapse; }
        .bank-table td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
        .items-table th, .items-table td { border: 1px solid #000; padding: 4px 6px; }
        .items-table th { background: #f3f4f6; font-weight: bold; text-align: center; }
        .title { font-size: 14px; font-weight: bold; border-bottom: 2px solid #000; padding-bottom: 4px; margin: 14px 0 10px; }
        .parties td { padding: 3px 0; vertical-align: top; }
        .right { text-align: right; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .sign-box { position: relative; margin-top: 24px; }
        .stamp { position: absolute; left: 190px; top: -18px; width: 115px; opacity: 0.9; }
        .signature { position: absolute; left: 140px; top: -8px; width: 95px; }
    </style>
</head>
<body>
    @php
        $seller = $invoice->ownCompany;
        $buyer = $invoice->company;
        $rub = (int) floor((float) $invoice->total_amount);
        $kop = str_pad((string) round(((float) $invoice->total_amount - $rub) * 100), 2, '0', STR_PAD_LEFT);
        $amountWords = class_exists(\morphos\Russian\MoneySpeller::class)
            ? \morphos\Russian\MoneySpeller::spell((float) $invoice->total_amount, \morphos\Currency::RUBLE, \morphos\Russian\MoneySpeller::SHORT_FORMAT)
            : "{$rub} руб. {$kop} коп.";
        $amountWords = mb_strtoupper(mb_substr($amountWords, 0, 1)) . mb_substr($amountWords, 1);
    @endphp

    <table class="bank-table">
        <tr>
            <td colspan="2" rowspan="2" style="width: 58%;">
                {{ $seller->bank_name }}<br>
                <span style="font-size: 8px; color: #555;">Банк получателя</span>
            </td>
            <td style="width: 10%;">БИК</td>
            <td style="width: 32%;">{{ $seller->bik }}</td>
        </tr>
        <tr>
            <td>Сч. №</td>
            <td>{{ $seller->correspondent_account }}</td>
        </tr>
        <tr>
            <td style="width: 29%;">ИНН {{ $seller->inn }}</td>
            <td style="width: 29%;">КПП {{ $seller->kpp ?: '—' }}</td>
            <td rowspan="2">Сч. №</td>
            <td rowspan="2">{{ $seller->checking_account }}</td>
        </tr>
        <tr>
            <td colspan="2">
                {{ $seller->full_name ?: $seller->name }}<br>
                <span style="font-size: 8px; color: #555;">Получатель</span>
            </td>
        </tr>
    </table>

    <div class="title">
        Счет на оплату № {{ $invoice->number }} от {{ $invoice->issued_at->format('d.m.Y') }} г.
    </div>

    <table class="parties" style="margin-bottom: 10px;">
        <tr>
            <td style="width: 14%;">Поставщик:</td>
            <td class="bold">
                {{ $seller->full_name ?: $seller->name }}, ИНН {{ $seller->inn }}{{ $seller->kpp ? ', КПП ' . $seller->kpp : '' }}{{ $seller->legal_address ? ', ' . $seller->legal_address : '' }}
            </td>
        </tr>
        <tr>
            <td>Покупатель:</td>
            <td class="bold">
                {{ $buyer->full_name ?: $buyer->name }}{{ $buyer->inn ? ', ИНН ' . $buyer->inn : '' }}{{ $buyer->kpp ? ', КПП ' . $buyer->kpp : '' }}{{ $buyer->legal_address ? ', ' . $buyer->legal_address : '' }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">№</th>
                <th style="width: 51%;">Товары (работы, услуги)</th>
                <th style="width: 10%;">Кол-во</th>
                <th style="width: 8%;">Ед.</th>
                <th style="width: 13%;">Цена</th>
                <th style="width: 13%;">Сумма</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ $item->name }}</td>
                    <td class="right">{{ number_format((float) $item->quantity, 2, ',', ' ') }}</td>
                    <td class="center">{{ $item->unit }}</td>
                    <td class="right">{{ number_format((float) $item->price, 2, ',', ' ') }}</td>
                    <td class="right">{{ number_format((float) $item->total, 2, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top: 8px;">
        <tr>
            <td class="right bold" style="width: 87%;">Итого:</td>
            <td class="right bold" style="width: 13%;">{{ number_format((float) $invoice->total_amount, 2, ',', ' ') }}</td>
        </tr>
        <tr>
            <td class="right bold">
                {{ $seller->tax_system === 'usn' ? 'Без налога (НДС)' : 'В том числе НДС:' }}
            </td>
            <td class="right bold">
                {{ $seller->tax_system === 'usn' ? '—' : number_format((float) $invoice->vat_amount, 2, ',', ' ') }}
            </td>
        </tr>
        <tr>
            <td class="right bold">Всего к оплате:</td>
            <td class="right bold">{{ number_format((float) $invoice->total_amount, 2, ',', ' ') }}</td>
        </tr>
    </table>

    <p style="margin: 10px 0 4px;">
        Всего наименований {{ $invoice->items->count() }}, на сумму {{ number_format((float) $invoice->total_amount, 2, ',', ' ') }} руб.<br>
        <span class="bold">{{ $amountWords }}</span>
    </p>

    <hr style="border: 0; border-top: 1px solid #000; margin: 12px 0;">

    <div class="sign-box">
        @if (!empty($withStamp) && $seller->stamp_path && file_exists(storage_path('app/public/' . $seller->stamp_path)))
            <img src="{{ storage_path('app/public/' . $seller->stamp_path) }}" class="stamp" alt="Печать">
        @endif
        @if (!empty($withStamp) && $seller->signature_path && file_exists(storage_path('app/public/' . $seller->signature_path)))
            <img src="{{ storage_path('app/public/' . $seller->signature_path) }}" class="signature" alt="Подпись">
        @endif

        <table>
            <tr>
                <td style="width: 50%;" class="bold">Руководитель ______________________ ({{ $seller->director_name ?: '________________' }})</td>
                <td style="width: 50%;" class="bold">Бухгалтер ______________________ ({{ $seller->accountant_name ?: '________________' }})</td>
            </tr>
        </table>
    </div>
</body>
</html>