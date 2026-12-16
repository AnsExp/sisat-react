# Pendientes del proyecto

Lista de trabajo compartida entre equipos (y sesiones de Claude). Marca con `[x]` lo terminado y agrega notas debajo de cada punto cuando cambie algo.

## Dirección del producto (demo de referencia)

Puntos de la demo de **Segsa** (`Video Demo.mp4`, 19 min, revisada el 2026-12-14), un sistema de salud ocupacional para Ecuador muy parecido al que queremos. Entre paréntesis, el minuto del video. "Ya existe" o "Parcial" indica lo que el proyecto ya tiene; lo demás es nuevo. Es una guía de funciones y reglas, no un diseño que copiar.

A diferencia de la demo, el sistema **no se vende ni se cobra por usarlo**: es de la empresa de salud ocupacional, que carga los datos de cada empresa cliente y les da seguimiento. A la empresa cliente se le pueden dar usuarios para ver el avance o administrar sus datos. Sin registro público, planes ni suscripciones; al terminar el contrato se exportan sus datos, se eliminan y sus usuarios pierden el acceso.

### Decisiones de fondo que plantea la demo
- [ ] **Organización de los datos (tenant)**: en Segsa el cliente es un *centro* (prestador de salud ocupacional, empresa con servicio médico propio o médico independiente) que atiende a **varias empresas**; los usuarios pertenecen al centro y ven las empresas del centro (00:57, 03:00). Aquí hoy el usuario tiene roles por empresa (`CurrentCompany`, Spatie teams). Decidir si añadimos el nivel "centro" por encima de las empresas.
- [ ] **Separación estricta de datos clínicos** (eje de toda la demo): cada rol ve solo lo que necesita y **la API se niega a entregar datos clínicos** a quien no le corresponde, no solo se ocultan en pantalla (15:54). Es el punto "Acceso a datos de salud" de SISAT, pero para todo el sistema.
- [ ] **Horas trabajadas**: Segsa no las mide; usa **horas-hombre programadas = trabajadores × 8 h × días laborables** (08:00, 12:00: "104.400 horas-hombre programadas, 8 h por día laborable"). Es una salida para el punto pendiente "Horas trabajadas" y para los índices de frecuencia y gravedad, mientras no haya biométrico.

### Roles (8 perfiles del sistema + roles personalizados) (13:40–18:41)
Hoy existen `manager`, `monitor` y `medical`, con sus permisos en `config/segsa_permission.php` y `CompanyRole::permissions()` (ver "Asignación usuario ↔ empresa").
- [ ] **Médico ocupacional**: FEMO, firma de certificados, dispensario, vigilancia y SISAT.
- [ ] **Director médico**: administra el centro y además tiene acceso clínico.
- [ ] **Seguridad e higiene**: accidentes, matriz de riesgos, EPP, capacitaciones e indicadores. **Sin historias clínicas** (09:24).
- [ ] **Empresa cliente (talento humano)**: portal de su empresa con su nómina, la cobertura y las evaluaciones vencidas. Los certificados muestran aptitud, limitaciones y recomendaciones, **nunca diagnósticos** (15:19).
- [ ] **Enfermería**: dispensario y vacunación; **no firma evaluaciones** (16:08).
- [ ] **Recepción**: importa nóminas, entrega certificados y emite facturas, sin ver diagnósticos (16:34).
- [ ] **Administrador**: gestiona el centro completo **sin acceso clínico**; ve la lista de evaluaciones y los certificados, no los diagnósticos (17:22).
- [ ] **Psicología**: evaluación psicosocial y apoyo en el FEMO.
- [ ] **Roles personalizados**, permiso por permiso, agrupados (empresas y nómina, evaluaciones, dispensario, vigilancia…). Los permisos clínicos van marcados como confidenciales (13:54).
- [ ] **Acuerdo de confidencialidad** (Acuerdo Ministerial MSP 00025-2025): antes de su primer acceso a datos clínicos, el usuario lo lee, lo acepta y lo firma. Sin él, no ve nada clínico (18:10).

### Cumplimiento legal transversal
- [ ] **Auditoría de accesos (LOPDP)**: quién consultó, creó, editó, firmó o exportó cada registro, cuándo y desde qué IP. **Cada lectura de datos clínicos queda registrada.** Con filtros por usuario, acción y entidad, y exportación a CSV (14:08).
- [ ] **Autorización de datos del trabajador**: el expediente marca "Sin autorización de datos" mientras no la haya (04:15).
- [ ] **Portabilidad**: exportar todos los datos del centro, clínicos incluidos, en un ZIP con JSON (14:27, 17:33).
- [ ] **Aceptación de la política de privacidad (LOPDP)** en el primer acceso del usuario (01:27).
- [ ] **Calendario de feriados de Ecuador** para todos los plazos en días hábiles (10:13). Parcial: `AccidentNotice` cuenta días laborables, pero sin feriados.

### Inicio y navegación
- [ ] **Bandeja "Hoy"**: 4 indicadores (trabajadores activos, cobertura de evaluaciones, evaluaciones vencidas, accidentes abiertos) y **pendientes ordenados por plazo legal**: controles de grupos vulnerables, evaluaciones vencidas o por vencer, capacitaciones atrasadas, avisos al IESS, Plan Anual sin aprobar, reposiciones de EPP vencidas, actas sin firma, trabajadores sin evaluación. A la derecha, la distribución de aptitudes y las evaluaciones firmadas por mes (02:18–02:48). Parcial: el dashboard ya tiene datos reales, pero no la lista de pendientes.
- [ ] **Búsqueda global con Ctrl+K**: encuentra trabajadores por nombre o cédula y salta a cualquier sección (02:48).
- [x] Tema claro u oscuro con un clic (17:38). Ya existe.

