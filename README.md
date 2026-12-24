# SISAT

Sistema web de seguridad y salud ocupacional para empresas de Ecuador. Lo usa nuestra empresa de salud ocupacional para cargar y dar seguimiento a los datos de sus empresas clientes: evaluaciones médicas (FEMO), ausentismo, dispensario, matriz de riesgos y cumplimiento del SISAT. No se vende ni tiene registro público.

**Hecho con:** Laravel 13, Inertia 3, React 19, TypeScript, Tailwind 4, shadcn y PostgreSQL.

## Si acaba de llegar

Lea en este orden:

1. **Este archivo**, para instalarlo.
2. **[`diary/HANDBOOK.md`](diary/HANDBOOK.md)**: qué hace cada módulo y en qué estado está, mapa del código y de los datos, glosario, publicación y respaldo.
3. **[`CLAUDE.md`](CLAUDE.md)**: las reglas que siempre se cumplen. Es corto y vale igual para personas que para Claude.
4. **[`diary/AGENDA.md`](diary/AGENDA.md)**: en qué se trabaja ahora y qué se espera de quién.

Para consultar cuando haga falta:

| Duda | Archivo |
|---|---|
| ¿Por qué se hizo así? ¿Quién lo decidió? | [`diary/DECISIONS.md`](diary/DECISIONS.md) |
| ¿Qué falta en este módulo? | [`diary/BACKLOG.md`](diary/BACKLOG.md) |
| ¿Qué se hizo tal día? | [`diary/JOURNAL.md`](diary/JOURNAL.md) |
| ¿Cómo recorro el sistema como usuario? | [`diary/DEMO_SCENARIOS.md`](diary/DEMO_SCENARIOS.md) y `references/Manual de uso del sistema SISAT.md` |

El código, `CLAUDE.md` y casi todo el diario están en inglés. La interfaz, este archivo y el manual, en español.

## Instalación

**Requisitos:** PHP 8.4 o superior (se desarrolla con 8.6) con `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `openssl`, `zip` y `gd`; Composer; Node 22 o superior; PostgreSQL.

1. Clone el repositorio y cree una base de datos vacía en PostgreSQL.
2. Copie `.env.example` como `.env` y ponga los datos de su base:

   ```
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   ```

3. Instale todo. Este comando instala dependencias, crea las claves, migra la base y compila la interfaz:

   ```
   composer setup
   ```

   Úselo **solo la primera vez**: vuelve a generar `APP_KEY`.
4. Cargue los datos de ejemplo (catálogos, empresas, trabajadores ficticios y usuarios):

   ```
   php artisan db:seed
   ```

5. Arranque el servidor y Vite, y abra <http://localhost:8000>:

   ```
   composer dev
   ```

Los usuarios de prueba y sus contraseñas están en `database/seeders/UsersSeeder.php`.

> **`DOCUMENT_KEY`** cifra los documentos. `composer setup` crea una si falta y nunca cambia la que exista. Si se pierde o se cambia, los documentos ya guardados **no se pueden recuperar**.

## Trabajo diario

| Para | Comando |
|---|---|
| Actualizarse | `git pull`, `composer install`, `npm install`, `php artisan migrate` |
| Todos los tests | `php artisan test --parallel --processes=6` |
| Un solo archivo de tests | `php artisan test tests/Feature/FemoControllerTest.php` |
| Formato de PHP | `vendor/bin/pint --dirty` |
| Tipos de TypeScript | `npm run types:check` |
| Formato y estilo del frontend | `npm run check` |
| Rutas para el frontend (Wayfinder) | `php artisan wayfinder:generate --with-form` |

Los tests usan SQLite en memoria: no tocan su base de datos.

**Cuidado con `php artisan migrate:fresh`:** borra toda la base.

## Problemas frecuentes

- **Página en blanco o sin estilos:** si Vite no está corriendo, borre `public/hot` y ejecute `npm run build`.
- **Tests con "Unexpected Inertia asset version":** se compiló el frontend mientras corrían. Repítalos.
- **Un cambio en `.env` no se nota:** `php artisan optimize:clear`.
- **Error `DOCUMENT_KEY is missing`:** genere una con `php artisan key:generate --show` y póngala en `.env`.
- **`composer install` pide `ext-gd`, o falla `imagecreatefromstring()`:** active `extension=gd` en `php.ini` y reinicie el servidor. Se usa para los logos de los PDF.
- **Falla al guardar, o falta una columna:** la base está desactualizada. Mientras no haya producción, los cambios se hacen en la migración original de cada tabla, así que hay que recrearla con `php artisan migrate:fresh --seed` (borra todo).
- **`npm run check` marca archivos que usted no tocó:** es conocido; hay archivos antiguos sin formatear.
