# Campus Virtual CEE — MVP local

Moodle 5.3 LTS con el tema institucional del CEE y datos de ejemplo, para mostrar el diseño del campus en una PC con Windows. Todo es portable: no instala servicios ni pide permisos de administrador.

| Componente | Versión | Dónde queda |
| --- | --- | --- |
| Moodle | 5.3 LTS | `moodle-local/moodle` |
| PostgreSQL | 18.6 | `moodle-local/pgsql` (datos en `moodle-local/pgdata`, puerto 5433) |
| PHP | 8.3 (servidor web integrado) | `moodle-local/php` |
| Tema CEE (`theme_cee`, hijo de Boost) | 1.0 (versión estable, 08/11/2026) | `tema-cee/` |
| Tutor IA del Grupo 5 (solo en la rama `campus-con-tutor`) | `G1B0Y/tutor-virtual-cee` con la lectura del campus | `tutor-ia/` |

## Campus y tutor IA en la misma PC (rama `campus-con-tutor`)

Esta rama trae el campus y, en `tutor-ia/`, el tutor IA con los cambios para leer los materiales del campus y responder solo de los cursos de cada usuario. Orden en la PC servidor:

1. **Tutor:** sigue `tutor-ia/docs/GUIA_INTEGRACION_CAMPUS.md`, secciones 3 y 4: Docker Desktop, `copy .env.example .env` (con una contraseña propia en `POSTGRES_PASSWORD`) y modelos. No cargues cursos a mano.
2. **Campus:** `instalar-servidor.ps1 -Dominio … -MemoriaPgMb 512 -ProcesosPhp 8 -RutaTutor <ruta>\tutor-ia` (ver [Con el tutor IA en la misma PC](#con-el-tutor-ia-en-la-misma-pc)). Genera la clave del tutor, la pone en el campus y en `tutor-ia\.env`.
3. **Apache → tutor:** copia `tutor-ia\infra\cee\apache-tutor.conf` a `C:\CEE-Campus\apps\Apache24\conf\extra\tutor-cee.conf` y reinicia `cee-apache`.
4. **Arrancar el tutor:** en `tutor-ia`, `docker compose -f docker-compose.yml -f docker-compose.cee.yml up -d --build`.

Desde ahí todo es automático:

- el chat aparece en el campus para quien inició sesión;
- el tutor lee los PDF de los cursos cada 5 minutos;
- cada usuario recibe respuestas solo de sus cursos y del material general de la portada.

## Uso

1. `instalar.bat`: la primera vez descarga unos 560 MB de las fuentes oficiales, instala Moodle y carga los datos de ejemplo (10–15 min).
2. `iniciar.bat`: arranca PostgreSQL, el servidor web y el cron, y abre http://localhost:8080
3. `detener.bat`: apaga todo.

## Cuentas de ejemplo

Contraseña de todas las cuentas: `Campus-2026`. El administrador usa `Admin-2026`. Se entra con el nombre de usuario, no con el correo.

| Rol del CEE | Rol de Moodle | Usuario | Entra a | Qué ver |
| --- | --- | --- | --- | --- |
| Administrador | Administrador del sitio | `admin` | Administración del sitio | Administración del sitio, usuarios, roles y apariencia |
| Coordinador académico | Gestor en la categoría CEE | `lramirez` | Gestión de cursos | Gestión de cursos, curso en borrador, matrículas, informes |
| Docente | Profesor | `cmendoza` | Área personal | Calificar entregas, avisos, libro de calificaciones |
| Estudiante | Estudiante | `mfernandez` | Área personal | Línea de tiempo, entregas, notas 0–20, mensajes |

Solo el administrador puede cambiar el Área personal (Apariencia > Área personal por defecto); el resto de cuentas no ve «Modo de edición» allí. El docente y la coordinadora sí lo ven dentro de los cursos, porque pueden editarlos.

Para ver quién tiene qué rol: Administración del sitio > Informes > Informes personalizados > «Usuarios y roles en los cursos» y «Roles en las categorías».

Hay 14 estudiantes más (por ejemplo, `luis.gutierrez@cee.local`) y otros dos docentes: `ana.paredes@cee.local` y `jorge.salazar@cee.local`.

## Datos de ejemplo

Todos son ficticios. Las fechas se calculan desde el día en que se ejecuta la instalación, así que siempre hay una semana en curso, entregas próximas y notas publicadas:

- **Gestión de Proyectos con PMBOK 7**: en la semana 5 de 8, con entregas calificadas, un caso por vencer y un foro de debate.
- **Excel Avanzado** y **Power BI**: iniciados hace 2 semanas y 1 semana, respectivamente.
- **Diplomado en Gestión Pública**: empieza en 3 semanas.
- **Lean Six Sigma**: terminado, con notas finales.
- **Seguridad y Salud en el Trabajo**: en borrador, visible solo para el personal (RF-10).

Además hay avisos del docente, mensajes, clases en vivo en el calendario, materiales en PDF y portadas de curso con el isotipo del CEE. El script está en `datos-demo/`.

También completa los requisitos de la matriz que no vienen listos en Moodle:

- **Política de privacidad** (RNF-06, Ley N.° 29733): toda cuenta nueva debe aceptarla en su primer ingreso. Las cuentas ficticias de la demo ya la aceptaron. El texto es una base y debe revisarlo el área legal de la UNI.
- **Plantilla de curso CEE** (RF-11): curso oculto con 8 semanas, sílabo y una tarea sobre 20. La coordinadora lo copia desde Gestión de cursos > Copiar curso.
- **Cohorte del diplomado** (RF-14): la promoción de DGP-2026-II se matricula como grupo, con una cohorte sincronizada.
- **Cuestionario** (RF-18): autoevaluación de 5 preguntas en la semana 5 de PMBOK, calificada sobre 20.
- **Asistencia** (plugin `mod_attendance`, que el instalador descarga fijado en un commit): cada semana de la plantilla y de PMBOK tiene una actividad «Asistencia · Semana N» con la sesión de la clase en vivo (martes, 7:00 p. m.). No lleva nota, para no alterar la escala de 0 a 20; el porcentaje se ve en el informe de asistencia. En PMBOK ya está tomada la asistencia de las clases pasadas.
- **Código y periodo**: cada curso tiene los campos «Código del curso» (GP) y «Periodo» (2026-II), aparte del nombre. El nombre corto y el número ID siguen siendo la edición (GP-2026-II), porque Moodle los exige únicos y el código se repite en cada edición. Los campos se ven en el listado de cursos y solo los editan la coordinación y el administrador.

Las reglas de los diagramas BPMN que Moodle no trae están en el plugin `local_cee` (`local-cee/`):

- **Carga docente** (BPMN 2): un docente dicta como máximo dos cursos en curso (sin fecha de fin o que aún no terminan). Si se le asigna un tercero como Profesor, Moodle no lo asocia y envía a la coordinación académica (Gestor) la notificación «Requerimiento de docente».
- **Cierre del curso** (BPMN 3): cuando un estudiante ya tiene nota en todas las actividades, se compara su nota final con la mínima aprobatoria (11). Si aprobó, la coordinación académica recibe la notificación «Certificado de aprobación». Si no aprobó, el estudiante descarga su certificado de participación en PDF desde el curso.

- **Cuentas nuevas**: toda cuenta que crea la administración (formulario, carga por CSV o servicio web) debe cambiar su contraseña en el primer ingreso, aunque no se marque la casilla «Forzar cambio de contraseña». Pasa lo mismo cuando la administración le pone una contraseña nueva a una cuenta que ya existe. No aplica a las cuentas creadas por la línea de comandos, como las de la demo y las de las pruebas de estrés.

Las notificaciones llegan a la campana de Moodle; no usan correo.

Las cuentas se bloquean tras 10 intentos fallidos en 30 minutos. Se desbloquean solas a los 30 minutos, o antes con «Desbloquear cuenta» en el perfil del usuario.

Mientras no haya correo, no uses «Generar contraseña y notificar al usuario», porque la contraseña no le llegará a nadie. Escribe una contraseña inicial y entrégasela al usuario. El campus le pedirá cambiarla al entrar.

Siguen pendientes, porque dependen del CEE: el correo (RF-02 y RF-24, falta su servidor SMTP) y el inicio de sesión institucional (RF-03).

## Pruebas

Con el campus en marcha:

```powershell
moodle-local\php\php.exe pruebas\pruebas_sistema.php
powershell -ExecutionPolicy Bypass -File pruebas\prueba_respaldo.ps1
```

El primero revisa el acceso, los permisos de cada rol y la configuración (49 casos), sin cambiar nada. El segundo hace un respaldo con `pg_dump` y `robocopy`, lo restaura en una base aparte y restaura un curso en uno nuevo; al terminar borra lo restaurado (5 casos). Los resultados quedan en `pruebas/resultados-*.json`, y el detalle está en `Reporte_de_Pruebas_Campus_Virtual_CEE.docx`.

### Pruebas de estrés

Se corren sobre la misma pila del servidor (Apache + mod_fcgid + PHP + PostgreSQL), limitada a 4 GB de RAM y 4 núcleos con un Job Object de Windows. No hace falta ser administrador:

```powershell
powershell -ExecutionPolicy Bypass -File pruebas\estres\entorno.ps1 -Accion iniciar
moodle-local\php\php.exe pruebas\estres\preparar.php
python pruebas\estres\carga.py
moodle-local\php\php.exe pruebas\estres\preparar.php --limpiar
powershell -ExecutionPolicy Bypass -File pruebas\estres\entorno.ps1 -Accion detener
```

`entorno.ps1` necesita Apache Lounge en `moodle-local/apache` (las mismas descargas de `instalar-servidor.ps1`) y usa el puerto 8080, así que primero detiene el campus local. `preparar.php` crea 2001 cuentas `estres*` y cursos `EST-*` de 30 a 2000 participantes. `carga.py` mide dos cosas: cuántos usuarios simultáneos aguanta el campus (pasa si el 95 % de las páginas responde en menos de 3 s y fallan menos del 1 %) y cómo responden las páginas del docente según el tamaño del curso. Los resultados quedan en `pruebas/resultados-estres.json`.

Resultado del 10/11/2026 (4 GB y 4 núcleos, 8 procesos de PHP según la regla del servidor):

| Prueba | Resultado |
| --- | --- |
| Usuarios activos a la vez (una página cada 5–15 s) | 50 pasan (p95 2,3 s, RAM 412 MB); 75 ya no (p95 4,7 s); 100 no (p95 11,5 s) |
| Participantes por curso | Hasta 2000 sin problema: las páginas del docente van paginadas y responden en menos de 0,5 s. Solo «Ver todos» en Participantes crece: 1,1 s con 500, 1,9 s con 1000 y 3,6 s con 2000 |

El límite lo ponen la CPU y los 8 procesos de PHP, no la memoria (el pico fue de 484 MB). Antes de la prueba se guarda la base en `moodle-local/respaldos/antes-de-estres.dump`; restaurarla deja el campus como estaba.

Para volver a empezar desde cero: ejecuta `detener.bat`, borra `moodle-local/pgdata`, `moodle-local/moodledata` y `moodle-local/moodle/config.php`, y vuelve a ejecutar `instalar.bat`. Lo ya descargado se reutiliza.

## Límites del entorno local

- Usa el servidor web integrado de PHP, que atiende una petición a la vez. Sirve para mostrar el diseño, pero no para pruebas de carga. En el servidor se usa Apache + mod_fcgid (ver «Servidor con Windows»).
- No envía correos (`$CFG->noemailever`) y funciona sin HTTPS.
- La base de datos solo escucha en `localhost`. Su contraseña se genera al instalar y se guarda en `moodle-local/db-credenciales.txt`.
- No subas `moodle-local/` al repositorio. Lo que se versiona es `tema-cee/`, `local-cee/`, `datos-demo/` y `scripts/`.

## Servidor con Windows

La PC servidor del CEE tiene Windows. `instalar-servidor.bat` (clic derecho > Ejecutar como administrador) instala el campus en `C:\CEE-Campus` con:

| Componente | Cómo queda |
| --- | --- |
| Apache 2.4 (Apache Lounge) + mod_fcgid + PHP 8.3 NTS | Servicio `cee-apache`, puertos 80 y 443 |
| PostgreSQL 18 | Servicio `cee-postgresql`, puerto 5432, solo acepta conexiones locales |
| Cron de Moodle | Tarea programada «CEE Campus - cron», cada minuto, como SYSTEM |
| Respaldo | Tarea «CEE Campus - respaldo», a las 2:00: `pg_dump` (14 días) y copia de `moodledata` |

Con certificado (HTTPS):

```powershell
.\scripts\servidor\instalar-servidor.ps1 -Dominio campus.cee.uni.edu.pe -Certificado C:\certs\campus.pem -ClavePrivada C:\certs\campus.key -CorreoAdmin soporte@cee.uni.edu.pe -DestinoRespaldo D:\respaldos-cee
```

Sin `-Certificado` funciona solo por HTTP, para pruebas en la red local. Si no hay certificado institucional, [win-acme](https://www.win-acme.com/) obtiene uno gratis de Let's Encrypt (el dominio debe apuntar a la PC y el puerto 80 debe estar abierto desde internet). No carga los datos de ejemplo, salvo con `-ConDatosDemo`. La contraseña del usuario `admin` y las de la base de datos quedan en `C:\CEE-Campus\credenciales.txt`, que solo pueden leer los administradores.

### Con el tutor IA en la misma PC

El tutor del Grupo 5 ([G1B0Y/tutor-virtual-cee](https://github.com/G1B0Y/tutor-virtual-cee)) corre en Docker en la misma PC y usa ~3–3,5 GB. Para dejarle memoria, se baja la de Moodle con dos parámetros:

```powershell
.\scripts\servidor\instalar-servidor.ps1 -Dominio campus.cee.uni.edu.pe -Certificado C:\certs\campus.pem -ClavePrivada C:\certs\campus.key -MemoriaPgMb 512 -ProcesosPhp 8
```

| Parámetro | Sin indicarlo (8 GB) | Con el tutor |
| --- | --- | --- |
| `-MemoriaPgMb`: `shared_buffers` de PostgreSQL | 2048 MB (1/4 de la RAM, máx. 2 GB) | 512 MB |
| `effective_cache_size` (sale del anterior: 4 veces, hasta la mitad de la RAM) | 4096 MB (la mitad de la RAM) | 2048 MB |
| `-ProcesosPhp`: `FcgidMaxProcesses` de Apache | 16 (2 por GB, entre 8 y 32) | 8 |

Se aplican en cada ejecución, también sobre una instalación existente: PostgreSQL se reinicia solo si cambia `shared_buffers`. Sin los parámetros vuelve al cálculo automático. La prueba de estrés del 10/11 corrió con 8 procesos, pero sin el tutor encendido: con los dos a la vez hay que volver a medir en la PC del CEE, porque Ollama compite por la CPU.

Para publicar el tutor en `/tutor/`, copia su `infra/cee/apache-tutor.conf` a `C:\CEE-Campus\apps\Apache24\conf\extra\tutor-cee.conf` y reinicia `cee-apache`. El `httpd.conf` generado ya lo incluye con `IncludeOptional` (si el archivo no está, Apache arranca igual) y, en `/tutor/`:

- quita la cookie de sesión de Moodle antes de pasar la solicitud al tutor;
- solo deja pasar `/tutor/api/` y `/tutor/widget/tutor-cee.js` (su página de piloto no se publica);
- responde con `Content-Security-Policy: sandbox`, para que ninguna página suya corra con el origen del campus;
- con HTTPS, va dentro del `VirtualHost` 443, así que no responde por HTTP sin cifrar.

El chat del tutor lo agrega `local_cee` en todas las páginas de quien inició sesión (`/tutor/widget/tutor-cee.js` y `/tutor/api`, configurables en *Plugins locales > Reglas del CEE*). No hay que pegar nada en *HTML adicional*. Ese código corre en todas las páginas, también en las de administración: instala solo una versión revisada del tutor.

#### Materiales de los cursos para el tutor

El campus es la **única** fuente: el docente sube sus PDF al curso y el tutor los lee de aquí. Nadie carga nada a mano en el tutor; si alguien lo hace (carpetas de `corpus/`, FAQs del CSV), el tutor lo quita en su siguiente revisión. El tutor no guarda copias de los archivos: los baja a un temporal, extrae el texto y los vectores con los que busca, y borra el temporal.

- **La clave se configura sola.** `instalar-servidor.ps1` genera la clave del tutor, la guarda en `credenciales.txt`, la pone en el campus y escribe los valores para el tutor (`CAMPUS_URL`, `CAMPUS_HOST`, `CAMPUS_CLAVE`) en `C:\CEE-Campus	utor-campus.env`. Con `-RutaTutor <carpeta del tutor>` los escribe directamente en su `.env`. Después se aplican en el tutor con `docker compose up -d api`.
- **Material general** (reglamento, guías del CEE): se sube como **Archivo** o **Carpeta** a la portada del sitio. El tutor se lo muestra a todos, sin importar sus cursos.
- El tutor revisa la lista cada `CAMPUS_CADA_MINUTOS` (5 por defecto). Si nada cambió, el campus responde 304 y el tutor no hace nada más.
- *Plugins locales > Materiales del tutor IA* muestra qué lee el tutor y qué no, con el motivo.
- En local (`iniciar.bat`), el tutor usa `CAMPUS_URL=http://host.docker.internal:8080` y `CAMPUS_HOST=localhost:8080`. La clave se pone a mano una vez, en *Reglas del CEE* y en el `.env` del tutor, y el chat apunta a `http://localhost:8090/widget/tutor-cee.js` y `http://localhost:8090/api`.

Qué lee: los PDF de las actividades **Archivo** y **Carpeta** que un estudiante matriculado ve hoy. Por eso el curso, la sección y la actividad tienen que estar visibles, sin restricciones de acceso (fecha, grupo o avance), y la actividad no puede estar en proceso de borrado. De una actividad Archivo se lee solo el archivo principal. El tutor solo entiende PDF con texto: un Word, un PowerPoint o un PDF escaneado no le sirven (el escaneado queda anotado con su error).

| En el campus | En el tutor (próxima revisión) |
| --- | --- |
| Curso nuevo con materiales, o PDF nuevo en un curso | Se descarga y se carga |
| PDF reemplazado | Versión nueva; la anterior y sus fragmentos se borran |
| Curso o actividad renombrados | Cambia el título con el que cita la fuente, sin volver a procesar el PDF |
| Actividad o sección ocultas, con restricción, borradas; archivo quitado de una carpeta; curso oculto o borrado | Se borra el documento con sus fragmentos |
| Lo oculto vuelve a mostrarse | Se carga de nuevo |
| Campus apagado o descarga a medias | No se borra nada; se reintenta en la siguiente revisión |

La clave solo sirve para la lista y para bajar los PDF que están en ella: no da acceso a entregas, archivos ocultos ni datos de usuarios. Las direcciones son `/local/cee/tutor/materiales.php` y `/local/cee/tutor/archivo.php?id=…`, con la cabecera `X-Clave-Tutor`.

La lectura es global: cada PDF se baja y se procesa una sola vez, no una vez por alumno matriculado.

#### Cada usuario pregunta solo por sus cursos

El tutor responde a cada usuario solo con el material de sus cursos, más el material general de la portada. El `<script>` que agrega `local_cee` ya lleva `data-token`: el widget pide en `/local/cee/tutor/token.php`, con la sesión de Moodle, un token firmado con la clave del tutor (HMAC-SHA256) y lo manda en cada pregunta. El token vence en una hora; si venció, el widget pide otro. Lleva solo:

- un id opaco del usuario, sin nombre ni correo; el tutor lo usa para el límite de preguntas por minuto;
- los ids de sus cursos. Para estudiantes y docentes son sus matrículas activas; la coordinación también recibe los cursos que su rol le deja ver. Administración y gestión del sitio reciben `*`, es decir, todos los cursos;
- el vencimiento.

Si alguien cambia los cursos del token en el navegador, la firma deja de coincidir y el tutor lo rechaza. Sin sesión (por ejemplo, en la página de acceso), el tutor responde solo con el material general.

Requisitos de la PC:

- Windows 11 Pro actualizado o Windows Server, de 64 bits. Windows 10 ya no recibe parches de seguridad.
- Nada escuchando en los puertos 80, 443 y 5432 (IIS, XAMPP, otro PostgreSQL). El script se detiene si los encuentra ocupados.
- IP fija en la red del CEE y, para usarlo desde fuera, el dominio y la apertura de puertos que gestione la UNI.
- El script desactiva la suspensión y la hibernación. Configura en Windows Update un horario de reinicio fuera de clases: los servicios y las tareas arrancan solos al reiniciar.

Al terminar falta configurar el correo saliente (Administración del sitio > Servidor > Correo electrónico).

Para actualizar el tema, vuelve a ejecutar el script: omite lo ya instalado. Ten en cuenta que vuelve a aplicar los ajustes de `datos-demo/cargar_datos.php`, así que pisa los cambios hechos a mano en esos mismos ajustes. Para administrar los servicios:

```powershell
Restart-Service cee-apache, cee-postgresql
```

Para restaurar un respaldo: detén `cee-apache`, ejecuta `pg_restore --clean -h 127.0.0.1 -U moodle -d moodle C:\CEE-Campus\respaldos\moodle-<fecha>.dump` y copia de vuelta `respaldos\moodledata` con `robocopy`.

### Diferencias con un servidor Linux

- PHP-FPM no existe en Windows; mod_fcgid cumple esa función y recicla los procesos de PHP.
- Nginx para Windows es experimental, e IIS en Windows 10/11 limita las solicitudes simultáneas. Por eso se usa Apache.
- cron se reemplaza por el Programador de tareas, y systemd por los servicios de Windows.
- La ruta de instalación no puede tener espacios (mod_fcgid no la admite en el ejecutable de PHP).

## Estructura

```text
tema-cee/        Tema institucional (theme_cee) (RF-30)
local-cee/       Reglas del CEE (local_cee): carga docente, alerta de aprobación y certificado de participación
datos-demo/      Configuración del sitio y datos de ejemplo (PHP CLI de Moodle)
scripts/         Instalación, inicio y parada (PowerShell); scripts/servidor/ para la PC servidor
pruebas/         Pruebas del sistema, de respaldo y restauración y de estrés (pruebas/estres/)
marketing/       Especificación y guía de la imagen de la pantalla de acceso
moodle-local/    Moodle, PHP, PostgreSQL y datos (se genera; no se versiona)
assets/          Logotipos originales
```