### Empresas y trabajadores
- [ ] **Ficha de empresa con catálogos oficiales**: CIIU 4 (ya existe), **provincias y cantones del INEC** y **código patronal del IESS** (03:08). El listado muestra RUC, actividad, trabajadores (activos / declarados) y riesgo.
- [ ] **Validación de la cédula con el algoritmo oficial** (dígito verificador) antes de guardar (03:59). Hoy solo se exige que sea única. Tipos de identificación: cédula, pasaporte u otro.
- [ ] **Ficha del trabajador**: fecha de ingreso, horario, turno, tipo de contrato, nivel de riesgo del puesto, exposiciones de riesgo, y grupo sanguíneo "solo con carné verificable" (04:00). Parcial: CIUO-08 con búsqueda (ya existe).
- [ ] **Trabajadores activos y de baja**, con un botón "Dar de baja" (03:27, 04:15).
- [ ] **Lista de trabajadores** con su aptitud vigente, la fecha de la próxima evaluación y un filtro "solo vencidos" (03:20).
- [ ] **Línea de tiempo del trabajador**: ingreso, evaluaciones, capacitaciones, accidentes… "Todo su historial en un solo lugar; lo clínico solo lo ven los profesionales de salud" (04:13).
- [ ] **Importar nómina desde CSV** con una plantilla descargable y validación de cada fila (cédulas, fechas, empresa) antes de importar (16:34). Parcial: ya existe `employees.import`.

### FEMO (04:27–06:52)
Amplía el bloque **FEMO** de "Módulos iniciados".
- [ ] **Nueva evaluación** desde el trabajador: tipo (ingreso, periódica, reintegro, retiro…) y fecha. **Precarga** antecedentes, estilo de vida, historia laboral y riesgos de la última evaluación firmada.
- [ ] Formulario oficial del MSP en **7 pasos** (ya existe) **con autoguardado** mientras se escribe ("Guardado 03:39 p. m.").
- [ ] **Tamizajes AUDIT (alcohol) y Fagerström (tabaco)** con puntaje y riesgo automáticos.
- [ ] **IMC calculado solo** al escribir peso y talla.
- [ ] Riesgos del puesto en una matriz por tipo: físicos, mecánicos, químicos, biológicos, ergonómicos y psicosociales.
- [ ] **Diagnóstico CIE-10** con buscador sobre los ~14 000 códigos, por código o por palabra; cada diagnóstico se marca como presuntivo (PRE) o definitivo (DEF). Los diagnósticos no se imprimen en el certificado.
- [ ] Aptitud (apto, apto en observación, apto con limitaciones, no apto) con observaciones y la **fecha de la próxima evaluación periódica** (p. ej. "en 12 meses").
- [ ] **Autorización del trabajador firmada en pantalla**, con el dedo o el mouse, antes de firmar.
- [ ] **Firma del profesional**: comprueba que estén la autorización, las constantes vitales, al menos un diagnóstico y la aptitud. Después la evaluación queda **inmutable**.
- [ ] **Adenda**: corregir una evaluación firmada crea una adenda; la original queda anulada, pero **nunca se borra**. También se puede anular.
- [ ] **Certificado de aptitud HCU081 numerado** (CERT-2026-0037), **sin diagnósticos**, en PDF.
- [ ] **Enviar el certificado por correo** al contacto de talento humano de la empresa (o a otro correo).
- [ ] **PDF del FEMO completo**, bloques A–P, para el expediente clínico. Parcial: ya se genera el PDF.
- [ ] Estados de la evaluación: borrador, firmada, anulada. Cada una se marca como "Confidencial".
- Decisión (2026-12-15): no habrá tabla `femo_evaluations`. La evaluación validada se guarda en `documents.snapshot` (JSON), reutilizable para otros documentos. La precarga, la adenda, la cobertura y los pendientes deben construirse sobre ese snapshot.

### Dispensario (07:05–07:59)
- [ ] **Atención de morbilidad**: trabajador, tipo, motivo, enfermedad actual, signos vitales, diagnóstico CIE-10, si está relacionada con el trabajo (no / posible / sí) y tratamiento.
- [ ] **Medicamentos entregados del botiquín**, que **descuentan el stock** solos (cantidad, dosis, frecuencia).
- [ ] **Un reposo pasa automáticamente a ausentismo.**
- [ ] **Botiquín**: inventario con lotes, caducidad y alertas de stock mínimo y de caducidad próxima.
- [ ] **Vacunación**: cada dosis con su lote y la fecha de la próxima. Se relaciona con la decisión pendiente de `immunization-program` (un registro por trabajador y vacuna).

### Ausentismo (07:59–08:22)
Amplía el módulo **Ausentismo**.
- [ ] Reúne los reposos del dispensario y los **certificados externos** del IESS o de médicos privados ("Registrar certificado").
- [ ] Indicadores **sobre 200 000 horas**: tasa de ausentismo (días laborables perdidos ÷ programados), índice de frecuencia e índice de severidad, con días perdidos y episodios. Responde al punto pendiente de la tasa: usa **días laborables**, no calendario.

