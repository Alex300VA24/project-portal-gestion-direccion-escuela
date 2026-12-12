"""Microinstancias reproducibles sin PostgreSQL: python -m unittest discover ..."""
import copy
from pathlib import Path
import sys
import unittest
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[4] / 'app/Modules/GestionHorarios/Engine/python'))

from ortools.sat.python import cp_model
from scripts.motor_aplicacion import ejecutar, normalizar, validar_operacion
from cpsat_hard.model import build
from cpsat_hard.exporting import schedule
from cpsat_hard.validation import validate


def instance():
    days = ['LUNES', 'MARTES', 'MIERCOLES']
    return {
        'contrato': 'HORARIOS_MOTOR_V1', 'periodo': 'PRUEBA', 'tiempo_limite': 3,
        'configuracion': {'calendario': {'dias': days, 'hora_inicial': 7, 'hora_final': 16,
            'receso': {'inicio': 13, 'fin': 14}, 'sabados_por_ciclo': {},
            'bloques_hora_base': [{'inicio': h, 'fin': h+1} for h in range(7, 16) if h != 13]}},
        'secciones': [{'id': f'S{n}', 'curso_id': f'C{n}', 'nombre': f'Curso {n}', 'ciclo': 2,
            'etiqueta': 'A', 'estado': 'ACTIVA', 'capacidad': 20, 'poblacion_estimada': 12,
            'horas': {'T': 2, 'P': 0, 'LAB': 0}, 'estudiantes': []} for n in (1, 2)],
        'actividades': [{'id': f'A{n}', 'seccion_id': f'S{n}', 'docente_id': 'D1',
            'sede_id': site, 'tipo': 'T', 'horas': 2, 'duraciones': [2], 'estudiantes': [],
            'poblacion_estimada': 12, 'repeticion': False, 'fuente_asignacion': 'PRUEBA'}
            for n, site in ((1, 'VALLE'), (2, 'TRUJILLO'))],
        'docentes': [{'id': 'D1', 'nombre': 'Docente de prueba', 'estado': 'ACTIVO'}],
        'ambientes': [{'id': site, 'codigo': site, 'nombre': site, 'tipo': 'AULA',
            'capacidad': 20, 'activo': True, 'sede_id': site} for site in ('VALLE', 'TRUJILLO')],
        'disponibilidades': [{'docente_id': 'D1', 'estado': 'DECLARADA',
            'franjas': [{'dia': day, 'inicio': 7, 'fin': 13} for day in days]}],
        'distribucion_sedes': {'version': 'SEDES_DOCENTES_V1', 'trujillo_id': 'TRUJILLO',
            'valle_id': 'VALLE', 'docentes': [{'docente_id': 'D1', 'habilitado_valle': True, 'dia_valle': 'LUNES'}]},
        'bloqueos': [], 'sesiones': [], 'alcance': []}


