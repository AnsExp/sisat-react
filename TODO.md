# Pendientes del proyecto

Lista de trabajo compartida entre equipos (y sesiones de Claude). Marca con `[x]` lo terminado y agrega notas debajo de cada punto cuando cambie algo.

## Módulos nuevos

- [ ] **Dashboard principal con datos reales**
  - `DashboardController` hoy genera datos aleatorios (`random_int`) para los KPI, cumplimiento por módulo, incidentes, niveles de riesgo y exámenes. Reemplazarlos por consultas de la empresa actual (`CurrentCompany`).
- [ ] **Ausentismo de trabajadores**
- [ ] **Capacitaciones**
- [ ] **Grupos vulnerables**
  - [x] Catálogo común a todas las empresas (`VulnerabilityGroupSeeder`) con CRUD en `/vulnerability-groups` (modales de crear, editar y eliminar).
  - [ ] Asignar grupos a cada empleado (`employee_vulnerabilities`, con vigencia) desde su ficha.
  - [ ] Unificar las listas sueltas con el catálogo: la opción "Condición" de `vulnerable_groups_followup` en `config/sisat_boards.php` y las de atención prioritaria del FEMO.
  - Ya existen los modelos `VulnerabilityGroup` y `EmployeeVulnerability`, el filtro en `employees/dashboard` y la página SISAT `information-analysis/vulnerable-groups-followup`. Revisar qué se reutiliza.
- [ ] **Indicadores generales de la empresa**

## Módulos iniciados