### Grupos vulnerables (08:22–08:53)
Amplía el módulo **Grupos vulnerables**.
- [ ] Condiciones: embarazo, lactancia, discapacidad, **sustituto de persona con discapacidad**, enfermedad crónica y enfermedad catastrófica.
- [ ] Datos de la condición: fecha probable de parto, detalle, **medidas en el puesto** y fecha de inicio.
- [ ] **Controles con fecha de próximo control** y una alerta de controles vencidos.
- [ ] **Cupo legal de inclusión**: con 25 trabajadores o más, al menos el 4 % con discapacidad (los sustitutos cuentan). Avance por empresa: "2 de 3 requeridas · faltan 1".
- [ ] Dato sensible: solo lo ve el equipo de salud.

### Enfermedades profesionales (08:53–09:12)
- [ ] Casos con los **cinco criterios de calificación**, los plazos de aviso y documentos de la **Resolución IESS C.D. 513** (arts. 43 y 45) y el **listado OIT 2010**.
- [ ] **Semáforo de días hábiles** para notificar al IESS y entregar los documentos ("Aviso al IESS: 4 días hábiles · 17 dic 2026").
- [ ] Filtros por empresa y casos abiertos o todos. Marcados como confidenciales.

### Accidentes de trabajo (09:34–10:30)
Amplía `accident-investigation-procedure`.
- [ ] **Registro**: trabajador, fecha y hora, tipo (en el trabajo, in itinere…), lugar, actividad que realizaba, descripción, mecanismo, agente, **lesiones** (parte del cuerpo, tipo, gravedad), días perdidos, primeros auxilios, e incapacidad temporal, permanente o mortal.
- [ ] **Investigación**: causas inmediatas, básicas y raíz, y **acciones correctivas con responsable y plazo**. Resuelve el indicador pendiente 5.a.3.
- [ ] **Plazo de 10 días término para avisar al IESS**, contados con los feriados de Ecuador.
- [ ] Estados: abierto, en investigación, cerrado, no aplica (incidente sin lesión) y calificado por el IESS. Resumen: accidentes del año, días perdidos, avisos pendientes y casos abiertos.

### Matriz de riesgos (10:30–11:13)
Hoy hay partes en `work-hazard-baseline` y `hierarchy-risk-controls`.
- **Realizado (2026-12-16), pendiente de una revisión más profunda**: módulo, pruebas y seeder funcionan, pero falta revisar con calma el código, la pantalla en el navegador y que la tabla del INSHT, los tipos de peligro y los controles coincidan con lo que usa la empresa.
- [x] **Seeder** `RiskMatrixSeeder` (en `DatabaseSeeder`, después de `CompanySeeder`): peligros de un catálogo según el riesgo del CIIU (bajo casi todo verde, alto con naranja y rojo), versiones 1.0 y 2.0 en las empresas de riesgo medio y alto, y la empresa de riesgo bajo más pequeña sin matriz. Repetible: los números aleatorios dependen de la empresa.
- [x] **Método general del INSHT**: el nivel de riesgo (trivial, tolerable, moderado, importante, intolerable) se calcula al instante con la probabilidad y la consecuencia.
  - `HazardRiskLevel::assess()` (no confundir con `RiskLevel`, el riesgo del CIIU). El modelo `Hazard` lo recalcula en cada guardado y lo guarda en `risk_level`; el formulario muestra una vista previa con la misma tabla (`components/risk-matrices/risk-level.ts`).
- [x] **Mapa de calor** probabilidad × consecuencia; al tocar una celda se filtran los peligros de esa celda (`risk-heat-map.tsx`).
- [x] **Peligro**: área, proceso, tipo, factor de riesgo, descripción, puesto expuesto, trabajadores expuestos, **controles según la jerarquía** (eliminación, sustitución, ingeniería, administrativos, EPP), responsable, fecha objetivo y estado. Tabla `hazards`; los controles van en JSON.
- [x] **Matriz por empresa con versiones** ("versión 2.0 · evaluada el 11 mar 2026 · revisión 11 mar 2027"). Tabla `risk_matrices`, módulo `/risk-matrices`.
  - Solo se modifica la versión vigente (la última evaluada); las anteriores quedan como registro (403). Una versión nueva puede empezar con una copia de los peligros de la vigente.
  - Permisos `read.risk-matrices`, `store.risk-matrices`, `update.risk-matrices`: el monitor los tiene todos y el gerente solo lee. **Confirmar**, y decidir si el médico debe verla (hoy no).
  - [ ] Enlazar con las actividades SISAT `work-hazard-baseline` y `hierarchy-risk-controls`, que hoy guardan sus propios datos en `sisat_results` (ver la decisión sobre entidades propias).
  - [ ] Faltan el método para riesgos psicosociales y ergonómicos específicos (hoy todos usan el método general), la exportación a PDF o Excel y los peligros por trabajador (hoy solo por puesto).

### EPP (11:13–11:39)
- [ ] **Entrega de EPP**: trabajador, fecha y equipos (casco, guantes, botas…) con talla y cantidad. El **trabajador firma el acta en la tablet**.
- [ ] **Reposiciones programadas según la vida útil** de cada equipo, con una lista de reposiciones vencidas y próximas a 30 días.
- [ ] Resumen: entregas del año, equipos entregados, reposiciones vencidas y actas sin firma.

