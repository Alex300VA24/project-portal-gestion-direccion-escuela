"""Informe único a partir de JUnit, navegador, auditoría y exportaciones reales.

Uso: python tests/Support/GestionHorarios/generar_informe_sedes.py --fecha AAAA-MM-DD
Dependencias de documentación: reportlab, pymupdf. No consulta ni modifica bases de datos.
"""
import argparse
from datetime import datetime, timedelta, timezone
import hashlib
import json
from pathlib import Path
import re
import subprocess
import xml.etree.ElementTree as ET
from xml.sax.saxutils import escape
from zipfile import ZipFile

import pymupdf
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4, landscape
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.platypus import Image, PageBreak, Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle

ROOT = Path(__file__).resolve().parents[3]
args = argparse.ArgumentParser(description=__doc__)
args.add_argument('--fecha', default=datetime.now(timezone(timedelta(hours=-5))).date().isoformat())
args.add_argument('--evidencias', type=Path, default=ROOT / 'output/cierre')
args.add_argument('--salida', type=Path, default=ROOT / 'output/pdf/Informe_final_Alexander.pdf')
options = args.parse_args()
EVIDENCE = options.evidencias.resolve()
BROWSER = EVIDENCE / 'navegador'
OUTPUT = options.salida.resolve()
OUTPUT.parent.mkdir(parents=True, exist_ok=True)
RENDERS = ROOT / 'tmp/pdfs/informe-final'
RENDERS.mkdir(parents=True, exist_ok=True)


def read(path):
    data = path.read_bytes()
    return data.decode('utf-16' if data.startswith(b'\xff\xfe') else 'utf-8-sig')


def junit(paths):
    cases = [case for path in paths for case in ET.parse(path).getroot().iter('testcase')]
    return {
        'ejecutadas': len(cases),
        'aprobadas': sum(not any(case.find(tag) is not None for tag in ('failure', 'error', 'skipped')) for case in cases),
        'fallidas': sum(any(case.find(tag) is not None for tag in ('failure', 'error')) for case in cases),
        'omitidas': sum(case.find('skipped') is not None for case in cases),
        'aserciones': sum(int(case.get('assertions', 0)) for case in cases),
    }


reports = {
    'PHP: integración PostgreSQL y esquema': junit([EVIDENCE / 'php-integracion.xml']),
    'PHP: regresión histórica (47 clases)': junit(sorted((EVIDENCE / 'regresion').glob('*.xml'))),
    'PHP: suite unitaria completa del portal': junit([EVIDENCE / 'php-unit.xml']),
}
assert len(list((EVIDENCE / 'regresion').glob('*.xml'))) == 47
assert all(row['fallidas'] == row['omitidas'] == 0 for row in reports.values()), reports
php_total = {key: sum(row[key] for row in reports.values()) for key in next(iter(reports.values()))}
browser = json.loads(read(BROWSER / 'resultados.json'))
assert browser['ejecutadas'] == browser['aprobadas'] == 20 and browser['fallidas'] == browser['omitidas'] == 0
assert browser['errores'] == []
routes = json.loads(read(EVIDENCE / 'rutas-http.json'))
assert routes['ejecutadas'] == routes['aprobadas'] == 22 and routes['fallidas'] == 0
python = read(EVIDENCE / 'python.txt')
javascript = read(EVIDENCE / 'javascript.txt')
assert 'Ran 12 tests' in python and re.search(r'\nOK\s*$', python)
assert re.search(r'pass 6\b', javascript) and re.search(r'fail 0\b', javascript)
sql = read(EVIDENCE / 'postgresql-integridad.txt')
sql_checks = sql.count('OK:')
assert sql_checks > 0 and sql.strip().endswith('ROLLBACK')
assert 'built in' in read(EVIDENCE / 'compilacion.txt')
assert not re.search(r'trailing whitespace|new blank line|space before tab', read(EVIDENCE / 'diff-check.txt'))
persisted = json.loads(read(EVIDENCE / 'persistencia.json'))
assert persisted['violaciones_h24'] == 0 and persisted['huella_vigente'] and persisted['validacion_persistida']

