# Arquitectura de Tikkin

> Guía práctica de cómo está montada la app y **dónde mirar** cuando algo falla.
> El brief funcional vive en `CLAUDE.md`; esto es el mapa técnico.

## Stack

Laravel 13 (PHP 8.3), Blade, Tailwind CSS v4 (sin Vite, compilado con
`tailwindcss.exe`), DataTables (yajra) para las tablas del panel,
`barryvdh/laravel-dompdf` para los PDF, MySQL 8 y zona horaria `Europe/Madrid`.

Despliegue **single-empresa** (un dominio por cliente). Sin multiempresa.

## Roles y acceso

- **Trabajador** (`role = user`): login por **NIF + PIN** en `/worker-login`. Solo
  ve su pantalla de fichaje e historial.
- **Admin** / **Superadmin**: login por **email + contraseña** en `/login`. Acceden
  al panel `/panel/*`.
- Middleware: `auth` + `active` (usuario activo) en todo; `admin` añadido al panel.
  Alias en `bootstrap/app.php` (`admin` = `EnsureUserIsAdmin`, `active` = `EnsureUserIsActive`).
- Login unificado en una sola vista (`resources/views/auth/login.blade.php`); el POST
  del trabajador vive en `WorkerLoginController`, el del admin en `LoginController`.

## Rutas (todas en `routes/web.php`)

Los **nombres** de ruta están en inglés y las vistas las usan por `route(...)`,
así que para renombrar un path basta con tocar `web.php`.

| Área | Path | Nombre | Controlador |
| :-- | :-- | :-- | :-- |
| Idioma | `GET /language/{locale}` | `locale.switch` | closure |
| Login admin | `GET/POST /login` | `login`, `login.attempt` | `Auth\LoginController` |
| Login trabajador | `GET/POST /worker-login` | `worker.login[.attempt]` | `Auth\WorkerLoginController` |
| Fichaje | `GET/POST /clock` | `clock.show`, `clock.toggle` | `ClockController` |
| Historial propio | `GET /clock/history` | `clock.history` | `ClockController@history` |
| Solicitud corrección | `POST /clock/change-requests` | `clock.request` | `ClockController@requestChange` |
| Solicitud alta | `POST /clock/new-entry` | `clock.request-create` | `ClockController@requestCreate` |
| Dashboard | `GET /panel` | `panel.dashboard` | `Panel\DashboardController` |
| Perfil | `GET/PUT /panel/profile` | `panel.profile.*` | `Panel\ProfileController` |
| Usuarios | `/panel/users` (+`/data`, `/{user}/active`) | `panel.users.*` | `Panel\UserController` |
| Ausencias | `/panel/absences` (+`/data`) | `panel.absences.*` | `Panel\AbsenceController` |
| Fichajes (admin) | `/panel/entries` (+`/data`, `/{entry}`) | `panel.entries.*` | `Panel\TimeEntryController` |
| Incidencias | `/panel/incidents` (+`/data`, `/{incident}/approve\|reject`) | `panel.incidents.*` | `Panel\IncidentController` |
| Informes | `/panel/reports` (+`/zip`, `/{user}/pdf`) | `panel.reports.*` | `Panel\ReportController` |
| Configuración | `GET/PUT /panel/settings` | `panel.settings.*` | `Panel\SettingsController` |

Query params: historial usa `?month=YYYY-MM`; dashboard usa `?day=YYYY-MM-DD`.

## Modelo de datos (`app/Models/` + `database/migrations/`)

- **`users`** — admins (email+password) y trabajadores (nif+pin, ambos `hashed`).
  Config por trabajador: contrato (`contract_hours` + `contract_period` day/week/month),
  cierre automático (`auto_close_time`, `max_shift_duration`). Helpers `effective*`
  (config del trabajador → default de empresa) y `shiftStatus()` (estado del roster).
- **`time_entries`** — turnos/segmentos: `clock_in`, `clock_out` (null = abierto),
  `end_reason` (`shift` = fin de jornada, `break` = pausa; lo declara el trabajador),
  `closed_automatically`, `edited_by`, lat/lng. Scope `overlapping()`, `durationInSeconds()`.
