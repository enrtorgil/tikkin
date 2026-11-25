# Usuarios de prueba (seeder)

> Credenciales de **desarrollo**. Se crean con `php artisan migrate:fresh --seed`
> (o `db:seed`). El `DemoSeeder` solo se ejecuta en entorno **local**.
> **Cambiar las contraseñas de administración al desplegar.**

## Administración (login por email + contraseña, en `/login`)

| Rol | Email | Contraseña |
| :-- | :-- | :-- |
| Superadmin | `superadmin@test.es` | `superadmin1234` |
| Admin | `admin@test.es` | `admin1234` |

Definidos en `database/seeders/AdminSeeder.php` (constantes al inicio de la clase).

## Trabajadores (login por NIF + PIN, en `/worker-login`)

**Todos los trabajadores demo usan el PIN `1234`.** Definidos en `database/seeders/DemoSeeder.php`.

### Trabajador canónico de pruebas

| Nombre | NIF | PIN | Contrato |
| :-- | :-- | :-- | :-- |
| Worker | `12345678Z` | `1234` | 40 h/semana |

### Plantilla de trabajadores demo (activos)

| Nombre | NIF | PIN |
| :-- | :-- | :-- |
| Lucía Fernández | `20000001Y` | `1234` |
| Marc Soler | `20000002F` | `1234` |
| Paula Giménez | `20000003P` | `1234` |
| Javier Ortega | `20000004D` | `1234` |
| Nerea Castro | `20000005X` | `1234` |
| Diego Romero | `20000006B` | `1234` |
| Carla Navarro | `20000007N` | `1234` |
| Hugo Molina | `20000008J` | `1234` |
| Sara Iglesias | `20000009Z` | `1234` |
| Adrián Vidal | `20000010S` | `1234` |
| Elena Márquez | `20000011Q` | `1234` |
| Rubén Torres | `20000012V` | `1234` |
| Alba Sanchís | `20000013H` | `1234` |
| Iván Prieto | `20000014L` | `1234` |
| Marta Delgado | `20000015C` | `1234` |
| Sergio Campos | `20000016K` | `1234` |
| Noelia Ferrer | `20000017E` | `1234` |
| Álvaro Ríos | `20000018T` | `1234` |

Contrato 40 h/semana (los índices múltiplo de 5 son de 20 h); algunos tienen
duración máxima de turno (480 min) u hora de cierre (20:00) para probar el
cierre automático y las alertas del dashboard.

### Trabajadores dados de baja (inactivos, conservan histórico, no fichan)

| Nombre | NIF | PIN |
| :-- | :-- | :-- |
| Cristina Bravo (baja) | `20000901D` | `1234` |
| Óscar Peña (baja) | `20000902X` | `1234` |

El `DemoSeeder` también siembra el histórico de todo el año en curso, del 1 de
enero a ayer (turnos partidos, pausas, festivos, vacaciones, bajas y permisos), actividad de
hoy (turnos abiertos, alguno que supera el máximo, jornadas cerradas) y
trabajadores sin fichar, para poblar el panel.