### Capacitaciones (11:39–11:59)
Amplía el punto **Capacitaciones**.
- [ ] **Catálogo de cursos** (o tema libre): empresa, título, tema, fecha, duración, facilitador, modalidad (presencial, virtual o híbrida) y estado (planificada, realizada o cancelada).
- [ ] **Convocar a toda la nómina con un clic**, y registrar **asistencia y notas**.

### Indicadores (11:59–12:23)
- [ ] **Índices reactivos del IESS** (Res. C.D. 513, base 200 000 horas): índice de frecuencia, índice de gravedad y tasa de riesgo, **con la fórmula explicada** junto a cada uno. Datos de base: trabajadores, horas trabajadas, accidentes, días perdidos y enfermedades profesionales calificadas.
- [ ] Indicadores de vigilancia de la salud del Sistema Único de Trabajo.
- [ ] **Exportación a CSV y PDF** para el reporte anual de enero.

### SISAT y Plan Anual (12:27–13:40)
Amplía el bloque **SISAT** de "Módulos iniciados".
- [ ] **Categoría SISAT por empresa** (I a V) según el número de trabajadores y el riesgo ("Categoría III · mediana tipo A (50 a 99)"), y el **personal mínimo exigido** (arts. 16–19, tablas 2–4). Parcial: hoy solo se usa para decidir qué actividades aplican.
- [ ] **Componentes marcados solos cuando ya existe la evidencia** en el sistema: evaluaciones, capacitaciones, simulacros… Hoy cada actividad se llena aparte.
- [ ] **Marcar un componente como cumplido sin evidencia, con una nota de respaldo obligatoria** (documento, fecha o responsable que lo acredita).
- [ ] **Visitas del profesional** (art. 19): fecha y hora, minutos, trabajadores atendidos, actividades y componentes trabajados. Gráfico de minutos por mes contra el mínimo de **40 min por trabajador al mes** en las categorías I a III. Era el "más adelante" de la propuesta de profesionales.
- [ ] **Plan Anual de Salud en el Trabajo**: se genera como borrador con el diagnóstico real de la empresa (trabajadores, evaluaciones, accidentes, riesgos priorizados), objetivos y un **cronograma mensual por componente**. Se ajusta, se descarga en PDF y **el empleador lo aprueba en el último trimestre del año anterior** (art. 28). Hay un aviso en "Hoy" mientras no esté aprobado.
- [ ] **Informe de cumplimiento** descargable. Estados por componente: cumplido, parcial y pendiente.

### Administración del centro (14:27–15:10)
- [ ] **Configuración del centro**: nombre, razón social, RUC, **código del establecimiento ACESS**, dirección, ciudad, provincia, teléfono, correo y logo, que se imprimen en el FEMO, el certificado y los informes. También la **periodicidad de la evaluación periódica** (p. ej. cada 12 meses). Parcial: la empresa ya tiene logo.
- [ ] **Mi perfil**: nombre, cédula, especialidad, **código profesional del MSP** (obligatorio para firmar; se imprime en el FEMO y el certificado), teléfono, estado del acuerdo de confidencialidad y cambio de contraseña. Coincide con la propuesta de "Profesionales que firman los documentos".
- [ ] **Usuarios por invitación**: se envía un enlace por correo para que el usuario cree su contraseña. Con especialidad y código profesional. Parcial: ya existe el CRUD en `/users`.
- [ ] **Facturación electrónica del SRI**: servicios con su IVA, facturas firmadas con XAdES-BES (esquema offline) y el RIDE en PDF. Solo si el sistema va a facturar sus servicios.

### Acceso y cuenta (00:57–02:05)
- [ ] Recuperación de contraseña con un enlace válido por 2 horas y mensajes de validación en español. La recuperación probablemente ya viene con Laravel Fortify; falta revisar los textos.
- [ ] **Diseño adaptable**: el mismo sistema se usa en escritorio, tablet y celular (el menú se recoge en un botón). La demo hace la mitad del recorrido en tablet y celular.

## Módulos nuevos

- [x] **Dashboard principal con datos reales**
  - `DashboardController` ya consulta la empresa actual (`CurrentCompany`); no queda ningún `random_int` en `app/`.
- [ ] **Ausentismo de trabajadores** (módulo `/absences`)
  - [x] Tabla `absences`: primer y último día (`starts_on`, `ends_on`), causa (`AbsenceCause`), CIE-10 opcional y notas. Documentos en `documents` con la clave `absence_document` (`Absence::DOCUMENT_KEY`).
  - [x] Registro desde la lista (busca al empleado) o desde la página del empleado. No se permiten dos ausencias del mismo empleado con un día en común; tampoco un archivo ya registrado (el `sha256` es único).
  - [x] Lista con filtros (empleado, causa, fechas), página por empleado (`/absences/{cédula}`, con los días de este año) y dashboard por periodo (días por causa, evolución, áreas, empleados y diagnósticos con más días, tasa de ausentismo médico).
  - Decisiones tomadas sin confirmar: días calendario (no laborables), solo días completos, fecha de fin obligatoria, certificado opcional. Causas médicas para la tasa: enfermedad común, accidente de trabajo y enfermedad profesional (maternidad/paternidad no cuenta).
  - [ ] La tasa usa el personal actual y días calendario: el indicador 79 pide "días programados de trabajo". Revisar cuando existan las horas trabajadas.
  - [ ] Editar y eliminar ausencias (hoy solo se registran).
  - [ ] Enlazar con el FEMO de reintegro (2.2.e) y con los accidentes de trabajo de SISAT (índice de gravedad).
  - [ ] Falta un acceso a las ausencias desde la página del empleado.
