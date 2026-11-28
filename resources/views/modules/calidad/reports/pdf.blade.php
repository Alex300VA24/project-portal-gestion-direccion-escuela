<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $fields['titulo'] ?? 'Informe de indicadores · '.$framework_label }}</title>
    <style>
        @page { margin: 106pt 45pt 58pt; }
        body { font: 9pt/1.45 'DejaVu Sans', sans-serif; color: #141a33; }
        .report-letterhead { position: fixed; top: -87pt; left: 0; right: 0; border-bottom: 1.5pt solid #335c8a; padding-bottom: 7pt; }
        .report-letterhead table { width: 100%; text-align: center; }
        .report-letterhead td { vertical-align: middle; }
        .report-letterhead img { height: 49pt; vertical-align: middle; }
        .report-letterhead strong { font: bold 11pt/1.2 'Times New Roman', serif; }
        .report-letterhead div { font: 10pt/1.25 'Times New Roman', serif; }
        .report-letterhead em { font: italic 8pt/1.3 'Times New Roman', serif; }
        .report-footer { position: fixed; bottom: -31pt; left: 0; right: 47pt; font-size: 8pt; color: #34455d; border-top: .6pt solid #cad3df; padding-top: 5pt; }
        h1, h2, h3 { page-break-after: avoid; }
        .report-title { font: bold 16pt/1.25 'Times New Roman', serif; text-align: center; text-transform: uppercase; color: #17224d; margin: 0 0 12pt; }
        h2 { font: bold 12pt/1.3 'Times New Roman', serif; color: #17224d; margin: 13pt 0 6pt; border-bottom: 1pt solid #335c8a; padding-bottom: 3pt; }
        h3 { font-size: 9pt; margin: 9pt 0 4pt; }
        p { margin: 0 0 7pt; }
        .report-intro { font-size: 10pt; }
        .report-note { color: #34455d; font-size: 8pt; }
        .report-text { white-space: pre-wrap; overflow-wrap: break-word; }
        .report-table { border-collapse: collapse; width: 100%; table-layout: fixed; margin: 0 0 9pt; font-size: 8pt; }
        .report-table th, .report-table td { border: .6pt solid #cbd5e1; padding: 4pt 5pt; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        .report-table thead th { color: #17224d; background: #e6eef8; }
        .report-table thead tr { page-break-after: avoid; }
        .report-table tbody th { font-weight: normal; }
        .report-table small { display: block; color: #34455d; font-size: 7.5pt; }
        .report-table tr { page-break-inside: avoid; }
        .report-ficha { page-break-inside: avoid; table-layout: auto; }
        .report-ficha tbody th { width: 24%; font-weight: bold; }
        .report-signatures { width: 100%; page-break-inside: avoid; }
        .report-signatures td { width: 50%; text-align: center; padding: 24pt 18pt 0; vertical-align: top; }
        .report-signatures div { border-top: .7pt solid #17224d; padding-top: 5pt; }
    </style>
</head>
<body>
    <header class="report-letterhead">
        <table>
            <tr>
                <td style="width: 16%">@if ($logos['unt'])<img src="{{ $logos['unt'] }}" alt="Escudo de la UNT">@endif</td>
                <td>
                    <strong>UNIVERSIDAD NACIONAL DE TRUJILLO</strong>
                    <div>Facultad de Ciencias Físicas y Matemáticas</div>
                    <div>{{ $school }}</div>
                    <em>“Dos siglos de sabiduría, un legado para el futuro”</em>
                </td>
                <td style="width: 28%">
                    @if ($logos['informatica'])<img src="{{ $logos['informatica'] }}" alt="Ingeniería Informática">@endif
                    @if ($logos['bicentenario'])<img src="{{ $logos['bicentenario'] }}" alt="Bicentenario de la UNT" style="margin-left: 3pt">@endif
                </td>
            </tr>
        </table>
    </header>
    <footer class="report-footer">{{ $framework_label }} · Corte {{ $period->codigo }} · Trujillo, {{ $generatedAt->format('d/m/Y H:i') }}</footer>

    @include('modules.calidad.reports.content')
</body>
</html>