class CampusTest(unittest.TestCase):
    def test_generation_concentrates_valley_and_reserves_trujillo(self):
        e = instance()
        result = ejecutar(e)
        self.assertIn(result['estado'], ('OPTIMAL', 'FEASIBLE'), result)
        self.assertTrue(result['validacion_operativa']['valida'], result)
        self.assertTrue(result['validacion_historica']['cumple_reglas_con_datos_disponibles'])
        by_activity = {s['actividad_id']: s for s in result['sesiones']}
        self.assertEqual('LUNES', by_activity['A1']['dia'])
        self.assertNotEqual('LUNES', by_activity['A2']['dia'])
        self.assertEqual('VALLE', by_activity['A1']['ambiente_id'])

    def test_pending_day_prevents_solver_execution(self):
        e = instance(); e['distribucion_sedes']['docentes'][0]['dia_valle'] = None
        with patch('cpsat_hard.model.build') as construct:
            result = ejecutar(e)
            self.assertEqual('PREVALIDACION_FALLIDA', result['estado'])
            construct.assert_not_called()
        self.assertIn('pendiente', str(result))

    def test_insufficient_eight_hours_in_six_hours_is_prevalidated(self):
        e = instance(); e['actividades'][0].update(horas=8, duraciones=[2, 2, 2, 2])
        e['secciones'][0]['horas']['T'] = 8
        result = ejecutar(e)
        self.assertEqual('PREVALIDACION_FALLIDA', result['estado'])
        self.assertIn('8 horas asignadas', str(result))
        self.assertIn('solo 6 horas compatibles', str(result))

    def test_non_enabled_teacher_cannot_be_assigned_valley(self):
        e = instance(); e['distribucion_sedes']['docentes'][0].update(habilitado_valle=False, dia_valle=None)
        self.assertEqual('PREVALIDACION_FALLIDA', ejecutar(e)['estado'])

    def test_independent_validator_rejects_illegal_day_and_room(self):
        e = instance(); result = ejecutar(e)
        sessions = copy.deepcopy(result['sesiones'])
        sessions[0].update(dia='MIERCOLES', ambiente_id='TRUJILLO')
        self.assertFalse(validar_operacion(e, sessions)['valida'])

    def test_direct_model_rejects_forbidden_placements(self):
        e = instance(); i = normalizar(e); built = build(i)
        # Fuerza una candidata de Valle en otro día dentro del propio modelo CP-SAT.
        forbidden = next(j for j, c in enumerate(i.placements) if c.actividad_id == 'A1' and c.dia == 'MARTES')
        built.model.add(built.placements[forbidden] == 1)
        self.assertEqual(cp_model.INFEASIBLE, cp_model.CpSolver().solve(built.model))

    def test_raw_independent_validator_has_h24(self):
        e = instance(); i = normalizar(e); built = build(i); solver = cp_model.CpSolver()
        solver.solve(built.model); outcome = schedule(i, built, solver)
        outcome['sesiones_elegidas'][0]['dia'] = 'MARTES'
        report = validate(i, outcome)
        self.assertEqual('FAIL', report['reglas']['H24']['estado'])

    def test_day_change_requires_new_availability(self):
        e = instance(); e['distribucion_sedes']['docentes'][0]['dia_valle'] = 'MARTES'
        e['disponibilidades'][0]['franjas'] = [{'dia': 'LUNES', 'inicio': 7, 'fin': 13}]
        self.assertEqual('PREVALIDACION_FALLIDA', ejecutar(e)['estado'])
        e['disponibilidades'][0]['franjas'].append({'dia': 'MARTES', 'inicio': 9, 'fin': 11})
        result = ejecutar(e)
        self.assertIn(result['estado'], ('OPTIMAL', 'FEASIBLE'), result)
        self.assertEqual('MARTES', next(s['dia'] for s in result['sesiones'] if s['actividad_id'] == 'A1'))

    def test_existing_other_site_sessions_are_hard(self):
        e = instance(); e['distribucion_sedes']['sesiones_externas'] = [
            {'docente_id': 'D1', 'dia': 'LUNES', 'inicio': 7, 'fin': 13}]
        self.assertEqual('PREVALIDACION_FALLIDA', ejecutar(e)['estado'])

    def test_no_implicit_availability(self):
        e = instance(); e['disponibilidades'][0].update(estado='SIN_DECLARAR', franjas=[])
        self.assertEqual('PREVALIDACION_FALLIDA', ejecutar(e)['estado'])

    def test_enabled_teacher_without_activities_also_requires_day(self):
        e = instance(); e['distribucion_sedes']['docentes'].append({'docente_id': 'D2', 'habilitado_valle': True, 'dia_valle': None})
        self.assertEqual('PREVALIDACION_FALLIDA', ejecutar(e)['estado'])
        i = normalizar(e); built = build(i)
        self.assertEqual(cp_model.INFEASIBLE, cp_model.CpSolver().solve(built.model))

    def test_legacy_instance_and_non_enabled_trujillo_work(self):
        e = instance(); e['actividades'][0]['sede_id'] = 'TRUJILLO'
        e['distribucion_sedes']['docentes'][0].update(habilitado_valle=False, dia_valle=None)
        self.assertIn(ejecutar(e)['estado'], ('OPTIMAL', 'FEASIBLE'))
        e.pop('distribucion_sedes')
        e['configuracion']['calendario']['hora_final'] = 20
        e['configuracion']['calendario']['bloques_hora_base'] = [{'inicio': h, 'fin': h+1} for h in range(7, 20) if h != 13]
        self.assertIn(ejecutar(e)['estado'], ('OPTIMAL', 'FEASIBLE'))


if __name__ == '__main__':
    unittest.main()