- [ ] **Capacitaciones**
  - Por ahora el menú lleva a la actividad SISAT `health-safety-training` (`TrainingController`); EPP hace lo mismo con su actividad. Falta decidir si habrá un módulo propio.
- [ ] **Grupos vulnerables**
  - [x] Catálogo común a todas las empresas, definido solo en `VulnerabilityGroupSeeder` (sin CRUD en pantalla).
  - [x] Dashboard `/vulnerability-groups/dashboard`: hasta 4 periodos para comparar, barras por grupo y periodo, evolución mensual (trimestral o anual en rangos largos) y tabla. Un empleado cuenta si su condición está vigente en algún momento del periodo.
  - [x] Empleados de cada grupo en un rango de fechas: `/vulnerability-groups/{slug}`.
  - [x] Quitado el CRUD (`VulnerabilityGroupService`, acciones del controlador y sus pruebas).
    - [ ] Quedan sin uso `app/Http/Requests/VulnerabilityGroupRequest.php` y `vulnerability-group-form-dialog.tsx` (este da 2 errores de `tsc`): borrarlos.
  - [x] Asignar el grupo a cada empleado desde el modal del empleado, en un formulario aparte de los datos personales (`EmployeeController::vulnerability`, `EmployeeVulnerabilityRequest`, `EmployeeService::updateVulnerability`, ruta `employees.vulnerability`).
    - Un grupo nuevo empieza hoy (`valid_from`); conservar el grupo conserva su fecha de inicio y solo cambia la fecha límite (opcional, no pasada) y las notas.
    - Cambiar o quitar el grupo cierra el vigente con `valid_to` = ayer, para no perder el historial que lee el dashboard; si había empezado hoy se borra (corrección del mismo día).
    - Solo se puede registrar en un empleado ya guardado. Cualquiera de los dos formularios cierra el modal al guardar: lo no guardado del otro se pierde.
  - [x] Atención prioritaria del FEMO: muestra el catálogo y marca los grupos del empleado vigentes hoy, de solo lectura y sin enviarse (`FemoRequest` ya no valida `priority_care`). Si la fecha de atención no es hoy, igual se usan los grupos de hoy.
  - [ ] Unificar con el catálogo la opción "Condición" de `vulnerable_groups_followup` en `config/sisat_boards.php`.
  - Ya existen los modelos `VulnerabilityGroup` y `EmployeeVulnerability`, el filtro en `employees/dashboard` y la página SISAT `information-analysis/vulnerable-groups-followup`. Revisar qué se reutiliza.
- [ ] **Indicadores generales de la empresa**
  - [ ] **Horas trabajadas** (acumuladas y por empleado): el indicador está vacío porque el sistema no tiene de dónde tomar las horas. **Sin decidir cómo obtenerlas.**
    - Lo más probable: una API conectada al marcado biométrico de la empresa.
    - Alternativa considerada: que cada empleado inicie sesión y marque el inicio de su jornada.
    - De este dato dependen también los índices de frecuencia y gravedad (ver `workplace-accidents`) y la tasa de ausentismo.
- [ ] **Profesionales que firman los documentos** (propuesta, pendiente de aprobación)
  - Normativa (Acuerdo 00004-2026, Art. 19): con 1 a 99 trabajadores (categorías I a III) el médico hace visitas periódicas documentadas, mínimo 40 minutos al mes por trabajador; desde 100 (IV y V) es personal permanente, 8 horas diarias. Con 1 a 24 trabajadores y riesgo bajo, la empresa está exceptuada del SISAT (Art. 25).
  - [ ] Tabla `professionals`: nombre, cédula, tipo (médico, psicólogo, enfermería, técnico SST), registro ACESS/SENESCYT o MDT y `user_id` opcional. Sin `company_id`: un médico externo puede atender a varias empresas.
  - [ ] Tabla `company_professional`: modalidad (visitas o permanente), fechas de inicio y fin, y si es el predeterminado.
  - [ ] Representante legal como columnas de `companies` (nombre, cédula y cargo), en lugar de una tabla de metadatos.
  - [ ] Al emitir un documento, elegir al firmante y guardar una copia de sus datos y de los del representante legal, para que los documentos antiguos no cambien si cambia la persona.
  - Por decidir: si cada empresa ve solo a sus médicos (recomendado) o hay un catálogo compartido, y si la firma es a mano o electrónica.
  - Más adelante: registrar las visitas y comprobar los 40 minutos mensuales por trabajador.
