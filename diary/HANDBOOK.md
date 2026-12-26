# Manual del proyecto

Para quien recibe el proyecto: qué es, en qué estado está y cómo se maneja. Describe el presente; el porqué de cada cosa está en `DECISIONS.md` (se cita como D-0XX) y lo que falta, en `BACKLOG.md`.

Actualizado: 2026-12-24. Si algo de aquí no coincide con el código, manda el código: corrija el manual.

## 1. El proyecto en un minuto

- **Qué es:** el sistema con el que nuestra empresa de salud ocupacional lleva la salud y seguridad de sus empresas clientes en Ecuador (D-005).
- **Quién lo usa:** médicos ocupacionales, monitores de seguridad y gerentes. Cada usuario tiene uno o más roles **en cada empresa**.
- **Estado:** en desarrollo, con una demo en línea. **No está en producción ni debe recibir datos reales de trabajadores** hasta cerrar la lista de la sección 8.
- **Demos:** la primera, el 2026-12-23, salió muy bien. La segunda es el 2026-12-30, con la versión que ya está publicada.
- **Ahora se trabaja en:** la gestión de archivos. Lo siguiente está en `AGENDA.md`.

## 2. Módulos y su estado

"Funciona" significa que se usa y tiene tests, no que esté terminado: lo pendiente está en `BACKLOG.md`.

| Módulo | Dirección | Qué hace | Estado |
|---|---|---|---|
| Panel principal | `/dashboard` | Indicadores y bandeja de pendientes con plazos legales | Funciona |
| Trabajadores | `/employees` | Ficha, historial, despido y readmisión, importación por CSV, dashboard | Funciona. La lista necesita una revisión más profunda |
| FEMO | `/femo` | Evaluación médica en 7 pasos; genera la evaluación y el certificado en PDF | Funciona. Faltan la firma del médico, los borradores, las adendas y los certificados numerados |
| Dispensario | `/dispensary` | Atenciones médicas, dashboard de morbilidad y su PDF | Funciona. Falta que el reposo cree una ausencia |
| Botiquín | `/medical-kits` | Medicamentos, stock y movimientos (kardex) | Funciona |
| Ausentismo | `/absences` | Ausencias con certificados, dashboard | Funciona. La tasa usa días calendario |
| Grupos vulnerables | `/vulnerability-groups` | Trabajadores por condición y período | Funciona. Faltan controles periódicos y la cuota de discapacidad |
| Matriz de riesgos | `/risk-matrices` | Peligros por el método INSHT, con versiones | Funciona. Necesita una revisión más profunda |
| Capacitaciones | `/training` | Programación, ejecución y evidencia | Funciona, con tabla propia |
| EPP | `/epp` | Equipos de protección y su reposición | Parcial: por equipo, no por trabajador. Espera una migración |
| SISAT | `/sisat` | Cumplimiento por módulos y actividades (sección 5) | Las 59 actividades tienen pantalla. Faltan algunos indicadores |
| Plan Anual | `/info/annual-plan` | PDF del formato de la categoría de la empresa (I a V), lleno con los datos del sistema; se descarga desde `/info` y `/sisat` (gerente y médico) | Funciona (D-067). Lo que el sistema no guarda sale en blanco. Faltan la aprobación y los indicadores T.1 |
| Documentos | `/documents/…` | Descarga de evidencias | Funciona. Todos los archivos se guardan cifrados; falta llevarlos a un bucket |
| Firma electrónica | `/electronic-signature` | Firma un PDF con el certificado `.p12` del usuario, sin enviarlo al servidor, con vista previa del sello en la página. Se verifica en FirmaEC (ver `FIRMAEC.md`). La usan todos los roles, sin permiso (D-075) | Completo (D-073) |
| Empresas, información y áreas | `/companies`, `/info`, `/workspaces` | Datos de la empresa, logo, áreas y cargos | Funciona |
| Días festivos | `/holidays` | Feriados para calcular plazos | Funciona |
| Usuarios | `/users` | Cuentas y roles por empresa | Funciona, solo superadministrador |
| Auditoría | `/audit-logs` | Quién creó, cambió o borró qué | Parcial: registra escrituras, no lecturas |

