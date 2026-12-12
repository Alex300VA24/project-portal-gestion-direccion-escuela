"""Validación de sedes a partir de sesiones; no importa el modelo ni sus dominios."""


def validate_campus(source, sessions, *, normalized=False):
    policy = source.get('distribucion_sedes')
    if policy is None:
        return []
    errors = []
    activities = {a['id']: a for a in source['actividades']}
    rooms = {r['id']: r for r in source['ambientes']}
    teachers = {str(d['docente_id']): d for d in policy['docentes']}
    declarations = {str(d['docente_id']): d for d in source.get('disponibilidades', [])}
    for teacher in teachers.values():
        if teacher['habilitado_valle'] and not teacher.get('dia_valle'):
            errors.append('Día de Valle Jequetepeque pendiente: '+str(teacher['docente_id']))
    for a in activities.values():
        teacher = teachers.get(str(a['docente_id']))
        if not teacher:
            errors.append('Falta configuración del docente: '+str(a['docente_id']))
            continue
        if teacher['habilitado_valle'] and not teacher.get('dia_valle'):
            errors.append('Día de Valle Jequetepeque pendiente: '+str(a['docente_id']))
    for session in sessions:
        aid = session.get('actividad_id')
        a = activities.get(aid)
        if not a:
            continue
        teacher = teachers.get(str(a['docente_id']))
        if not teacher:
            continue
        day = session['dia']
        campus = a.get('sede_id')
        if campus not in (policy['trujillo_id'], policy['valle_id']):
            errors.append('Sede de actividad inválida: '+aid)
        if campus == policy['valle_id'] and (not teacher['habilitado_valle'] or not teacher.get('dia_valle') or day != teacher['dia_valle']):
            errors.append('Valle Jequetepeque fuera del día autorizado: '+aid)
        if campus == policy['trujillo_id'] and teacher['habilitado_valle'] and day == teacher.get('dia_valle'):
            errors.append('Trujillo ocupa el día reservado para Valle Jequetepeque: '+aid)
        room = rooms.get(session.get('ambiente_id'))
        if room and room.get('sede_id') != campus:
            errors.append('Ambiente de otra sede: '+aid)
        windows = a.get('ventanas_operativas') if normalized else declarations.get(str(a['docente_id']), {}).get('franjas')
        allowed = {(w['dia'], h) for w in windows or [] for h in range(w['inicio'], w['fin'])}
        if any((day, h) not in allowed for h in range(session['inicio'], session['fin'])):
            errors.append('Falta disponibilidad registrada para la sede: '+aid)
        for other in policy.get('sesiones_externas', []):
            if (str(other['docente_id']) == str(a['docente_id']) and day == other['dia']
                    and session['inicio'] < other['fin'] and other['inicio'] < session['fin']):
                errors.append('Cruce con horario existente de otra sede: '+aid)
    return errors
