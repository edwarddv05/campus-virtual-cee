<?php
// Contenido de ejemplo del MVP: personas, categorías, el curso de prueba, avisos y mensajes.
// Las personas son ficticias. El curso usa el material real de Ingeniería de Software
// (carpetas S1…S7 en datos-demo/material/Software, que no se versiona).
// «inicio» es la semana de inicio respecto a la actual (-4 = empezó hace 4 semanas).
// En las tareas, «dia» cuenta desde el lunes de su semana (6 = domingo).

$estudiantes = ['mfernandez', 'lgutierrez', 'rhuaman', 'dcastillo', 'pmorales', 'acondori', 'vsanchez',
    'jtorres', 'crojas', 'fnunez', 'gespinoza', 'rquispe', 'sherrera', 'mcabrera', 'kvillanueva'];

return [
    'personas' => [
        ['usuario' => 'lramirez', 'nombre' => 'Lucía', 'apellido' => 'Ramírez Torres', 'correo' => 'coordinacion@cee.local',
            'area' => 'Coordinación académica', 'perfil' => '<p>Coordinadora académica del CEE.</p>'],
        ['usuario' => 'cmendoza', 'nombre' => 'Carlos', 'apellido' => 'Mendoza Ríos', 'correo' => 'docente@cee.local',
            'area' => 'Docente', 'perfil' => '<p>Ingeniero de sistemas. Doce años desarrollando y dirigiendo proyectos de software.</p>'],
        ['usuario' => 'aparedes', 'nombre' => 'Ana', 'apellido' => 'Paredes Quispe', 'correo' => 'ana.paredes@cee.local',
            'area' => 'Docente', 'perfil' => '<p>Especialista en analítica de datos.</p>'],
        ['usuario' => 'jsalazar', 'nombre' => 'Jorge', 'apellido' => 'Salazar Vega', 'correo' => 'jorge.salazar@cee.local',
            'area' => 'Docente', 'perfil' => '<p>Ingeniero industrial, consultor en logística y costos.</p>'],
        ['usuario' => 'mfernandez', 'nombre' => 'María', 'apellido' => 'Fernández Rojas', 'correo' => 'estudiante@cee.local',
            'area' => 'Estudiante', 'perfil' => '<p>Analista de sistemas en una empresa de logística.</p>'],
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

    // Categorías por área temática (indicación del CEE): cada curso nuevo cae en una ya creada.
    'categorias' => [
        'IND' => 'Industrial',
        'SIS' => 'Sistemas',
        'DAT' => 'Datos',
    ],

    'cursos' => [
        [
            // Nombre corto y número ID: CÓDIGO-AAAA-MM, con el año y el mes de inicio.
            'codigo' => 'SI707U',
            'sigla' => 'IS', // Prefijo de los materiales: S1-IS_Material_1-…
            'nombre' => 'Ingeniería de Software',
            'categoria' => 'SIS',
            'docente' => 'cmendoza',
            'inicio' => -4,
            'clase' => [5, 9],   // Sábado, 9:00 a. m.
            'horas_clase' => 4,  // Horas cronológicas por clase.
            'carpeta' => 'Software',
            'estudiantes' => $estudiantes,
            'resumen' => '<p>Metodologías ágiles, análisis y requerimientos, modelado de sistemas, arquitectura y diseño de software.</p>',
            'avisos' => [
                ['dia' => 0, 'asunto' => 'Bienvenida al curso', 'mensaje' => '<p>Bienvenidos. Revisen el sílabo en la sección General. Las clases en vivo son los sábados de 9:00 a. m. a 1:00 p. m. El material de cada semana está en su sección (S1, S2…).</p>'],
                ['dia' => 16, 'asunto' => 'Notas de la PC1 publicadas', 'mensaje' => '<p>Ya pueden ver su nota y la retroalimentación de la PC1 (historias de usuario) en Calificaciones.</p>'],
                ['dia' => 29, 'asunto' => 'Autoevaluación de diseño abierta', 'mensaje' => '<p>Está abierta la autoevaluación de la semana 5. No cuenta para la nota: sirve para repasar antes de la PC3.</p>'],
            ],
            'semanas' => [
                ['tema' => 'Modelo de negocio y metodologías ágiles', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Modelo del negocio', 'archivo' => 'S1/modelo del negocio.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Metodologías ágiles: Scrum y XP', 'archivo' => 'S1/SCRUMXP.pdf'],
                    ['tipo' => 'foro', 'nombre' => 'Foro-¿Scrum o XP?', 'descripcion' => '<p>Comenta qué metodología usarías en un proyecto de tu organización y por qué.</p>', 'debates' => [
                        ['autor' => 'dcastillo', 'dia' => 2, 'asunto' => 'Scrum para el equipo, prácticas XP para el código',
                            'mensaje' => 'En mi trabajo usamos Scrum para organizar los sprints, pero las pruebas automáticas y la integración continua vienen de XP.',
                            'respuestas' => [['mfernandez', 'Coincido. Nosotros empezamos con Scrum y luego sumamos programación en pareja para los módulos críticos.'],
                                ['cmendoza', 'Buen ejemplo: Scrum no dice cómo programar y XP sí. Lo retomamos en clase.']]],
                        ['autor' => 'pmorales', 'dia' => 3, 'asunto' => 'XP en equipos pequeños',
                            'mensaje' => 'Somos tres desarrolladores y el cliente está siempre disponible. Creo que XP nos calza mejor que Scrum.'],
                    ]],
                ]],
                ['tema' => 'Análisis de sistemas y procesos de software', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Análisis de sistemas', 'archivo' => 'S2/AnalisisdeSistemas.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Historias de usuario', 'archivo' => 'S2/HistoriaUsuario.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Modelos de procesos de software', 'archivo' => 'S2/Modelo Procesos.pdf'],
                    ['tipo' => 'tarea', 'pc' => 1, 'nombre' => 'Historias de usuario del caso', 'dia' => 6, 'nota_maria' => 17,
                        'comentario_maria' => 'Buen trabajo, María. Las historias siguen el formato «Como… quiero… para…» y tienen criterios de aceptación. Revisa las dos que son demasiado grandes: conviene partirlas.',
                        'descripcion' => '<p>Redacta diez historias de usuario del caso del curso, con sus criterios de aceptación y su prioridad.</p>'],
                ]],
                ['tema' => 'Ingeniería de requerimientos', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Ingeniería de requerimientos', 'archivo' => 'S3/IngenieríaRequerimientos.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Modelado de requerimientos', 'archivo' => 'S3/ModeladoRequerimientos.pdf'],
                ]],
                ['tema' => 'Modelado de requerimientos y de sistemas', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Modelado de requerimientos (complemento)', 'archivo' => 'S4/ModeladoRequerimientoscomplemento.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Modelado de sistemas', 'archivo' => 'S4/ModeladoSistemas.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'SWEBOK 2024: requerimientos', 'archivo' => 'S4/swebok2024.pdf'],
                    ['tipo' => 'tarea', 'pc' => 2, 'nombre' => 'Modelo de requerimientos del caso', 'dia' => 6, 'nota_maria' => 15,
                        'comentario_maria' => 'El diagrama de casos de uso está completo. En las clases de análisis faltan las relaciones entre Pedido y Despacho y sus multiplicidades.',
                        'descripcion' => '<p>Entrega el diagrama de casos de uso, las clases de análisis y un diagrama de secuencia del caso.</p>'],
                ]],
                ['tema' => 'Arquitectura y diseño de software', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Arquitectura de software (SWEBOK)', 'archivo' => 'S5/ArquitecturaSWEBOK.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Diseño de software', 'archivo' => 'S5/Diseño.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Diseño de software (continuación)', 'archivo' => 'S5/DiseñoContinuación.pdf'],
                ]],
                ['tema' => 'Diseño arquitectónico', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Del modelo de requerimientos al modelo de diseño', 'archivo' => 'S6/DiseñoContinuacion.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Diseño de software (SWEBOK 2024)', 'archivo' => 'S6/diseñosoftwareSWBOK2024.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Diseño arquitectónico, parte I (Sommerville y Pressman)', 'archivo' => 'S6/DiseñoSommervillePressmanSI707U.pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Diseño arquitectónico, parte II (Sommerville)', 'archivo' => 'S6/DiseñoSommervilleparte2.pdf'],
                    ['tipo' => 'tarea', 'pc' => 3, 'nombre' => 'Arquitectura del sistema del caso', 'dia' => 6,
                        'descripcion' => '<p>Propón la arquitectura del sistema del caso: estilo arquitectónico, vistas principales y justificación de las decisiones.</p>'],
                ]],
                ['tema' => 'Estrategias de diseño e interfaz de usuario', 'items' => [
                    ['tipo' => 'archivo', 'nombre' => 'Estrategias de diseño', 'archivo' => 'S7/DiseñoContinuacion (1).pdf'],
                    ['tipo' => 'archivo', 'nombre' => 'Diseño de la interfaz de usuario', 'archivo' => 'S7/DiseñoInterfaces.pdf'],
                    ['tipo' => 'tarea', 'pc' => 4, 'nombre' => 'Diseño de la interfaz del sistema', 'dia' => 6,
                        'descripcion' => '<p>Diseña las pantallas principales del sistema del caso y explica qué principios de diseño de interfaces aplicaste.</p>'],
                ]],
            ],
        ],
    ],

    'entregas' => [
        'Adjunto mi desarrollo. Tomé como referencia el ejemplo visto en clase y lo adapté al caso.',
        'Presento la solución completa. Al final incluí los supuestos que consideré.',
        'Envío mi trabajo. Tuve dudas en el último punto, por eso dejé comentada la alternativa que también evalué.',
        'Desarrollo de la práctica con base en el material de la semana.',
    ],

    'retroalimentacion' => [
        'Revisa el material de la semana: el planteamiento está incompleto. Puedes consultarme por mensaje.',
        'Trabajo aceptable. Profundiza el análisis y sustenta mejor tus decisiones.',
        'Buen trabajo. El desarrollo es claro y cumple con lo solicitado.',
        'Excelente trabajo, muy bien sustentado y presentado.',
    ],

    'mensajes' => [
        ['entre' => ['mfernandez', 'cmendoza'], 'mensajes' => [
            ['mfernandez', 'Profesor, buenas noches. Para la PC2, ¿el diagrama de secuencia puede ser de un solo caso de uso?', 30],
            ['cmendoza', 'Hola, María. Sí, uno solo, pero que sea el caso de uso principal del sistema.', 27],
            ['mfernandez', 'Perfecto, muchas gracias.', 26],
            ['cmendoza', 'Recuerda que el sábado repasamos arquitectura antes de la PC3.', 3],
        ]],
        ['entre' => ['lramirez', 'cmendoza'], 'mensajes' => [
            ['lramirez', 'Carlos, ya está la plantilla de 4 semanas con la fórmula de notas. ¿La revisas para los próximos cursos?', 20],
            ['cmendoza', 'Gracias, Lucía. La reviso hoy y te confirmo.', 18],
        ]],
    ],
];