- **`absences`** — no-trabajo que excusa el objetivo: `type` + `subtype`
  (vacation → personal/company, holiday → regional/national, leave →
  permit/sick/**compensation**/unjustified). Todas reducen el objetivo salvo la
  **injustificada** (`NON_TARGET_REDUCING_SUBTYPES`), que queda como déficit.
  `start_date`/`end_date`, `start_time`/`end_time` (solo en `leave` de un único día;
  con horas = parcial). `hasOverlap()`, `overlapsTimeEntry()` (una ausencia NO puede
  solaparse con fichajes), `isPartial()`, `partialHours()`, `allowsHours()`,
  `calendarKey()`, `reducesTarget()`, `isCompensation()`, scope `reducesTargetFor()`.
  Calendario anual PDF por trabajador/año.
- **`hours_adjustments`** — libro de liquidaciones de la bolsa (`kind`, `hours` ±,
  `date`, `reason`, `absence_id`). `HoursBalance` suma los del rango al saldo.
  - `paid` / `manual`: los únicos que existen; los registra el admin a mano desde la
    página de bolsa. Las compensaciones NO viven aquí (ver abajo).

### Compensar horas — regla de oro: cada hora se cuenta UNA vez

Una compensación son **dos efectos que van juntos**: la ausencia de subtipo `compensation`
**excusa** el objetivo del día (queda neutro) y **gasta** el saldo por esas mismas horas.
Anotar solo el gasto sobre un día no excusado restaría dos veces (el gasto y el objetivo
no cubierto), por eso no se puede registrar como ajuste manual.

El gasto es un dato **derivado, nunca guardado** (`WorkerReport::$compensationHours`): se
mide como el objetivo que excusan las compensaciones de más frente a no tenerlas, con el
mismo bucle día a día que la excusa. Antes se guardaba como una fila `time_off` con un
importe fijo en una única fecha, y cargo y excusa se separaban al mover la fecha de corte
de la bolsa, al cambiar el contrato o si un festivo caía dentro de la compensación.

- **Compensar con descanso** → ausencia subtipo `compensation` (una sola operación).
  Resta del saldo **y** del contador de 80 h (art. 35.2: las compensadas con descanso
  no computan).
- **Pagar horas** → ajuste `paid`. Resta del saldo pero **sí** computa en las 80 h.

### Objetivo prorrateado (`WorkerReport::dailyTarget()`)

La jornada diaria es propiedad del **contrato**, no del rango: `day` → horas;
`week` → horas / días-que-trabaja; `month` → horas / (días-que-trabaja × 52/12).
Antes se prorrateaba por días naturales (`× días/7`), lo que hacía que el mismo día
valiese distinto según el rango desde el que se mirase y descuadraba las compensaciones.

### Patrón de trabajo (`User::effectiveWorkingDays()`)

Cuántos días trabaja a la semana **no se puede deducir del contrato**: 40 h/semana son
jornadas de 8 h en 5 días o de 10 h en 4, y eso decide cuánto descuenta del objetivo un
día de ausencia. Cada trabajador lleva uno de dos patrones (por defecto L–V):

- **Fijo** (`working_days` = conjunto de días) — esos días aportan la jornada completa al
  objetivo, el resto 0. Cubre L–V, martes a sábado, media jornada L/X/V, 4 × 10 h…
- **Rotativo** (`working_days` null + `working_days_per_week` = N) — no se sabe qué días
  le tocan, así que el objetivo se reparte entre los 7 días naturales; sobre semanas
  completas suma exactamente el contrato. Una ausencia vale `contrato / N` caiga el día
  que caiga, con **tope por semana ISO** para que unas vacaciones de lunes a domingo no
  excusen 7 jornadas cuando la semana solo exige N.

`WorkerReport::fullDayAbsenceHours()` es el único sitio que traduce «un día libre» a horas,
y lo usa tanto la excusa del objetivo como el cargo de una compensación: así no pueden
descuadrar entre sí.

El **saldo se calcula a cierre del último día completo**: la jornada en curso no computa
(su objetivo contaría entero mientras el turno abierto no suma).
- **`time_entry_incidents`** — trazabilidad legal: toda corrección/eliminación/alta
  y todo auto-cierre generan una incidencia con el antes/después (`old_*`/`new_*`),
  `action` (edit/delete/create), `status` (pending/approved/rejected). FK `nullOnDelete`.
- **`settings`** — key-value cacheado (`Setting::get/set/enabled`): ficha de empresa,
  feature toggles (`feature_control_turnos`, `feature_cierre_automatico`,
  `feature_duracion_maxima`, `feature_geolocalizacion`) y defaults de empresa.
