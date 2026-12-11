# Pendientes del proyecto

Lista de trabajo compartida entre equipos (y sesiones de Claude). Marca con `[x]` lo terminado y agrega notas debajo de cada punto cuando cambie algo.

## Módulos nuevos

- [ ] **Dashboard principal con datos reales**
  - `DashboardController` hoy genera datos aleatorios (`random_int`) para los KPI, cumplimiento por módulo, incidentes, niveles de riesgo y exámenes. Reemplazarlos por consultas de la empresa actual (`CurrentCompany`).
- [ ] **Ausentismo de trabajadores**
- [ ] **Capacitaciones**
- [ ] **Grupos vulnerables**
  - Ya existen los modelos `VulnerabilityGroup` y `EmployeeVulnerability`, el filtro en `employees/dashboard` y la página SISAT `information-analysis/vulnerable-groups-followup`. Revisar qué se reutiliza.
- [ ] **Indicadores generales de la empresa**

## Módulos iniciados

- [ ] **SISAT** (iniciado, pendiente)
  - Los slugs de módulos y de actividades son únicos en todo el sistema, aunque las migraciones no lo obliguen.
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