- [ ] **SISAT** (iniciado, pendiente)
  - Los slugs de módulos y de actividades son únicos en todo el sistema, aunque las migraciones no lo obliguen.
  - Se traduce desde la versión Livewire (`resources/views/pages/sisat`), por grupos de actividades que se comportan igual. Las carpetas `companies/` (stand-by) se ignoran: fue un experimento suspendido.
  - Patrón React: página `sisat/modules/{módulo}/{actividad}.tsx`, datos en `App\Http\Sisat\{Módulo}\{Actividad}`, reglas en `App\Http\Requests\Sisat\...` (pueden definir `messages()`), guardado en `App\Http\Services\Sisat\...`, todo en `sisat_results.data`.
  - [x] Grupo A — tablero de casos por etapa: `data-review` (componentes genéricos en `components/sisat/case-board/`).
  - [x] Grupo A: `management-planning` (reutiliza `case-board`), con los 6 tipos de cambio del documento y el trabajador como solicitante.
    - [ ] Datos que pide SISAT-FOR-01F y la actividad todavía no guarda: fecha prevista de ejecución, población impactada, puestos o GES, peligros por factor de riesgo y plan preventivo por ámbito (ver `references/fallas de documento.md`, sección 3).
  - [x] Grupo B — diagnóstico por empleado: `general-diagnosis`, `mental-diagnosis`, `physical-diagnosis` (`components/sisat/general-diagnosis/diagnosis-board.tsx`, clases base `DiagnosisData`, `DiagnosisRules`, `DiagnosisResult`).
    - [x] Avance de las tres: trabajadores con un diagnóstico de hace un año o menos ÷ total de trabajadores (`DiagnosisCalculate`). `GeneralDiagnosisQuery` solo lo usa Livewire.
  - [x] Grupo C — `risk-control-systems-followup` y `basic-services-inspection`, con el tablero genérico de cronograma.
  - [ ] Grupo D — módulo por defecto (tabla de documentos).
  - [ ] `process-mapping` y `module-card` todavía pasan `company` a las rutas SISAT, que ya no lo llevan (errores de `tsc`).
  - **Análisis de la información** (`information-analysis`), `config/sisat_boards.php` copiado del proyecto Livewire:
    - [x] Pasos por ítem (componentes en `components/sisat/step-checklist/`, clases base `StepChecklistData`, `StepChecklistRules`, `StepChecklistResult`): `exposure-groups-identification`, `industrial-hygiene-evaluation`, `ppe-efficiency-evaluation` (ítems ingresados) y `exposure-agents-analysis`, `occupational-exams-matrix`, `work-hazard-baseline` (ítems de otro módulo).
    - [x] Por trabajador (`workers`): exámenes de ingreso, periódico, reintegro y retiro, evaluación médico-psicológica, grupos vulnerables. **Registro manual por ahora; pendiente de cambios cuando el FEMO guarde evaluaciones** (los exámenes deberían alimentarse del FEMO).
    - [x] Programa (`program`): `health-promotion-evaluation`, `specialized-epidemiological-monitoring`.
    - [x] Informe (`report`): `epidemiological-findings-report`, `epidemiological-surveillance-analysis` (ya hay tablero genérico `report-board`).
    - [x] Casos (`cases`): `work-reintegration-program`.
    - [x] Cronograma (`schedule`): `basic-services-inspection` (como en la maqueta; en Livewire solo se marcaba el mes) y `risk-control-systems-followup`.
      - [ ] Falta el indicador 2.1.e.2 (no conformidades cerradas en plazo): exige registrar el cierre.
    - [ ] Página del módulo con `module-summary`.
  - **Comunicación y capacitación** (`communication-training`):
    - [x] `risk-communication-worker`: tablero genérico por trabajador (`components/sisat/workers-board/`, clases base `WorkersBoardData`, `WorkersBoardRules`, `WorkersBoardResult`). Un registro por trabajador; al actualizarlo, el anterior pasa a `data.history`.
    - [x] `health-safety-training`: tablero genérico de programa anual (`components/sisat/program-board/`, clases base `ProgramBoardData`, `ProgramBoardRules`, `ProgramBoardResult`). Sirve también para `health-promotion-evaluation`, `specialized-epidemiological-monitoring`, `drills-execution`, `public-health-programs`, `workplace-mental-health-program`.
      - Con `training => true` en `config/sisat_boards.php`, la ejecución pide además modalidad, evaluados y aprobados (indicador de eficacia 3.b.3). Solo lo usa esta actividad.
    - [x] Página del módulo: resumen con el avance real (`components/sisat/module-summary.tsx` y `SisatProgressService::module`), reutilizable en los demás módulos.
  - **Acciones preventivas** (`preventive-actions`):
    - [x] `hierarchy-risk-controls`: plan de medidas según la jerarquía de controles (componentes en `components/sisat/hierarchy-risk-controls/`).
      - [ ] Falta el indicador 4.a.2 (riesgos reducidos a nivel tolerable): exige registrar la reevaluación del riesgo.
    - [x] `safety-plans`: pasos por ítem ingresado (`step-checklist`).
    - [x] Página del módulo con `module-summary` (datos en `ModuleComplianceData`, común con `communication-training`).
  - **Accidentes de trabajo** (`workplace-accidents`):
    - [x] `accident-investigation-procedure`: tablero de casos con los empleados. Comparte con `data-review` las clases base `IncidentBoardData`, `IncidentBoardRules`, `IncidentBoardResult` y `components/sisat/incident-board/`.
      - El plazo del aviso al IESS (10 días laborables) está en `App\Support\AccidentNotice` y no descuenta feriados.
      - [ ] Faltan los indicadores 5.a.3 (acciones correctivas con responsable y plazo), 5.a.4 (requisitos del procedimiento) y los índices de frecuencia y gravedad (días perdidos y horas-hombre).
    - [x] Página del módulo con `module-summary`.
  - **Preparación ante emergencias** (`emergency-preparedness`):
    - [x] `major-accident-risk-evaluation`, `emergency-action-plan`: tablero genérico de documento (`components/sisat/document-board/`, clases base `DocumentBoardData`, `DocumentBoardRules`, `DocumentBoardResult`, etapas en `DocumentStage`).
    - [x] `emergency-equipment-maintenance`: tablero genérico de cronograma (`components/sisat/schedule-board/`, clases base `ScheduleBoardData`, `ScheduleBoardRules`, `ScheduleBoardResult`). El formato es el de `risk-control-systems-followup`, que puede reutilizarlo.
    - [x] `emergency-contingency-plans` (áreas de la empresa) y `brigade-recruitment-training` (brigadas ingresadas): pasos por ítem.
    - [x] `first-response-training`: por trabajador. `drills-execution`: programa anual.
    - [x] Página del módulo con `module-summary`.
    - [ ] Faltan los indicadores 6.c.2 (brigadistas que conocen el plan), 6.e.2 por brigadista (hoy es por brigada) y 6.g.2 (hallazgos del simulacro cerrados), el tiempo de primera atención y el vencimiento anual (documentos de más de 12 meses y entrenamientos de años anteriores siguen contando).
  - **Enfermedades profesionales** (`occupational-diseases`):
    - [x] `clinical-findings-analysis`, `non-occupational-factors-exclusion`, `occupational-disease-investigation`: tablero genérico de casos configurado en `config/sisat_boards.php` (`components/sisat/case-board/case-board.tsx`, clases base `CaseBoardData`, `CaseBoardRules`, `CaseBoardResult`, `CaseResource`). `IncidentBoard*` ahora extiende estas clases, con enums en lugar de configuración. Sirve también para `work-reintegration-program`, `primary-health-care-program`, `occupational-diseases-records`, `work-accidents-records`, `control-entities-records`, `new-health-services-needs`.
    - [x] `similar-exposure-groups-diseases`: pasos por GES (los registrados en `exposure-groups-identification`).
    - [x] Página del módulo con `module-summary`.
    - [ ] Faltan el plazo de reporte de las presuntas EP (7.d.1: hoy solo se ve cuántas se reportaron), los requisitos del procedimiento (7.d.2), la prevalencia de manifestaciones tempranas por GES y la tasa de incidencia de EP.
  - **Cuidado de la salud general** (`general-health-care`), todo con tableros genéricos ya existentes:
    - [x] `immunization-program` (por trabajador), `public-health-programs` y `workplace-mental-health-program` (programa anual), `primary-health-care-program` (casos, con el indicador 8.c.1).
    - [x] Página del módulo con `module-summary`.
    - [ ] Faltan los elementos del programa de salud mental (8.d.1), los casos de salud mental con seguimiento (8.d.2) y la tasa de ausentismo por causa médica.
  - **Mantenimiento de registros** (`records-maintenance`):
    - [x] Pasos por ítem: `occupational-health-policies-records`, `health-care-records`, `compliance-evidence-records` (ingresados) y `occupational-exposure-records` (GES).
    - [x] Casos: `occupational-diseases-records` y `work-accidents-records` (clase base `RegisteredCasesData`, comparan sus registros con los casos de 7.d y 5.a) y `control-entities-records` (sin trabajador).
    - [x] `health-records-updating`: por trabajador, configurado en `config/sisat_boards.php`. Una evidencia PDF por actualización (en Livewire eran varias). Los enums `HealthRecordsUpdating*` solo los usa Livewire.
    - [x] Página del módulo con `module-summary`.
    - [ ] Faltan el plazo de los requerimientos (9.h.1) y los incidentes de acceso no autorizado (9.f).
  - **Seguimiento y evaluación** (`monitoring-evaluation`):
    - [x] `health-work-data-analysis`, `trends-indicators-analysis`: tablero genérico de informes por período (`components/sisat/report-board/`, clases base `ReportBoardData`, `ReportBoardRules`, `ReportBoardResult`).
    - [x] `quality-improvement-program` y `new-health-services-needs`: casos, configurados en `config/sisat_boards.php`. Los enums `QualityImprovementProgram*` solo los usa Livewire.
    - [x] `occupational-epidemiological-research`: programa anual (una evidencia PDF por estudio; en Livewire eran varias). El enum `OccupationalEpidemiologicalResearchStatus` solo lo usa Livewire.
    - [x] `internal-audit-compliance`: pasos por cada componente SISAT que aplica a la empresa.
    - [x] Página del módulo con `module-summary`.
    - [ ] Faltan el plazo de las acciones de mejora (10.a.1), los indicadores clave que cumplen su meta (10.d.2) y los requisitos de la auditoría anual (10.e.2).
  - **Decisiones pendientes** (recomendaciones):
    - [ ] Plazos: 7.d.1, 9.h.1 y 10.a.1 miden si el caso se cerró a tiempo, pero los casos no tienen fecha límite. Recomendación: agregar una fecha límite opcional al tablero de casos, que resuelve los tres.
    - [ ] **Acceso a datos de salud** (se pospone mientras el proyecto esté en desarrollo; resolver antes de producción): no hay permisos por rol en SISAT; cualquier usuario autenticado ve los expedientes, los hallazgos clínicos y las vacunas, y `DocumentController` entrega cualquier PDF sin comprobar la empresa. Recomendación: restringir por rol (ya está `spatie/permission`) y comprobar la empresa al descargar, antes de cargar datos reales. Falta definir los roles y qué ve cada uno.
    - [ ] `immunization-program` guarda un solo registro por trabajador: al registrar una segunda vacuna, la primera pasa al historial y el estado es el de la última. Recomendación: un registro por trabajador y vacuna.
    - [ ] Vigencia anual: los documentos de más de 12 meses (6.a.1) y los entrenamientos de años anteriores (6.d.1) siguen contando en el avance. Recomendación: que venzan.
    - [ ] `documents.sha256` es único: subir dos veces el mismo PDF falla con error 500 (p. ej. una lista de inspección para varios equipos). Recomendación: quitar la restricción con una migración.
    - [ ] Actividades de casos sin ningún caso (accidentes, enfermedades) muestran 0 %. Recomendación: contarlas como 100 %, porque no tener accidentes no es un incumplimiento.
  - [ ] `SisatResultResource` y los calculadores de `ManagementPlanning` todavía leen la columna vieja `results` en vez de `data`: corregir al traducir esos patrones.