## 3. Quién puede hacer qué

Los roles se dan por empresa (D-001). La lista exacta está en `app/Enums/CompanyRole.php`.

| Rol | En resumen |
|---|---|
| **Gerente** (`manager`) | **Solo lectura** (D-048). Ve trabajadores, áreas, ausencias, festivos, datos de la empresa, matriz de riesgos, botiquín y SISAT. No abre FEMO, dispensario ni documentos médicos |
| **Médico** (`medical`) | FEMO, dispensario, botiquín, vulnerabilidades, ausencias y actividades médicas del SISAT |
| **Monitor** (`monitor`) | Matriz de riesgos y actividades de seguridad del SISAT |
| **Superadministrador** | Todo, en todas las empresas. No es un rol: es `users.is_super_admin` (D-013) |

- La **firma electrónica** es para todos los usuarios, sin permiso (D-075).
- Por ahora, **solo el superadministrador** crea, edita, importa y despide trabajadores, y administra áreas, cargos, festivos y datos de la empresa. Los datos de los trabajadores los carga únicamente nuestra empresa: el cliente nos los entrega y nosotros creamos la ficha (D-065).
- La interfaz no muestra botones ni enlaces que el usuario no pueda usar: `useCan` y, en las actividades del SISAT, `useCanRecordActivity` (depende del responsable de la actividad). Quien lo hace cumplir es el servidor.
- Los permisos tienen la forma `acción.recurso`, se definen en `config/segsa_permission.php` y van en cada ruta. Tras cambiarlos hay que ejecutar `php artisan db:seed --class=RoleSeeder`.

## 4. Mapa del código

El camino normal de una petición:

`routes/web.php` (con su permiso) → `app/Http/Controllers` → `app/Http/Requests` (valida) → `app/Http/Services` (hace el trabajo) → `app/Http/Resources` (da forma a la salida) → `resources/js/pages` (pantalla en React)

| Carpeta | Qué hay |
|---|---|
| `app/Models` | Tablas y relaciones |
| `app/Enums` | Valores fijos, con su texto en español |
| `app/Support` | Piezas compartidas: empresa actual, días laborables, cifrado, auditoría |
| `app/helpers.php` | Funciones globales, entre ellas guardar y leer documentos |
| `app/Http/Sisat` | Datos que muestra cada actividad SISAT |
| `app/Modules` | Cálculo del porcentaje de avance del SISAT |
| `resources/js/components/ui` | Componentes de shadcn: la base de toda la interfaz |
| `resources/js/components` | Componentes propios, por módulo |
| `resources/css/app.css` | El tema: colores, esquinas y espacios |
| `resources/views/documents` | Plantillas de los PDF |
| `database/seeders` | Catálogos y datos de ejemplo |
| `references` | Normativa, formatos oficiales y prototipos de cada actividad |

Cinco piezas que conviene conocer antes de tocar nada:

- **`CurrentCompany`** dice en qué empresa se trabaja. Nunca se toma de un dato enviado por el navegador. Algo de otra empresa responde 404.
- **`WorkingDays`** calcula los plazos legales en días laborables, con los feriados.
- **`AuditTrail`** registra solo los cambios hechos con modelos por un usuario conectado. No registra seeders, consola ni consultas directas.
- **`store_document()`, `put_document()` y `read_document()`** son la única forma de guardar y leer documentos (D-058).
- **Wayfinder** genera las rutas del frontend en `resources/js/routes` y `actions`. No se editan ni están en Git.

## 5. Cómo funciona el SISAT

