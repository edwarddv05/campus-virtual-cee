"""Pruebas de estrés del campus CEE.

1. Usuarios simultáneos: escalones de N estudiantes con sesión iniciada que navegan como
   en una semana de clase (Área personal, curso, material, tarea, asistencia y notas),
   con una pausa de 5 a 15 s entre páginas. Un escalón pasa si el 95 % de las páginas
   responde en menos de 3 s y fallan menos del 1 %.
2. Participantes por curso: el docente abre las páginas que crecen con la matrícula
   (participantes, calificador, tomar asistencia, calificar tareas) en cursos de 30 a
   2000 participantes. Pasa si la mediana queda bajo 5 s.

Requiere el entorno de estrés en marcha (pruebas/estres/entorno.ps1 -Accion iniciar) y los
datos de pruebas/estres/preparar.php.

    python pruebas/estres/carga.py                     # todo
    python pruebas/estres/carga.py --solo concurrencia --escalones 25 50 100
"""
import argparse
import json
import random
import re
import statistics
import subprocess
import threading
import time
from datetime import datetime
from pathlib import Path

import requests

BASE = 'http://localhost:8080'
CLAVE = 'Estres-2026'
RAIZ = Path(__file__).resolve().parents[2]
P95_MAX = 3.0
ERROR_MAX = 0.01
MEDIANA_DOCENTE_MAX = 5.0


def iniciar_sesion(usuario):
    s = requests.Session()
    s.headers['User-Agent'] = 'CEE-prueba-de-estres'
    html = s.get(f'{BASE}/login/index.php', timeout=60).text
    token = re.search(r'name="logintoken" value="([^"]+)"', html).group(1)
    r = s.post(f'{BASE}/login/index.php', data={'username': usuario, 'password': CLAVE, 'logintoken': token},
               timeout=60)
    if 'login/index.php' in r.url or 'sesskey' not in r.text:
        raise RuntimeError(f'No se pudo iniciar sesión con {usuario}')
    return s, r.text


def sesskey(html):
    return re.search(r'"sesskey":"([^"]+)"', html).group(1)


def estado_job():
    """Memoria del Job Object (pico desde que se creó) y procesos activos."""
    r = subprocess.run(['powershell', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File',
                        str(RAIZ / 'pruebas/estres/entorno.ps1'), '-Accion', 'estado'],
                       capture_output=True, text=True)
    try:
        return json.loads(r.stdout.strip().splitlines()[-1])
    except (ValueError, IndexError):
        return None


def percentil(valores, p):
    if not valores:
        return None
    v = sorted(valores)
    return v[min(len(v) - 1, int(round(p / 100 * (len(v) - 1))))]


