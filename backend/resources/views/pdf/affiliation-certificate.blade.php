<!DOCTYPE html>
<html lang="es">
<head>
    {{-- Sin charset las tildes salen rotas en el PDF. --}}
    <meta charset="utf-8">
    <title>Constancia de afiliación {{ $certificate->order_code }}</title>
    <style>
        * { box-sizing: border-box; }
        @page { margin: 48px 54px 60px; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        table { width: 100%; border-collapse: collapse; }

        /* Membrete del centro medico: es quien expide la constancia. */
        .letterhead td { vertical-align: middle; }
        .letterhead .logo { width: 70px; }
        .letterhead .logo img { max-width: 64px; max-height: 64px; }
        .letterhead .name { font-size: 14px; font-weight: bold; color: {{ $palette[800] }}; }
        .letterhead .meta { font-size: 9px; color: #4b5563; margin-top: 2px; }
        .letterhead .code { text-align: right; font-size: 9px; color: #4b5563; }
        .letterhead .code strong { display: block; font-size: 11px; color: {{ $palette[800] }}; }
        .rule { border-bottom: 2px solid {{ $palette[700] }}; margin: 10px 0 24px; }

        .place-date { font-size: 11.5px; margin-bottom: 30px; }

        h1 { font-size: 12.5px; text-align: center; margin: 0 0 18px; text-transform: uppercase; }
        h2 { font-size: 12.5px; text-align: center; margin: 0 0 20px; }

        .lead { font-size: 11.5px; line-height: 1.5; text-align: justify; margin-bottom: 22px; }
        .subtitle { font-size: 11.5px; font-weight: bold; margin-bottom: 8px; }

        /* Tabla de afiliados, con el mismo orden de columnas del formato. */
        .grid th { font-size: 9.5px; font-weight: bold; text-align: left; vertical-align: bottom;
                   color: {{ $palette[800] }}; padding: 4px 4px 6px; border-bottom: 1px solid #9ca3af; }
        .grid td { font-size: 9.5px; padding: 7px 4px; vertical-align: top; }
        .grid .center-row td { border-bottom: 1px solid #e5e7eb; }
        .grid .center-row .k { color: {{ $palette[700] }}; }

        .closing { margin-top: 220px; }
        .closing .issuer { font-size: 11.5px; margin-bottom: 4px; }
        .closing p { font-size: 9px; line-height: 1.5; margin: 0; }
        .closing .gap { margin-top: 10px; }

        .verify { margin-top: 18px; border-top: 1px solid #e5e7eb; padding-top: 10px; }
        .verify td { vertical-align: middle; }
        .verify .qr { width: 78px; }
        .verify .qr img { width: 70px; height: 70px; }
        .verify .legend { font-size: 8.5px; color: #4b5563; line-height: 1.5; padding-left: 8px; }
        .verify .url { font-family: DejaVu Sans Mono, monospace; color: {{ $palette[800] }}; word-break: break-all; }

        .annulled { position: fixed; top: 320px; left: 0; right: 0; text-align: center; font-size: 80px;
                    font-weight: bold; color: #dc2626; opacity: .18; transform: rotate(-30deg); }
    </style>
</head>
<body>

@if ($certificate->isAnnulled())
    <div class="annulled">ANULADA</div>
@endif

<table class="letterhead">
    <tr>
        @if ($logo)
            <td class="logo"><img src="{{ $logo }}" alt=""></td>
        @endif
        <td>
            <div class="name">{{ $center['name'] }}</div>
            <div class="meta">
                NIT {{ $center['nit'] }}
                @if ($center['address']) · {{ $center['address'] }} @endif
                @if ($center['phone']) · {{ $center['phone'] }} @endif
            </div>
        </td>
        <td class="code">Constancia No.<strong>{{ $certificate->order_code }}</strong></td>
    </tr>
</table>
<div class="rule"></div>

<p class="place-date">{{ $heading }}</p>

<h1>{{ $center['name'] }}</h1>
<h2>HACE CONSTAR:</h2>

<p class="lead">
    Que la(s) persona(s) relacionada(s) en el siguiente listado, se encuentra(n) afiliada(s) en Riesgos
    Laborales desde las fechas indicadas, a {{ $certificate->arl_name }} como trabajadores de
    {{ $certificate->company_name }}.
</p>

<p class="subtitle">A continuación se relacionan las fechas de afiliación</p>

<table class="grid">
    <thead>
        <tr>
            <th style="width: 13%">Número identificación</th>
            <th style="width: 27%">Nombre</th>
            <th style="width: 11%">Fecha inicio afiliación</th>
            <th style="width: 10%">Fecha fin afiliación</th>
            <th style="width: 12%">Constancia No.</th>
            <th style="width: 13%">Tipo Cotizante</th>
            <th style="width: 14%">Estado</th>
        </tr>
    </thead>
    <tbody>
        <tr class="center-row">
            <td colspan="3"><span class="k">Centro de trabajo:</span> {{ $certificate->work_center }}</td>
            <td colspan="2"><span class="k">Clase:</span> {{ $certificate->risk_class }}</td>
            <td colspan="2">
                <span class="k">Porcentaje Cotización:</span>
                {{ number_format($certificate->contribution_rate, 2, '.', '') }} %
            </td>
        </tr>
        <tr>
            <td>{{ $certificate->document_type }} {{ $certificate->document_number }}</td>
            <td>{{ $certificate->full_name }}</td>
            <td>{{ $certificate->start_date->format('d/m/Y') }}</td>
            <td>{{ $certificate->end_date?->format('d/m/Y') }}</td>
            <td>{{ $certificate->order_code }}</td>
            <td>{{ mb_strtoupper($certificate->contributor_type) }}</td>
            <td>{{ mb_strtoupper($certificate->status) }}</td>
        </tr>
    </tbody>
</table>

<div class="closing">
    <p class="issuer"><strong>{{ $center['name'] }}</strong></p>
    <p>
        Esta constancia es expedida por {{ $center['name'] }} (NIT {{ $center['nit'] }}) con base en la información de
        afiliación verificada. No reemplaza el certificado que expide la Administradora de Riesgos Laborales.
    </p>
    <p class="gap">Esta constancia fue generada el {{ $generatedAt }}.</p>
</div>

<table class="verify">
    <tr>
        <td class="qr"><img src="{{ $qr }}" alt="Código QR de verificación"></td>
        <td class="legend">
            <strong>VERIFIQUE LA AUTENTICIDAD DE ESTE DOCUMENTO</strong><br>
            Escanee el código QR o ingrese a la dirección indicada para validar la información registrada.<br>
            <span class="url">{{ $verificationUrl }}</span>
        </td>
    </tr>
</table>

</body>
</html>
