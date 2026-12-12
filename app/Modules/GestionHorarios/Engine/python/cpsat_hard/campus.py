"""Contrato de distribución por sede; optativo para instancias históricas."""
from collections import defaultdict
from .data import InputError


def configuration(e):
    config = e.get('distribucion_sedes')
    if config is None:
        return None
    if (not isinstance(config, dict) or config.get('version') != 'SEDES_DOCENTES_V1'
            or not isinstance(config.get('trujillo_id'), str) or not config['trujillo_id']
            or not isinstance(config.get('valle_id'), str) or not config['valle_id']
            or config['trujillo_id'] == config['valle_id']
            or not isinstance(config.get('docentes'), list)):
        raise InputError('Configuración de sedes inválida')
    teachers = {}
    days = e.get('calendario', e.get('configuracion', {}).get('calendario', {})).get('dias', [])
    for row in config['docentes']:
        ident = str(row['docente_id'])
        if ident in teachers or type(row.get('habilitado_valle')) is not bool:
            raise InputError('Habilitación docente duplicada o inválida: '+ident)
        day = row.get('dia_valle')
        if day is not None and (day not in days or not row['habilitado_valle']):
            raise InputError('Día de Valle Jequetepeque inválido: '+ident)
        teachers[ident] = row
    config = {**config, '_teachers': teachers}
    for a in e['actividades']:
        if a.get('sede_id') not in (config['trujillo_id'], config['valle_id']):
            raise InputError('Asigne la sede de la actividad '+a['id'])
        if str(a['docente_id']) not in teachers:
            raise InputError('Falta configuración por periodo del docente '+str(a['docente_id']))
    for s in config.get('sesiones_externas', []):
        if (s.get('dia') not in days or type(s.get('inicio')) is not int
                or type(s.get('fin')) is not int or s['inicio'] >= s['fin']
                or str(s.get('docente_id')) not in teachers):
            raise InputError('Sesión existente de otra sede inválida')
    return config


def placement_errors(config, a, day, start, end, room=None):
    if config is None:
        return []
    row = config['_teachers'][str(a['docente_id'])]
    errors = []
    valley = a['sede_id'] == config['valle_id']
    if valley and (not row['habilitado_valle'] or not row.get('dia_valle') or day != row['dia_valle']):
        errors.append('Valle Jequetepeque requiere habilitación y el día seleccionado')
    if row['habilitado_valle'] and (not row.get('dia_valle') or not valley and day == row['dia_valle']):
        errors.append('El día de Valle Jequetepeque está reservado exclusivamente para esa sede')
    if room is not None and room.get('sede_id') != a['sede_id']:
        errors.append('El ambiente pertenece a otra sede o no tiene sede configurada')
    for s in config.get('sesiones_externas', []):
        if str(s['docente_id']) == str(a['docente_id']) and s['dia'] == day and start < s['fin'] and s['inicio'] < end:
            errors.append('Cruce con horario existente en otra sede')
    return errors


def precheck(e, windows_for, day_allowed, room_allowed, blocked=None):
    config = configuration(e)
    if config is None:
        return {}
    sections = {s['id']: s for s in e['secciones']}
    names = {str(d['id']): d.get('nombre', str(d['id'])) for d in e.get('docentes', [])}
    slots, loads, errors = defaultdict(set), defaultdict(int), defaultdict(list)
    for teacher in config['_teachers'].values():
        if teacher['habilitado_valle'] and not teacher.get('dia_valle'):
            errors['__global__'].append(names.get(str(teacher['docente_id']), str(teacher['docente_id']))+': día de Valle Jequetepeque pendiente de configuración.')
    cal = e['configuracion']['calendario']
    base = {(b['inicio'], b['fin']) for b in cal['bloques_hora_base']}
    for a in e['actividades']:
        key = (str(a['docente_id']), a['sede_id'])
        loads[key] += a['horas']
        row = config['_teachers'][key[0]]
        if row['habilitado_valle'] and not row.get('dia_valle'):
            errors[a['id']].append('Día de clases en Valle Jequetepeque pendiente de configuración.')
        if a['sede_id'] == config['valle_id'] and not row['habilitado_valle']:
            errors[a['id']].append('El docente no está habilitado para Valle Jequetepeque en este periodo.')
        windows = windows_for(e, a)
        if windows is None:
            errors[a['id']].append('Registre la disponibilidad real del docente antes de generar por sede.')
            windows = []
        rooms = [r for r in e['ambientes'] if r['activo'] and r.get('sede_id') == a['sede_id']
                 and r['tipo'] == ('LAB' if a['tipo'] == 'LAB' else 'AULA')
                 and r['capacidad'] >= (a.get('poblacion_estimada') if a.get('poblacion_estimada') is not None else len(a['estudiantes']))
                 and room_allowed(r, a)]
        if not a.get('requiere_ambiente', True):
            rooms = [None]
        for duration in a['duraciones']:
            feasible = False
            for day in cal['dias']:
                if not day_allowed(e, a, sections[a['seccion_id']], day):
                    continue
                available = {h for w in windows if w['dia'] == day for h in range(w['inicio'], w['fin'])}
                for start in range(cal['hora_inicial'], cal['hora_final'] - duration + 1):
                    hours = set(range(start, start + duration))
                    if not hours <= available or any((h, h+1) not in base for h in hours):
                        continue
                    if start < cal['receso']['fin'] and cal['receso']['inicio'] < start + duration:
                        continue
                    if any(not placement_errors(config, a, day, start, start + duration, room)
                           and not (blocked and any(blocked(b, a, sections[a['seccion_id']], room['id'] if room else None)
                               and b['datos']['dia'] == day and start < b['datos']['fin'] and b['datos']['inicio'] < start + duration
                               for b in e.get('bloqueos', []))) for room in rooms):
                        feasible = True
                        slots[key].update((day, h) for h in hours)
            if not feasible:
                errors[a['id']].append(f'No hay un intervalo compatible de {duration} horas en la sede asignada.')
    for a in e['actividades']:
        key = (str(a['docente_id']), a['sede_id'])
        if loads[key] > len(slots[key]):
            errors[a['id']].append(f'{names.get(key[0], key[0])}: {loads[key]} horas asignadas en {key[1]} y solo {len(slots[key])} horas compatibles. Revise su día, intervalos, carga y ambientes.')
    return dict(errors)
