<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Matrícula no regular</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #17224d; }
        h1 { margin: 0 0 2pt; font-size: 15pt; }
        h2 { margin: 14pt 0 4pt; font-size: 11pt; }
        p { margin: 0 0 4pt; color: #4a5373; }
        table { width: 100%; border-collapse: collapse; margin-top: 4pt; }
        th { padding: 4pt 5pt; color: #fff; background: #17224d; font-size: 8pt; text-align: left; }
        td { padding: 4pt 5pt; border-bottom: 1px solid #d5d9e6; }
        .num { text-align: right; }
        .resumen td { width: 16%; text-align: center; border: 1px solid #d5d9e6; }
        .resumen strong { display: block; font-size: 14pt; }
    </style>
</head>
<body>
    <h1>Matrícula no regular</h1>
    <p>{{ $escuela }} · Período: {{ $periodo }} · Generado el {{ $generado }}</p>

    <table class="resumen"><tr>
        <td><strong>{{ $resumen['total'] }}</strong>Casos</td>
        <td><strong>{{ $resumen['riesgo'] }}</strong>Riesgo alto</td>
        <td><strong>{{ $resumen['seguimiento'] }}</strong>En seguimiento</td>
        <td><strong>{{ $resumen['sin_contacto'] }}</strong>Sin contacto</td>
        <td><strong>{{ $resumen['regularizados'] }}</strong>Regularizados</td>
        <td><strong>{{ $resumen['tercera'] }}</strong>Tercera matrícula o más</td>
    </tr></table>

    <h2>Casos por curso</h2>
    <table>
        <thead><tr><th>Curso</th><th>Ciclo</th><th class="num">Casos</th><th class="num">Índice</th><th class="num">Regularizados</th></tr></thead>
        <tbody>
            @foreach ($porCurso as $c)
                <tr><td>{{ $c['curso'] }}</td><td>{{ $c['ciclo'] }}</td><td class="num">{{ $c['casos'] }}</td><td class="num">{{ $c['indice'] }}%</td><td class="num">{{ $c['regularizados'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Listado de alumnos</h2>
    <table>
        <thead><tr><th>Código</th><th>Estudiante</th><th>Curso</th><th class="num">Matrícula</th><th>Motivo</th><th>Estado</th><th>Período</th></tr></thead>
        <tbody>
            @foreach ($casos as $c)
                <tr><td>{{ $c->codigo }}</td><td>{{ $c->nombre }}</td><td>{{ $c->curso }}</td><td class="num">{{ $c->veces }}.ª</td><td>{{ $c->motivo }}</td><td>{{ $c->estado }}</td><td>{{ $c->periodo }}</td></tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
