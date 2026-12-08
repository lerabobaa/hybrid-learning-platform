# Hybrid Learning Platform

Laravel 13 + Livewire 4 application with two separate areas:

| Area | URL | Who |
| --- | --- | --- |
| Student area | `/login`, `/register`, `/dashboard`, `/account` | Students sign up themselves |
| Admin panel | `/admin/login`, `/admin`, `/admin/students`, `/admin/settings` | Administrators created from the console |

## What's included

**Students**
- Registration and login (rate limited: 5 failed attempts per email + IP per minute)
- *My learning* page (`/dashboard`) — an empty placeholder where lessons and other content will go
- Account page — update name/email and change password

**Administrators**
- Separate login page at `/admin/login`, separate `admin` auth guard and `admins` table
  (student credentials do not work there, and vice versa)
- Dashboard with registration stats and the latest students
- Students list with search and pagination
- Settings page placeholder for future platform configuration
- **No web registration.** Admin accounts can only be created with:

```bash
php artisan admin:create
# or non-interactively (note: the password will end up in your shell history)
php artisan admin:create --name="Jane Admin" --email=jane@example.com --password=...
```

## Requirements

- PHP 8.3+ with `pdo_mysql`
- Composer
- Node.js 22+ and npm
- MySQL 8+ (or MariaDB 10.6+)

## Local Docker setup

Keep this checkout beside `lyceum-uz.local`. From the `lyceum-uz.local` directory, run:

```bash
./setup.sh
docker compose build hybrid-learning
docker compose up -d --wait hybrid-learning
docker compose up -d --no-deps nginx
```

Startup creates the app's `hybrid_learning` database in the shared MySQL container, applies migrations, and builds frontend assets. Add `127.0.0.1 learn.lyceum-uz.local` to your hosts file and trust the Lyceum CA (`nginx/certs/ca.crt`) if you have yet to install it. Open <https://learn.lyceum-uz.local>.

Run Artisan commands from the same directory:

```bash
docker compose exec --user www-data hybrid-learning php artisan admin:create
docker compose exec --user www-data hybrid-learning php artisan test
```

Docker-specific Laravel settings live in `lyceum-uz.local/env/hybrid-learning.env`. See the Lyceum README for the full stack and certificate setup.

## Setup without Docker

```bash
composer install
cp .env.example .env
php artisan key:generate

# Create the database configured in .env (DB_DATABASE=hybrid_learning by default), then:
php artisan migrate
php artisan db:seed          # optional: 25 demo students (student@example.com / password)
php artisan admin:create

npm install
npm run build                # or `npm run dev` while working on the front end
php artisan serve
```

To run without MySQL for a quick try-out, set `DB_CONNECTION=sqlite` in `.env` and remove the other `DB_*` lines;
Laravel will use `database/database.sqlite`.

## Tests

```bash
php artisan test
```

Tests run on an in-memory SQLite database (see `phpunit.xml`) and do not need MySQL.

## Project layout

```
app/Console/Commands/CreateAdmin.php      admin:create command
app/Http/Controllers/Auth/LogoutController.php
app/Livewire/Auth/                        student login + registration
app/Livewire/Student/                     My learning (dashboard) + account pages
app/Livewire/Admin/                       admin login, dashboard, students, settings
app/Livewire/Concerns/AttemptsLogin.php   shared, rate-limited login logic
app/Models/Admin.php                      administrator model (guard: admin)
resources/views/layouts/                  guest, app (students) and admin layouts
resources/views/livewire/                 component views
routes/web.php                            all routes
```
