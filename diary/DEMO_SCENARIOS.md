# Escenarios para la demo

Recorrido completo antes de las demos del 23 y el 30 de diciembre de 2026. En español porque lo recorremos juntos.

**Cómo usarlo:** marcar `[x]` si funciona. Si algo falla, dejarlo en `[ ]` y anotar debajo qué pasó y su gravedad:
- **Bloquea**: no se puede seguir. Se corrige antes de la demo.
- **Confunde**: se puede seguir, pero alguien se perdería. Se corrige si es rápido.
- **Detalle**: pasa al backlog.

En cada pantalla, mirar también: textos en inglés, botones que no responden, errores en la consola y tiempos de espera largos.

## 0. Preparación

- [x] Rama al día con el remoto. (2026-12-18)
- [x] Aplicar las migraciones pendientes. (2026-12-18, el usuario) El 2026-12-18 faltaban tres en esta máquina: `trainings`, `doctors` y `audit_logs`. Sin ellas fallarán la FEMO, las capacitaciones y, en general, cualquier guardado.
- [ ] Cargar los datos de prueba nuevos. Decide el usuario: `migrate:fresh --seed` borra la base local; la alternativa es correr solo los seeders que faltan.
- [ ] Compilar el frontend y abrir la aplicación sin errores en la consola.
- [ ] Anotar qué empresas le tocaron a cada usuario: el seeder las reparte al azar.

| Usuario | Para qué |
|---|---|
| `medico1@sisat.test` | Médico con ficha de doctor: recorrido principal |
| `medico6@sisat.test` | Médico sin ficha de doctor: escribe sus datos a mano |
| `gerente1@sisat.test` | Gerente |
| `monitor1@sisat.test` | Monitor de seguridad |
| Super admin | Empresas, usuarios y auditoría |

Las contraseñas están en `UsersSeeder`.

## 1. Primer contacto (médico)

- [x] Abrir la página de bienvenida y recargar varias veces: cambia al azar y las seis se ven bien.
- [x] Entrar con una contraseña equivocada: mensaje claro, en español.
- [x] Entrar bien: llega al dashboard, sin error 403.
- [x] El menú muestra solo lo que el médico puede usar.
- [x] Cambiar de empresa: cambian los datos de todas las pantallas.
- [x] Ctrl+K: buscar un trabajador por nombre, por cédula y una actividad SISAT sin tildes.
- [x] Cambiar entre tema claro y oscuro: todo se lee.

Recorrido por el usuario el 2026-12-18: todo correcto, sin hallazgos.

## 2. FEMO periódica completa (médico, el escenario principal)

**Estado (2026-12-18):** funciona perfecto. Vuelto a recorrer por el usuario después de importar los códigos CIE-10 (D-043), junto con el formulario de ausencias: pasa.

- [x] Desde el dashboard, abrir "Pendientes": la lista llega ya filtrada.
- [x] Elegir un trabajador que diga "Sin evaluación" y abrir su FEMO.
- [x] Paso 1: salen precargados sus datos, fecha de ingreso, historia clínica y establecimiento. Motivo: **Periódico**.
- [x] Recorrer los 7 pasos con datos normales, yendo también hacia atrás: no se pierde lo escrito.
- [x] Peso 70 kg y talla 170 cm: el índice de masa corporal es 24,2, también en el PDF.
- [x] Diagnóstico `Z10.0` como PRE, aptitud **Apto** y una recomendación.
- [x] El profesional sale de la ficha del doctor y no se puede editar.
- [x] "Firmar y generar documentos": firmar, borrar, volver a firmar y confirmar. Probar con ratón y, si se puede, con el dedo o el pad.
- [x] Se descarga un ZIP con dos PDF.
- [x] **Evaluación:** datos completos, firma en su sitio y tildes correctas.
- [x] **Certificado:** aptitud, recomendaciones y firma, **sin ningún diagnóstico**.
- [x] El trabajador pasa a estar al día, con la próxima evaluación a un año, y los contadores del dashboard cambian.
- [x] Los documentos aparecen en su ficha, se descargan y la evaluación sale en su historial.

## 3. FEMO con variantes y errores (médico)

- [x] **Ingreso** de una trabajadora: aparecen los antecedentes gineco-obstétricos. En un trabajador, los masculinos.
- [x] **Reintegro**: exige la fecha de reintegro.
- [x] **Retiro**: exige el último día laboral y muestra la sección de retiro.
- [x] **Apto con limitaciones** y **No apto**: la aptitud correcta sale en el certificado y en la lista.
- [x] Sin peso, sin motivo o sin aptitud: el error se entiende y lleva al paso correcto.
- [x] Presión `120-80` y diagnóstico `gripe`: explica el formato esperado. (Desde el 2026-12-18 el diagnóstico se elige de la lista CIE-10: ya no se puede escribir `gripe`.)
- [x] Intentar confirmar sin firmar: no deja.
- [x] Salir a mitad del formulario: observar si se pierde todo sin avisar (pendiente conocido).
- [x] Con `medico6`: puede escribir su nombre y código, y salen en el PDF.
- [x] Segunda FEMO al mismo trabajador: se conservan las dos.

