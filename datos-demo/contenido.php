<?php
// Contenido ficticio del MVP: personas, cursos, semanas, avisos y mensajes.
// «inicio» es la semana de inicio respecto a la actual (-4 = empezó hace 4 semanas).
// En las tareas, «dia» cuenta desde el lunes de su semana (6 = domingo).

$estudiantes = ['mfernandez', 'lgutierrez', 'rhuaman', 'dcastillo', 'pmorales', 'acondori', 'vsanchez',
    'jtorres', 'crojas', 'fnunez', 'gespinoza', 'rquispe', 'sherrera', 'mcabrera', 'kvillanueva'];

return [
    'personas' => [
        ['usuario' => 'lramirez', 'nombre' => 'Lucía', 'apellido' => 'Ramírez Torres', 'correo' => 'coordinacion@cee.local',
            'area' => 'Coordinación académica', 'perfil' => '<p>Coordinadora académica del CEE.</p>'],
        ['usuario' => 'cmendoza', 'nombre' => 'Carlos', 'apellido' => 'Mendoza Ríos', 'correo' => 'docente@cee.local',
            'area' => 'Docente', 'perfil' => '<p>Ingeniero industrial, PMP. Quince años dirigiendo proyectos de infraestructura.</p>'],
        ['usuario' => 'aparedes', 'nombre' => 'Ana', 'apellido' => 'Paredes Quispe', 'correo' => 'ana.paredes@cee.local',
            'area' => 'Docente', 'perfil' => '<p>Especialista en analítica de negocios y mejora de procesos.</p>'],
        ['usuario' => 'jsalazar', 'nombre' => 'Jorge', 'apellido' => 'Salazar Vega', 'correo' => 'jorge.salazar@cee.local',
            'area' => 'Docente', 'perfil' => '<p>Consultor en inteligencia de negocios y seguridad industrial.</p>'],
        ['usuario' => 'mfernandez', 'nombre' => 'María', 'apellido' => 'Fernández Rojas', 'correo' => 'estudiante@cee.local',
            'area' => 'Estudiante', 'perfil' => '<p>Analista de operaciones. Participante del programa 2026-II.</p>'],
        ['usuario' => 'lgutierrez', 'nombre' => 'Luis', 'apellido' => 'Gutiérrez Chávez', 'correo' => 'luis.gutierrez@cee.local'],
        ['usuario' => 'rhuaman', 'nombre' => 'Rosa', 'apellido' => 'Huamán Flores', 'correo' => 'rosa.huaman@cee.local', 'ciudad' => 'Huancayo'],
        ['usuario' => 'dcastillo', 'nombre' => 'Diego', 'apellido' => 'Castillo Vargas', 'correo' => 'diego.castillo@cee.local'],
        ['usuario' => 'pmorales', 'nombre' => 'Patricia', 'apellido' => 'Morales León', 'correo' => 'patricia.morales@cee.local', 'ciudad' => 'Arequipa'],
        ['usuario' => 'acondori', 'nombre' => 'Alberto', 'apellido' => 'Condori Mamani', 'correo' => 'alberto.condori@cee.local', 'ciudad' => 'Puno'],
        ['usuario' => 'vsanchez', 'nombre' => 'Valeria', 'apellido' => 'Sánchez Ortiz', 'correo' => 'valeria.sanchez@cee.local'],
        ['usuario' => 'jtorres', 'nombre' => 'José', 'apellido' => 'Torres Medina', 'correo' => 'jose.torres@cee.local', 'ciudad' => 'Trujillo'],
        ['usuario' => 'crojas', 'nombre' => 'Carmen', 'apellido' => 'Rojas Delgado', 'correo' => 'carmen.rojas@cee.local'],
        ['usuario' => 'fnunez', 'nombre' => 'Fernando', 'apellido' => 'Núñez Alvarado', 'correo' => 'fernando.nunez@cee.local', 'ciudad' => 'Callao'],
        ['usuario' => 'gespinoza', 'nombre' => 'Gabriela', 'apellido' => 'Espinoza Ruiz', 'correo' => 'gabriela.espinoza@cee.local'],
        ['usuario' => 'rquispe', 'nombre' => 'Ricardo', 'apellido' => 'Quispe Huanca', 'correo' => 'ricardo.quispe@cee.local', 'ciudad' => 'Cusco'],
        ['usuario' => 'sherrera', 'nombre' => 'Sofía', 'apellido' => 'Herrera Campos', 'correo' => 'sofia.herrera@cee.local'],
        ['usuario' => 'mcabrera', 'nombre' => 'Miguel', 'apellido' => 'Cabrera Soto', 'correo' => 'miguel.cabrera@cee.local', 'ciudad' => 'Piura'],
        ['usuario' => 'kvillanueva', 'nombre' => 'Karen', 'apellido' => 'Villanueva Paz', 'correo' => 'karen.villanueva@cee.local'],
    ],

    'categorias' => [
        'ESP' => 'Cursos de especialización',
        'DIP' => 'Diplomados',
    ],

    'cursos' => [
        [
            'codigo' => 'GP',
            'periodo' => '2026-II',
            'nombre' => 'Gestión de Proyectos con PMBOK 7',
            'categoria' => 'ESP',
            'docente' => 'cmendoza',
            'inicio' => -4,
            'clase' => [1, 19],
            'estudiantes' => array_slice($estudiantes, 0, 12),
            'resumen' => '<p>Principios, dominios de desempeño y herramientas para dirigir proyectos predictivos, ágiles e híbridos según la séptima edición de la Guía PMBOK.</p>',
            'avisos' => [
                ['dia' => 0, 'asunto' => 'Bienvenida al curso', 'mensaje' => '<p>Bienvenidos. Revisen el sílabo y la guía del participante en la sección General. Las clases en vivo son los martes a las 7:00 p. m.</p>'],
                ['dia' => 15, 'asunto' => 'Calificaciones del Caso 1 publicadas', 'mensaje' => '<p>Ya pueden ver su nota y la retroalimentación del Caso 1 en Calificaciones. El promedio del grupo fue 15,2.</p>'],
                ['dia' => 28, 'asunto' => 'Recordatorio: Caso 2 vence este domingo', 'mensaje' => '<p>El Caso 2 (cronograma con ruta crítica) vence este domingo a las 11:59 p. m. Pueden entregar en texto o adjuntar su archivo de MS Project o Excel.</p>'],
            ],
            'semanas' => [
                ['tema' => 'Fundamentos de la gestión de proyectos', 'resumen' => '<p>Qué es un proyecto, el sistema de entrega de valor y el rol del director.</p>', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 1: Introducción a la Guía PMBOK 7', 'archivo' => 'sesion-01-introduccion-pmbok7.pdf',
                        'puntos' => ['Proyecto, programa y portafolio', 'Sistema de entrega de valor', 'Rol del director del proyecto', 'Cambios entre la sexta y la séptima edición']],
                    ['tipo' => 'url', 'nombre' => 'Project Management Institute (PMI)', 'url' => 'https://www.pmi.org/standards/pmbok'],
                    ['tipo' => 'tarea', 'nombre' => 'Caso 1: Acta de constitución del proyecto', 'dia' => 13, 'nota_maria' => 17,
                        'comentario_maria' => 'Muy buen trabajo, María. Los objetivos son medibles y los supuestos están bien identificados. Falta precisar los criterios de éxito del patrocinador.',
                        'descripcion' => '<p>Elabora el acta de constitución del proyecto del caso «Nueva sede regional». Incluye objetivos, alcance preliminar, hitos, presupuesto resumido y supuestos.</p>'],
                ]],
                ['tema' => 'Principios y dominios de desempeño', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 2: Los 12 principios de la dirección de proyectos', 'archivo' => 'sesion-02-principios.pdf',
                        'puntos' => ['Administración responsable', 'Equipo y colaboración', 'Valor y pensamiento sistémico', 'Adaptabilidad y resiliencia']],
                    ['tipo' => 'foro', 'nombre' => 'Debate: ¿predictivo, ágil o híbrido?', 'descripcion' => '<p>Comenta qué enfoque usarías en un proyecto de tu organización y por qué.</p>', 'debates' => [
                        ['autor' => 'dcastillo', 'dia' => 2, 'asunto' => 'En construcción, predictivo con entregas ágiles',
                            'mensaje' => 'En obras civiles el alcance está muy definido, pero el diseño de interiores lo trabajamos por iteraciones con el cliente.',
                            'respuestas' => [['mfernandez', 'Coincido. En operaciones usamos algo parecido: el plan maestro es fijo y las mejoras se priorizan cada dos semanas.'],
                                ['cmendoza', 'Buen ejemplo de enfoque híbrido. Lo veremos con detalle en la semana 4.']]],
                        ['autor' => 'pmorales', 'dia' => 3, 'asunto' => 'Ágil para proyectos de software interno',
                            'mensaje' => 'En mi área de TI trabajamos con Scrum. El reto es reportar avance a gerencia en formato tradicional.'],
                    ]],
                ]],
                ['tema' => 'Interesados y equipo del proyecto', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 3: Gestión de interesados', 'archivo' => 'sesion-03-interesados.pdf',
                        'puntos' => ['Identificación y análisis de interesados', 'Matriz poder-interés', 'Plan de involucramiento', 'Equipos de alto desempeño']],
                    ['tipo' => 'tarea', 'nombre' => 'Matriz de interesados', 'dia' => 6, 'nota_maria' => 15,
                        'comentario_maria' => 'Matriz completa. Revisa la estrategia para los interesados de alto poder y bajo interés: falta definir la frecuencia de comunicación.',
                        'descripcion' => '<p>Construye la matriz poder-interés del caso y propone una estrategia de involucramiento para cada cuadrante.</p>'],
                ]],
                ['tema' => 'Enfoque de desarrollo y ciclo de vida', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 4: Ciclos de vida predictivo, adaptativo e híbrido', 'archivo' => 'sesion-04-ciclo-de-vida.pdf',
                        'puntos' => ['Factores para elegir el enfoque', 'Cadencia de entregas', 'Modelos híbridos', 'Casos de aplicación']],
                    ['tipo' => 'pagina', 'nombre' => 'Lectura: cuándo conviene un modelo híbrido',
                        'contenido' => '<h3>Cuándo conviene un modelo híbrido</h3><p>Un enfoque híbrido combina la planificación de un ciclo predictivo con iteraciones cortas en los componentes con más incertidumbre.</p><ul><li>Requisitos estables en una parte del producto y cambiantes en otra.</li><li>Contratos con hitos fijos y entregables que se validan con el usuario.</li><li>Equipos que conviven con áreas de soporte tradicionales.</li></ul><p>Antes de la clase en vivo, identifica qué partes de tu proyecto tienen más incertidumbre.</p>'],
                ]],
                ['tema' => 'Planificación: alcance, cronograma y costos', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 5: EDT, cronograma y ruta crítica', 'archivo' => 'sesion-05-planificacion.pdf',
                        'puntos' => ['Estructura de desglose del trabajo', 'Estimación de duraciones', 'Método de la ruta crítica', 'Línea base de costos']],
                    ['tipo' => 'tarea', 'nombre' => 'Caso 2: Cronograma con ruta crítica', 'dia' => 6,
                        'descripcion' => '<p>A partir de la EDT del caso, elabora el cronograma, calcula la ruta crítica e indica las holguras. Puedes adjuntar un archivo de MS Project o Excel.</p>'],
                ]],
                ['tema' => 'Trabajo del proyecto y entregables', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 6: Ejecución y gestión del cambio', 'archivo' => 'sesion-06-ejecucion.pdf',
                        'puntos' => ['Gestión de adquisiciones', 'Control integrado de cambios', 'Gestión del conocimiento']],
                    ['tipo' => 'tarea', 'nombre' => 'Plan de gestión de riesgos', 'dia' => 6,
                        'descripcion' => '<p>Identifica y prioriza los diez riesgos principales del caso y define respuestas para cada uno.</p>'],
                ]],
                ['tema' => 'Medición e incertidumbre', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 7: Valor ganado e indicadores', 'archivo' => 'sesion-07-medicion.pdf',
                        'puntos' => ['Valor ganado: CPI y SPI', 'Tableros de control', 'Pronósticos']],
                ]],
                ['tema' => 'Cierre y proyecto final', 'items' => [
                    ['tipo' => 'tarea', 'nombre' => 'Proyecto final integrador', 'dia' => 6,
                        'descripcion' => '<p>Presenta el plan completo del proyecto del caso: acta, interesados, cronograma, riesgos e indicadores.</p>'],
                ]],
            ],
        ],
        [
            'codigo' => 'EXC',
            'periodo' => '2026-II',
            'nombre' => 'Excel Avanzado para la Toma de Decisiones',
            'categoria' => 'ESP',
            'docente' => 'aparedes',
            'inicio' => -2,
            'clase' => [3, 19],
            'estudiantes' => array_merge(['mfernandez'], array_slice($estudiantes, 5, 9)),
            'resumen' => '<p>Funciones avanzadas, tablas dinámicas, Power Query y escenarios para analizar datos y sustentar decisiones de gestión.</p>',
            'avisos' => [
                ['dia' => 0, 'asunto' => 'Inicio del curso', 'mensaje' => '<p>Descarguen los archivos de práctica de la semana 1. Usaremos Excel 365 o Excel 2021.</p>'],
                ['dia' => 10, 'asunto' => 'Archivo corregido de la práctica 2', 'mensaje' => '<p>Subí una versión corregida del archivo de ventas. Disculpen la confusión con la hoja «Regiones».</p>'],
            ],
            'semanas' => [
                ['tema' => 'Funciones lógicas y de búsqueda', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 1: BUSCARX, SI.CONJUNTO y LET', 'archivo' => 'sesion-01-funciones.pdf',
                        'puntos' => ['BUSCARX y COINCIDIRX', 'SI.CONJUNTO y CAMBIAR', 'Nombres y la función LET']],
                    ['tipo' => 'tarea', 'nombre' => 'Práctica 1: Consolidado de ventas', 'dia' => 6, 'nota_maria' => 18,
                        'comentario_maria' => 'Excelente uso de BUSCARX con valores por defecto. Fórmulas claras y bien documentadas.',
                        'descripcion' => '<p>Completa el consolidado de ventas usando las funciones vistas en clase.</p>'],
                ]],
                ['tema' => 'Tablas dinámicas y segmentación', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 2: Tablas dinámicas', 'archivo' => 'sesion-02-tablas-dinamicas.pdf',
                        'puntos' => ['Diseño de tablas dinámicas', 'Campos calculados', 'Segmentaciones y escalas de tiempo']],
                    ['tipo' => 'tarea', 'nombre' => 'Práctica 2: Tablero de ventas por región', 'dia' => 6,
                        'descripcion' => '<p>Construye un tablero con tablas dinámicas y segmentaciones por región y trimestre.</p>'],
                ]],
                ['tema' => 'Power Query', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 3: Limpieza de datos con Power Query', 'archivo' => 'sesion-03-power-query.pdf',
                        'puntos' => ['Importar desde varias fuentes', 'Transformaciones frecuentes', 'Combinar y anexar consultas']],
                    ['tipo' => 'tarea', 'nombre' => 'Práctica 3: Integración de fuentes', 'dia' => 6,
                        'descripcion' => '<p>Integra los archivos mensuales con Power Query y deja la consulta lista para actualizar.</p>'],
                ]],
                ['tema' => 'Escenarios y análisis de sensibilidad', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 4: Buscar objetivo, Solver y escenarios', 'archivo' => 'sesion-04-escenarios.pdf',
                        'puntos' => ['Administrador de escenarios', 'Tablas de datos', 'Solver']],
                ]],
                ['tema' => 'Visualización para la gerencia', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 5: Gráficos efectivos', 'archivo' => 'sesion-05-graficos.pdf',
                        'puntos' => ['Elegir el gráfico adecuado', 'Formato condicional', 'Minigráficos']],
                ]],
                ['tema' => 'Proyecto final', 'items' => [
                    ['tipo' => 'tarea', 'nombre' => 'Proyecto final: modelo de decisión', 'dia' => 6,
                        'descripcion' => '<p>Desarrolla un modelo en Excel que apoye una decisión real de tu organización.</p>'],
                ]],
            ],
        ],
        [
            'codigo' => 'PBI',
            'periodo' => '2026-II',
            'nombre' => 'Power BI: Análisis y Visualización de Datos',
            'categoria' => 'ESP',
            'docente' => 'jsalazar',
            'inicio' => -1,
            'clase' => [5, 9],
            'estudiantes' => array_merge(['mfernandez'], array_slice($estudiantes, 2, 8)),
            'resumen' => '<p>Modelado de datos, DAX e informes interactivos con Power BI Desktop.</p>',
            'avisos' => [
                ['dia' => 0, 'asunto' => 'Instalación de Power BI Desktop', 'mensaje' => '<p>Antes de la primera clase instalen Power BI Desktop desde la tienda de Microsoft. Es gratuito.</p>'],
            ],
            'semanas' => [
                ['tema' => 'Introducción y carga de datos', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 1: Entorno de Power BI', 'archivo' => 'sesion-01-entorno.pdf',
                        'puntos' => ['Power BI Desktop y servicio', 'Conectores de datos', 'Editor de Power Query']],
                    ['tipo' => 'url', 'nombre' => 'Documentación oficial de Power BI', 'url' => 'https://learn.microsoft.com/es-es/power-bi/'],
                ]],
                ['tema' => 'Modelado de datos', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 2: Modelo estrella y relaciones', 'archivo' => 'sesion-02-modelado.pdf',
                        'puntos' => ['Tablas de hechos y dimensiones', 'Cardinalidad y dirección del filtro', 'Tabla calendario']],
                    ['tipo' => 'tarea', 'nombre' => 'Laboratorio 1: Modelo de ventas', 'dia' => 5,
                        'descripcion' => '<p>Construye el modelo estrella con las tablas entregadas y comparte una captura de la vista de modelo.</p>'],
                ]],
                ['tema' => 'DAX esencial', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 3: Medidas con DAX', 'archivo' => 'sesion-03-dax.pdf',
                        'puntos' => ['Columnas calculadas y medidas', 'CALCULATE y contexto de filtro', 'Inteligencia de tiempo']],
                    ['tipo' => 'tarea', 'nombre' => 'Laboratorio 2: Medidas de rentabilidad', 'dia' => 5,
                        'descripcion' => '<p>Crea las medidas de margen, crecimiento interanual y participación.</p>'],
                ]],
                ['tema' => 'Diseño de informes', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 4: Diseño de informes', 'archivo' => 'sesion-04-informes.pdf',
                        'puntos' => ['Jerarquía visual', 'Interacciones y obtención de detalles', 'Accesibilidad']],
                ]],
                ['tema' => 'Publicación y seguridad', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 5: Publicar y compartir', 'archivo' => 'sesion-05-publicacion.pdf',
                        'puntos' => ['Áreas de trabajo', 'Seguridad a nivel de fila', 'Actualización programada']],
                ]],
                ['tema' => 'Proyecto final', 'items' => [
                    ['tipo' => 'tarea', 'nombre' => 'Proyecto final: tablero gerencial', 'dia' => 5,
                        'descripcion' => '<p>Presenta un tablero gerencial con al menos tres páginas y medidas DAX propias.</p>'],
                ]],
            ],
        ],
        [
            'codigo' => 'DGP',
            'periodo' => '2026-II',
            'nombre' => 'Diplomado en Gestión Pública',
            'categoria' => 'DIP',
            'docente' => 'cmendoza',
            'inicio' => 3,
            'clase' => [2, 19],
            'estudiantes' => array_merge(['mfernandez'], array_slice($estudiantes, 8, 6)),
            'resumen' => '<p>Planeamiento estratégico, presupuesto público, contrataciones del Estado y gestión por resultados.</p>',
            'avisos' => [],
            'semanas' => [
                ['tema' => 'El Estado y la gestión pública', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Módulo 1: Estructura del Estado peruano', 'archivo' => 'modulo-01-estado.pdf',
                        'puntos' => ['Poderes y niveles de gobierno', 'Sistemas administrativos', 'Modernización de la gestión pública']],
                ]],
                ['tema' => 'Planeamiento estratégico', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Módulo 2: Planeamiento en el sector público', 'archivo' => 'modulo-02-planeamiento.pdf',
                        'puntos' => ['Plan Estratégico Institucional', 'Plan Operativo Institucional', 'Indicadores']],
                    ['tipo' => 'tarea', 'nombre' => 'Trabajo 1: Análisis de un PEI', 'dia' => 6,
                        'descripcion' => '<p>Analiza el PEI de una entidad pública y evalúa la coherencia de sus objetivos e indicadores.</p>'],
                ]],
                ['tema' => 'Presupuesto público', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Módulo 3: Sistema Nacional de Presupuesto', 'archivo' => 'modulo-03-presupuesto.pdf',
                        'puntos' => ['Fases del proceso presupuestario', 'Presupuesto por resultados', 'Modificaciones presupuestarias']],
                ]],
                ['tema' => 'Contrataciones del Estado', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Módulo 4: Contrataciones públicas', 'archivo' => 'modulo-04-contrataciones.pdf',
                        'puntos' => ['Procedimientos de selección', 'Requerimiento y expediente', 'Ejecución contractual']],
                ]],
            ],
        ],
        [
            'codigo' => 'LSS',
            'periodo' => '2026-I',
            'nombre' => 'Lean Six Sigma Yellow Belt',
            'categoria' => 'ESP',
            'docente' => 'aparedes',
            'inicio' => -9,
            'clase' => [3, 19],
            'estudiantes' => array_merge(['mfernandez'], array_slice($estudiantes, 1, 7)),
            'resumen' => '<p>Herramientas Lean y metodología DMAIC para mejorar procesos y reducir la variabilidad.</p>',
            'avisos' => [
                ['dia' => 40, 'asunto' => 'Notas finales publicadas', 'mensaje' => '<p>Las notas finales ya están disponibles. Gracias por su participación.</p>'],
            ],
            'semanas' => [
                ['tema' => 'Pensamiento Lean', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 1: Principios Lean y desperdicios', 'archivo' => 'sesion-01-lean.pdf',
                        'puntos' => ['Los ocho desperdicios', 'Mapa de flujo de valor', '5S']],
                    ['tipo' => 'tarea', 'nombre' => 'Mapa de flujo de valor', 'dia' => 6, 'nota_maria' => 16,
                        'descripcion' => '<p>Elabora el mapa de flujo de valor de un proceso de tu organización.</p>'],
                ]],
                ['tema' => 'Definir y medir', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 2: Fases Definir y Medir', 'archivo' => 'sesion-02-definir-medir.pdf',
                        'puntos' => ['Project charter', 'Voz del cliente', 'Recolección de datos']],
                    ['tipo' => 'tarea', 'nombre' => 'Project charter de mejora', 'dia' => 6, 'nota_maria' => 17,
                        'descripcion' => '<p>Define el problema, el alcance y las métricas de tu proyecto de mejora.</p>'],
                ]],
                ['tema' => 'Analizar', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 3: Análisis de causa raíz', 'archivo' => 'sesion-03-analizar.pdf',
                        'puntos' => ['Diagrama de Ishikawa', 'Cinco porqués', 'Pareto']],
                ]],
                ['tema' => 'Mejorar', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 4: Generación de soluciones', 'archivo' => 'sesion-04-mejorar.pdf',
                        'puntos' => ['Matriz de priorización', 'Pruebas piloto', 'Poka-yoke']],
                ]],
                ['tema' => 'Controlar', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 5: Plan de control', 'archivo' => 'sesion-05-controlar.pdf',
                        'puntos' => ['Gráficos de control', 'Estandarización', 'Cierre del proyecto']],
                ]],
                ['tema' => 'Proyecto final', 'items' => [
                    ['tipo' => 'tarea', 'nombre' => 'Proyecto final DMAIC', 'dia' => 6, 'nota_maria' => 18,
                        'comentario_maria' => 'Proyecto sólido y bien sustentado con datos. Felicitaciones por la aprobación del curso.',
                        'descripcion' => '<p>Presenta tu proyecto de mejora completo siguiendo las cinco fases de DMAIC.</p>'],
                ]],
            ],
        ],
        [
            'codigo' => 'SST',
            'periodo' => '2026-II',
            'nombre' => 'Seguridad y Salud en el Trabajo',
            'categoria' => 'ESP',
            'docente' => 'jsalazar',
            'inicio' => 5,
            'clase' => [4, 19],
            'visible' => 0, // Borrador: aún no publicado (RF-10).
            'estudiantes' => [],
            'resumen' => '<p>Marco legal peruano (Ley N.° 29783), identificación de peligros y sistema de gestión de SST.</p>',
            'semanas' => [
                ['tema' => 'Marco legal de la SST', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Sesión 1: Ley N.° 29783 y su reglamento', 'archivo' => 'sesion-01-marco-legal.pdf',
                        'puntos' => ['Principios de la ley', 'Obligaciones del empleador', 'Comité de SST']],
                ]],
                ['tema' => 'Identificación de peligros', 'items' => []],
                ['tema' => 'Sistema de gestión', 'items' => []],
                ['tema' => 'Auditoría y mejora', 'items' => []],
            ],
        ],
    ],

    'entregas' => [
        'Adjunto mi desarrollo del caso. Tomé como referencia el ejemplo visto en clase y lo adapté a la realidad de mi área.',
        'Presento la solución completa. En la segunda parte incluí los supuestos que consideré para los cálculos.',
        'Envío mi trabajo. Tuve dudas en el último punto, por eso dejé comentada la alternativa que también evalué.',
        'Desarrollo de la actividad con base en los materiales de la semana y la lectura complementaria.',
    ],

    'retroalimentacion' => [
        'Revisa los conceptos de la sesión: el planteamiento está incompleto. Puedes consultarme por mensaje.',
        'Trabajo aceptable. Profundiza el análisis y sustenta mejor tus conclusiones.',
        'Buen trabajo. El desarrollo es claro y cumple con lo solicitado.',
        'Excelente trabajo, muy bien sustentado y presentado.',
    ],

    'mensajes' => [
        ['entre' => ['mfernandez', 'cmendoza'], 'mensajes' => [
            ['mfernandez', 'Profesor, buenas noches. Para el Caso 2, ¿podemos usar Excel en lugar de MS Project?', 30],
            ['cmendoza', 'Hola, María. Sí, Excel está bien siempre que se vea la ruta crítica y las holguras.', 27],
            ['mfernandez', 'Perfecto, muchas gracias.', 26],
            ['cmendoza', 'Recuerda que en la clase del martes revisaremos dudas del cronograma.', 3],
        ]],
        ['entre' => ['mfernandez', 'aparedes'], 'mensajes' => [
            ['aparedes', 'María, tu práctica 1 quedó muy bien. ¿Te animarías a mostrar tu solución en la próxima clase?', 50],
            ['mfernandez', 'Claro, profesora. Con gusto.', 48],
        ]],
        ['entre' => ['lramirez', 'cmendoza'], 'mensajes' => [
            ['lramirez', 'Carlos, el Diplomado en Gestión Pública ya está creado. Por favor revisa la estructura antes de publicarlo.', 20],
            ['cmendoza', 'Gracias, Lucía. Lo reviso hoy y te confirmo.', 18],
        ]],
    ],
];
