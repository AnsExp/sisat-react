# Guía: conectar el bucket de Laravel Cloud

Paso a paso para que los documentos de SISAT se guarden en un bucket (Laravel Object Storage) y no en el disco del servidor, que se borra en cada publicación (D-047). Fecha límite: **10 de enero de 2027**.

Escrita el 2026-12-24 con la documentación oficial de ese día (enlaces al final) y el código del proyecto. **Aún no se ha ejecutado ningún paso:** todo espera al lunes 28 de diciembre, en la oficina, donde están las credenciales de la empresa. Los nombres de los botones van en inglés, como en el panel.

## Antes de empezar

- **No toque el entorno de la demo hasta después del 30 de diciembre.** Conectar un bucket obliga a volver a publicar, y el código actual necesita recrear la base (D-059). Use un entorno nuevo.
- **Qué va al bucket:** los documentos, ya cifrados por SISAT (D-058), y los logos de las empresas, sin cifrar. Quien entre al bucket no puede leer los documentos sin `DOCUMENT_KEY`.
- **Los documentos nunca se borran:** son evidencia.

### Decisiones que hay que tomar primero

| Decisión | Recomendación de Claude |
|---|---|
| Cuenta de Laravel Cloud | **Decidido** (usuario, D-071): una a nombre de la empresa, que se crea el 28 de diciembre. La personal se cierra solo después de la demo del 30 |
| Ubicación (**no se puede cambiar después**) | La misma zona donde corre la aplicación. Si es Estados Unidos: *Jurisdiction* "United States", que garantiza la región. "Automatic" con *Location hint* es solo una preferencia |
| Datos de salud fuera del Ecuador | **Decidido** (usuario, D-074): se aceptan otros países, con seguridad para que ningún tercero acceda. La revisión legal previa a producción debe mirar las reglas de transferencia internacional de la LOPDP |
| Clave de cifrado | **Decidido** (usuario, D-072): una sola `DOCUMENT_KEY` para todos los documentos, no una por empresa. Cada entorno tiene la suya |
| Quién guarda las copias de `DOCUMENT_KEY` | Dos personas, fuera del servidor y del bucket |

## Fase 1. Preparar el código (en local)

Hoy SISAT siempre usa el disco `local`, así que **conectar el bucket sin estos cambios no sirve de nada**: seguiría guardando en el servidor.

**1. Instalar el conector.** Es una dependencia nueva y la exige Laravel Cloud:

```bash
composer require league/flysystem-aws-s3-v3 "^3.0" --with-all-dependencies
```

Probado en simulación: instala 5 paquetes y actualiza 3 (`guzzle`, `psr7` y `symfony/process`).

**2. Poder elegir el disco**, en `config/filesystems.php`, debajo de `default`:

```php
// Disk of the documents and the logos. In production, the name of the bucket disk.
'documents' => env('DOCUMENT_DISK', 'local'),
```

**3. Usarlo en `storage()`**, en `app/helpers.php`. Con esto cambian de disco todos los documentos, porque todos pasan por ahí:

```php
return Storage::disk(config('filesystems.documents'));
```

**4. Usarlo también en los logos**, en `InfoController::updateLogo()`, que tiene `local` escrito a mano:

```php
$filepath = $logo->store('logos', config('filesystems.documents'));
```

**5. Añadir `DOCUMENT_DISK=local` a `.env.example`**, crear una prueba con otro disco y pasar la suite. En local no cambia nada.

*Por qué una variable propia y no el disco "default" de Laravel Cloud:* si alguien desconecta el bucket o escribe mal su nombre, SISAT da un error en vez de guardar en el servidor sin avisar y perder los archivos en la siguiente publicación.

## Fase 2. Crear el bucket (en Laravel Cloud)

1. Abra la aplicación y cree un **entorno nuevo** de pruebas, con su propia base de datos.
2. En el panel del entorno (*infrastructure canvas*), pulse **Add bucket** y elija crear uno nuevo.
3. Complete:

   | Campo | Valor |
   |---|---|
   | Tipo | **Laravel Object Storage** |
   | Nombre | `sisat-pruebas`. El de producción será otro bucket |
   | Visibilidad | **Private**. Nunca *Public*: vale para todo el bucket |
   | Jurisdiction / Location hint | Lo decidido arriba |
   | Disk name | `documentos` |
   | Disco por defecto | No hace falta |

4. Todavía no publique: faltan las variables.

No copie claves `AWS_*` a mano. Laravel Cloud configura el disco solo.

## Fase 3. Variables y publicación

1. En las variables del entorno, agregue:

   ```
   DOCUMENT_DISK=documentos
   DOCUMENT_KEY=base64:…
   ```

   - `DOCUMENT_DISK` debe ser **idéntico** al *Disk name*.
   - `DOCUMENT_KEY` se genera con `php artisan key:generate --show`. Una distinta por entorno, nunca la local. **Guarde las copias antes de subir el primer documento**: si se pierde, los documentos no se recuperan.
   - Compruebe también `APP_DEBUG=false`.