# Comprobar contenido, además de la firma de los archivos descargados.
export_pdf = BROWSER / 'horario-publicado.pdf'
export_xlsx = BROWSER / 'horario-publicado.xlsx'
export_document = pymupdf.open(export_pdf)
pdf_text = ' '.join(page.get_text() for page in export_document)
with ZipFile(export_xlsx) as archive:
    assert archive.testzip() is None
    strings = ET.fromstring(archive.read('xl/sharedStrings.xml'))
    xlsx_text = ' '.join(''.join(item.itertext()) for item in strings)
    workbook = ET.fromstring(archive.read('xl/workbook.xml'))
    sheets = len(workbook.find('{*}sheets'))


def compact(text):
    return re.sub(r'\s+', ' ', text).casefold()


expected = [persisted['periodo'], 'Valle Jequetepeque', 'PUBLICADO']
for session in persisted['sesiones_valle']:
    expected.extend([session['curso_codigo'], session['docente'], session['ambiente_codigo']])
for value in expected:
    assert compact(value) in compact(pdf_text), ('PDF', value)
    assert compact(value) in compact(xlsx_text), ('XLSX', value)
hashes = {path.name: hashlib.sha256(path.read_bytes()).hexdigest() for path in (export_pdf, export_xlsx)}
summary = {'fecha': options.fecha, 'php': reports, 'php_total': php_total, 'python': {'aprobadas': 12, 'fallidas': 0, 'omitidas': 0},
           'javascript': {'aprobadas': 6, 'fallidas': 0, 'omitidas': 0}, 'navegador': browser, 'rutas_http': routes,
           'postgresql': {'comprobaciones': sql_checks, 'rollback': True},
           'exportaciones': {'paginas_pdf': len(export_document), 'hojas_xlsx': sheets, 'sha256': hashes, 'contenido_coincide': True}}
(EVIDENCE / 'resumen-final.json').write_text(json.dumps(summary, ensure_ascii=False, indent=2), encoding='utf-8')

# Lista de archivos para revisión; no modifica el índice ni incorpora archivos previos.
git_paths = subprocess.run(['git', '-c', 'core.quotePath=false', 'status', '--short', '--untracked-files=all'], cwd=ROOT, text=True, capture_output=True, check=True).stdout
(EVIDENCE / 'archivos-modificados.txt').write_text(git_paths, encoding='utf-8')

styles = getSampleStyleSheet()
navy = colors.HexColor('#17224d')
styles.add(ParagraphStyle(name='TitleES', fontName='Helvetica-Bold', fontSize=24, leading=28, textColor=navy, spaceAfter=12))
styles.add(ParagraphStyle(name='HeadingES', fontName='Helvetica-Bold', fontSize=14, leading=18, textColor=navy, spaceAfter=9))
styles.add(ParagraphStyle(name='BodyES', fontName='Helvetica', fontSize=10.5, leading=14.5, spaceAfter=8))
styles.add(ParagraphStyle(name='SmallES', fontName='Helvetica', fontSize=9, leading=12, spaceAfter=7))
styles.add(ParagraphStyle(name='CaptionES', fontName='Helvetica', fontSize=9, leading=12, spaceAfter=0))


def p(text, style='BodyES'):
    return Paragraph(text, styles[style])


def table(rows, widths):
    result = Table([[p(str(cell), 'SmallES') for cell in row] for row in rows], colWidths=widths, hAlign='LEFT')
    result.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#edf1f6')),
        ('GRID', (0, 0), (-1, -1), 0.4, colors.HexColor('#ccd2df')),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('LEFTPADDING', (0, 0), (-1, -1), 8), ('RIGHTPADDING', (0, 0), (-1, -1), 8),
        ('TOPPADDING', (0, 0), (-1, -1), 6), ('BOTTOMPADDING', (0, 0), (-1, -1), 5),
    ]))
    return result


story = [p('Gestión de Horarios · Portal UNT', 'TitleES'),
         p('Informe final para Alexander · '+escape(options.fecha)+' · cambios pendientes de revisión personal', 'SmallES'),
         p('<b>Resultado comprobado:</b> recorrido desde vacantes hasta publicación, consulta y exportación en ambas sedes, con docentes compartidos y edición manual, sobre el portal oficial y PostgreSQL aislado.'),
         p('Secretaría, docente, dirección y estudiante iniciaron sesión mediante el portal. La prueba de aceptación cubrió los 30 pasos solicitados en 20 comprobaciones agrupadas, sin errores JavaScript. Los registros utilizados son controlados y exclusivos de pruebas.'),
         p('Resultados de la ejecución', 'HeadingES')]