## 4. Seguimiento de un trabajador (médico)

- [x] Ficha del trabajador: datos, aptitud, ausencias, documentos e historial se entienden.
- [x] Asignarle un grupo vulnerable con fecha de fin próxima: aparece en su ficha, en el grupo, en la bandeja de pendientes y en la atención prioritaria de la FEMO.
- [x] Cambiarlo de grupo y luego quitárselo.
- [x] Dashboard de grupos vulnerables: comparar dos periodos.

## 5. Ausentismo (médico y gerente)

- [x] Registrar una ausencia de 3 días por enfermedad común, con código `J06.9` y un PDF adjunto.
- [x] Registrar otra que se cruce: la rechaza e indica las fechas.
- [x] Adjuntar el mismo archivo a otra ausencia: hoy lo rechaza. Observar si el mensaje se entiende.
- [x] Editarla: cambian los días.
- [x] Dashboard de ausentismo: días por causa y comparación de periodos.
- [x] El médico no ve la opción de eliminar; el gerente sí, y pide confirmación.

## 6. Actividades médicas del SISAT (médico)

**Omitido (2026-12-18, decisión del usuario):** no se recorre antes de la demo; serán los profesionales quienes comprueben que todo funciona.

En cada una: abre, se entiende qué pide, se puede guardar un registro, adjuntar el documento si lo pide, volver a verlo al recargar, y el avance cambia. Si una no aplica por el tamaño o riesgo de la empresa, probarla en otra.

Para que el recorrido rinda, primero una de cada tipo de tablero (marcadas con ★) a fondo; las demás, abrir y guardar una vez.

**1. Orientación y planificación**
- [ ] ★ `general-diagnosis` (diagnóstico por trabajador)
- [ ] `physical-diagnosis`
- [ ] `mental-diagnosis`
- [ ] ★ `data-review` (casos)

**2. Análisis y recopilación de información**
- [ ] ★ `basic-services-inspection` (cronograma)
- [ ] ★ `occupational-exams-matrix` (lista de pasos)
- [ ] ★ `medical-psychological-evaluation` (por trabajador)
- [ ] `preemployment-medical-exam`
- [ ] `periodic-medical-exam`
- [ ] `reintegration-medical-exam`
- [ ] `exit-medical-exam`
- [ ] `epidemiological-surveillance-analysis`
- [ ] `exposure-groups-identification`
- [ ] `health-promotion-evaluation`
- [ ] `vulnerable-groups-followup`
- [ ] `specialized-epidemiological-monitoring`
- [ ] `work-reintegration-program`
- [ ] `epidemiological-findings-report`

**3. Comunicación y capacitación**
- [ ] `risk-communication-worker`

**6. Emergencias**
- [ ] ★ `emergency-action-plan` (documentos)

**7. Enfermedades profesionales**
- [ ] `similar-exposure-groups-diseases`
- [ ] `clinical-findings-analysis`
- [ ] `non-occupational-factors-exclusion`
- [ ] `occupational-disease-investigation`

**8. Atención general de salud**
- [ ] ★ `immunization-program` (una segunda vacuna manda la primera al historial: decisión pendiente)
- [ ] ★ `public-health-programs` (programa)
- [ ] `primary-health-care-program`
- [ ] `workplace-mental-health-program`

**9. Registros**
- [ ] `occupational-health-policies-records`
- [ ] `health-care-records`
- [ ] `occupational-exposure-records`
- [ ] `occupational-diseases-records`
- [ ] `health-records-updating`
- [ ] `compliance-evidence-records`

**10. Seguimiento y evaluación**
- [ ] `quality-improvement-program`
- [ ] `occupational-epidemiological-research`
- [ ] `internal-audit-compliance`
- [ ] `new-health-services-needs`

Además:
- [ ] En una actividad de seguridad, el médico puede mirar pero no guardar, y eso se nota en la pantalla.
- [ ] Una actividad de casos sin ningún caso (por ejemplo, enfermedades profesionales) marca 100 %.

## 7. Gerente

- [x] Crear un trabajador con cédula inventada: la acepta (D-041).
- [x] Editarlo, despedirlo y readmitirlo: sale y vuelve a las listas de personal activo.
- [x] Importar trabajadores desde un CSV con una fila mala: se entiende cuál falló.
- [x] Crear un área y un cargo.
- [x] Editar la información y el logo de la empresa.
- [x] Días festivos: crear uno propio, intentar otro el mismo día y comprobar que los nacionales no se editan.
- [x] No puede abrir la FEMO ni descargar una evaluación médica.

## 8. Monitor de seguridad (menos prioridad para el 23)

