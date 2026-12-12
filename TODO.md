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
  - [ ] Grupo A: `management-planning`, `quality-improvement-program`, `accident-investigation-procedure` (reutilizan `case-board`).
  - [ ] Grupo B — diagnóstico por empleado: `general-diagnosis` (hoy solo visual), `mental-diagnosis`, `physical-diagnosis`.
  - [ ] Grupo C — actividades propias (`risk-control-systems-followup`, `basic-services-inspection`, `health-records-updating`, ...).
  - [ ] Grupo D — módulo por defecto (tabla de documentos).
  - [ ] `process-mapping` y `module-card` todavía pasan `company` a las rutas SISAT, que ya no lo llevan (errores de `tsc`).
  - **Análisis de la información** (`information-analysis`), `config/sisat_boards.php` copiado del proyecto Livewire:
    - [x] Pasos por ítem (componentes en `components/sisat/step-checklist/`, clases base `StepChecklistData`, `StepChecklistRules`, `StepChecklistResult`): `exposure-groups-identification`, `industrial-hygiene-evaluation`, `ppe-efficiency-evaluation` (ítems ingresados) y `exposure-agents-analysis`, `occupational-exams-matrix`, `work-hazard-baseline` (ítems de otro módulo).
    - [ ] Por trabajador (`workers`, ya hay tablero genérico): exámenes de ingreso, periódico, reintegro y retiro, evaluación médico-psicológica, grupos vulnerables. **Registro manual por ahora; pendiente de cambios cuando el FEMO guarde evaluaciones** (los exámenes deberían alimentarse del FEMO).
    - [ ] Programa (`program`): `health-promotion-evaluation`, `specialized-epidemiological-monitoring`.
    - [ ] Informe (`report`): `epidemiological-findings-report`, `epidemiological-surveillance-analysis`.
    - [ ] Casos (`cases`): `work-reintegration-program` (reutilizar `case-board`).
    - [ ] Propias: `basic-services-inspection`, `risk-control-systems-followup`.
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
  - [ ] `ControlSystemSchedule`, `SisatResultResource` y los calculadores de `ManagementPlanning` y `RiskControlSystemsFollowup` todavía leen la columna vieja `results` en vez de `data`: corregir al traducir esos patrones.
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