rows = [['Grupo', 'Ejecutadas', 'Aprobadas', 'Fallidas', 'Omitidas']]
rows.extend([[name, data['ejecutadas'], data['aprobadas'], data['fallidas'], data['omitidas']] for name, data in reports.items()])
rows.extend([['Python / OR-Tools', 12, 12, 0, 0], ['JavaScript', 6, 6, 0, 0], ['Navegador · 30 pasos', 20, 20, 0, 0]])
story += [table(rows, [352, 100, 100, 100, 100]), Spacer(1, 10),
          p(f"PHP: {php_total['ejecutadas']} pruebas y {php_total['aserciones']} aserciones. SQL: {sql_checks} comprobaciones de integridad, con ROLLBACK. Compilación, sintaxis PHP, Pint y git diff --check correctos.", 'SmallES'),
          p('Base: df7c835ae9bd31edad0f22b7ab77a981ed430eba<br/>Rama: fix/horarios-sedes-disponibilidad. Sin commits, push, merge ni Pull Requests.', 'SmallES'), PageBreak()]

figures = [
    ('01-vacantes.png', 'Vacantes y demanda', 'Registro manual, importación del contrato real de Prematrícula, modificación y recuperación. Demanda y vacantes se conservan como datos distintos.'),
    ('02-secciones-valle.png', 'Secciones, actividades y asignación', 'Secciones A/B independientes en ambas sedes, teoría, práctica y subgrupos LAB. El recorrido verificó arrastre para seleccionar y desmarcar, y asignación docente masiva.'),
    ('09-asignacion-docente.png', 'Asignación docente y acceso administrativo', 'Actividades y asignaciones guardadas. Una comprobación adicional con sesión real obtuvo HTTP 200 en 11 rutas administrativas para secretaría y dirección: 22 solicitudes, sin bloqueos incorrectos.'),
    ('03-disponibilidad.png', 'Disponibilidad del docente compartido', 'El docente eligió lunes para Valle y registró intervalos mediante arrastre. La recuperación desde PostgreSQL conservó el día y bloqueó Trujillo durante esa jornada.'),
    ('04-propuesta-conjunta.png', 'Generación conjunta CP-SAT y editor', 'Propuesta guardada con identidad institucional y abierta en la cuadrícula semanal. Las dos sedes comparten una sola identidad docente y un mismo modelo de generación.'),
    ('05-rechazo-incompatible.png', 'Edición manual y restricciones', 'Se guardó una modificación compatible. El servidor rechazó mover una sesión fuera del día de Valle; el borrador pudo recuperarse y validarse independientemente.'),
    ('06-publicacion.png', 'Validación, aprobación y publicación', 'Dirección aprobó y publicó la misma propuesta. Las revisiones y versiones anteriores permanecen conservadas; las versiones cerradas requieren duplicación para editarse.'),
    ('07-consulta-valle.png', 'Consulta y exportaciones', 'Se consultaron ambas sedes y se descargaron PDF y Excel reales. Sus contenidos se contrastaron con la publicación almacenada: periodo, sede, cursos, docentes y ambientes.'),
    ('08-consulta-estudiante.png', 'Consulta del estudiante de Valle', 'El estudiante recibió su sede y plan registrados incluso al solicitar Trujillo en la URL. Solo se muestran horarios publicados, sin mezclar secciones por coincidencia de código.'),
]
for name, title, caption in figures:
    source = BROWSER / name
    assert source.is_file(), source
    story += [p(title, 'HeadingES'), Image(str(source), width=736, height=736 * 1000 / 1536, hAlign='LEFT'), p(caption, 'CaptionES'), PageBreak()]