class Estudiante(threading.Thread):
    def __init__(self, usuario, fin, registro, candado):
        super().__init__(daemon=True)
        self.usuario, self.fin, self.registro, self.candado = usuario, fin, registro, candado

    def medir(self, nombre, metodo, url, **kw):
        t = time.perf_counter()
        ok = False
        try:
            r = self.s.request(metodo, url, timeout=60, **kw)
            ok = pagina_valida(r) if metodo == 'GET' else (r.status_code == 200 and '"error":true' not in r.text)
            texto = r.text
        except requests.RequestException:
            texto = ''
        dur = time.perf_counter() - t
        with self.candado:
            self.registro.append((nombre, dur, ok))
        return texto

    def run(self):
        try:
            t = time.perf_counter()
            self.s, html = iniciar_sesion(self.usuario)
            with self.candado:
                self.registro.append(('acceso', time.perf_counter() - t, True))
        except Exception:
            with self.candado:
                self.registro.append(('acceso', 0, False))
            return
        clave = sesskey(html)
        curso = None
        enlaces = {}
        while time.time() < self.fin:
            paso = random.random()
            if curso is None or paso < .2:
                self.medir('area_personal', 'GET', f'{BASE}/my/')
                # Lo que pide el bloque «Vista general de curso» desde el navegador.
                self.medir('area_personal_ajax', 'POST',
                           f'{BASE}/lib/ajax/service.php?sesskey={clave}&info=core_course_get_enrolled_courses_by_timeline_classification',
                           json=[{'index': 0, 'methodname': 'core_course_get_enrolled_courses_by_timeline_classification',
                                  'args': {'offset': 0, 'limit': 12, 'classification': 'all', 'sort': 'fullname'}}])
                if curso is None:
                    c = cursos()['2000']
                    curso = c['curso']
                    enlaces = {m: c[m] for m in ('page', 'assign', 'attendance')}
                    self.medir('curso', 'GET', f'{BASE}/course/view.php?id={curso}')
            elif paso < .45:
                self.medir('curso', 'GET', f'{BASE}/course/view.php?id={curso}')
            elif paso < .65 and enlaces.get('page'):
                self.medir('material', 'GET', f'{BASE}/mod/page/view.php?id={random.choice(enlaces["page"])}')
            elif paso < .8 and enlaces.get('assign'):
                self.medir('tarea', 'GET', f'{BASE}/mod/assign/view.php?id={random.choice(enlaces["assign"])}')
            elif paso < .9 and enlaces.get('attendance'):
                self.medir('asistencia', 'GET', f'{BASE}/mod/attendance/view.php?id={random.choice(enlaces["attendance"])}')
            else:
                self.medir('notas', 'GET', f'{BASE}/grade/report/user/index.php?id={curso}')
            time.sleep(random.uniform(5, 15))


def escalon(n, duracion, rampa):
    registro, candado = [], threading.Lock()
    fin = time.time() + rampa + duracion
    hilos = [Estudiante(f'estres{i:04d}', fin, registro, candado) for i in range(1, n + 1)]
    for h in hilos:
        h.start()
        time.sleep(rampa / n)
    for h in hilos:
        h.join()
    paginas = [d for nombre, d, ok in registro if nombre != 'acceso' and ok]
    errores = sum(1 for _, _, ok in registro if not ok)
    accesos = [d for nombre, d, ok in registro if nombre == 'acceso' and ok]
    total = len(registro)
    por_pagina = {}
    for nombre, d, ok in registro:
        if ok:
            por_pagina.setdefault(nombre, []).append(d)
    res = {
        'usuarios': n,
        'paginas': len(paginas),
        'paginas_por_segundo': round(len(paginas) / duracion, 2),
        'p50_s': round(percentil(paginas, 50) or 0, 3),
        'p95_s': round(percentil(paginas, 95) or 0, 3),
        'max_s': round(max(paginas, default=0), 3),
        'errores': errores,
        'tasa_error': round(errores / total, 4) if total else 1,
        'acceso_p95_s': round(percentil(accesos, 95) or 0, 3),
        'p95_por_pagina_s': {k: round(percentil(v, 95), 3) for k, v in sorted(por_pagina.items())},
        'memoria': estado_job(),
    }
    res['pasa'] = res['p95_s'] < P95_MAX and res['tasa_error'] < ERROR_MAX
    return res


def prueba_concurrencia(escalones, duracion, rampa):
    print(f'\n== Usuarios simultáneos (p95 < {P95_MAX} s y errores < {ERROR_MAX:.0%}) ==')
    print(f'{"usuarios":>9} {"pág/s":>6} {"p50":>6} {"p95":>6} {"máx":>6} {"error":>6} {"RAM pico":>9}  resultado')
    resultados = []
    for n in escalones:
        r = escalon(n, duracion, rampa)
        resultados.append(r)
        ram = f'{r["memoria"]["pico_mb"]} MB' if r['memoria'] else '-'
        print(f'{n:>9} {r["paginas_por_segundo"]:>6} {r["p50_s"]:>6} {r["p95_s"]:>6} {r["max_s"]:>6} '
              f'{r["tasa_error"]:>6.1%} {ram:>9}  {"pasa" if r["pasa"] else "NO pasa"}')
        if not r['pasa']:
            break
        time.sleep(10)
    return resultados