- [ ] **Firma dibujada al exportar documentos** (propuesta, pendiente de aprobación)
  - Al exportar un PDF se abre un diálogo con un canvas donde el usuario firma con el mouse, el dedo o un lápiz. No es una firma con validez legal: en pantalla se llama "Autorización" o "Constancia de conformidad", no "firma electrónica" (la validez legal en Ecuador exige un certificado acreditado, como los de FirmaEC).
  - Flujo: el canvas se exporta como PNG (`toDataURL`) y se envía con la solicitud; Laravel valida que sea un PNG real (`getimagesizefromstring`, máx. ~200 KB y dimensiones acotadas); la vista Blade lo inserta con `<img src="data:image/png;base64,…">` junto al nombre, la cédula y la fecha; el PDF se guarda con `store_document()`.
  - [ ] Componente de firma en React: escalar con `devicePixelRatio`, `touch-action: none`, Pointer Events, botón "Limpiar", no permitir firmar en blanco y recortar el espacio vacío.
  - [ ] Tabla `signatures`: `user_id` (si firma un usuario), `signer_name` y `signer_id_card` (si firma un trabajador), `signable` (polimórfica), `image_path`, `document_sha256`, `signed_at`, `ip` y `user_agent`. Este registro es lo que da valor a la autorización.
  - [ ] Prototipo en la exportación del FEMO (certificado de aptitud).
  - [ ] Después: consentimientos del trabajador en tablet (`references/`: acuerdo de confidencialidad y autorización del tratamiento de datos de salud), constancias de entrega de informes, capacitaciones y simulacros.
  - Por decidir: librería `signature_pad` (trazo más natural, dependencia nueva) o componente propio; en el FEMO, si firma solo el médico o también el trabajador; si se permite una firma guardada por usuario (más cómodo, pero quita fuerza a la autorización).
  - Más adelante, si hace falta validez legal: firmar el mismo PDF con el certificado `.p12` del médico.
  - Ojo: `documents.sha256` es único (ver "Errores y deuda conocida").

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
  - [x] Grupo D — módulo por defecto (tabla de documentos): ya no hace falta, las 59 actividades sembradas tienen su propia página.
  - Las páginas de módulo (`sisat.module`) redirigen a `sisat.show`; los resúmenes por módulo quedan en pausa hasta que se decida su contenido.
  - [ ] `process-mapping` y `module-card` todavía pasan `company` a las rutas SISAT, que ya no lo llevan (errores de `tsc`).
  - **Análisis de la información** (`information-analysis`), `config/sisat_boards.php` copiado del proyecto Livewire:
    - [x] Pasos por ítem (componentes en `components/sisat/step-checklist/`, clases base `StepChecklistData`, `StepChecklistRules`, `StepChecklistResult`): `exposure-groups-identification`, `industrial-hygiene-evaluation`, `ppe-efficiency-evaluation` (ítems ingresados) y `exposure-agents-analysis`, `occupational-exams-matrix`, `work-hazard-baseline` (ítems de otro módulo).
    - [x] Por trabajador (`workers`): exámenes de ingreso, periódico, reintegro y retiro, evaluación médico-psicológica, grupos vulnerables. **Registro manual por ahora; pendiente de cambios cuando el FEMO guarde evaluaciones** (los exámenes deberían alimentarse del FEMO).
    - [x] Programa (`program`): `health-promotion-evaluation`, `specialized-epidemiological-monitoring`.
    - [x] Informe (`report`): `epidemiological-findings-report`, `epidemiological-surveillance-analysis` (ya hay tablero genérico `report-board`).
    - [x] Casos (`cases`): `work-reintegration-program`.
    - [x] Cronograma (`schedule`): `basic-services-inspection` (como en la maqueta; en Livewire solo se marcaba el mes) y `risk-control-systems-followup`.
      - [ ] Falta el indicador 2.1.e.2 (no conformidades cerradas en plazo): exige registrar el cierre.
    - [ ] Página del módulo con `module-summary` (en pausa: las páginas de módulo redirigen a `sisat.show`).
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
    - [ ] **Acceso a datos de salud** (se pospone mientras el proyecto esté en desarrollo; resolver antes de producción): no hay permisos por rol en SISAT; cualquier usuario autenticado ve los expedientes, los hallazgos clínicos y las vacunas, y `DocumentController` entregaba cualquier PDF sin comprobar la empresa (resuelto el 2026-12-15: solo entrega documentos de la empresa actual o formatos de SISAT, y los médicos —`Document::MEDICAL_KEYS`— exigen `read.medical-documents`). Recomendación: restringir por rol y comprobar la empresa al descargar, antes de cargar datos reales. Los permisos ya existen (`read.sisat-confidential`, `update.sisat-medical`, `read.medical-documents`…); falta aplicarlos en las rutas y en los datos de SISAT.
    - [ ] `immunization-program` guarda un solo registro por trabajador: al registrar una segunda vacuna, la primera pasa al historial y el estado es el de la última. Recomendación: un registro por trabajador y vacuna.
    - [ ] Vigencia anual: los documentos de más de 12 meses (6.a.1) y los entrenamientos de años anteriores (6.d.1) siguen contando en el avance. Recomendación: que venzan.
- [x] **Error 500 al subir dos veces el mismo PDF** (2026-12-15): se quitó la restricción única de `documents.sha256`; el mismo archivo puede pertenecer a varios dueños y en disco sigue habiendo uno solo. La descarga busca la huella entre los documentos visibles (`Document::visibleIn`).
  - [ ] Agregar un índice normal a `documents.sha256` (la descarga y el FEMO buscan por esa columna).
  - [ ] Decidir qué hacer con los parches que existían por la restricción: el rechazo de archivos ya registrados en `AbsenceRequest`, el `firstOrCreate` de `FemoService` y el "Folio" de `SisatResultSeeder`.
    - [ ] Actividades de casos sin ningún caso (accidentes, enfermedades) muestran 0 %. Recomendación: contarlas como 100 %, porque no tener accidentes no es un incumplimiento.
  - [ ] `SisatResultResource` y los calculadores de `ManagementPlanning` todavía leen la columna vieja `results` en vez de `data`: corregir al traducir esos patrones.