story += [p('Persistencia y comprobaciones complementarias', 'HeadingES'),
          p(f"Publicación verificada: horario {persisted['horario']}, versión {persisted['version']}; {persisted['sesiones']} sesiones y {persisted['revisiones']} revisiones. Propuesta: {persisted['propuesta']}.", 'SmallES'),
          table([['Sede', 'Distribución persistida'], *[[site.replace('_', ' '), ', '.join(f'{day}: {count} sesiones' for day, count in days.items())] for site, days in persisted['distribucion'].items()]], [220, 532]),
          Spacer(1, 10), p('La auditoría comprobó cero infracciones H24, huella vigente y validación independiente persistida. Las pruebas de integración cubren además actividades compartidas, repetición con ciclo asistente, subgrupos LAB, fijaciones, regeneración parcial, copias compatibles y obsolescencia tras cambiar la preparación.'),
          p('Se revisaron las omisiones de la intervención anterior y se ejecutaron las clases históricas con sus bases separadas, incluidas las que recrean esquemas. Las pruebas de catálogo local emplean fixtures reproducibles propios; no dependen del seeder previo sin seguimiento del usuario.'),
          p(f"Exportaciones verificadas: PDF de {len(export_document)} páginas en formato horizontal y XLSX de {sheets} hojas. El generador comprobó estructura, contenido y correspondencia con los datos publicados.", 'SmallES'),
          p('Límites reales de los datos', 'HeadingES'),
          p('Prematrícula entrega demanda agregada por curso, sin sede: se exige distribución explícita o registro manual. Los agregados no acreditan elecciones nominales de matrícula. La sede del estudiante debe estar registrada. El motor actual requiere horas enteras compatibles con bloques de 60 minutos; los datos incompatibles producen un error, sin alterar el currículo.'),
          p('La comprobación utiliza registros controlados; no sustituye la revisión de los datos académicos reales ni una prueba de carga con toda la oferta institucional. Las migraciones solo se aplicaron a bases aisladas durante esta intervención.', 'SmallES'), PageBreak(),
          p('Entrega y ejecución', 'HeadingES'),
          p('Las propuestas conjuntas se enlazan al horario institucional y utilizan sus estados y disparadores. No hay un circuito paralelo de aprobación/publicación. Se conserva la identidad de Core y la unicidad de sus secciones mediante una extensión propia por sede.'),
          p('<b>Migraciones necesarias:</b><br/>2026_12_11_000001_add_planificacion_sedes.php<br/>2026_12_12_000001_integrate_academic_workflow.php<br/>2026_12_12_000002_enforce_joint_integrity.php', 'SmallES'),
          p('La última migración declara expresamente R-DISPONIBILIDAD y R-HORAS como DURA. No cambia los pesos SOFT. La integración conserva el historial y bloquea una reversión automática que pudiera destruirlo.', 'SmallES'),
          p('<b>Dependencias:</b> dependencias PHP/JavaScript del portal y Python con OR-Tools 9.15.6755, según requirements.txt. Dompdf y PhpSpreadsheet ya pertenecen al portal. ReportLab/PyMuPDF solo generan este informe.', 'SmallES'),
          p('<b>Arranque tras revisar la conexión y aplicar las migraciones pendientes:</b><br/>composer install<br/>python -m venv .venv-horarios<br/>.venv-horarios/Scripts/python -m pip install -r app/Modules/GestionHorarios/Engine/python/requirements.txt<br/>Configurar HORARIOS_PYTHON con el intérprete absoluto del entorno.<br/>npm ci · npm run build<br/>php artisan serve --host=127.0.0.1 --port=8000', 'SmallES'),
          p('<b>Archivos principales:</b> GestionAcademica, PrepararOfertaSedes, EntradaOfertaPlanificada, MotorSedes, PropuestasHorarios, PresentacionPropuesta, PropuestaHorarioController, disponibilidad y selección múltiple; sus pruebas y documentación. La lista completa está en output/cierre/archivos-modificados.txt.', 'SmallES'),
          p('Evidencias de ejecución: output/cierre. Informe: output/pdf/Informe_final_Alexander.pdf. El código y las pruebas reproducibles permanecen separados de las capturas, registros y documentos generados. Los archivos previos del usuario se conservan sin incorporación automática.', 'SmallES')]


def footer(canvas, document):
    canvas.setFont('Helvetica', 8)
    canvas.setFillColor(colors.HexColor('#536078'))
    canvas.drawString(28, 15, 'Portal UNT · datos controlados · pendiente de revisión personal')
    canvas.drawRightString(landscape(A4)[0] - 28, 15, str(document.page))


SimpleDocTemplate(str(OUTPUT), pagesize=landscape(A4), leftMargin=38, rightMargin=38, topMargin=24, bottomMargin=25,
                  title='Informe final de Gestión de Horarios para Alexander', author='Portal UNT').build(story, onFirstPage=footer, onLaterPages=footer)
document = pymupdf.open(OUTPUT)
for index, page in enumerate(document):
    assert page.get_text().strip(), f'Página vacía: {index + 1}'
    page.get_pixmap(matrix=pymupdf.Matrix(1.2, 1.2)).save(RENDERS / f'pagina-{index + 1:02}.png')
print(f'Informe generado: {OUTPUT}; páginas: {len(document)}; PHP: {php_total["aprobadas"]} aprobadas.')
