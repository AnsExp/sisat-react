<?php

/*
|--------------------------------------------------------------------------
| Plan Anual de Salud en el Trabajo
|--------------------------------------------------------------------------
|
| Texto y cronograma del plan de cada categoría de empresa (CompanyCategory),
| tomados de los formatos oficiales de references/docs: "Planes Anuales Salud
| Trabajo SISAT" y "Cronogramas Maestros SISAT" (Acuerdo 00004-2026, art. 28).
|
| sections: contenidos mínimos. 'block' es el cuadro con datos de la empresa
| que acompaña al numeral (resources/views/documents/annual-plan/) y 'fill',
| lo que se completa a mano cuando el sistema no tiene el dato.
| schedule: 'months' tiene un carácter por mes, de enero a diciembre:
| P = planificado, C = continuo, · = nada.
|
*/

return [
    'CATEGORY_I' => [
        'sections' => [
            [
                'title' => '1. Diagnóstico de la Salud de los Trabajadores (Art. 28.1 / Comp. 1.c, 1.d)',
                'items' => [
                    [
                        'code' => '1.1',
                        'title' => 'Caracterización sociodemográfica',
                        'text' => 'Distribución básica de la plantilla por sexo, grupos etarios, antigüedad en el puesto y áreas operativas vs. administrativas.',
                        'block' => 'demographics',
                        'fill' => 'Completar datos.',
                    ],
                    [
                        'code' => '1.2',
                        'title' => 'Perfil de morbilidad general y ausentismo',
                        'text' => 'Estadística consolidada (anonimizada) de atenciones médicas, diagnósticos CIE-10 prevalentes y control de reposos médicos (Art. 38).',
                        'block' => 'morbidity',
                        'fill' => 'Completar resumen.',
                    ],
                    [
                        'code' => '1.3',
                        'title' => 'Diagnóstico de salud física y mental',
                        'text' => 'Resultados globales del estado físico (Comp. 1.c) y tamizaje básico de salud mental de los trabajadores (Comp. 1.d).',
                        'block' => 'fitness',
                        'fill' => 'Completar hallazgos.',
                    ],
                    [
                        'code' => '1.4',
                        'title' => 'Histórico de siniestralidad',
                        'text' => 'Resumen de accidentes de trabajo e incidentes ocurridos en el periodo previo.',
                        'block' => 'accidents',
                        'fill' => 'Completar cifras.',
                    ],
                ],
            ],
            [
                'title' => '2. Identificación de Peligros y Evaluación de Riesgos (Art. 28.2 / Comp. 2.1.a)',
                'items' => [
                    [
                        'code' => '2.1',
                        'title' => 'Matriz de riesgos laborales (IPER)',
                        'text' => 'Síntesis de los agentes físicos, químicos, biológicos, ergonómicos y psicosociales identificados en la línea base por puesto (Comp. 2.1.a).',
                        'block' => 'risks',
                        'fill' => 'Detallar riesgos principales.',
                    ],
                    [
                        'code' => '2.2',
                        'title' => 'Relación exposición-salud',
                        'text' => 'Identificación de los trabajadores expuestos a riesgos críticos para definir los exámenes ocupacionales pertinentes.',
                        'block' => 'critical_positions',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '3. Programas y Procedimientos de Salud en el Trabajo (Art. 28.3 / Comp. 2.2.b-f, 2.3.d, 3, 5, 7.d)',
                'items' => [
                    [
                        'code' => '3.1',
                        'title' => 'Vigilancia de la Salud (Evaluaciones Ocupacionales)',
                        'text' => 'Cronograma y protocolos clínicos según riesgo para evaluaciones Pre-ocupacionales (inicio), Periódicas (mínimo anual), Reintegro/especiales y Retiro (dentro de los 5 días post-salida). Nota: Emisión exclusiva de Certificados de Salud en el Trabajo sin diagnósticos para archivo de Talento Humano (Art. 32.7).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.2',
                        'title' => 'Notificación de Riesgos y Capacitación',
                        'text' => 'Plan de entrega de fichas individuales de notificación de riesgos a la salud por puesto (Comp. 3.a) y cronograma de charlas preventivas (Comp. 3.b).',
                        'block' => 'trainings',
                        'fill' => null,
                    ],
                    [
                        'code' => '3.3',
                        'title' => 'Accidentes y Posibles Enfermedades Profesionales (\'Gestor de Casos\')',
                        'text' => 'Procedimiento de investigación y reporte al IESS (Comp. 5.a y 7.d), con acompañamiento activo desde el día 1 para rehabilitación, adaptación del puesto y reinserción laboral (Arts. 37 y 40).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '4. Programas de Salud General y Grupos Prioritarios (Art. 28.4 / Comp. 2.3.e, 8.a)',
                'items' => [
                    [
                        'code' => '4.1',
                        'title' => 'Programa de Inmunizaciones',
                        'text' => 'Esquema de vacunación ocupacional coordinado con el Ministerio de Salud Pública según los riesgos del centro de trabajo (Comp. 8.a).',
                        'block' => null,
                        'fill' => 'Detallar biológicos.',
                    ],
                    [
                        'code' => '4.2',
                        'title' => 'Promoción y Prevención',
                        'text' => 'Acciones básicas de prevención de enfermedades prevalentes y seguimiento de medidas implementadas (Comp. 2.3.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.3',
                        'title' => 'Atención a Grupos Prioritarios, Vulnerables y Casos Especiales',
                        'text' => 'Seguimiento individualizado y adecuación de tareas para mujeres embarazadas, en período de lactancia (Art. 120 LOS), personas con discapacidad, adultos mayores y trabajadores con enfermedades catastróficas (Comp. 2.3.e).',
                        'block' => 'vulnerable',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '5. Programas y Procedimientos de Salud Mental (Art. 28.5 / Art. 35 / Comp. 8.d)',
                'items' => [
                    [
                        'code' => '5.1',
                        'title' => 'Prevención de Riesgos Psicosociales',
                        'text' => 'Evaluación periódica de factores psicosociales y medidas de intervención preventiva (obligatorio aunque no exista obligación de contratar psicólogo).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.2',
                        'title' => 'Protocolo de Primeros Auxilios Psicológicos (PAP)',
                        'text' => 'Procedimiento de contención inmediata ante crisis emocionales, eventos traumáticos o accidentes, incluyendo capacitación anual al personal (Art. 42.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.3',
                        'title' => 'Ruta de Derivación',
                        'text' => 'Protocolo de referencia y seguimiento hacia establecimientos de salud mental de mayor complejidad del Sistema Nacional de Salud cuando se detecte deterioro clínico (Art. 35.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '6. Programas y Procedimientos de Emergencias y Urgencias Médicas (Art. 28.6 / Art. 42 / Comp. 6.b)',
                'items' => [
                    [
                        'code' => '6.1',
                        'title' => 'Plan de Emergencia y Contingencia',
                        'text' => 'Procedimientos de respuesta ante emergencias, rutas de evacuación y traslado médico oportuno hacia centros asistenciales cercanos (Comp. 6.b y Art. 42.1).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.2',
                        'title' => 'Dotación e Inspección de Botiquín',
                        'text' => 'Listado de medicamentos y dispositivos de primeros auxilios según riesgo, con procedimiento de control y descargo firmado por el médico (Art. 22).',
                        'block' => 'medical_kit',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '7. Recursos, Seguimiento, Evaluación y Mejora Continua (Art. 28.7 / Arts. 44, 46 / Comp. 9.b, d, e, f)',
                'items' => [
                    [
                        'code' => '7.1',
                        'title' => 'Presupuesto y Recursos',
                        'text' => 'Asignación anual aprobada para visitas médicas / servicio externo habilitado, exámenes ocupacionales, botiquín y capacitación (Art. 11.4).',
                        'block' => 'budget',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.2',
                        'title' => 'Indicadores de Gestión (KPIs)',
                        'text' => 'Metas anuales de cobertura de exámenes periódicos, cumplimiento de capacitaciones, tasa de ausentismo médico y control de siniestralidad.',
                        'block' => 'indicators',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.3',
                        'title' => 'Reporte Anual al MSP',
                        'text' => 'Envío obligatorio anual de indicadores estadísticos anonimizados en la plataforma de la Autoridad Sanitaria Nacional (Arts. 44.3 y 46.1).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '8. Otros Requerimientos Adicionales (Art. 28.8)',
                'items' => [
                    [
                        'code' => '8.1',
                        'title' => 'Proceso de Participación Social (Art. 27)',
                        'text' => 'Cronograma de socialización del presente plan con los trabajadores y acta de compromisos acordados.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.2',
                        'title' => 'Cronograma Maestro (Diagrama de Gantt)',
                        'text' => 'Se adjunta matriz mensualizada de Enero a Diciembre codificada conforme a las Tablas 1 y 2 del Acuerdo Ministerial Nro. 00004-2026.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.3',
                        'title' => 'Custodia y Confidencialidad (Art. 45)',
                        'text' => 'Directrices de resguardo físico/digital de historias clínicas bajo responsabilidad exclusiva del Médico Ocupacional o prestador externo habilitado (Art. 21).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
        ],
        'schedule' => [
            [
                'title' => '1. DIAGNÓSTICO Y PLANIFICACIÓN (Comp. 1)',
                'rows' => [
                    ['code' => '1.1', 'activity' => '[Art. 27] Socialización anual del Plan de Salud con trabajadores', 'responsible' => 'M / T', 'months' => 'P···········', 'evidence' => 'Acta firmada y cronograma'],
                    ['code' => '1.2', 'activity' => '[1.c, 1.d] Diagnóstico de salud física y mental de los trabajadores', 'responsible' => 'M', 'months' => '········PP··', 'evidence' => 'Informe Diagnóstico Salud'],
                    ['code' => '1.3', 'activity' => '[Art. 28] Elaboración y aprobación del Plan Anual siguiente periodo', 'responsible' => 'M / E', 'months' => '··········PP', 'evidence' => 'Plan Anual aprobado'],
                ],
            ],
            [
                'title' => '2. CONDICIONES DE TRABAJO Y VIGILANCIA DE SALUD (Comp. 2)',
                'rows' => [
                    ['code' => '2.1', 'activity' => '[2.1.a] Actualización de Matriz IPER (línea base de riesgos)', 'responsible' => 'T / M', 'months' => '·P··········', 'evidence' => 'Matriz IPER vigente'],
                    ['code' => '2.2', 'activity' => '[2.2.b, c, e, f] Evaluaciones pre-empleo, aptitud, reintegro y retiro', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Certificados Salud (Art. 32.7)'],
                    ['code' => '2.3', 'activity' => '[2.2.d] Ejecución de Evaluaciones Médicas Periódicas anuales', 'responsible' => 'M', 'months' => '·····PP·····', 'evidence' => 'Certificados Salud periódicos'],
                    ['code' => '2.4', 'activity' => '[2.3.d, 2.3.e] Seguimiento promoción/prevención y grupos vulnerables', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas seguimiento y adaptación'],
                ],
            ],
            [
                'title' => '3. COMUNICACIÓN, CAPACITACIÓN Y EMERGENCIAS (Comp. 3 y 6)',
                'rows' => [
                    ['code' => '3.1', 'activity' => '[3.a] Notificación individual de riesgos a la salud por puesto', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas firmadas por trabajador'],
                    ['code' => '3.2', 'activity' => '[3.b] Capacitaciones en SST y prevención de riesgos laborales', 'responsible' => 'T / M', 'months' => '··P··P··P··P', 'evidence' => 'Registros asistencia y notas'],
                    ['code' => '3.3', 'activity' => '[6.b, Art. 22] Actualización Plan Emergencia y descargo de botiquín', 'responsible' => 'T / M', 'months' => '·P··P··P··P·', 'evidence' => 'Plan y descargos medicamentos'],
                ],
            ],
            [
                'title' => '4. ACCIDENTES, ENFERMEDADES Y SALUD GENERAL (Comp. 5, 7 y 8)',
                'rows' => [
                    ['code' => '4.1', 'activity' => '[5.a, Art. 38] Investigación/reporte accidentes y control de reposos', 'responsible' => 'T / M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Avisos IESS e investigaciones'],
                    ['code' => '4.2', 'activity' => '[7.d, Art. 40] Investigación/reporte posibles EP y Gestor de casos', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Expediente caso y reinserción'],
                    ['code' => '4.3', 'activity' => '[8.a] Campaña de inmunizaciones coordinada con el MSP', 'responsible' => 'M', 'months' => '···PP·······', 'evidence' => 'Carnets y matriz vacunación'],
                    ['code' => '4.4', 'activity' => '[8.d, Art. 35] Programa Salud Mental y Primeros Auxilios Psicológicos', 'responsible' => 'M', 'months' => '····P··P····', 'evidence' => 'Tamizaje y actas capacitación PAP'],
                ],
            ],
            [
                'title' => '5. REGISTROS Y REPORTES LEGALES (Comp. 9)',
                'rows' => [
                    ['code' => '5.1', 'activity' => '[9.b, d, e, f] Actualización archivo maestro e historias clínicas', 'responsible' => 'M / T', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Archivo confidencial (Art. 45)'],
                    ['code' => '5.2', 'activity' => '[Art. 19.1] Bitácora visitas médicas (mín. 40 min/mes/trabajador)', 'responsible' => 'M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Bitácora mensual firmada'],
                    ['code' => '5.3', 'activity' => '[Arts. 44.3, 46.1] Reporte anual de indicadores estadísticos al MSP', 'responsible' => 'M', 'months' => '···········P', 'evidence' => 'Comprobante plataforma MSP'],
                ],
            ],
        ],
    ],
    'CATEGORY_II' => [
        'sections' => [
            [
                'title' => '1. Diagnóstico de la Salud de los Trabajadores (Art. 28.1 / Comp. 1.b, 1.c, 1.d, 1.e)',
                'items' => [
                    [
                        'code' => '1.1',
                        'title' => 'Caracterización sociodemográfica',
                        'text' => 'Distribución por sexo, grupos etarios, antigüedad en el puesto y áreas operativas vs. administrativas.',
                        'block' => 'demographics',
                        'fill' => 'Completar datos.',
                    ],
                    [
                        'code' => '1.2',
                        'title' => 'Perfil de morbilidad general y laboral',
                        'text' => 'Estadística consolidada (anonimizada) de evaluaciones médicas periódicas del año anterior, principales diagnósticos CIE-10, índices de ausentismo médico y reposos (Art. 38).',
                        'block' => 'morbidity',
                        'fill' => 'Completar resumen.',
                    ],
                    [
                        'code' => '1.3',
                        'title' => 'Diagnóstico de salud física y mental',
                        'text' => 'Resultados globales del estado físico y tamizaje de salud mental de la población trabajadora (Comp. 1.b, 1.c, 1.d).',
                        'block' => 'fitness',
                        'fill' => 'Completar hallazgos.',
                    ],
                    [
                        'code' => '1.4',
                        'title' => 'Histórico de siniestralidad',
                        'text' => 'Resumen de accidentes de trabajo, incidentes y presuntas enfermedades profesionales registradas en el periodo previo (Comp. 1.e).',
                        'block' => 'accidents',
                        'fill' => 'Completar cifras.',
                    ],
                ],
            ],
            [
                'title' => '2. Identificación de Peligros y Evaluación de Riesgos (Art. 28.2 / Comp. 2.1.a-c, 2.3.b)',
                'items' => [
                    [
                        'code' => '2.1',
                        'title' => 'Mapeo de procesos y matriz de riesgos',
                        'text' => 'Síntesis de los agentes físicos, químicos, biológicos, ergonómicos y psicosociales identificados en la Matriz IPER por puesto, incluyendo seguimiento de eficacia de EPP y sistemas de control (Comp. 1.a, 2.1.a-c).',
                        'block' => 'risks',
                        'fill' => 'Detallar riesgos.',
                    ],
                    [
                        'code' => '2.2',
                        'title' => 'Grupos de Exposición Similar (GES)',
                        'text' => 'Clasificación de los trabajadores agrupados por perfil de exposición homogénea a riesgos específicos (Comp. 2.3.b).',
                        'block' => 'exposure_groups',
                        'fill' => 'Listar GES.',
                    ],
                ],
            ],
            [
                'title' => '3. Programas y Procedimientos de Salud en el Trabajo (Art. 28.3 / Comp. 2.2, 2.3.a, d, e, h, 3, 5, 7.d)',
                'items' => [
                    [
                        'code' => '3.1',
                        'title' => 'Vigilancia de la Salud (Matriz de Exámenes Ocupacionales)',
                        'text' => 'Cronograma y protocolos clínicos/paraclínicos según riesgo para evaluaciones Pre-ocupacionales, Periódicas (mínimo anual), Reintegro/especiales y Retiro (dentro de los 5 días post-salida). Emisión exclusiva de Certificados de Salud en el Trabajo sin diagnósticos (Art. 32.7).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.2',
                        'title' => 'Notificación de Riesgos y Capacitación',
                        'text' => 'Plan de entrega de fichas de notificación de riesgos a la salud por puesto y cronograma de charlas preventivas (Comp. 3.a, 3.b).',
                        'block' => 'trainings',
                        'fill' => null,
                    ],
                    [
                        'code' => '3.3',
                        'title' => 'Investigación de Accidentes, Enfermedades Profesionales y \'Gestor de Casos\'',
                        'text' => 'Protocolo de investigación, reporte al IESS y acompañamiento desde el día 1 para rehabilitación, adaptación del puesto y reinserción laboral (Arts. 37, 40 y Comp. 5.a, 7.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.4',
                        'title' => 'Inspección de Condiciones Sanitarias',
                        'text' => 'Cronograma de verificación periódica de comedores, servicios de alimentación, hospedaje y baterías sanitarias (Comp. 2.1.e).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '4. Programas de Salud General y Grupos Prioritarios (Art. 28.4 / Comp. 2.3.e, 8.a, 8.b)',
                'items' => [
                    [
                        'code' => '4.1',
                        'title' => 'Programa de Inmunizaciones',
                        'text' => 'Esquema de vacunación ocupacional coordinado con el Ministerio de Salud Pública (tétanos, hepatitis B, influenza, según riesgo) (Comp. 8.a).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.2',
                        'title' => 'Programas de Salud Pública Vigentes',
                        'text' => 'Campañas de salud sexual y reproductiva, prevención de consumo de alcohol/drogas, control de enfermedades crónicas y detección temprana de cáncer (Comp. 8.b).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.3',
                        'title' => 'Atención a Grupos Prioritarios, Vulnerables y Casos Especiales',
                        'text' => 'Seguimiento individualizado y adecuación de tareas para mujeres embarazadas, en período de lactancia (Art. 120 LOS), personas con discapacidad, adultos mayores y trabajadores con enfermedades catastróficas (Comp. 2.3.e).',
                        'block' => 'vulnerable',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '5. Programas y Procedimientos de Salud Mental (Art. 28.5 / Art. 35 inciso final)',
                'items' => [
                    [
                        'code' => '5.1',
                        'title' => 'Prevención de Riesgos Psicosociales',
                        'text' => 'Evaluación periódica de factores psicosociales (carga mental, acoso, estrés laboral) y medidas de intervención (obligatorio aunque no exista obligación de contratar psicólogo permanente).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.2',
                        'title' => 'Protocolo de Primeros Auxilios Psicológicos (PAP)',
                        'text' => 'Procedimiento de contención inmediata ante crisis emocionales, eventos traumáticos o accidentes graves, incluyendo capacitación anual al personal (Art. 42.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.3',
                        'title' => 'Ruta de Derivación',
                        'text' => 'Protocolo de referencia y seguimiento hacia establecimientos de salud mental de mayor complejidad del Sistema Nacional de Salud cuando se detecte deterioro clínico (Art. 35.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '6. Programas y Procedimientos de Emergencias y Urgencias Médicas (Art. 28.6 / Art. 42 / Comp. 6.b-g)',
                'items' => [
                    [
                        'code' => '6.1',
                        'title' => 'Plan de Emergencia y Respuesta Médica (MEDEVAC)',
                        'text' => 'Flujograma de atención prehospitalaria, estabilización inicial, red de ambulancias y derivación a centros asistenciales cercanos (Comp. 6.b, 6.c).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.2',
                        'title' => 'Gestión de Brigadas de Emergencia',
                        'text' => 'Criterios de selección, evaluación de aptitud médica/psicológica de brigadistas (Comp. 6.e) y cronograma anual de entrenamiento en primera respuesta (Comp. 6.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.3',
                        'title' => 'Dotación e Inspección de Insumos',
                        'text' => 'Listado maestro de medicamentos, dispositivos médicos y botiquines según riesgo, con procedimiento de control y descarga firmado por el médico (Art. 22 y Comp. 6.f).',
                        'block' => 'medical_kit',
                        'fill' => null,
                    ],
                    [
                        'code' => '6.4',
                        'title' => 'Simulacros',
                        'text' => 'Planificación y evaluación de al menos un (1) simulacro anual integrado (Comp. 6.g).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '7. Recursos, Seguimiento, Evaluación y Mejora Continua (Art. 28.7 / Arts. 44, 46 / Comp. 9.b-f y 10.e)',
                'items' => [
                    [
                        'code' => '7.1',
                        'title' => 'Presupuesto y Recursos',
                        'text' => 'Asignación anual aprobada para honorarios médicos, exámenes ocupacionales, medicamentos, insumos, campañas y capacitación (Art. 11.4).',
                        'block' => 'budget',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.2',
                        'title' => 'Indicadores de Gestión (KPIs)',
                        'text' => 'Metas anuales de cobertura de exámenes periódicos, cumplimiento de capacitaciones, tasa de ausentismo médico, índice de frecuencia/gravedad de accidentes y cierre de hallazgos.',
                        'block' => 'indicators',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.3',
                        'title' => 'Auditoría Interna y Reporte al MSP',
                        'text' => 'Cronograma de auditoría interna de cumplimiento del SISAT Categoría II (Comp. 10.e) y reporte obligatorio anual de indicadores estadísticos anonimizados al MSP (Arts. 44.3 y 46.1).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '8. Otros Requerimientos Adicionales (Art. 28.8)',
                'items' => [
                    [
                        'code' => '8.1',
                        'title' => 'Proceso de Participación Social (Art. 27)',
                        'text' => 'Cronograma de socialización del presente plan con los representantes de los trabajadores y acta de compromisos acordados.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.2',
                        'title' => 'Cronograma Maestro (Diagrama de Gantt)',
                        'text' => 'Se adjunta matriz mensualizada de Enero a Diciembre codificada conforme a las Tablas 1 y 2 del Acuerdo Ministerial Nro. 00004-2026.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.3',
                        'title' => 'Custodia y Confidencialidad (Art. 45)',
                        'text' => 'Directrices de resguardo físico/digital de historias clínicas bajo responsabilidad exclusiva del Médico Ocupacional.',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
        ],
        'schedule' => [
            [
                'title' => '1. DIAGNÓSTICO Y PLANIFICACIÓN (Comp. 1)',
                'rows' => [
                    ['code' => '1.1', 'activity' => '[Art. 27] Socialización anual del Plan de Salud con trabajadores', 'responsible' => 'M / T', 'months' => 'P···········', 'evidence' => 'Acta firmada y cronograma'],
                    ['code' => '1.2', 'activity' => '[1.a, 1.e] Actualización mapeo de procesos e histórico siniestralidad', 'responsible' => 'T / M', 'months' => 'PP··········', 'evidence' => 'Flujogramas e informe histórico'],
                    ['code' => '1.3', 'activity' => '[1.b, 1.c, 1.d] Diagnóstico general de salud física y mental', 'responsible' => 'M', 'months' => '········PP··', 'evidence' => 'Diagnóstico Situacional Salud'],
                    ['code' => '1.4', 'activity' => '[Art. 28] Elaboración y aprobación Plan Anual siguiente periodo', 'responsible' => 'M / E', 'months' => '··········PP', 'evidence' => 'Plan Anual aprobado'],
                ],
            ],
            [
                'title' => '2. CONDICIONES DE TRABAJO Y SALUD (Comp. 2)',
                'rows' => [
                    ['code' => '2.1', 'activity' => '[2.1.a, 2.3.b] Actualización Matriz IPER y Grupos Exposición Similar (GES)', 'responsible' => 'T / M', 'months' => '·PP·········', 'evidence' => 'Matriz IPER y listado GES'],
                    ['code' => '2.2', 'activity' => '[2.1.b, 2.1.c] Control de eficacia de EPP y sistemas de control', 'responsible' => 'T', 'months' => '··P··P··P··P', 'evidence' => 'Registros de inspección'],
                    ['code' => '2.3', 'activity' => '[2.1.e] Inspección sanitaria de comedores y baterías sanitarias', 'responsible' => 'M / T', 'months' => '··P··P··P··P', 'evidence' => 'Actas de inspección sanitaria'],
                    ['code' => '2.4', 'activity' => '[2.2.a] Actualización Matriz de Exámenes ocupacionales por puesto', 'responsible' => 'M', 'months' => 'P···········', 'evidence' => 'Matriz de exámenes vigente'],
                    ['code' => '2.5', 'activity' => '[2.2.b, c, e, f] Evaluaciones aptitud, pre-empleo, reintegro y retiro', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Certificados Salud (Art. 32.7)'],
                    ['code' => '2.6', 'activity' => '[2.2.d] Ejecución de Evaluaciones Médicas Periódicas anuales', 'responsible' => 'M', 'months' => '·····PP·····', 'evidence' => 'Certificados Salud periódicos'],
                    ['code' => '2.7', 'activity' => '[2.3.a, 2.3.d, 2.3.e] Vigilancia epidemiológica, prevención y vulnerables', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas seguimiento y adaptación'],
                    ['code' => '2.8', 'activity' => '[2.3.h] Informe epidemiológico anual de hallazgos al empleador', 'responsible' => 'M', 'months' => '·········P··', 'evidence' => 'Informe epidemiológico anual'],
                ],
            ],
            [
                'title' => '3. COMUNICACIÓN, CAPACITACIÓN Y CONTROLES (Comp. 3 y 4)',
                'rows' => [
                    ['code' => '3.1', 'activity' => '[3.a] Notificación individual de riesgos a la salud por puesto', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas firmadas por trabajador'],
                    ['code' => '3.2', 'activity' => '[3.b] Capacitaciones en SST y salud ocupacional', 'responsible' => 'T / M', 'months' => '·P·P·P·P·P··', 'evidence' => 'Registros asistencia y notas'],
                    ['code' => '3.3', 'activity' => '[4.a, 4.b] Aplicación jerarquía de controles y planes seguridad', 'responsible' => 'T / M', 'months' => '··P··P··P··P', 'evidence' => 'Planes y evidencias control'],
                ],
            ],
            [
                'title' => '4. ACCIDENTES Y ENFERMEDADES PROFESIONALES (Comp. 5 y 7)',
                'rows' => [
                    ['code' => '4.1', 'activity' => '[5.a, Art. 38] Investigación/reporte accidentes y control reposos', 'responsible' => 'T / M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Avisos IESS e investigaciones'],
                    ['code' => '4.2', 'activity' => '[7.d, Art. 40] Investigación/reporte posibles EP y Gestor de casos', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Expediente caso y reinserción'],
                ],
            ],
            [
                'title' => '5. EMERGENCIAS Y CONTINGENCIAS (Comp. 6 y Art. 42)',
                'rows' => [
                    ['code' => '5.1', 'activity' => '[6.b, 6.c] Actualización Plan Emergencia y Plan MEDEVAC', 'responsible' => 'T / M', 'months' => '·P··········', 'evidence' => 'Planes vigentes socializados'],
                    ['code' => '5.2', 'activity' => '[6.e] Evaluación médica y psicológica de brigadistas', 'responsible' => 'M', 'months' => '··P·········', 'evidence' => 'Certificados aptitud brigadistas'],
                    ['code' => '5.3', 'activity' => '[6.d] Entrenamiento primera respuesta a personal y brigadas', 'responsible' => 'T / M', 'months' => '···P····P···', 'evidence' => 'Registros entrenamiento'],
                    ['code' => '5.4', 'activity' => '[6.f, Art. 22] Inspección botiquines y descargo medicamentos', 'responsible' => 'T / M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Checklist mensual y descargos'],
                    ['code' => '5.5', 'activity' => '[6.g] Ejecución y evaluación de simulacro anual', 'responsible' => 'T / M', 'months' => '·········P··', 'evidence' => 'Informe de simulacro'],
                ],
            ],
            [
                'title' => '6. SALUD GENERAL Y SALUD MENTAL (Comp. 8 y Art. 35)',
                'rows' => [
                    ['code' => '6.1', 'activity' => '[8.a] Campaña de inmunizaciones coordinada con el MSP', 'responsible' => 'M', 'months' => '···PP·······', 'evidence' => 'Carnets y matriz vacunación'],
                    ['code' => '6.2', 'activity' => '[8.b] Campañas de salud pública vigentes', 'responsible' => 'M', 'months' => '··P··P··P···', 'evidence' => 'Registros campañas salud'],
                    ['code' => '6.3', 'activity' => '[Art. 35] Programa Salud Mental y Primeros Auxilios Psicológicos', 'responsible' => 'M', 'months' => '····P··P····', 'evidence' => 'Tamizaje y actas capacitación PAP'],
                ],
            ],
            [
                'title' => '7. REGISTROS, AUDITORÍA Y REPORTES (Comp. 9 y 10)',
                'rows' => [
                    ['code' => '7.1', 'activity' => '[9.b, c, d, e, f] Actualización archivo maestro e historias clínicas', 'responsible' => 'M / T', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Archivo confidencial (Art. 45)'],
                    ['code' => '7.2', 'activity' => '[Art. 19.1] Bitácora visitas médicas (mín. 40 min/mes/trabajador)', 'responsible' => 'M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Bitácora mensual firmada'],
                    ['code' => '7.3', 'activity' => '[10.e] Auditoría interna de cumplimiento SISAT Cat. II', 'responsible' => 'M / T', 'months' => '··········P·', 'evidence' => 'Informe auditoría interna'],
                    ['code' => '7.4', 'activity' => '[Arts. 44.3, 46.1] Reporte anual de indicadores estadísticos al MSP', 'responsible' => 'M', 'months' => '···········P', 'evidence' => 'Comprobante plataforma MSP'],
                ],
            ],
        ],
    ],
    'CATEGORY_III' => [
        'sections' => [
            [
                'title' => '1. Diagnóstico de la Salud de los Trabajadores (Art. 28.1 / Comp. 1.b, 1.c, 1.d, 1.e)',
                'items' => [
                    [
                        'code' => '1.1',
                        'title' => 'Caracterización sociodemográfica',
                        'text' => 'Distribución por sexo, grupos etarios, antigüedad en el puesto y áreas operativas vs. administrativas.',
                        'block' => 'demographics',
                        'fill' => 'Completar datos.',
                    ],
                    [
                        'code' => '1.2',
                        'title' => 'Perfil de morbilidad general y laboral',
                        'text' => 'Estadística consolidada (anonimizada) de las evaluaciones médicas periódicas del año anterior, principales diagnósticos CIE-10, índices de ausentismo médico y reposos (Art. 38).',
                        'block' => 'morbidity',
                        'fill' => 'Completar resumen.',
                    ],
                    [
                        'code' => '1.3',
                        'title' => 'Diagnóstico de salud física y mental',
                        'text' => 'Resultados globales del estado físico y tamizaje de salud mental de la población trabajadora (Comp. 1.b, 1.c, 1.d).',
                        'block' => 'fitness',
                        'fill' => 'Completar hallazgos.',
                    ],
                    [
                        'code' => '1.4',
                        'title' => 'Histórico de siniestralidad',
                        'text' => 'Resumen de accidentes de trabajo, incidentes y presuntas enfermedades profesionales registradas en el periodo previo (Comp. 1.e).',
                        'block' => 'accidents',
                        'fill' => 'Completar cifras.',
                    ],
                    [
                        'code' => '1.5',
                        'title' => 'Condiciones extralaborales',
                        'text' => 'Hallazgos generales identificados en coordinación con Trabajo Social/Talento Humano sobre entorno familiar, vivienda y uso del tiempo libre (Art. 34).',
                        'block' => null,
                        'fill' => 'Completar hallazgos.',
                    ],
                ],
            ],
            [
                'title' => '2. Identificación de Peligros y Evaluación de Riesgos (Art. 28.2 / Comp. 2.1.a, 2.3.b)',
                'items' => [
                    [
                        'code' => '2.1',
                        'title' => 'Mapeo de procesos y matriz de riesgos',
                        'text' => 'Síntesis de los agentes físicos, químicos, biológicos, ergonómicos y psicosociales identificados en la Matriz IPER por puesto de trabajo (Comp. 1.a, 2.1.a-c).',
                        'block' => 'risks',
                        'fill' => 'Detallar riesgos.',
                    ],
                    [
                        'code' => '2.2',
                        'title' => 'Grupos de Exposición Similar (GES)',
                        'text' => 'Clasificación de los trabajadores agrupados por perfil de exposición homogénea a riesgos específicos (Comp. 2.3.b).',
                        'block' => 'exposure_groups',
                        'fill' => 'Listar GES.',
                    ],
                    [
                        'code' => '2.3',
                        'title' => 'Análisis de exposición',
                        'text' => 'Vías de entrada, intensidad, tiempo de exposición y efectos adversos potenciales en la salud.',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '3. Programas y Procedimientos de Salud en el Trabajo (Art. 28.3 / Comp. 2.2, 2.3, 3, 5, 7)',
                'items' => [
                    [
                        'code' => '3.1',
                        'title' => 'Vigilancia de la Salud (Matriz de Exámenes Ocupacionales)',
                        'text' => 'Cronograma y protocolos clínicos/paraclínicos según riesgo para evaluaciones Pre-ocupacionales, Periódicas (mínimo anual), Reintegro/especiales y Retiro (dentro de los 5 días post-salida). Emisión exclusiva de Certificados de Salud en el Trabajo sin diagnósticos (Art. 32.7).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.2',
                        'title' => 'Notificación de Riesgos y Capacitación',
                        'text' => 'Plan de entrega de fichas de notificación de riesgos a la salud por puesto y cronograma de charlas preventivas (Comp. 3.a, 3.b).',
                        'block' => 'trainings',
                        'fill' => null,
                    ],
                    [
                        'code' => '3.3',
                        'title' => 'Investigación de Enfermedades Profesionales y \'Gestor de Casos\'',
                        'text' => 'Protocolo de análisis clínico-higiénico (Comp. 7.b), exclusión de causas extralaborales (Comp. 7.c), reporte al IESS (Comp. 7.d) y acompañamiento desde el día 1 para rehabilitación, adaptación del puesto y reinserción laboral (Arts. 37 y 40).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.4',
                        'title' => 'Inspección de Condiciones Sanitarias',
                        'text' => 'Cronograma de verificación periódica de comedores, servicios de alimentación, hospedaje y baterías sanitarias (Comp. 2.1.e).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '4. Programas de Salud General y Grupos Prioritarios (Art. 28.4 / Comp. 2.3.e, 8.a, 8.b, 8.c)',
                'items' => [
                    [
                        'code' => '4.1',
                        'title' => 'Atención Primaria en Salud',
                        'text' => 'Protocolo de consulta médica preventiva, control de enfermedades crónicas no transmisibles (hipertensión, diabetes, dislipidemias) y nutrición saludable (Comp. 8.c).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.2',
                        'title' => 'Programa de Inmunizaciones',
                        'text' => 'Esquema de vacunación ocupacional coordinado con el Ministerio de Salud Pública (tétanos, hepatitis B, influenza, según riesgo) (Comp. 8.a).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.3',
                        'title' => 'Programas de Salud Pública Vigentes',
                        'text' => 'Campañas de salud sexual y reproductiva, prevención de consumo de alcohol/drogas y detección temprana de cáncer (Comp. 8.b).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.4',
                        'title' => 'Atención a Grupos Prioritarios, Vulnerables y Casos Especiales',
                        'text' => 'Seguimiento individualizado y adecuación de tareas para mujeres embarazadas, en período de lactancia (Art. 120 LOS), personas con discapacidad, adultos mayores y trabajadores con enfermedades catastróficas (Comp. 2.3.e).',
                        'block' => 'vulnerable',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '5. Programas y Procedimientos de Salud Mental (Art. 28.5 / Art. 35 / Comp. 8.d)',
                'items' => [
                    [
                        'code' => '5.1',
                        'title' => 'Prevención de Riesgos Psicosociales',
                        'text' => 'Evaluación periódica de factores psicosociales (carga mental, acoso, estrés laboral) y medidas de intervención (obligatorio aunque no exista obligación de contratar psicólogo permanente).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.2',
                        'title' => 'Protocolo de Primeros Auxilios Psicológicos (PAP)',
                        'text' => 'Procedimiento de contención inmediata ante crisis emocionales, eventos traumáticos o accidentes graves, incluyendo capacitación anual al personal (Art. 42.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.3',
                        'title' => 'Ruta de Derivación',
                        'text' => 'Protocolo de referencia y seguimiento hacia establecimientos de salud mental de mayor complejidad del Sistema Nacional de Salud cuando se detecte deterioro clínico (Art. 35.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '6. Programas y Procedimientos de Emergencias y Urgencias Médicas (Art. 28.6 / Art. 42 / Comp. 6)',
                'items' => [
                    [
                        'code' => '6.1',
                        'title' => 'Plan de Respuesta Médica y Evacuación (MEDEVAC)',
                        'text' => 'Evaluación de riesgos mayores (Comp. 6.a), Plan de Emergencia (Comp. 6.b) y flujograma de atención prehospitalaria, estabilización inicial, red de ambulancias y derivación (Comp. 6.c).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.2',
                        'title' => 'Gestión de Brigadas de Emergencia',
                        'text' => 'Criterios de selección, evaluación de aptitud médica/psicológica de brigadistas (Comp. 6.e) y cronograma anual de entrenamiento en primeros auxilios (Comp. 6.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.3',
                        'title' => 'Dotación e Inspección de Insumos',
                        'text' => 'Listado maestro de medicamentos, dispositivos médicos y botiquines según riesgo, con procedimiento de control y descarga firmado por el médico (Art. 22 y Comp. 6.f).',
                        'block' => 'medical_kit',
                        'fill' => null,
                    ],
                    [
                        'code' => '6.4',
                        'title' => 'Simulacros',
                        'text' => 'Planificación y evaluación de al menos un (1) simulacro anual integrado (Comp. 6.g).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '7. Recursos, Seguimiento, Evaluación y Mejora Continua (Art. 28.7 / Arts. 44, 46 / Comp. 9 y 10)',
                'items' => [
                    [
                        'code' => '7.1',
                        'title' => 'Presupuesto y Recursos',
                        'text' => 'Asignación anual aprobada para honorarios médicos, exámenes ocupacionales, medicamentos, insumos, campañas y capacitación (Art. 11.4).',
                        'block' => 'budget',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.2',
                        'title' => 'Indicadores de Gestión (KPIs)',
                        'text' => 'Metas anuales de cobertura de exámenes periódicos, cumplimiento de capacitaciones, tasa de ausentismo médico, índice de frecuencia/gravedad de accidentes y cierre de hallazgos.',
                        'block' => 'indicators',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.3',
                        'title' => 'Auditoría Interna y Reporte al MSP',
                        'text' => 'Cronograma de auditoría interna de calidad del SISAT (Comp. 10.e), mejora continua (Comp. 10.a, f) y reporte obligatorio anual de indicadores estadísticos anonimizados al MSP (Arts. 44.3 y 46.1).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '8. Otros Requerimientos Adicionales (Art. 28.8)',
                'items' => [
                    [
                        'code' => '8.1',
                        'title' => 'Proceso de Participación Social (Art. 27)',
                        'text' => 'Cronograma de socialización del presente plan con los representantes de los trabajadores y acta de compromisos acordados.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.2',
                        'title' => 'Cronograma Maestro (Diagrama de Gantt)',
                        'text' => 'Se adjunta matriz mensualizada de Enero a Diciembre codificada conforme a las Tablas 1 y 2 del Acuerdo Ministerial Nro. 00004-2026.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.3',
                        'title' => 'Custodia y Confidencialidad (Art. 45)',
                        'text' => 'Directrices de resguardo físico/digital de historias clínicas bajo responsabilidad exclusiva del Médico Ocupacional.',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
        ],
        'schedule' => [
            [
                'title' => '1. DIAGNÓSTICO Y PLANIFICACIÓN (Comp. 1)',
                'rows' => [
                    ['code' => '1.1', 'activity' => '[Art. 27] Socialización anual del Plan de Salud con trabajadores', 'responsible' => 'M / T', 'months' => 'P···········', 'evidence' => 'Acta firmada y cronograma'],
                    ['code' => '1.2', 'activity' => '[1.a] Actualización de mapeo de procesos y métodos de trabajo', 'responsible' => 'T / M', 'months' => 'PP··········', 'evidence' => 'Flujogramas de procesos'],
                    ['code' => '1.3', 'activity' => '[1.e] Revisión histórica de enfermedades y accidentes', 'responsible' => 'M / T', 'months' => 'P···········', 'evidence' => 'Informe estadístico previo'],
                    ['code' => '1.4', 'activity' => '[1.b, 1.c, 1.d] Diagnóstico general de salud física y mental', 'responsible' => 'M', 'months' => '········PP··', 'evidence' => 'Informe Situacional de Salud'],
                    ['code' => '1.5', 'activity' => '[Art. 28] Elaboración y aprobación Plan Anual siguiente periodo', 'responsible' => 'M / E', 'months' => '·········PPP', 'evidence' => 'Plan aprobado (último trim.)'],
                ],
            ],
            [
                'title' => '2. CONDICIONES DE TRABAJO Y SALUD (Comp. 2)',
                'rows' => [
                    ['code' => '2.1', 'activity' => '[2.1.a, 2.3.b] Revisión de Matriz IPER y Grupos Exposición Similar (GES)', 'responsible' => 'T / M', 'months' => '·PP·········', 'evidence' => 'Matriz IPER y listado GES'],
                    ['code' => '2.2', 'activity' => '[2.1.b, 2.1.c] Control de eficacia de EPP y sistemas de control', 'responsible' => 'T', 'months' => '··P··P··P··P', 'evidence' => 'Registros de inspección'],
                    ['code' => '2.3', 'activity' => '[2.1.e] Inspección sanitaria de comedores, hospedaje y baterías', 'responsible' => 'M / T', 'months' => '·P·P·P·P·P·P', 'evidence' => 'Actas de inspección sanitaria'],
                    ['code' => '2.4', 'activity' => '[2.2.a] Actualización de Matriz de Exámenes por puesto', 'responsible' => 'M', 'months' => 'P···········', 'evidence' => 'Matriz de exámenes vigente'],
                    ['code' => '2.5', 'activity' => '[2.2.b, c, e, f] Evaluaciones aptitud, pre-empleo, reintegro y retiro', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Certificados de Aptitud'],
                    ['code' => '2.6', 'activity' => '[2.2.d] Ejecución de Evaluaciones Médicas Periódicas anuales', 'responsible' => 'M', 'months' => '·····PPP····', 'evidence' => 'Certificados Salud (Art. 32.7)'],
                    ['code' => '2.7', 'activity' => '[2.3.a, 2.3.d, 2.3.e] Vigilancia epidemiológica, prevención y vulnerables', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas seguimiento y adaptación'],
                    ['code' => '2.8', 'activity' => '[2.3.h] Informe epidemiológico anual de hallazgos al empleador', 'responsible' => 'M', 'months' => '·········P··', 'evidence' => 'Informe epidemiológico'],
                ],
            ],
            [
                'title' => '3. COMUNICACIÓN, CAPACITACIÓN Y PREVENCIÓN (Comp. 3 y 4)',
                'rows' => [
                    ['code' => '3.1', 'activity' => '[3.a] Notificación individual de riesgos a la salud por puesto', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas firmadas (ingreso/cambio)'],
                    ['code' => '3.2', 'activity' => '[3.b] Capacitación en prevención de riesgos y hábitos saludables', 'responsible' => 'T / M', 'months' => '·P·P·P·P·P··', 'evidence' => 'Registros asistencia y notas'],
                    ['code' => '3.3', 'activity' => '[4.a, 4.b] Ejecución y verificación de jerarquía controles y planes', 'responsible' => 'T / M', 'months' => '··P··P··P··P', 'evidence' => 'Planes seguridad y evidencias'],
                ],
            ],
            [
                'title' => '4. ACCIDENTES Y ENFERMEDADES LABORALES (Comp. 5 y 7)',
                'rows' => [
                    ['code' => '4.1', 'activity' => '[5.a, Art. 38] Investigación/reporte accidentes y control de reposos', 'responsible' => 'T / M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Avisos IESS e investigaciones'],
                    ['code' => '4.2', 'activity' => '[7.b, 7.c, 7.d, Art. 40] Análisis clínico-higiénico EP y Gestor de casos', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Expediente caso y reinserción'],
                ],
            ],
            [
                'title' => '5. EMERGENCIAS Y CONTINGENCIAS (Comp. 6 y Art. 42)',
                'rows' => [
                    ['code' => '5.1', 'activity' => '[6.a, 6.b, 6.c] Evaluación riesgos mayores, Plan Emergencia y MEDEVAC', 'responsible' => 'T / M', 'months' => '·P··········', 'evidence' => 'Planes actualizados socializados'],
                    ['code' => '5.2', 'activity' => '[6.e] Evaluación médica y psicológica de brigadistas', 'responsible' => 'M', 'months' => '··P·········', 'evidence' => 'Certificados aptitud brigadistas'],
                    ['code' => '5.3', 'activity' => '[6.d, Art. 42.3] Entrenamiento de brigadas y primera respuesta', 'responsible' => 'T / M', 'months' => '···P····P···', 'evidence' => 'Registros de entrenamiento'],
                    ['code' => '5.4', 'activity' => '[6.f, Art. 22] Inspección de botiquines, equipos y descargo medicinas', 'responsible' => 'T / M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Checklist mensual y descargos'],
                    ['code' => '5.5', 'activity' => '[6.g] Ejecución y evaluación de simulacro anual', 'responsible' => 'T / M', 'months' => '·········P··', 'evidence' => 'Informe de simulacro'],
                ],
            ],
            [
                'title' => '6. SALUD GENERAL Y SALUD MENTAL (Comp. 8 y Art. 35)',
                'rows' => [
                    ['code' => '6.1', 'activity' => '[8.a] Campaña de inmunizaciones coordinada con MSP', 'responsible' => 'M', 'months' => '···PP·······', 'evidence' => 'Carnets y matriz vacunación'],
                    ['code' => '6.2', 'activity' => '[8.b, 8.c] Campañas de salud pública y atención primaria en salud', 'responsible' => 'M', 'months' => '··P··P··P··P', 'evidence' => 'Registros atención y campañas'],
                    ['code' => '6.3', 'activity' => '[8.d, Art. 35] Tamizaje psicosocial y Primeros Auxilios Psicológicos', 'responsible' => 'M', 'months' => '····P··P····', 'evidence' => 'Informe psicosocial y actas PAP'],
                ],
            ],
            [
                'title' => '7. REGISTROS, SEGUIMIENTO Y AUDITORÍA (Comp. 9 y 10)',
                'rows' => [
                    ['code' => '7.1', 'activity' => '[9.a - 9.h] Mantenimiento de políticas, registros y expedientes', 'responsible' => 'M / T', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Archivo confidencial completo'],
                    ['code' => '7.2', 'activity' => '[Art. 19.1] Registro visitas médicas (mín. 40 min/mes/trabajador)', 'responsible' => 'M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Bitácora firmada de visitas'],
                    ['code' => '7.3', 'activity' => '[10.e] Auditoría interna de cumplimiento del SISAT Cat. III', 'responsible' => 'M / T', 'months' => '······P···P·', 'evidence' => 'Informe de auditoría interna'],
                    ['code' => '7.4', 'activity' => '[10.a, 10.f] Programa mejora continua y detección nuevos servicios', 'responsible' => 'M / T', 'months' => '··········P·', 'evidence' => 'Plan de acción correctiva'],
                    ['code' => '7.5', 'activity' => '[Arts. 44.3, 46.1] Reporte anual de indicadores estadísticos al MSP', 'responsible' => 'M', 'months' => '···········P', 'evidence' => 'Comprobante plataforma MSP'],
                ],
            ],
        ],
    ],
    'CATEGORY_IV' => [
        'sections' => [
            [
                'title' => '1. Diagnóstico de la Salud de los Trabajadores (Art. 28.1 / Comp. 1.a, 1.b, 1.c, 1.d, 1.e, 1.f)',
                'items' => [
                    [
                        'code' => '1.1',
                        'title' => 'Caracterización sociodemográfica',
                        'text' => 'Distribución por sexo, grupos etarios, antigüedad en el puesto y áreas operativas vs. administrativas.',
                        'block' => 'demographics',
                        'fill' => 'Completar datos.',
                    ],
                    [
                        'code' => '1.2',
                        'title' => 'Perfil de morbilidad general y laboral',
                        'text' => 'Estadística consolidada (anonimizada) de las evaluaciones médicas periódicas del año anterior, principales diagnósticos CIE-10, índices de ausentismo médico y control de reposos (Art. 38).',
                        'block' => 'morbidity',
                        'fill' => 'Completar resumen.',
                    ],
                    [
                        'code' => '1.3',
                        'title' => 'Diagnóstico de salud física y mental',
                        'text' => 'Resultados globales del estado físico y tamizaje de salud mental de la población trabajadora (Comp. 1.b, 1.c, 1.d).',
                        'block' => 'fitness',
                        'fill' => 'Completar hallazgos.',
                    ],
                    [
                        'code' => '1.4',
                        'title' => 'Histórico de siniestralidad',
                        'text' => 'Resumen de accidentes de trabajo, incidentes y presuntas enfermedades profesionales registradas en el periodo previo (Comp. 1.e).',
                        'block' => 'accidents',
                        'fill' => 'Completar cifras.',
                    ],
                    [
                        'code' => '1.5',
                        'title' => 'Condiciones extralaborales',
                        'text' => 'Hallazgos generales identificados en coordinación con Trabajo Social/Talento Humano sobre entorno familiar, vivienda y uso del tiempo libre (Art. 34).',
                        'block' => null,
                        'fill' => 'Completar hallazgos.',
                    ],
                    [
                        'code' => '1.6',
                        'title' => 'Planificación preventiva ante cambios',
                        'text' => 'Evaluación anticipada de riesgos a la salud asociados al inicio de nuevas actividades, métodos de trabajo, inserción de maquinaria/equipos e incorporación de personal (Comp. 1.f).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '2. Identificación de Peligros y Evaluación de Riesgos (Art. 28.2 / Comp. 2.1.a-d, 2.3.b, 2.3.c)',
                'items' => [
                    [
                        'code' => '2.1',
                        'title' => 'Mapeo de procesos y matriz de riesgos',
                        'text' => 'Síntesis de los agentes físicos, químicos, biológicos, ergonómicos y psicosociales identificados en la Matriz IPER por puesto de trabajo, incluyendo seguimiento de eficacia de EPP y sistemas de control (Comp. 1.a, 2.1.a-c).',
                        'block' => 'risks',
                        'fill' => 'Detallar riesgos.',
                    ],
                    [
                        'code' => '2.2',
                        'title' => 'Grupos de Exposición Similar (GES)',
                        'text' => 'Clasificación técnica de los trabajadores agrupados por perfil de exposición homogénea a riesgos específicos (Comp. 2.3.b).',
                        'block' => 'exposure_groups',
                        'fill' => 'Listar GES.',
                    ],
                    [
                        'code' => '2.3',
                        'title' => 'Higiene del trabajo y análisis de agentes de exposición',
                        'text' => 'Resultados de mediciones higiénicas ocupacionales (Comp. 2.1.d), análisis de vías de entrada, tipos de exposición, comparación frente a valores límite permisibles (TLV) y efectos adversos en la salud (Comp. 2.3.c).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '3. Programas y Procedimientos de Salud en el Trabajo (Art. 28.3 / Comp. 2.2, 2.3.f, 2.3.g, 3, 5, 7)',
                'items' => [
                    [
                        'code' => '3.1',
                        'title' => 'Vigilancia de la Salud (Matriz de Exámenes Ocupacionales)',
                        'text' => 'Cronograma y protocolos clínicos/paraclínicos según riesgo para evaluaciones Pre-ocupacionales, Periódicas (mínimo anual), Reintegro/especiales y Retiro (dentro de los 5 días post-salida). Emisión exclusiva de Certificados de Salud sin diagnósticos (Art. 32.7).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.2',
                        'title' => 'Programas de Monitoreo Epidemiológico Especializado (PMEE)',
                        'text' => 'Diseño y ejecución de protocolos específicos para patologías prevalentes según exposición (conservación auditiva, vigilancia respiratoria, osteomuscular/ergonómica, riesgo químico/biológico) (Art. 41 y Comp. 2.3.f).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.3',
                        'title' => 'Programa de Reinserción Laboral y \'Gestor de Casos\'',
                        'text' => 'Protocolo formal de seguimiento transdisciplinario desde el día 1 de lesión o enfermedad para rehabilitación, adaptación del puesto de trabajo y reincorporación segura (Arts. 37, 40 y Comp. 2.3.g).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.4',
                        'title' => 'Investigación Etiológica de Enfermedades Profesionales',
                        'text' => 'Identificación de GES expuestos a agentes etiológicos (Comp. 7.a), correlación clínica-higiénica (Comp. 7.b), exclusión de causas extralaborales (Comp. 7.c) y reporte oportuno al IESS (Comp. 7.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.5',
                        'title' => 'Notificación de Riesgos, Capacitación e Inspección Sanitaria',
                        'text' => 'Entrega de fichas individuales de riesgos (Comp. 3.a), capacitaciones preventivas (Comp. 3.b) y verificación periódica de comedores, hospedaje y baterías sanitarias (Comp. 2.1.e).',
                        'block' => 'trainings',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '4. Programas de Salud General y Grupos Prioritarios (Art. 28.4 / Comp. 2.3.e, 8.a, 8.b, 8.c)',
                'items' => [
                    [
                        'code' => '4.1',
                        'title' => 'Atención Primaria en Salud (Consultorio Permanente 8h/día)',
                        'text' => 'Protocolo de consulta médica y de enfermería asistencial/preventiva, control de enfermedades crónicas no transmisibles (hipertensión, diabetes, dislipidemias) y nutrición saludable (Comp. 8.c y Art. 36).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.2',
                        'title' => 'Programa de Inmunizaciones',
                        'text' => 'Esquema de vacunación ocupacional coordinado con el Ministerio de Salud Pública (tétanos, hepatitis B, influenza, según riesgo) (Comp. 8.a).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.3',
                        'title' => 'Programas de Salud Pública Vigentes',
                        'text' => 'Campañas de salud sexual y reproductiva, prevención de consumo de alcohol/drogas y detección temprana de cáncer (Comp. 8.b).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.4',
                        'title' => 'Atención a Grupos Prioritarios, Vulnerables y Casos Especiales',
                        'text' => 'Seguimiento individualizado y adecuación de tareas para mujeres embarazadas, en período de lactancia (Art. 120 LOS), personas con discapacidad, adultos mayores y trabajadores con enfermedades catastróficas (Comp. 2.3.e).',
                        'block' => 'vulnerable',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '5. Programas y Procedimientos de Salud Mental (Art. 28.5 / Art. 35 / Comp. 8.d)',
                'items' => [
                    [
                        'code' => '5.1',
                        'title' => 'Prevención de Riesgos Psicosociales',
                        'text' => 'Evaluación periódica de factores psicosociales (carga mental, acoso, estrés laboral) y medidas de intervención (obligatorio aunque no exista obligación de contratar psicólogo permanente).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.2',
                        'title' => 'Protocolo de Primeros Auxilios Psicológicos (PAP)',
                        'text' => 'Procedimiento de contención inmediata ante crisis emocionales, eventos traumáticos o accidentes graves, incluyendo capacitación anual al personal (Art. 42.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.3',
                        'title' => 'Ruta de Derivación',
                        'text' => 'Protocolo de referencia y seguimiento hacia establecimientos de salud mental de mayor complejidad del Sistema Nacional de Salud cuando se detecte deterioro clínico (Art. 35.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '6. Programas y Procedimientos de Emergencias y Urgencias Médicas (Art. 28.6 / Art. 42 / Comp. 6)',
                'items' => [
                    [
                        'code' => '6.1',
                        'title' => 'Evaluación de Riesgos Mayores y Plan de Emergencia',
                        'text' => 'Análisis de vulnerabilidades y amenazas mayores en coordinación con el Técnico SST (Comp. 6.a, 6.b).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.2',
                        'title' => 'Plan de Respuesta Médica y Evacuación (MEDEVAC)',
                        'text' => 'Flujograma de atención prehospitalaria inmediata en el consultorio médico/enfermería, estabilización inicial, red de ambulancias y derivación hospitalaria (Comp. 6.c).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.3',
                        'title' => 'Gestión de Brigadas de Emergencia',
                        'text' => 'Criterios de selección, evaluación de aptitud técnica, médica y psicológica de brigadistas (Comp. 6.e) y cronograma anual de entrenamiento en primera respuesta (Comp. 6.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.4',
                        'title' => 'Dotación e Inspección de Insumos y Vehículos',
                        'text' => 'Listado maestro de medicamentos, dispositivos médicos, botiquines y vehículos de emergencia, con procedimiento de adquisición, control y descarga firmado por el médico (Art. 22 y Comp. 6.f).',
                        'block' => 'medical_kit',
                        'fill' => null,
                    ],
                    [
                        'code' => '6.5',
                        'title' => 'Simulacros',
                        'text' => 'Planificación y evaluación de al menos un (1) simulacro anual integrado (Comp. 6.g).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '7. Recursos, Seguimiento, Evaluación y Mejora Continua (Art. 28.7 / Arts. 44, 46 / Comp. 9 y 10.a, d, e, f)',
                'items' => [
                    [
                        'code' => '7.1',
                        'title' => 'Presupuesto y Recursos',
                        'text' => 'Asignación anual aprobada para nómina permanente de médico y enfermería, equipamiento de consultorio, exámenes ocupacionales, medicamentos, insumos y capacitación (Art. 11.4).',
                        'block' => 'budget',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.2',
                        'title' => 'Análisis de Tendencias e Indicadores de Gestión (KPIs)',
                        'text' => 'Tablero mensual de seguimiento de exposición a riesgos, morbilidad, accidentes de trabajo, enfermedades relacionadas/profesionales, tasa de ausentismo médico y cobertura de vigilancia (Comp. 10.d).',
                        'block' => 'indicators',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.3',
                        'title' => 'Auditoría Interna y Mejora Continua',
                        'text' => 'Cronograma de auditoría interna de calidad del SISAT (Comp. 10.e), programa de mejoramiento continuo (Comp. 10.a) y detección de necesidades de nuevos servicios de salud (Comp. 10.f).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '7.4',
                        'title' => 'Reporte Anual al MSP',
                        'text' => 'Envío obligatorio anual de indicadores estadísticos anonimizados en la plataforma de la Autoridad Sanitaria Nacional (Arts. 44.3 y 46.1).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '8. Otros Requerimientos Adicionales (Art. 28.8)',
                'items' => [
                    [
                        'code' => '8.1',
                        'title' => 'Proceso de Participación Social (Art. 27)',
                        'text' => 'Cronograma de socialización del presente plan con los representantes de los trabajadores y acta de compromisos acordados.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.2',
                        'title' => 'Cronograma Maestro (Diagrama de Gantt)',
                        'text' => 'Se adjunta matriz mensualizada de Enero a Diciembre codificada conforme a las Tablas 1 y 2 del Acuerdo Ministerial Nro. 00004-2026.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.3',
                        'title' => 'Custodia y Confidencialidad (Art. 45)',
                        'text' => 'Directrices de resguardo físico/digital de historias clínicas en el establecimiento de salud bajo responsabilidad exclusiva del Médico Ocupacional.',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
        ],
        'schedule' => [
            [
                'title' => '1. DIAGNÓSTICO Y PLANIFICACIÓN (Comp. 1 Completo: 1.a - 1.f)',
                'rows' => [
                    ['code' => '1.1', 'activity' => '[Art. 27] Socialización anual del Plan de Salud con trabajadores', 'responsible' => 'M / T', 'months' => 'P···········', 'evidence' => 'Acta firmada y cronograma'],
                    ['code' => '1.2', 'activity' => '[1.a, 1.e] Mapeo de procesos, métodos y revisión histórica siniestralidad', 'responsible' => 'T / M', 'months' => 'PP··········', 'evidence' => 'Flujogramas e informe histórico'],
                    ['code' => '1.3', 'activity' => '[1.f] Planificación preventiva ante nuevos procesos, equipos o personal', 'responsible' => 'T / M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Análisis preventivo previo'],
                    ['code' => '1.4', 'activity' => '[1.b, 1.c, 1.d] Diagnóstico general de salud física y mental', 'responsible' => 'M', 'months' => '········PP··', 'evidence' => 'Informe Situacional de Salud'],
                    ['code' => '1.5', 'activity' => '[Art. 28] Elaboración y aprobación Plan Anual siguiente periodo', 'responsible' => 'M / E', 'months' => '·········PPP', 'evidence' => 'Plan aprobado (último trim.)'],
                ],
            ],
            [
                'title' => '2. CONDICIONES DE TRABAJO Y VIGILANCIA DE SALUD (Comp. 2 Completo)',
                'rows' => [
                    ['code' => '2.1', 'activity' => '[2.1.a, 2.3.b] Revisión Matriz IPER y Grupos Exposición Similar (GES)', 'responsible' => 'T / M', 'months' => '·PP·········', 'evidence' => 'Matriz IPER y listado GES'],
                    ['code' => '2.2', 'activity' => '[2.1.b, 2.1.c] Control eficacia EPP y seguimiento sistemas de control', 'responsible' => 'T', 'months' => '··P··P··P··P', 'evidence' => 'Registros de inspección'],
                    ['code' => '2.3', 'activity' => '[2.1.d, 2.3.c] Evaluaciones higiene industrial y análisis agentes/TLV', 'responsible' => 'T / M', 'months' => '····P····P··', 'evidence' => 'Informes mediciones higiénicas'],
                    ['code' => '2.4', 'activity' => '[2.1.e] Inspección sanitaria comedores, hospedaje y baterías', 'responsible' => 'M / T', 'months' => '·P·P·P·P·P·P', 'evidence' => 'Actas de inspección sanitaria'],
                    ['code' => '2.5', 'activity' => '[2.2.a] Actualización Matriz de Exámenes ocupacionales por puesto', 'responsible' => 'M', 'months' => 'P···········', 'evidence' => 'Matriz exámenes vigente'],
                    ['code' => '2.6', 'activity' => '[2.2.b, c, e, f] Evaluaciones aptitud, pre-empleo, reintegro y retiro', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Certificados Salud (Art. 32.7)'],
                    ['code' => '2.7', 'activity' => '[2.2.d] Ejecución de Evaluaciones Médicas Periódicas anuales', 'responsible' => 'M', 'months' => '····PPPP····', 'evidence' => 'Certificados Salud periódicos'],
                    ['code' => '2.8', 'activity' => '[2.3.a, d, e, g] Vigilancia epidemiológica, vulnerables y reinserción', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas seguimiento y reinserción'],
                    ['code' => '2.9', 'activity' => '[2.3.f, Art. 41] Programas de Monitoreo Epidemiológico (PMEE)', 'responsible' => 'M', 'months' => '··P··P··P··P', 'evidence' => 'Protocolos e informes PMEE'],
                    ['code' => '2.10', 'activity' => '[2.3.h] Informe epidemiológico anual de hallazgos al empleador', 'responsible' => 'M', 'months' => '·········P··', 'evidence' => 'Informe epidemiológico anual'],
                ],
            ],
            [
                'title' => '3. COMUNICACIÓN, CAPACITACIÓN Y CONTROLES (Comp. 3 y 4 Completo)',
                'rows' => [
                    ['code' => '3.1', 'activity' => '[3.a] Notificación individual de riesgos a la salud por puesto', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas firmadas (ingreso/cambio)'],
                    ['code' => '3.2', 'activity' => '[3.b] Capacitación continua en SST y salud ocupacional', 'responsible' => 'T / M', 'months' => '·P·P·P·P·P·P', 'evidence' => 'Registros asistencia y notas'],
                    ['code' => '3.3', 'activity' => '[4.a, 4.b] Jerarquía de controles (Eliminación a EPP) y planes seguridad', 'responsible' => 'T / M', 'months' => '··P··P··P··P', 'evidence' => 'Planes seguridad y evidencias'],
                ],
            ],
            [
                'title' => '4. ACCIDENTES Y ENFERMEDADES PROFESIONALES (Comp. 5 y 7 Completo)',
                'rows' => [
                    ['code' => '4.1', 'activity' => '[5.a, Art. 38] Investigación/reporte accidentes y control de reposos', 'responsible' => 'T / M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Avisos IESS e investigaciones'],
                    ['code' => '4.2', 'activity' => '[7.a - 7.d, Art. 40] Vigilancia etiológica, estudio EP y Gestor de casos', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Expediente caso y reinserción'],
                ],
            ],
            [
                'title' => '5. EMERGENCIAS Y CONTINGENCIAS (Comp. 6 Completo y Art. 42)',
                'rows' => [
                    ['code' => '5.1', 'activity' => '[6.a, 6.b, 6.c] Evaluación riesgos mayores, Plan Emergencia y MEDEVAC', 'responsible' => 'T / M', 'months' => '·P··········', 'evidence' => 'Planes actualizados socializados'],
                    ['code' => '5.2', 'activity' => '[6.e] Evaluación médica y psicológica de brigadistas', 'responsible' => 'M', 'months' => '··P·········', 'evidence' => 'Certificados aptitud brigadistas'],
                    ['code' => '5.3', 'activity' => '[6.d, Art. 42.3] Entrenamiento de brigadas y primera respuesta', 'responsible' => 'T / M', 'months' => '···P····P···', 'evidence' => 'Registros entrenamiento'],
                    ['code' => '5.4', 'activity' => '[6.f, Art. 22] Inspección botiquines, equipos y descargo medicinas', 'responsible' => 'T / M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Checklist mensual y descargos'],
                    ['code' => '5.5', 'activity' => '[6.g] Ejecución y evaluación de simulacro anual', 'responsible' => 'T / M', 'months' => '·········P··', 'evidence' => 'Informe de simulacro'],
                ],
            ],
            [
                'title' => '6. SALUD GENERAL Y SALUD MENTAL (Comp. 8 Completo y Art. 35)',
                'rows' => [
                    ['code' => '6.1', 'activity' => '[8.a] Campaña de inmunizaciones coordinada con MSP', 'responsible' => 'M', 'months' => '···PP·······', 'evidence' => 'Carnets y matriz vacunación'],
                    ['code' => '6.2', 'activity' => '[8.b, 8.c] Campañas de salud pública y atención primaria permanente', 'responsible' => 'M / Enf', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Registros atención y campañas'],
                    ['code' => '6.3', 'activity' => '[8.d, Art. 35] Programa Salud Mental y Primeros Auxilios Psicológicos', 'responsible' => 'M', 'months' => '····P··P····', 'evidence' => 'Tamizaje y actas capacitación PAP'],
                ],
            ],
            [
                'title' => '7. REGISTROS, AUDITORÍA Y REPORTES (Comp. 9 Completo y Comp. 10)',
                'rows' => [
                    ['code' => '7.1', 'activity' => '[9.a - 9.h] Mantenimiento de políticas, registros y expedientes', 'responsible' => 'M / T', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Archivo confidencial completo'],
                    ['code' => '7.2', 'activity' => '[Art. 19.2] Control asistencia personal permanente 8h/día (Médico+Enf.)', 'responsible' => 'M / Enf', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Registro jornada 8h diarias'],
                    ['code' => '7.3', 'activity' => '[10.d] Análisis mensual de tendencias e indicadores SST/ausentismo', 'responsible' => 'T / M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Tablero mensual indicadores'],
                    ['code' => '7.4', 'activity' => '[10.e] Auditoría interna de cumplimiento del SISAT Cat. IV', 'responsible' => 'M / T', 'months' => '······P···P·', 'evidence' => 'Informe auditoría interna'],
                    ['code' => '7.5', 'activity' => '[10.a, 10.f] Programa mejora continua y detección nuevos servicios', 'responsible' => 'M / T', 'months' => '··········P·', 'evidence' => 'Plan de acción correctiva'],
                    ['code' => '7.6', 'activity' => '[Arts. 44.3, 46.1] Reporte anual de indicadores estadísticos al MSP', 'responsible' => 'M', 'months' => '···········P', 'evidence' => 'Comprobante plataforma MSP'],
                ],
            ],
        ],
    ],
    'CATEGORY_V' => [
        'sections' => [
            [
                'title' => '1. Diagnóstico Integral de la Salud de los Trabajadores (Art. 28.1 / Comp. 1.a - 1.f)',
                'items' => [
                    [
                        'code' => '1.1',
                        'title' => 'Caracterización sociodemográfica',
                        'text' => 'Distribución por sexo, grupos etarios, antigüedad en el puesto, turnos rotativos y áreas operativas vs. administrativas.',
                        'block' => 'demographics',
                        'fill' => 'Completar datos.',
                    ],
                    [
                        'code' => '1.2',
                        'title' => 'Perfil de morbilidad general y laboral',
                        'text' => 'Estadística consolidada (anonimizada) de las evaluaciones médicas periódicas del año anterior, principales diagnósticos CIE-10, índices de ausentismo médico y control de reposos (Art. 38).',
                        'block' => 'morbidity',
                        'fill' => 'Completar resumen.',
                    ],
                    [
                        'code' => '1.3',
                        'title' => 'Diagnóstico de salud física y salud mental',
                        'text' => 'Resultados globales del estado físico y diagnóstico clínico/psicométrico de salud mental de la población trabajadora (Comp. 1.b, 1.c, 1.d).',
                        'block' => 'fitness',
                        'fill' => 'Completar hallazgos.',
                    ],
                    [
                        'code' => '1.4',
                        'title' => 'Histórico de siniestralidad y eventos centinela',
                        'text' => 'Resumen de accidentes de trabajo, incidentes, enfermedades profesionales y eventos centinela registrados en el periodo previo (Comp. 1.e).',
                        'block' => 'accidents',
                        'fill' => 'Completar cifras.',
                    ],
                    [
                        'code' => '1.5',
                        'title' => 'Condiciones extralaborales',
                        'text' => 'Análisis integral en coordinación con Trabajo Social sobre entorno familiar, socioeconómico, vivienda y uso del tiempo libre (Art. 34).',
                        'block' => null,
                        'fill' => 'Completar hallazgos.',
                    ],
                    [
                        'code' => '1.6',
                        'title' => 'Planificación preventiva ante cambios',
                        'text' => 'Evaluación anticipada de riesgos a la salud asociados al inicio de actividades, nuevos métodos de trabajo, inserción de maquinaria/equipos e incorporación de personal (Comp. 1.f).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '2. Identificación de Peligros, Higiene y Evaluación de Riesgos (Art. 28.2 / Comp. 2.1.a-e, 2.3.b, 2.3.c)',
                'items' => [
                    [
                        'code' => '2.1',
                        'title' => 'Mapeo de procesos y matriz de riesgos',
                        'text' => 'Síntesis de agentes físicos, químicos, biológicos, ergonómicos y psicosociales de la Matriz IPER por puesto, verificando eficacia de EPP y sistemas de control (Comp. 1.a, 2.1.a-c).',
                        'block' => 'risks',
                        'fill' => 'Detallar riesgos.',
                    ],
                    [
                        'code' => '2.2',
                        'title' => 'Grupos de Exposición Similar (GES)',
                        'text' => 'Clasificación técnica de los trabajadores agrupados por perfil de exposición homogénea a riesgos específicos (Comp. 2.3.b).',
                        'block' => 'exposure_groups',
                        'fill' => 'Listar GES.',
                    ],
                    [
                        'code' => '2.3',
                        'title' => 'Higiene del trabajo y análisis toxicológico/físico de exposición',
                        'text' => 'Resultados de mediciones higiénicas ocupacionales (Comp. 2.1.d), análisis de vías de entrada, intensidad, tiempo de exposición, comparación frente a valores límite permisibles (TLV) y efectos orgánico-funcionales (Comp. 2.3.c).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '3. Programas y Procedimientos de Salud en el Trabajo (Art. 28.3 / Comp. 2.2, 2.3.f, 2.3.g, 3, 5, 7)',
                'items' => [
                    [
                        'code' => '3.1',
                        'title' => 'Vigilancia de la Salud (Matriz de Exámenes Ocupacionales)',
                        'text' => 'Cronograma y protocolos clínicos/paraclínicos según riesgo para evaluaciones Pre-ocupacionales, Periódicas (mínimo anual), Reintegro/especiales y Retiro (dentro de los 5 días post-salida). Emisión exclusiva de Certificados de Salud sin diagnósticos (Art. 32.7).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.2',
                        'title' => 'Programas de Monitoreo Epidemiológico Especializado (PMEE)',
                        'text' => 'Diseño, aplicación y evaluación sistémica de programas multi-riesgo para patologías prevalentes (conservación auditiva, vigilancia respiratoria, osteomuscular/ergonómica, toxicología/químicos, riesgo biológico y psicosocial) (Art. 41 y Comp. 2.3.f).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.3',
                        'title' => 'Programa de Reinserción Laboral y \'Gestor de Casos\'',
                        'text' => 'Acompañamiento transdisciplinario (médico, enfermería, psicología y SST) desde el día 1 de lesión o enfermedad para rehabilitación, adaptación del puesto de trabajo y reincorporación laboral (Arts. 37, 40 y Comp. 2.3.g).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.4',
                        'title' => 'Investigación Etiológica de Enfermedades Profesionales',
                        'text' => 'Identificación de GES expuestos a agentes etiológicos (Comp. 7.a), correlación clínica-higiénica (Comp. 7.b), exclusión de causas extralaborales (Comp. 7.c) y calificación/reporte al IESS (Comp. 7.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '3.5',
                        'title' => 'Notificación de Riesgos, Capacitación e Inspección Sanitaria',
                        'text' => 'Entrega de fichas individuales de riesgos (Comp. 3.a), capacitaciones preventivas (Comp. 3.b) y auditoría higiénico-sanitaria de comedores, hospedaje y baterías sanitarias (Comp. 2.1.e).',
                        'block' => 'trainings',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '4. Programas de Salud General y Grupos Prioritarios (Art. 28.4 / Comp. 2.3.e, 8.a, 8.b, 8.c)',
                'items' => [
                    [
                        'code' => '4.1',
                        'title' => 'Servicio Permanente de Atención Primaria en Salud (8h/día)',
                        'text' => 'Protocolo de consulta médica y de enfermería asistencial/preventiva, control de enfermedades crónicas no transmisibles (hipertensión, diabetes, dislipidemias) y nutrición saludable (Comp. 8.c y Art. 36).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.2',
                        'title' => 'Programa de Inmunizaciones',
                        'text' => 'Esquema de vacunación ocupacional coordinado con el Ministerio de Salud Pública según exposición (Comp. 8.a).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.3',
                        'title' => 'Programas de Salud Pública Vigentes',
                        'text' => 'Campañas institucionales de salud sexual y reproductiva, prevención de consumo de alcohol/drogas y detección temprana de cáncer (Comp. 8.b).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '4.4',
                        'title' => 'Atención a Grupos Prioritarios, Vulnerables y Casos Especiales',
                        'text' => 'Seguimiento individualizado y adecuación de tareas para mujeres embarazadas, en período de lactancia (Art. 120 LOS), personas con discapacidad, adultos mayores y trabajadores con enfermedades catastróficas (Comp. 2.3.e).',
                        'block' => 'vulnerable',
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '5. Programas y Procedimientos de Salud Mental (Art. 28.5 / Art. 35 / Comp. 8.d)',
                'items' => [
                    [
                        'code' => '5.1',
                        'title' => 'Evaluación e Intervención en Riesgos Psicosociales',
                        'text' => 'Diagnóstico periódico de factores psicosociales, planes de intervención preventiva y seguimiento de eficacia gestionados por Psicología (>=300 trab.) (Art. 35.1, 35.2).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.2',
                        'title' => 'Atención Clínica y Seguimiento de Casos',
                        'text' => 'Detección temprana, atención psicológica ocupacional y seguimiento continuo de trabajadores con deterioro de salud mental (Art. 35.3, 35.4).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '5.3',
                        'title' => 'Primeros Auxilios Psicológicos (PAP) y Ruta de Derivación',
                        'text' => 'Capacitación anual en PAP (Art. 42.4), protocolo de intervención en crisis y referencia hacia establecimientos de mayor complejidad del Sistema Nacional de Salud (Art. 35.4, 35.5).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '6. Programas y Procedimientos de Emergencias y Urgencias Médicas (Art. 28.6 / Art. 42 / Comp. 6)',
                'items' => [
                    [
                        'code' => '6.1',
                        'title' => 'Evaluación de Riesgos Mayores y Plan de Emergencia',
                        'text' => 'Análisis de vulnerabilidades y amenazas mayores en coordinación con el Técnico SST (Comp. 6.a, 6.b).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.2',
                        'title' => 'Plan de Respuesta Médica y Evacuación (MEDEVAC)',
                        'text' => 'Flujograma de atención prehospitalaria avanzada en el establecimiento de salud interno, cobertura por turnos (Art. 19), red de ambulancias y derivación hospitalaria (Comp. 6.c).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.3',
                        'title' => 'Gestión de Brigadas Especializadas',
                        'text' => 'Criterios de reclutamiento, selección, evaluación técnica, médica y psicológica de brigadistas (Comp. 6.e) y cronograma anual de entrenamiento (Comp. 6.d).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '6.4',
                        'title' => 'Dotación e Inspección de Insumos y Vehículos',
                        'text' => 'Listado maestro de medicamentos, dispositivos médicos, botiquines y vehículos de emergencia, con procedimiento de adquisición, control y descarga firmado por el médico (Art. 22 y Comp. 6.f).',
                        'block' => 'medical_kit',
                        'fill' => null,
                    ],
                    [
                        'code' => '6.5',
                        'title' => 'Simulacros',
                        'text' => 'Planificación y evaluación de al menos un (1) simulacro anual de gran escala (Comp. 6.g).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '7. Recursos, Investigación Epidemiológica y Mejora Continua (Art. 28.7 / Arts. 43, 44, 46 / Comp. 9 y 10.a - 10.f)',
                'items' => [
                    [
                        'code' => '7.1',
                        'title' => 'Presupuesto y Recursos',
                        'text' => 'Asignación anual aprobada para nómina transdisciplinaria permanente, infraestructura y equipamiento del establecimiento de salud, exámenes ocupacionales, PMEE, medicamentos y capacitación (Art. 11.4).',
                        'block' => 'budget',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.2',
                        'title' => 'Investigación Epidemiológica Ocupacional y Análisis Cruzado',
                        'text' => 'Estudios sistemáticos para identificar condiciones de trabajo que alteren la salud, búsqueda de manifestaciones tempranas, eventos centinela (Art. 43 y Comp. 10.c) y cruce estadístico de condiciones de trabajo vs. salud (Comp. 10.b).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '7.3',
                        'title' => 'Tablero de Tendencias e Indicadores (KPIs)',
                        'text' => 'Monitoreo mensual de exposición a riesgos, morbilidad, accidentes de trabajo, enfermedades relacionadas/profesionales, ausentismo médico y cobertura de vigilancia (Comp. 10.d).',
                        'block' => 'indicators',
                        'fill' => null,
                    ],
                    [
                        'code' => '7.4',
                        'title' => 'Auditoría Interna y Mejora Continua',
                        'text' => 'Auditoría interna periódica de calidad del SISAT (Comp. 10.e), programa de mejoramiento continuo (Comp. 10.a) y desarrollo de nuevos servicios de salud (Comp. 10.f).',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '7.5',
                        'title' => 'Reporte Anual al MSP',
                        'text' => 'Envío obligatorio anual de indicadores estadísticos anonimizados en la plataforma de la Autoridad Sanitaria Nacional (Arts. 44.3 y 46.1).',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
            [
                'title' => '8. Otros Requerimientos Adicionales (Art. 28.8)',
                'items' => [
                    [
                        'code' => '8.1',
                        'title' => 'Proceso de Participación Social (Arts. 7 y 27)',
                        'text' => 'Cronograma de socialización del presente plan con las asociaciones/representantes de trabajadores y acta de compromisos acordados.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.2',
                        'title' => 'Cronograma Maestro (Diagrama de Gantt)',
                        'text' => 'Se adjunta matriz mensualizada de Enero a Diciembre codificada conforme a las Tablas 1 y 2 del Acuerdo Ministerial Nro. 00004-2026.',
                        'block' => null,
                        'fill' => null,
                    ],
                    [
                        'code' => '8.3',
                        'title' => 'Custodia y Confidencialidad (Art. 45)',
                        'text' => 'Directrices de resguardo físico/digital de historias clínicas y alimentación de plataformas bajo responsabilidad exclusiva del médico que dirige el SISAT.',
                        'block' => null,
                        'fill' => null,
                    ],
                ],
            ],
        ],
        'schedule' => [
            [
                'title' => '1. DIAGNÓSTICO Y PLANIFICACIÓN (Comp. 1 Completo: 1.a - 1.f)',
                'rows' => [
                    ['code' => '1.1', 'activity' => '[Art. 27] Socialización anual del Plan de Salud con trabajadores', 'responsible' => 'M / T', 'months' => 'P···········', 'evidence' => 'Acta firmada y cronograma'],
                    ['code' => '1.2', 'activity' => '[1.a, 1.e] Mapeo de procesos, métodos y revisión histórica siniestralidad', 'responsible' => 'T / M', 'months' => 'PP··········', 'evidence' => 'Flujogramas e informe histórico'],
                    ['code' => '1.3', 'activity' => '[1.f] Planificación preventiva ante nuevos procesos, equipos o personal', 'responsible' => 'T / M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Análisis preventivo previo'],
                    ['code' => '1.4', 'activity' => '[1.b, 1.c, 1.d] Diagnóstico general de salud física y mental', 'responsible' => 'M / Psi', 'months' => '········PP··', 'evidence' => 'Informe Situacional de Salud'],
                    ['code' => '1.5', 'activity' => '[Art. 28] Elaboración y aprobación Plan Anual siguiente periodo', 'responsible' => 'M / E', 'months' => '·········PPP', 'evidence' => 'Plan aprobado (último trim.)'],
                ],
            ],
            [
                'title' => '2. CONDICIONES DE TRABAJO Y VIGILANCIA DE SALUD (Comp. 2 Completo)',
                'rows' => [
                    ['code' => '2.1', 'activity' => '[2.1.a, 2.3.b] Revisión Matriz IPER y Grupos Exposición Similar (GES)', 'responsible' => 'T / M', 'months' => '·PP·········', 'evidence' => 'Matriz IPER y listado GES'],
                    ['code' => '2.2', 'activity' => '[2.1.b, 2.1.c] Control eficacia EPP y seguimiento sistemas de control', 'responsible' => 'T', 'months' => '··P··P··P··P', 'evidence' => 'Registros de inspección'],
                    ['code' => '2.3', 'activity' => '[2.1.d, 2.3.c] Evaluaciones higiene industrial y análisis agentes/TLV', 'responsible' => 'T / M', 'months' => '····P····P··', 'evidence' => 'Informes mediciones higiénicas'],
                    ['code' => '2.4', 'activity' => '[2.1.e] Inspección sanitaria comedores, hospedaje y baterías', 'responsible' => 'M / Enf', 'months' => '·P·P·P·P·P·P', 'evidence' => 'Actas de inspección sanitaria'],
                    ['code' => '2.5', 'activity' => '[2.2.a] Actualización Matriz de Exámenes ocupacionales por puesto', 'responsible' => 'M', 'months' => 'P···········', 'evidence' => 'Matriz exámenes vigente'],
                    ['code' => '2.6', 'activity' => '[2.2.b, c, e, f] Evaluaciones aptitud, pre-empleo, reintegro y retiro', 'responsible' => 'M / Psi', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Certificados Salud (Art. 32.7)'],
                    ['code' => '2.7', 'activity' => '[2.2.d] Ejecución de Evaluaciones Médicas Periódicas anuales', 'responsible' => 'M / Enf', 'months' => '···PPPPP····', 'evidence' => 'Certificados Salud periódicos'],
                    ['code' => '2.8', 'activity' => '[2.3.a, d, e, g] Vigilancia epidemiológica, vulnerables y reinserción', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas seguimiento y reinserción'],
                    ['code' => '2.9', 'activity' => '[2.3.f, Art. 41] Programas de Monitoreo Epidemiológico (PMEE)', 'responsible' => 'M / Psi', 'months' => '··P··P··P··P', 'evidence' => 'Protocolos e informes PMEE'],
                    ['code' => '2.10', 'activity' => '[2.3.h] Informe epidemiológico anual de hallazgos al empleador', 'responsible' => 'M', 'months' => '·········P··', 'evidence' => 'Informe epidemiológico anual'],
                ],
            ],
            [
                'title' => '3. COMUNICACIÓN, CAPACITACIÓN Y CONTROLES (Comp. 3 y 4 Completo)',
                'rows' => [
                    ['code' => '3.1', 'activity' => '[3.a] Notificación individual de riesgos a la salud por puesto', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Fichas firmadas (ingreso/cambio)'],
                    ['code' => '3.2', 'activity' => '[3.b] Capacitación continua en SST y salud ocupacional', 'responsible' => 'T / M', 'months' => '·P·P·P·P·P·P', 'evidence' => 'Registros asistencia y notas'],
                    ['code' => '3.3', 'activity' => '[4.a, 4.b] Jerarquía de controles (Eliminación a EPP) y planes seguridad', 'responsible' => 'T / M', 'months' => '··P··P··P··P', 'evidence' => 'Planes seguridad y evidencias'],
                ],
            ],
            [
                'title' => '4. ACCIDENTES Y ENFERMEDADES PROFESIONALES (Comp. 5 y 7 Completo)',
                'rows' => [
                    ['code' => '4.1', 'activity' => '[5.a, Art. 38] Investigación/reporte accidentes y control de reposos', 'responsible' => 'T / M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Avisos IESS e investigaciones'],
                    ['code' => '4.2', 'activity' => '[7.a - 7.d, Art. 40] Vigilancia etiológica, estudio EP y Gestor de casos', 'responsible' => 'M', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Expediente caso y reinserción'],
                ],
            ],
            [
                'title' => '5. EMERGENCIAS Y CONTINGENCIAS (Comp. 6 Completo y Art. 42)',
                'rows' => [
                    ['code' => '5.1', 'activity' => '[6.a, 6.b, 6.c] Evaluación riesgos mayores, Plan Emergencia y MEDEVAC', 'responsible' => 'T / M', 'months' => '·P··········', 'evidence' => 'Planes actualizados socializados'],
                    ['code' => '5.2', 'activity' => '[6.e] Evaluación médica y psicológica de brigadistas', 'responsible' => 'M / Psi', 'months' => '··P·········', 'evidence' => 'Certificados aptitud brigadistas'],
                    ['code' => '5.3', 'activity' => '[6.d, Art. 42.3] Entrenamiento de brigadas y primera respuesta', 'responsible' => 'T / M / Enf', 'months' => '···P····P···', 'evidence' => 'Registros entrenamiento'],
                    ['code' => '5.4', 'activity' => '[6.f, Art. 22] Inspección botiquines, equipos y descargo medicinas', 'responsible' => 'T / Enf', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Checklist mensual y descargos'],
                    ['code' => '5.5', 'activity' => '[6.g] Ejecución y evaluación de simulacro anual', 'responsible' => 'T / M', 'months' => '·········P··', 'evidence' => 'Informe de simulacro'],
                ],
            ],
            [
                'title' => '6. SALUD GENERAL Y SALUD MENTAL (Comp. 8 Completo y Art. 35)',
                'rows' => [
                    ['code' => '6.1', 'activity' => '[8.a] Campaña de inmunizaciones coordinada con MSP', 'responsible' => 'M / Enf', 'months' => '···PP·······', 'evidence' => 'Carnets y matriz vacunación'],
                    ['code' => '6.2', 'activity' => '[8.b, 8.c] Campañas de salud pública y atención primaria permanente', 'responsible' => 'M / Enf', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Registros atención y campañas'],
                    ['code' => '6.3', 'activity' => '[8.d, Art. 35] Gestión integral salud mental, riesgos psicosociales y PAP', 'responsible' => 'M / Psi', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Informes psicosociales y PAP'],
                ],
            ],
            [
                'title' => '7. REGISTROS, SEGUIMIENTO Y EVALUACIÓN INTEGRAL (Comp. 9 y 10 Completo)',
                'rows' => [
                    ['code' => '7.1', 'activity' => '[9.a - 9.h] Mantenimiento de políticas, registros y expedientes', 'responsible' => 'M / T', 'months' => 'CCCCCCCCCCCC', 'evidence' => 'Archivo confidencial completo'],
                    ['code' => '7.2', 'activity' => '[Arts. 18, 19.2] Control dotación y jornada permanente 8h/día', 'responsible' => 'M / Enf / Psi', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Registro dotación y 8h diarias'],
                    ['code' => '7.3', 'activity' => '[10.b, 10.d] Análisis mensual de condiciones trabajo, salud e indicadores', 'responsible' => 'T / M', 'months' => 'PPPPPPPPPPPP', 'evidence' => 'Tablero mensual indicadores'],
                    ['code' => '7.4', 'activity' => '[10.c, Art. 43] Investigación epidemiológica ocupacional (GES/centinela)', 'responsible' => 'M', 'months' => '·····P·····P', 'evidence' => 'Estudios epidemiológicos'],
                    ['code' => '7.5', 'activity' => '[10.e] Auditoría interna de cumplimiento del SISAT Cat. V', 'responsible' => 'M / T', 'months' => '······P···P·', 'evidence' => 'Informe auditoría interna'],
                    ['code' => '7.6', 'activity' => '[10.a, 10.f] Programa mejora continua y detección nuevos servicios', 'responsible' => 'M / T', 'months' => '··········P·', 'evidence' => 'Plan de acción correctiva'],
                    ['code' => '7.7', 'activity' => '[Arts. 44.3, 46.1] Reporte anual de indicadores estadísticos al MSP', 'responsible' => 'M', 'months' => '···········P', 'evidence' => 'Comprobante plataforma MSP'],
                ],
            ],
        ],
    ],
];
