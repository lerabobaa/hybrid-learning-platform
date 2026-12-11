# Hybrid Learning Platform

Laravel 13 + Livewire 4 application with two separate areas:

| Area | URL | Who |
| --- | --- | --- |
| Student area | `/login`, `/register`, `/dashboard`, `/subjects/{subject}`, `/lessons`, `/account` | Students sign up themselves |
| Admin panel | `/admin/login`, `/admin`, `/admin/students`, `/admin/subjects`, `/admin/lessons`, `/admin/results`, `/admin/settings`, `/admin/accounts` | Administrators |

## What's included

**Students**
- Registration and login (rate limited: 5 failed attempts per email + IP per minute)
- Subject catalog (`/dashboard`) with details and enrollment. Each enrolled subject shows an empty plan with the student's start date.
- Account page — update name/email, change password, and see MATH AI progress by topic
- Lessons (`/lessons`, MATH AI) — three math topics (Функції, Тригонометрія, Стереометрія). Each subtopic page has a
  cheat sheet (Markdown + LaTeX rendered with KaTeX), a link to the online lesson, and a placeholder for a future interactive.
  Each topic ends with an НМТ-format test: choose 1 of 5 (1 point), matching 3×5 (1 point per pair), short numeric answer
  (2 points). A wrong answer reveals a hint and allows one more try; points count for the first try only.

**Administrators**
- Separate login page at `/admin/login`, separate `admin` auth guard and `admins` table
  (student credentials do not work there, and vice versa)
- Dashboard with registration stats and the latest students
- Students list with search and pagination
- Subject creation with a title, a short description, and an uploaded PNG, JPEG, or WebP icon up to 2 MB
- Lessons (`/admin/lessons`) — edit topics, create/edit/delete subtopics (cheat sheet with live preview, lesson link,
  planned interactive) and test tasks of all three formats
- Test results (`/admin/results`) — best score per topic for every registered student, with each attempt's answers
- Personal settings for editing the signed-in administrator’s name, sign-in email, and password
- Administrator list with account creation, profile editing, and password changes
- Create the first administrator from the console:

```bash
php artisan admin:create
# or non-interactively (note: the password will end up in your shell history)
php artisan admin:create --name="Jane Admin" --email=jane@example.com --password=...
```

## MATH AI content

Topics, subtopics and test tasks are loaded from `database/seeders/data/mathai/curriculum.json` by `MathAiSeeder`
(also called from `DatabaseSeeder`). The seeder only adds missing topics, subtopics and tasks, so it is safe to run
on a live database and never overwrites edits made in the admin panel. Deployment runs only migrations, so load the
content once per environment:

```bash
php artisan db:seed --class=MathAiSeeder --force
```

## Requirements

- PHP 8.3+ with `pdo_mysql`
- Composer
- Node.js 22.12+ and npm (Node.js 24 LTS for deployment)
- MySQL 8+ (or MariaDB 10.6+)

## Production deployment

Follow the [Ubuntu deployment guide](docs/deploy-ubuntu.md) to add a site and PHP 8.4 pool to the existing Nginx and PHP-FPM services and configure MySQL and GitHub Actions. After setup, a push to `main` pulls the code over SSH, rebuilds the application on the server, applies migrations, and verifies the site. Deployment uses no background queue infrastructure.

Run `php artisan storage:link` as the deploy user so Nginx can serve uploaded subject icons from the public disk. Make sure the Nginx worker can traverse the public storage path and read the icon files.

## Docker deployment

Keep this checkout beside `lyceum-uz.local`. Point `learn.whereismy.site` at the router's public IP and forward TCP ports 80 and 443 to the Docker host. On an existing stack, set `HTTP_PORT=8080` and `HTTPS_PORT=8443` in `lyceum-uz.local/.env` for the local development sites.

From the `lyceum-uz.local` directory, run the setup script and start the services:

```bash
./setup.sh
docker compose up -d --build hybrid-learning caddy
```

Startup creates the app's `hybrid_learning` database in the shared MySQL container, applies migrations, and builds frontend assets. Caddy redirects HTTP to HTTPS and obtains and renews the Let's Encrypt certificate for <https://learn.whereismy.site>. Nginx serves the application behind Caddy.

Run Artisan commands from the same directory:

```bash
docker compose exec --user www-data hybrid-learning php artisan admin:create
docker compose exec --user www-data hybrid-learning php artisan test
```

Docker-specific Laravel settings live in `lyceum-uz.local/env/hybrid-learning.env` and `lyceum-uz.local/compose.yaml`. See the Lyceum README for the full stack and certificate setup.

## Setup without Docker

```bash
composer install
cp .env.example .env
php artisan key:generate

# Create the database configured in .env (DB_DATABASE=hybrid_learning by default), then:
php artisan migrate
php artisan storage:link
php artisan db:seed          # 25 demo students (student@example.com / password) + MATH AI content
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
app/Http/Controllers/Admin/AdminAccountController.php
app/Http/Controllers/Admin/SubjectController.php
app/Http/Controllers/Student/SubjectController.php
app/Livewire/Student/                     subject catalog + account pages
app/Livewire/Admin/                       admin login, dashboard, students
app/Livewire/Admin/MathAi/                admin lessons editor and test results
app/Livewire/Student/MathAi/              lessons: topics, subtopics, НМТ topic test
app/Models/MathAi/                        MATH AI models (tables prefixed mathai_)
app/Support/MathAi/                       Markdown + LaTeX renderer, student progress
database/seeders/MathAiSeeder.php         loads database/seeders/data/mathai/curriculum.json
app/Livewire/Concerns/AttemptsLogin.php   shared, rate-limited login logic
app/Models/Admin.php                      administrator model (guard: admin)
resources/views/layouts/                  guest, app (students) and admin layouts
resources/views/livewire/                 component views
routes/web.php                            all routes
```
