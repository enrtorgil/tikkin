<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/readme/banner-dark.gif">
  <img src="docs/readme/banner-light.gif" alt="Tikkin" width="100%">
</picture>

Employee time clock for companies. Staff clock in and out with one tap from any device, and managers keep a clear, traceable record of every working hour.

## Features

### For staff

- Sign in with ID number and PIN
- Clock in and out with a single button, marking each stop as a break or the end of the day
- Personal history of entries and a yearly absence calendar in PDF
- Request a correction, or an entry they forgot to clock, for the manager to approve

### For managers

- Dashboard with who is working right now and live shift timers
- Staff management with contracted hours per day, week or month and work patterns
- Absences: vacation, public holidays, sick leave, permits and compensation days, full days or by hours, with a yearly calendar in PDF
- Correction requests from staff, approved or rejected in one place
- Hours bank: extra hours paid out or taken as time off, with the yearly overtime cap tracked
- Full history of time entries: every edit or deletion records who made it and why
- Map of clock-ins and clock-outs when geolocation is enabled
- PDF timesheets for any period, per employee or for everyone in a ZIP, as a detailed record to sign or a summary
- Automatic closing of shifts left open, at a set time or after a maximum duration
- Settings for the company details shown on reports, the app colour and which features are on
- Access log and "view as" another user, for the superadmin

### Everywhere

- Mobile first, with light and dark themes
- 6 languages: Spanish, English, French, German, Portuguese and Italian

## Getting started

Requires PHP 8.3, Composer and MySQL 8.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
```

The seeders create the admin accounts and, in a local environment, demo staff with this year's history. Their credentials are in [docs/usuarios-demo.md](docs/usuarios-demo.md).

Shifts left open are closed by a scheduled command, so production needs the system cron:

```
* * * * * php artisan schedule:run
```

Run the tests with `php artisan test`. They use the database in `phpunit.xml` and wipe it, so reseed it afterwards.

Architecture, conventions and data model are documented in [docs/arquitectura.md](docs/arquitectura.md) (Spanish).

---

<div align="center">

Private project. All rights reserved.

</div>
