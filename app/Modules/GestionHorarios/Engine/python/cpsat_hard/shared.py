"""Contrato explícito de población agregada para actividades compartidas."""
from .data import InputError


VERSION = 'POBLACION_COMPARTIDA_AGREGADA_V1'


def validate_aggregate(activity, sections, *, operational=False):
    participants = activity.get('secciones_participantes')
    counts = activity.get('poblacion_por_seccion')
    kind = activity.get('tipo')
    repeated = activity.get('repeticion') if operational else activity.get('es_repeticion')
    if (activity.get('poblacion_compartida') != VERSION or kind not in ('T', 'P') or repeated or
            not isinstance(participants, list) or len(participants) < 2 or
            len(set(participants)) != len(participants) or participants[0] != activity['seccion_id'] or
            not isinstance(counts, dict) or set(counts) != set(participants) or
            any(sid not in sections for sid in participants)):
        raise InputError('Actividad compartida agregada incompatible')
    base = sections[participants[0]]
    for sid in participants:
        sec = sections[sid]
        keys = ('curso_id', 'ciclo', 'plan_id', 'sede_id', 'periodo') if operational else ('curso_id', 'sede_id')
        if any(sec.get(k) != base.get(k) for k in keys):
            raise InputError('Las secciones compartidas deben pertenecer al mismo curso y sede')
        population = sec.get('poblacion_estimada') if operational else sec['estudiantes']
        if type(counts[sid]) is not int or counts[sid] < 1 or counts[sid] != population:
            raise InputError('Población participante incompatible con la sección')
    total = activity.get('poblacion_estimada') if operational else activity['estudiantes']
    if total != sum(counts.values()) or activity.get('estudiantes_ids') or operational and activity.get('estudiantes'):
        raise InputError('Población conjunta incompatible; no se admite un padrón inventado')


def section_population(activity, section):
    if activity.get('poblacion_compartida') == VERSION:
        return activity['poblacion_por_seccion'][section]
    if 'sesion_fisica_id' in activity:
        return len(activity['estudiantes_por_seccion'][section])
    return activity['estudiantes']
