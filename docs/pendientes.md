# Pendientes

Lo que queda abierto tras la revisión del 2026-07-30. Cada punto está comprobado
contra el código; lo que no sobrevivió a la verificación está abajo, para no volver
a levantarlo.

## Abierto

| # | Qué | Dónde |
| :-- | :-- | :-- |
| 1 | Un déficit posterior cancela horas extra ya pagadas del contador legal de 80 h | `WorkerReport::annualOvertime` |
| 3 | Con el tope de duración ya consumido, el auto-cierre cierra el segmento nuevo a 0 minutos | `AutoCloseTimeEntries` |

Sobre el 1: acumular el superávit mensual en vez de netear convertiría toda
distribución irregular legítima en horas extra. Hay que pensarlo bien.

## Menores, sin decidir

- El historial del trabajador agrupa por hueco (< 6 h) sin mirar `end_reason`, así
  que finalizar jornada y volver a empezar se pinta como una pausa. Solo afecta al
  dibujo; los totales son correctos. `ClockController::history`.
- Una ausencia en un día que no aporta objetivo (fin de semana con patrón fijo, o
  ya festivo) no excusa nada ni gasta bolsa — correcto — pero se crea **en
  silencio**, sin avisar de que no va a tener efecto.
- Si falla la escritura del registro de accesos, se cae el login. El registro legal
  es `time_entries`, no ese; podría degradarse a `laravel.log`.

## Hecho el 2026-07-30

- El PDF firmado ya no rotula «horas de contrato» una cifra rebajada: desglosa
  contrato íntegro → ausencias justificadas → horas exigibles.
- Los números de informes y PDF siguen el idioma de la sesión (`App\Support\Numbers`,
  mapa propio de 10 locales; no se usa `Illuminate\Support\Number` porque depende
  de ext-intl y esto sale en el documento que se firma).
- El rate limiting de los dos logins tiene tests (`Auth/LoginThrottleTest`).
- La ficha del mapa salía detrás del mapa: Leaflet apila hasta z-index 1000 y el
  modal llevaba el `z-50` de Tailwind.

## Mirado y descartado

- **Bloqueo por cuenta en el login de trabajador**: el límite se indexa por
  `NIF|IP`, así que rotando IP no hay bloqueo de cuenta. Descartado el 2026-07-30
  por decisión del cliente: el escenario (atacante con el NIF, rotando IPs, contra
  una empresa concreta) no compensa el coste, y un limitador por cuenta a secas es
  un vector de denegación de servicio — cualquiera podría bloquear a un compañero
  sabiendo su NIF.

- **Los festivos de empresa no llegan a quien entra después**: no es un fallo. Las
  ausencias son de cada trabajador; «toda la empresa» solo crea en lote. A quien entra
  luego se le añaden a mano. Ver `arquitectura.md`.
- **Sin recuperación de contraseña**: deliberado. Los trabajadores entran con NIF+PIN
  y su `email` es nullable, así que un «olvidé mi contraseña» no les sirve.
- **`TrustProxies` sin configurar**: el efecto depende de la topología del proxy, y
  `at: '*'` a ciegas permitiría falsear la IP que alimenta el rate limiting.
- **Fichar sobre una ausencia infla el saldo**: es la regla documentada «el fichaje
  manda» (`arquitectura.md`); el informe avisa para reconciliar.
- **Migración de `hours_adjustments` editada in situ**: ninguna instalación de cliente
  llegó a ejecutar la versión con `time_off`.
- **El ZIP de informes sin cola**: para un despliegue de una empresa por dominio, una
  cola es sobreingeniería.
- **Filtros persistidos en la URL en `/panel/reports` y `/panel/absences`**: en
  informes no hace falta nada, el filtro es un `<form method="GET">` normal y el
  propio navegador ya deja los parámetros en la URL al enviarlo. En ausencias no hay
  filtro de trabajador/fecha que persistir, solo el buscador y paginación de
  DataTables (igual que en `/panel/incidents`).