- **`access_logs`** — registro de accesos (`/panel/access-logs`, **solo superadmin**):
  login, logout, intentos fallidos y suplantaciones, con IP y user agent. Solo se
  escribe, así que no lleva `updated_at`. **Nada lo purga**: si algún día hiciera
  falta una política de retención, es una decisión del cliente, no del código.
  Tres cosas a tener presentes si se toca:
  1. El listener `RecordAccessLog` lo **autodescubre** Laravel por el tipo del
     argumento. Registrarlo además a mano duplica cada fila.
  2. El login del trabajador comprueba el PIN con `Hash::check` y **no** dispara
     el evento `Failed`, así que `WorkerLoginController` anota sus fallos él mismo.
  3. Suplantar llama a `Auth::login()`, que dispara `Login`. `Impersonation` lo
     envuelve en `AccessLog::muted()` y anota su propio evento: si no, el registro
     diría que entró el trabajador cuando quien entró fue el superadmin en su nombre.
     Un log de auditoría no puede afirmar eso.

## Flujos y dónde tocar

- **Fichar (start/pause/finish)** → `ClockController::toggle`. La pantalla y el
  cronómetro de sesión (que encadena segmentos de una misma jornada) están en
  `ClockController::show` + `sessionContext()` y `resources/views/clock/show.blade.php`.
  Un turno se **reanuda** solo si el anterior se cerró como PAUSA (`end_reason = break`).
- **Historial del trabajador** → `ClockController::history` (agrupa por jornada;
  un hueco < 6 h = pausa, aunque cruce medianoche) + `clock/history.blade.php`.
- **Nocturnos / turnos entre días**: un turno se **imputa a su día de inicio**
  (`clock_in`); no se parte a las 00:00. La constante de "misma jornada" es el
  hueco de 6 h (en `sessionContext`, `history`, `shiftStatus`, `WorkerReport`).
- **Dashboard** → `Panel\DashboardController` (roster en vivo, feed, métricas del día)
  + `panel/dashboard.blade.php`.
- **Informes y saldo de horas** → `app/Support/WorkerReport.php` (una clase por
  trabajador+rango): horas trabajadas vs **objetivo** (contrato prorrateado **menos
  las ausencias justificadas**), pausas, tope semanal (40 h) y **horas extra
  anuales** (`annualOvertime()`, aviso a 80 h/año). Vista `panel/reports/index.blade.php`,
  PDF `panel/reports/pdf.blade.php`.
- **Ausencias** → `Panel\AbsenceController` + `AbsenceRequest` (validación: solapes,
  parcial = un solo día). "Toda la empresa" hace **fan-out**: crea una ausencia por
  trabajador activo, omitiendo los que ya tienen una que se solapa.
  - **Las ausencias son de cada trabajador**: sus festivos, vacaciones y permisos son
    suyos, no un calendario compartido. "Toda la empresa" es solo una comodidad del
    formulario para crearlas en lote, no una entidad aparte. Por eso quien entra en
    plantilla después no hereda nada: se le añaden a mano, como cualquier otra.
    (Las filas con `user_id` null son datos antiguos; el código las sigue leyendo.)
- **Auto-cierre de turnos** → comando `app/Console/Commands/AutoCloseTimeEntries.php`
  (`entries:auto-close`), programado cada minuto en `routes/console.php`. **Solo actúa
  si los toggles `feature_cierre_automatico`/`feature_duracion_maxima` están activos.**
  Cada cierre **graba una incidencia** (corregible). Requiere el cron del sistema.
- **Correcciones de fichajes (admin)** → `Panel\TimeEntryController::update/destroy`
  (siempre generan incidencia). Las solicitudes del trabajador se aprueban/rechazan
  en `Panel\IncidentController`.

## Reglas de negocio clave

- **Trazabilidad**: los fichajes nunca se editan/borran sin rastro → incidencia con
  motivo y estado anterior/posterior.
- **El fichaje manda**: nunca se bloquea ni modifica un fichaje por una ausencia; si
  hay solape, el informe lo **avisa** para reconciliar (`WorkerReport::hasAbsenceConflict`).
- **Saldo honesto**: las ausencias justificadas (vacaciones/festivo/permiso/baja)
  **reducen el objetivo**; una parcial descuenta solo sus horas. Las injustificadas no.
