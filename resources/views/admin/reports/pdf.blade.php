<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} — {{ $event }}</title>
    <style>
        @page { margin: 24px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #203542; }
        h1 { font-size: 17px; margin: 0 0 8px; }
        p { margin: 0 0 16px; color: #526673; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border-bottom: 1px solid #d8e2e6; padding: 7px 5px; text-align: left; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        th { background: #e7eff4; color: #254d69; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>{{ $event }} · {{ $order }} · Gerado em {{ now()->format('d/m/Y H:i') }} · {{ $rows->count() }} {{ $rows->count() === 1 ? 'registro' : 'registros' }}</p>
    <table>
        <thead><tr>@foreach ($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $value)<td>{{ $value }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">Nenhum registro encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