- [ ] **FEMO** — evaluación médica ocupacional (iniciado, en pausa)
  - Página `femo/form` (ruta `femo.form`) de 7 pasos; sigue el formulario del Estado (secciones A–P + certificado). `femo-form-dialog.tsx` ya no se usa.
  - Los campos "calculables" (datos del sistema, `fromSystem`) no llevan `name` y no se envían: la CIUO se toma del empleado.
  - [x] Constantes vitales en cada evaluación (2026-12-15): el empleado ya no guarda signos vitales (se quitaron el modelo, la ficha "Información médica", su diálogo, su ruta y el permiso `update.vital-signs`; una migración borra la tabla `employee_vital_signs`). El médico ingresa peso y talla (obligatorios), grupo sanguíneo y lateralidad en el FEMO; `FemoRequest` los valida y quedan en el PDF y en `documents.snapshot`. Grupo sanguíneo y lateralidad se piden en cada consulta a propósito, por simplicidad. Los rangos de validación esperan la revisión de un médico.
  - [x] PDF de la evaluación: `FemoController::store` valida, rellena `documents/occupational-certificate.blade.php` (transcripción del Excel `references/FORMULARIO EVALUACIONES OCUPACIONALES 2025 FINAL 2.xls`: formulario A–P en 3 páginas + certificado) y lo descarga; la página lo envía con `fetch`, guarda el PDF y vuelve al índice FEMO. Comprueba que el empleado sea de la empresa actual (404). Ya no escribe la petición en el log (eran datos de salud). Sin logo: `public/img/sisag-logo.jpeg` no existe.
  - [ ] `App\Support\FemoCatalog` repite las listas de `femo-risk-factors.tsx` y `femo-physical-exam.tsx` (claves de riesgo y regiones). Si cambian en un lado hay que cambiarlas en el otro; mejor enviarlas desde el backend.
  - [ ] En el PDF la atención prioritaria usa los grupos vigentes en la fecha de atención; en pantalla, los de hoy.
  - [x] El PDF generado se guarda en el disco `local` y queda como documento del empleado (`documents`, clave `femo_document`, `FemoService::DOCUMENT_KEY`); la descarga sale de ese archivo.
  - [x] Los datos de la evaluación se guardan en `documents.snapshot` (solo los campos validados).
  - [ ] Guardar también en el snapshot los grupos vulnerables (atención prioritaria) del día de la atención: hoy solo quedan en el PDF.
  - [ ] Los documentos del empleado (incluidos los `femo_document`) ya se listan en `employees/show`, pero sin enlace para descargarlos.
  - [ ] Decidir si `FemoRequest` rechaza datos gineco-obstétricos, embarazo y lactancia para hombres (hoy solo se ocultan en pantalla).
  - [ ] Reemplazar los datos `demo` restantes de `form.tsx` (institución, establecimiento, historia clínica, archivo, fecha de ingreso, profesional).
  - [x] El formulario se envía a `femo.store` desde el último paso (antes el `<Form>` de la página era la propia página y no enviaba nada). Con errores del servidor muestra la lista arriba y lleva al primer paso con error.
  - [ ] Los errores se muestran en una lista, no junto a cada campo.
  - [ ] Confirmación al cancelar o guardar borrador.
  - [ ] Certificado generado a partir de la evaluación.
  - [ ] La ruta `femo.form` no comprueba que el empleado sea de la empresa actual.

## Errores y deuda conocida

- [ ] **Logo de la empresa en SVG que siga el tema**: hoy es un cambio temporal para las capturas del catálogo; `AppLogoIcon` muestra `public/logo.jpeg` (una imagen fija que no cambia con el tema) y el favicon apunta a ese mismo archivo.
  - [ ] Reemplazar la imagen por el SVG de la empresa dentro de `resources/js/components/app-logo-icon.tsx`, con los colores en `fill="currentColor"` o variables de CSS, para que alterne entre el tema claro y el oscuro como el resto de la interfaz (`dark:`). Si el logo tiene varios colores, usar dos versiones (clara y oscura) y mostrar una u otra según el tema.
  - [ ] Revisar cómo se ve en sus lugares: sidebar (`app-logo.tsx`), encabezado móvil, pantallas de login, páginas de error 403 y 404 y bienvenida (`welcome.tsx`). En `app-logo.tsx` y `welcome.tsx` se quitó el cuadrado de color que rodeaba al logo: decidir si vuelve.
  - [ ] Favicon: devolver `app.blade.php` a `favicon.ico`, `favicon.svg` y `apple-touch-icon.png`, generados a partir del logo nuevo. El `favicon.svg` puede seguir el tema del navegador con `@media (prefers-color-scheme: dark)` dentro del SVG.
  - [ ] Después, borrar `public/logo.jpeg` si ya no se usa (también falta el logo del PDF del FEMO, ver FEMO).

    - [x] `documents.sha256` ya no es único (ver "Errores y deuda conocida").
- [x] **La suite completa pasa: 355 de 355** (al 2026-12-15). Se actualizaron las pruebas a la empresa en sesión, a las páginas de módulo que redirigen y a las rutas por `key`. Las pruebas del logo ya no necesitan la extensión GD.
  - Errores reales encontrados al actualizarlas, ya corregidos: `Employee` no generaba su `key` (crear o importar empleados daba 500; ahora la genera el modelo al crearse); `WorkspaceRequest` leía la empresa de la URL (crear o renombrar áreas daba 500); áreas, cargos y `employees.show` no comprobaban la empresa actual (ahora 404).
