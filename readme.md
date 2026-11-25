# Fichajes · Control Horario

Aplicación web de control horario para empresa. Responsive, en 10 idiomas y con tema claro/oscuro. Se despliega un dominio por empresa cliente.

## Qué hace

- **Trabajador**: entra con NIF + PIN y ficha entrada/salida con un solo botón; consulta su historial y puede solicitar correcciones de un fichaje (incidencias).
- **Admin**: panel con dashboard en vivo, gestión de usuarios, histórico de fichajes con corrección trazable (toda edición o borrado genera una incidencia con motivo), informes PDF por trabajador y configuración de la empresa.
- **Cierre automático** de turnos por hora de cierre o duración máxima (comando programado).

## Stack

Laravel 13 (PHP 8.3) · MySQL 8 · Blade + Tailwind CSS · yajra/DataTables · barryvdh/dompdf · Apache vía Laragon.

## Puesta en marcha (desarrollo local)

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

Local: `http://fichajes.test`. Credenciales de ejemplo (solo en local): admin
`admin@test.es` / `admin1234`, trabajador NIF `12345678Z` / PIN `1234`.

Para el cierre automático, programar cada minuto: `php artisan schedule:run`.

## Actualizar en producción

```bash
git pull
php artisan migrate --force
```