def cursos():
    return json.loads((RAIZ / 'pruebas/estres/cursos.json').read_text(encoding='utf-8'))


def pagina_valida(r):
    """200, sin redirección a acceso o error, y con el contenido principal de Moodle."""
    return (r.status_code == 200 and 'login/index.php' not in r.url and 'error' not in r.url
            and 'id="region-main"' in r.text and 'errorcode' not in r.text)


def prueba_participantes(repeticiones):
    print(f'\n== Participantes por curso (mediana del docente < {MEDIANA_DOCENTE_MAX} s) ==')
    resultados = []
    for n, c in cursos().items():
        s, _ = iniciar_sesion(c['docente'])
        cid, tarea, asis = c['curso'], c['assign'][0], c['attendance'][0]
        paginas = {
            'curso': f'/course/view.php?id={cid}',
            'participantes': f'/user/index.php?id={cid}',
            'participantes_todos': f'/user/index.php?id={cid}&perpage=5000',
            'calificador': f'/grade/report/grader/index.php?id={cid}',
            'calificar_tarea': f'/mod/assign/view.php?id={tarea}&action=grading',
            'informe_asistencia': f'/mod/attendance/report.php?id={asis}&view=5',
            'tomar_asistencia': f'/mod/attendance/take.php?id={asis}&sessionid={c["sesion"]}&grouptype=0',
        }
        fila = {'participantes': int(n), 'mediana_s': {}, 'errores': []}
        for nombre, ruta in paginas.items():
            tiempos = []
            for _ in range(repeticiones):
                t = time.perf_counter()
                r = s.get(BASE + ruta, timeout=300)
                tiempos.append(time.perf_counter() - t)
                if not pagina_valida(r):
                    fila['errores'].append(nombre)
            fila['mediana_s'][nombre] = round(statistics.median(tiempos), 3)
        fila['errores'] = sorted(set(fila['errores']))
        fila['peor_s'] = max(fila['mediana_s'].values())
        fila['memoria'] = estado_job()
        fila['pasa'] = fila['peor_s'] < MEDIANA_DOCENTE_MAX and not fila['errores']
        resultados.append(fila)
        detalle = '  '.join(f'{k}={v}' for k, v in fila['mediana_s'].items())
        print(f'{n:>6}  {"pasa" if fila["pasa"] else "NO pasa"}  {detalle}'
              + (f'  errores={fila["errores"]}' if fila['errores'] else ''))
    return resultados


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--solo', choices=['concurrencia', 'participantes'])
    ap.add_argument('--escalones', type=int, nargs='+', default=[25, 50, 100, 150, 200, 300, 400, 500])
    ap.add_argument('--duracion', type=int, default=90, help='segundos medidos por escalón')
    ap.add_argument('--rampa', type=int, default=30, help='segundos para que entren los usuarios')
    ap.add_argument('--repeticiones', type=int, default=3)
    a = ap.parse_args()
    salida = RAIZ / 'pruebas/resultados-estres.json'
    datos = json.loads(salida.read_text(encoding='utf-8')) if salida.exists() else {}
    datos.update({'fecha': datetime.now().isoformat(timespec='seconds'),
                  'entorno': 'Apache 2.4 + mod_fcgid + PHP 8.3 + PostgreSQL 18 en un Job Object de 4 GB y 4 núcleos '
                             '(i5-12400F); generador de carga fuera del límite'})
    if a.solo in (None, 'participantes'):
        datos['participantes_por_curso'] = prueba_participantes(a.repeticiones)
    if a.solo in (None, 'concurrencia'):
        datos['usuarios_simultaneos'] = prueba_concurrencia(a.escalones, a.duracion, a.rampa)
    salida.write_text(json.dumps(datos, ensure_ascii=False, indent=2), encoding='utf-8')
    print(f'\nResultados en {salida}')


if __name__ == '__main__':
    main()