- Son 10 módulos y 59 actividades, cargados por `SisatSeeder`. Cuáles aplican a una empresa depende de su número de trabajadores y del riesgo de su actividad económica (`ModuleChecker`).
- Cada actividad tiene un responsable y a veces un personal de apoyo, médico o de seguridad (D-069). El responsable la abre y la registra, el apoyo solo la ve y para el otro rol está bloqueada, con sus evidencias. El gerente ve todas. Los grupos vulnerables son solo para los médicos: el monitor no los ve ni en el SISAT ni en el dashboard, y el gerente solo los lee (D-070).
- El código se encuentra por el nombre. Para `guidance-planning/data-review` hay una clase `GuidancePlanning\DataReview` en cada lugar:
  - `app/Http/Sisat`: qué se muestra
  - `app/Http/Requests/Sisat`: qué se valida
  - `app/Http/Services/Sisat`: qué se guarda
  - `resources/js/pages/sisat/modules`: la pantalla
- Casi todas reutilizan un tablero genérico, configurado en `config/sisat_boards.php`: casos, lista de pasos, trabajadores, programa, informes, cronograma o ciclo de un documento. **Antes de crear uno nuevo, vea si sirve uno de estos.**
- Los datos van en `sisat_results.data` (JSON). Capacitaciones es la excepción: tiene su tabla `trainings`.

## 6. Mapa de los datos

Todo cuelga de la empresa:

```
companies
├── company_metadata      logo, representante legal y otros datos sueltos
├── workspaces            áreas
│   └── positions         cargos
├── employees             trabajadores
│   ├── absences          ausencias
│   ├── vital_signs       signos vitales de una atención
│   ├── dispensary_cares  atenciones del dispensario
│   └── employee_vulnerabilities → vulnerability_groups
├── medical_kits          medicamentos
│   └── medical_kit_movements
├── risk_matrices         una fila por versión
│   └── hazards           peligros
├── trainings             capacitaciones
├── holidays              festivos propios (sin empresa = nacionales)
└── sisat_results         lo registrado en cada actividad → sisat_activities → sisat_modules
```

- **`documents`** pertenece a una empresa y guarda nombre, clave (`key`, que indica el tipo) y ruta del archivo.
- Los documentos que se suben desde la ficha del empleado usan como clave un tipo de `EmployeeDocumentType` (D-062). Para agregar un tipo, basta con añadirlo ahí e indicar si es médico.
- **`document_relationships`** dice a qué registros pertenece cada documento: trabajadores, ausencias, capacitaciones o resultados del SISAT. Puede tener varios dueños (D-059).
- **La evaluación FEMO vive en `documents.snapshot`**, no en una tabla propia (D-002).
- **Catálogos:** `ciius`, `ciuos` y `cies`.
- **Usuarios:** `users`, `doctors` (datos profesionales) y las tablas de roles de Spatie, con `company_id`.
- **Un trabajador despedido** se marca con `fired_at`; no se borra (D-009).

### Guardar y leer un documento

```php
$document = store_document($archivoSubido, $company, 'clave');   // o put_document() para un PDF generado
$employee->documents()->attach($document);

['filename' => $nombre, 'content' => $contenido] = read_document($document);

$document->removeFrom($employee);   // borra el registro solo si era su último dueño; el archivo, nunca
```

El archivo se guarda cifrado, con un nombre al azar y sin carpetas: la empresa se sabe por `company_id`. **No se puede mover ni renombrar a mano**: el cifrado está atado a ese nombre y dejaría de abrirse.

## 7. Publicar, respaldar y recuperar

**Hoy solo existe la demo**, en Laravel Cloud, en la cuenta personal del usuario (D-040). Se retira después de la segunda demo. Producción aún no está montada.

**Antes de publicar**
1. Respalde la base de datos.
2. Compruebe que el servidor tenga `DOCUMENT_KEY`, distinta de la local. Sin ella no se puede subir ningún documento.
3. Compruebe `APP_DEBUG=false`.

**Al publicar**

La versión que está en línea usa las tablas de documentos anteriores. Para pasar a la actual hay que crear la base de nuevo (`migrate:fresh --seed`), que **borra todo**.

1. Código y base van **juntos**. Mientras no haya producción hay una sola migración por tabla y, si cambia, se recrea la base (D-061). Con datos reales, cada cambio irá en una migración nueva y se aplicará con `php artisan migrate`.
2. Si cambiaron los permisos: `php artisan db:seed --class=RoleSeeder`.
3. Entre con un usuario de cada rol, suba un documento y descárguelo.