- **Horas extra**: tope legal **80 h/año** (art. 35.2 ET), no mensual.
- **Config por trabajador prevalece** sobre la genérica de empresa.

## Convenciones

- **i18n**: 10 idiomas traducidos, 6 visibles: `es` (por defecto), `en`, `fr`, `de`,
  `pt` e `it`. Los otros cuatro (`ca` valenciano, `gl`, `eu`, `ro`) están apagados en
  `SetLocale::HIDDEN_LANGUAGES`: no salen en el selector, la ruta no los acepta y quien
  los tenía en sesión vuelve al español. Encender uno = pasar su línea a `LANGUAGES`.
  `trans()` nativo, sin paquetes.
  El orden de `SetLocale::LANGUAGES` **es** el del selector y va por utilidad,
  no alfabético. Middleware `SetLocale` + `/language/{locale}`.
  Los nombres de campo de validación se traducen con `attributes()` en cada FormRequest.
  Para **añadir un idioma**: carpeta `lang/xx` (los 5 archivos), bandera en
  `resources/views/partials/flags/xx.blade.php`, entrada en `SetLocale::LANGUAGES`
  (fuente única del selector y de la ruta) y bloque en `languages` de `public/js/app.js`
  para las DataTables. Los meses y días de los PDF los traduce Carbon solo.
  `TranslationParityTest` compara cada idioma contra el español y falla si falta o
  sobra una clave, si cambian los `:placeholders` o si un plural no tiene las formas
  que ese idioma necesita (el rumano usa 3, no 2). Ese test es lo que evita que un
  idioma se quede a medias sin que se note: las claves que faltan caen al español
  en silencio. Ese mismo silencio permite publicar un idioma traduciendo solo la
  parte del trabajador, pero entonces hay que quitar el idioma del test a propósito.
- **Banderas**: SVG a mano en `partials/flags/`. Nunca un `rect` de fondo claro debajo
  de una esquina de color: el `border-radius` recorta con antialiasing y mezcla el
  color con lo que haya debajo, dejando un halo claro (pasó con Francia). Se pintan
  bandas contiguas —o polígonos, como en Galicia— para que cada esquina lleve su
  color y funda contra el fondo de la página.
- **Marca**: dentro de la app es solo el nombre (`partials/logo.blade.php`, «Tikk» +
  «in» en el color de la paleta), sin icono, y no lo sustituye el nombre de la empresa,
  que va arriba a la izquierda en el panel. En la vista del trabajador lleva el lema
  (`app.clock.tagline`). El icono es un check (`BrandPalette::MARK`) y solo se usa
  como favicon: el SVG en línea sigue la paleta elegida y los ficheros de `public/`
  se regeneran con `php artisan brand:icons`.
- **Tema claro/oscuro**: clase `dark` en `<html>`, script anti-FOUC en el `<head>`,
  toggle persistido en `localStorage`.
- **CSS**: Tailwind en `resources/css/app.css` → compilado a `public/css/app.css`
  con `./tailwindcss.exe -i resources/css/app.css -o public/css/app.css --minify`.
  El **CSS propio** (controles nativos en oscuro, DataTables) vive legible en
  **`public/css/custom.css`**, enlazado después de `app.css` (gana en la cascada).
  Ojo al pelear con DataTables: pinta el rayado, el hover y la columna ordenada con
  `box-shadow` inset sobre el `td`, no con `background`. Cualquier `box-shadow` propio
  sobre una celda pierde contra la regla de la columna ordenada, que es más específica.
  Por eso `.row-pending` marca con relleno y no con un borde lateral.
- **JS**: `public/js/app.js` (sin build; sidebar, dropdowns, tema, menús de acciones…).
- **Tests**: `php artisan test`. Usan la BDD `tikkin` y la vacían al arrancar: después
  hay que volver a sembrarla con `php artisan migrate:fresh --seed`. **Pint** para el
  estilo: `vendor/bin/pint --dirty`.

## Puesta en marcha

```bash
composer install
php artisan migrate:fresh --seed        # crea admins + datos demo (solo en local)
./tailwindcss.exe -i resources/css/app.css -o public/css/app.css --minify
```

Credenciales de prueba en [`usuarios-demo.md`](usuarios-demo.md).

**Producción**: para que el auto-cierre funcione, añadir el cron del sistema:

```
* * * * * php artisan schedule:run
```