2. Publique el entorno. Los cambios de bucket y de variables **solo valen después de publicar**.
3. En un entorno de pruebas con la base vacía: `php artisan migrate --seed`, desde **Commands > Open console**. Los datos de prueba incluyen usuarios con contraseñas que están en Git: no los use en producción.

## Fase 4. Comprobar

**1. Que SISAT use el bucket.** En **Commands > Open console**, abra `php artisan tinker` y ejecute:

```php
config('filesystems.documents');                    // "documentos"
storage()->getConfig()['driver'];                   // "s3", no "local"

$disco = Storage::build([...storage()->getConfig(), 'throw' => true]);
$disco->put('prueba-conexion', 'hola');             // true
$disco->get('prueba-conexion');                     // "hola"
$disco->delete('prueba-conexion');                  // borra solo esta prueba
```

`throw` hace que se vea el error real. Sin él, un fallo solo devuelve `false`.

**2. Desde la página:**

- [ ] Subir un documento a un empleado y descargarlo: se abre igual que el original.
- [ ] Guardar una FEMO y descargar su certificado.
- [ ] Subir el logo: se ve en la página de la empresa y en un PDF.
- [ ] Descargar un ZIP con muchos documentos (ver "Riesgos").
- [ ] Con otra empresa, el enlace del documento responde 404.

**3. La prueba decisiva: volver a publicar** y descargar el mismo documento. Si sigue ahí, el problema está resuelto.

**4. Que esté cifrado.** En **Organization > Resources > Object storage**, abra el bucket, **Access keys > View credentials**, y conéctese con Cyberduck. Un documento descargado así empieza con `SISATDOC` y no se puede leer.

## Fase 5. Producción

1. Repita las fases 2 y 3 en el entorno de producción, con **otro bucket** (`sisat-produccion`) y **otra** `DOCUMENT_KEY`.
2. Los archivos de la demo **no se migran**: son ficticios y se retiran con ella.
3. Cargue los datos fijos sin usuarios de prueba (ver "Required before production" en `AGENDA.md`).
4. Anote en la sección 7 de `HANDBOOK.md` la cuenta, la región y quién tiene cada acceso.

## Fase 6. Respaldos

La documentación de Laravel Cloud sobre buckets **no menciona versiones ni respaldos**, y el panel permite borrar un bucket. Hay que tener una copia propia:

1. Cree una **Access key** de tipo **Read only** solo para respaldar. El tipo no se cambia después.
2. Copie el bucket cada día a otro proveedor, por ejemplo con `rclone copy`. Use `copy` y no `sync`: `sync` también borra en la copia lo que falte en el origen.
3. No cambie los nombres de los archivos: el cifrado está atado a ellos.
4. Guarde por separado la base de datos, los archivos y `DOCUMENT_KEY`. Sin uno de los tres no hay recuperación.
5. Ensaye una recuperación completa antes de cargar datos reales.

## Riesgos conocidos

- **ZIP grandes:** SISAT lee los archivos uno por uno y Laravel Cloud corta la petición a los 20 segundos (se puede subir hasta 60). Con el bucket cada lectura va por la red. Si no alcanza, habrá que generarlo en segundo plano.
- **Tamaño de los archivos:** Laravel Cloud acepta hasta 100 MB por petición, de sobra para los 5 MB de los formularios. En local PHP permite 2 MB.
- **Archivos `.html`:** el bucket los elimina solo. No nos afecta, porque los documentos se guardan sin extensión.

## Si algo falla

| Síntoma | Causa probable |
|---|---|
| `Disk [documentos] does not have a configured driver` | El *Disk name* no coincide con `DOCUMENT_DISK`, o falta publicar después de conectar el bucket |
| `Class "League\Flysystem\AwsS3V3\…" not found` | Falta el paquete de la fase 1 |
| `The document […] could not be saved` | El bucket rechazó el archivo. Vea el motivo con la prueba de la fase 4 |
| `DOCUMENT_KEY is missing` | Falta la variable, o publicar después de agregarla |
| Los archivos desaparecen al publicar | `DOCUMENT_DISK` sigue en `local` |
| El archivo existe, pero no se descifra | Cambió `DOCUMENT_KEY` o alguien renombró el archivo |

## Costo

Precios publicados el 2026-12-24: 0,02 USD por GB al mes, 0,005 USD por cada mil escrituras y 0,0005 USD por cada mil lecturas. La descarga es gratis. Por ejemplo, 50 GB guardados cuestan 1 USD al mes, más las operaciones. No incluye el plan, el servidor ni la base de datos.

## Fuentes

- Buckets: https://laravel.com/cloud/docs/resources/object-storage.md
- Entornos, variables y límites: https://laravel.com/cloud/docs/environments.md
- Precios: https://laravel.com/cloud/docs/pricing.md