**Cuidado:** cada publicación en Laravel Cloud **borra los archivos** del servidor, pero no la base. En la demo se acepta. En producción irán a un bucket de Laravel Cloud, aún sin conectar (D-047): los pasos están en `BUCKET.md`.

**Para recuperar el sistema hacen falta tres cosas, guardadas por separado:** la base de datos, los archivos y `DOCUMENT_KEY`. Si falta una, los documentos se pierden. `APP_KEY` también se respalda: protege las sesiones y el segundo factor de los usuarios.

Todavía no hay un respaldo automático ni se ha ensayado una recuperación.

### Quién tiene cada acceso

Aquí se anota **quién** lo tiene, nunca la contraseña ni la clave.

| Acceso | Responsable |
|---|---|
| Laravel Cloud (demo) | Cuenta personal del usuario (D-040) |
| Repositorio en GitHub | Por completar |
| Dominio | Por completar |
| Bucket: proveedor, región y cuenta | Por completar |
| Copias de `DOCUMENT_KEY` de producción | Por decidir |
| Respaldos de la base de datos | Por completar |

## 8. Lo que no debe olvidarse antes de producción

La lista completa está en `AGENDA.md`, "Required before production". Lo más serio:

- **Los datos de salud no están del todo separados.** Quien puede ver el SISAT ve también sus actividades médicas, y el gerente recibe el código de diagnóstico de las ausencias. La seguridad se dejó a propósito para el final (D-007).
- **Los archivos** deben ir a un bucket propio.
- **La FEMO está en texto legible** en la base de datos.
- **Hay contraseñas de prueba en `UsersSeeder`**: no use esos usuarios en producción.
- **Falta la revisión médica y legal**, incluida la LOPDP.

## 9. Quién decide

- **El usuario** (responsable del desarrollo): producto, prioridades y migraciones de las tablas principales.
- **El jefe:** asuntos de negocio y formatos.
- **Un médico:** rangos clínicos y contenido de las evaluaciones.
- **Claude** propone y programa. No decide asuntos médicos, legales ni de negocio.

Lo que se espera de cada uno está en `AGENDA.md`, "Waiting for".

## 10. Glosario

| Término | Significado |
|---|---|
| **SISAT** | Nombre del sistema y del conjunto de actividades de salud en el trabajo que la empresa debe cumplir |
| **FEMO** | La evaluación médica ocupacional de un trabajador. Genera la evaluación completa, que es confidencial, y el certificado de aptitud, sin diagnósticos |
| **Aptitud** | Resultado de la FEMO: si el trabajador puede ocupar su puesto y con qué condiciones |
| **EPP** | Equipo de protección personal. En el código, `ppe` |
| **CIIU** | Clasificación de actividades económicas. De ella sale el nivel de riesgo de la empresa |
| **CIUO** | Clasificación de ocupaciones |
| **CIE-10** | Clasificación de enfermedades, para los diagnósticos. En el código, `cie` |
| **INSHT** | Método para valorar riesgos: probabilidad por consecuencia |
| **GES** | Grupo de exposición similar: trabajadores expuestos a los mismos riesgos. En el diario, SEG |
| **Kardex** | Historial de entradas y salidas de un medicamento |
| **Morbilidad** | Enfermedades y lesiones atendidas en un período |
| **IESS** | Instituto Ecuatoriano de Seguridad Social. Los accidentes se le avisan en 10 días laborables |
| **MSP** | Ministerio de Salud Pública |
| **LOPDP** | Ley Orgánica de Protección de Datos Personales |
| **RUC** | Número de identificación tributaria de una empresa |
| **`.p12`** | Archivo de certificado para la firma electrónica con validez legal. No es la firma dibujada en la tableta |
| **Segsa** | En `BACKLOG.md`, "Segsa demo" es el video del sistema que sirvió de referencia |
