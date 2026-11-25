<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Reporte de matrícula no regular {{ $f['periodo'] }}</title>
<style>
 body{font:13px/1.45 Georgia,serif;color:#222;margin:32px auto;max-width:900px;padding:0 20px}
 h1{font-size:22px;margin:0 0 4px;color:#4A3B32} h2{font-size:15px;margin:26px 0 8px;color:#4A3B32;border-bottom:2px solid #B5694D;padding-bottom:4px}
 .muted{color:#777;font-size:12px} .kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:14px}
 .kpis div{border:1px solid #ddd;border-radius:8px;padding:10px} .kpis b{display:block;font-size:24px;color:#4A3B32}
 table{width:100%;border-collapse:collapse;font:12px/1.4 system-ui,sans-serif} th,td{border-bottom:1px solid #ddd;padding:6px 8px;text-align:left} th{background:#f5f2eb}
 .bar{height:10px;background:#B5694D;border-radius:5px} .row{display:grid;grid-template-columns:240px 1fr 40px;gap:10px;align-items:center;margin:5px 0;font:12px system-ui}
 .noprint{margin-bottom:16px} button{padding:8px 14px;border:0;border-radius:8px;background:#4A3B32;color:#fff;cursor:pointer}
 @media print{.noprint{display:none}}
</style></head><body>
<div class="noprint"><button onclick="window.print()">Imprimir / Guardar como PDF</button></div>
<div class="muted">{{ $cfg['universidad'] }} · {{ $cfg['facultad'] }}</div>
<h1>Reporte de matrícula no regular — {{ $f['periodo'] }}</h1>
<div class="muted">{{ $cfg['escuela'] }} · Emitido el {{ now()->translatedFormat('d \d\e F \d\e Y, H:i') }} · Responsable: {{ $cfg['director'] }}, {{ $cfg['cargo'] }}</div>
<div class="kpis">
  <div><b>{{ $kpi['alumnos'] }}</b>Alumnos no regulares</div><div><b>{{ $kpi['casos'] }}</b>Casos</div>
  <div><b>{{ $kpi['cursos'] }}</b>Cursos afectados</div><div><b>{{ $kpi['cobertura'] }} %</b>Cobertura de seguimiento</div>
</div>
<h2>Repitencia por curso</h2>
@php $max = max(array_column($charts['cursos'], 'casos') ?: [1]); @endphp
@foreach($charts['cursos'] as $c)<div class="row"><span>{{ $c['curso'] }}</span><div><div class="bar" style="width:{{ $c['casos']/$max*100 }}%"></div></div><b>{{ $c['casos'] }}</b></div>@endforeach
<h2>Motivos de no regularidad</h2>
<table><tr><th>Motivo</th><th>Casos</th></tr>@foreach($charts['motivos'] as $k=>$v)<tr><td>{{ $k }}</td><td>{{ $v }}</td></tr>@endforeach</table>
<h2>Detalle de casos</h2>
<table><tr><th>Código</th><th>Alumno</th><th>Curso</th><th>Ciclo</th><th>Matrícula</th><th>Estado</th></tr>
@foreach($cases as $c)<tr><td>{{ $c['codigo'] }}</td><td>{{ $c['nombre'] }}</td><td>{{ $c['curso'] }}</td><td>{{ $c['ciclo'] }}</td><td>{{ $c['veces'] }}.ª</td><td>{{ $c['estado'] }}</td></tr>@endforeach</table>
</body></html>