- [ ] **Avance de `risk-control-systems-followup`**: `RiskControlSystemsFollowup` cuenta el mes en curso como exigible y los totales del cronograma no, así que pueden no coincidir. Decidir cuál vale.
- [x] **Edición de empleados**: `EmployeeRequest` usa `CurrentCompany`, `EmployeeService::update()` guarda los campos y `update()` vuelve a la ficha del empleado.
  - [x] CIUO en el modal del empleado: se busca por código o título (`Ciuo::search`, sin límite de resultados) con el botón "Buscar" y se elige una coincidencia (`components/employees/ciuo-search-field.tsx`).
  - [ ] Por decidir: el buscador ofrece los 4 niveles de la CIUO; los seeders solo asignan el nivel 4. ¿Limitar búsqueda y validación al nivel 4?
  - [x] La ficha del empleado (`employees.show`) comprueba que sea de la empresa actual, como `employees.vulnerability`.
  - [ ] `employees.update` todavía no comprueba la empresa del empleado.
- [ ] **`CiiuResource`** (riesgo bajo): la clase se llama `CiiuResource`, pero el archivo es `CIIUResource.php` y 5 archivos importan `CIIUResource`. Funciona también en Linux, porque PHP no distingue mayúsculas en los nombres de clase y la ruta coincide con el nombre del archivo; solo fallaría con `composer dump-autoload --classmap-authoritative`. Unificar el nombre (archivo e imports) cuando se toque.
- [ ] **Cambio de rutas de empresa sin terminar**: `@/routes/companies` ya existe otra vez, pero `tsc` sigue con 15 errores (al 2026-12-15):
  - Rutas que todavía reciben `company`: `workspace-card.tsx` (5), `process-mapping/*` (3), `module-card` desde `sisat/show.tsx`.
  - `sisat/index.tsx` usa `companies.index` con un `Company` como parámetro.
  - `employee-import-dialog.tsx` pasa un string a una ruta sin parámetros.
  - `ciiu-combobox.tsx` importa `@/routes/ciius`, que no existe.
  - `vulnerability-group-form-dialog.tsx`: ya no se usa, basta con borrarlo (ver Grupos vulnerables).
- [ ] **Asignación usuario ↔ empresa**
  - [x] Roles por empresa con Spatie `teams` (`company_id`, resolver `App\Support\CompanyTeamResolver`). `CurrentCompany::allowed()` son las empresas donde el usuario tiene un rol (todas para `users.is_super_admin`); `get()` usa la de la sesión solo si está permitida. Cambiar a una empresa no permitida da 404.
  - [x] Roles `manager`, `monitor` y `medical` (`App\Enums\CompanyRole`, creados por `RoleSeeder`). En `User`: `hasRoleInCompany()`, `isSuperAdmin()`, `isManager()`, `isMonitor()`, `isMedical()`.
  - [x] Permisos por rol: diccionario `config/segsa_permission.php` (`acción.recurso`), asignados en `CompanyRole::permissions()` y creados por `RoleSeeder`. El super administrador los tiene todos (`Gate::before`). La vista recibe `auth.permissions` de la empresa actual (`useCan`, `ProtectedComponent`, `NavItem.permission`).
  - [ ] Aplicar los permisos en el servidor (`->can(...)`) a todas las rutas: hoy solo las de usuarios los comprueban; las demás solo se ocultan en el menú.
  - [ ] Confirmar las asignaciones que no se pidieron: `read.sisat` y `read.documents` para los tres roles, `read.vulnerability-groups` para el médico.
  - [x] CRUD de usuarios en `/users` (`UserController`, `UserRequest`, `UserService`), con empresas y roles en el mismo formulario: con "super administrador" marcado no se eligen roles; sin marcar, hay que elegir al menos una empresa y al menos un rol en cada una. `User::companyRoles()` lee los roles de todas las empresas (`roles()` de Spatie solo ve la actual).
    - Las rutas de usuarios piden `read.users`, `store.users`, `update.users` y `destroy.users` (ya no existe el gate `manage-users`). Ningún rol los tiene, así que hoy solo los super administradores gestionan usuarios.
    - Los usuarios creados, o a los que se les cambia el correo, quedan con el correo verificado. **Confirmar**, o que verifiquen ellos mismos.
    - Al marcar "super administrador" se borran sus roles por empresa.
    - Un super administrador no puede quitarse su propio rol ni eliminarse a sí mismo desde esta pantalla.
    - [ ] Los usuarios existentes sin roles deberán recibir al menos una empresa la próxima vez que se editen.
    - [ ] Por decidir: no se puede dejar a un usuario sin empresas para quitarle el acceso; hoy la única forma es eliminarlo. ¿Permitir usuarios sin empresas?
    - [ ] `pages/users/show.tsx` es una copia de la ficha del empleado y no tiene ruta: borrarla o convertirla en la ficha del usuario.
  - [ ] Quién puede crear, editar y eliminar empresas (`CompanyController`): hoy cualquier usuario con acceso; el listado muestra todas las empresas.
- [ ] `femo/form.tsx` repite las listas de grupo sanguíneo y lateralidad; `FemoRequest` ya valida con los enums `BloodType` y `Laterality`, pero las opciones del formulario podrían venir del backend.