- [ ] **FEMO** — evaluación médica ocupacional (iniciado, en pausa)
  - Página `femo/form` (ruta `femo.form`) de 7 pasos; sigue el formulario del Estado (secciones A–P + certificado). `femo-form-dialog.tsx` ya no se usa.
  - Los campos "calculables" (datos del sistema, `fromSystem`) no llevan `name` y no se envían: CIUO, grupo sanguíneo y lateralidad se toman del empleado.
  - [ ] Guardar la evaluación: modelo, migración, `FemoController::store` (hoy vacío) y tests. Propuesta: tabla `femo_evaluations` con columnas principales y secciones grandes en JSON.
  - [ ] Decidir si al guardar se actualizan los signos vitales del empleado (peso, talla).
  - [ ] Decidir si `FemoRequest` rechaza datos gineco-obstétricos, embarazo y lactancia para hombres (hoy solo se ocultan en pantalla).
  - [ ] Reemplazar los datos `demo` restantes de `form.tsx` (institución, establecimiento, historia clínica, archivo, fecha de ingreso, profesional).
  - [ ] Al recibir errores del servidor, llevar al usuario al paso donde está el error.
  - [ ] Confirmación al cancelar o guardar borrador.
  - [ ] Certificado generado a partir de la evaluación.
  - [ ] La ruta `femo.form` no comprueba que el empleado sea de la empresa actual.

## Errores y deuda conocida

- [ ] **Edición de empleados**: `EmployeeRequest` usa `$this->route('company')`, que ya no existe; `EmployeeService::update()` no guarda campos; `EmployeeController::update()` redirige a `employees.show` sin el empleado y el mensaje dice "creado". El modal no permite asignar la CIUO.
- [ ] **Cambio de rutas de empresa sin terminar**: `@/routes/companies` ya no existe (errores de `tsc` en `employees/index`, `employees/dashboard`, `companies/show`, `employee-import-dialog`) y fallan los tests que esperan `company.slug` (empleados y FEMO).
- [ ] **Asignación usuario ↔ empresa**: `EnsureUserHasCompany` ya bloquea sin empresa, pero `CurrentCompany::get()` cae en la primera empresa y `allowed()` devuelve todas. Falta la relación y decidir cómo se crea la primera empresa.
- [ ] `FemoRequest` y `femo/form.tsx` repiten las listas de grupo sanguíneo y lateralidad; podrían usar los enums `BloodType` y `Laterality`.