- [x] Registrar un accidente con fecha 18/12/2026: el aviso al IESS vence el 05/01/2027, salvo que la empresa tenga feriados propios.
- [x] Presentar el aviso y cerrar el caso con motivo; luego reabrirlo.
- [x] Cambia la tarjeta "Accidentes abiertos" del dashboard.
- [x] Matriz de riesgos: agregar un peligro y ver el mapa de calor.
- [x] Capacitaciones: programar una, ejecutarla con evidencia y corregirla.
- [x] EPP: indicar vida útil, registrar una entrega y ver la próxima reposición.

## 9. Super admin

- [x] Crear un usuario médico con una empresa y entrar con él: así se crearán las cuentas de los profesionales.
- [x] Crear una empresa vacía y recorrerla: ninguna pantalla falla sin trabajadores. Es como se cargarán las empresas reales.
- [x] Auditoría: aparece lo que hicimos en los escenarios anteriores, con los filtros.

## 10. Accesos cruzados

- [x] Copiar el enlace de un trabajador, cambiar a otra empresa y abrirlo: no encontrado.
- [x] Copiar el enlace de una evaluación FEMO y abrirlo como gerente: no encontrado.
- [x] Abrir `/users` como médico: no permitido, con una página clara.

**Ya conocido, no es una falla de la demo:** el gerente y el monitor pueden abrir las actividades médicas del SISAT, y el gerente ve el código de diagnóstico de las ausencias. Es la seguridad aplazada (D-007).

## 11. Cómo lo usarán de verdad

- [x] En una laptop pequeña y en una tablet: menú, tablas y formulario FEMO se pueden usar.
- [ ] Dos usuarios a la vez generando una FEMO.
- [ ] Alguien que no conoce el sistema hace el escenario 2 sin ayuda. Anotar dónde duda.

## Para aclarar en la presentación del 30

**«¿Les podemos entregar nuestra firma electrónica y la clave para que ustedes se encarguen?»** (pedido del usuario, 24/12/2026: es probable que muchos lo pregunten)

- **Respuesta corta:** «No, y es para protegerlos a ustedes. Su firma electrónica vale como la manuscrita y sirve para cualquier trámite, no solo para SISAT. La ley les pide mantenerla bajo su control, y ustedes responden si fueron descuidados con ella.»
- **Si insisten con un documento firmado que nos dé solo la posesión:** quien tiene el archivo y la clave puede firmar, y no habría forma de demostrar quién lo hizo. Además, ese papel probaría que la entregaron.
- **Lo que sí ofrecemos:** firmar dentro de SISAT, sin descargar ni volver a subir. El archivo y la clave se usan en su propia computadora y no llegan a nuestro servidor.
- **No prometer de más:** la versión congelada para el 30 no incluye la firma. Hoy existe, fuera de la demo, un módulo que firma un PDF a la vez; firmar desde la página de cada documento es lo siguiente. Firmar varios a la vez es una propuesta sin aprobar.
- **Base:** Ley 67, arts. 15 y 17 (ver `FIRMAEC.md`). Es lectura de Claude: falta que la confirme un abogado.

**El gerente:** en la versión congelada todavía puede crear, editar y eliminar. Desde el 24/12/2026 el sistema lo deja en solo lectura (D-048), pero la demo no lo refleja. Si se muestra ese rol, aclararlo.

## Hallazgos

Fecha, escenario, qué pasó, gravedad y qué se hizo.
- 2026-12-18 · Escenario 4 · Un trabajador de un grupo vulnerable y sin FEMO no aparece en la sección de vulnerabilidad de la bandeja de pendientes. Hoy esa sección solo muestra condiciones que terminan en los próximos 30 días ("revisar si sigue vigente"); el trabajador sin FEMO sale en la sección FEMO, sin señal de que es vulnerable. Decisión del usuario: se deja así; incluirlo rompería la lógica del panel. Se corrige solo si los profesionales lo señalan en la demo.
- 2026-12-18 · Escenario 7 · Cumplido. Nota del usuario para la demo: los médicos no pueden importar empleados. No es un error: lo correcto es que lo haga el gerente. Pero es probable que los médicos pregunten si pueden subirlos; tener la respuesta preparada.
- 2026-12-18 · Escenario 7 · El usuario vio la plantilla de importación sin la columna `fecha_ingreso`. El código actual (servido por Vite) sí la genera, después de `fecha_nacimiento`. El archivo en Descargas tiene otro orden (la columna al final, con fechas de hoy), así que parece de una versión anterior o editado a mano. Pendiente: que el usuario la descargue de nuevo y confirme.
- 2026-12-18 · Escenario 11 · En móviles las tablas no se ven completas. Idea del usuario, sin decidir: mostrarlas como lista en pantallas pequeñas. No se sabe si es un problema; lo decidirán los profesionales. Anotado en `BACKLOG.md` (Home and navigation). Los puntos de dos usuarios a la vez y de alguien que no conoce el sistema no se recorrieron.
