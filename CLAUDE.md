# Hybrid Learning Platform — notes for AI assistants

- Laravel 13, Livewire 4 (class-based full-page components in `app/Livewire`, views in `resources/views/livewire`),
  Tailwind CSS 4 via Vite. Layouts are referenced as `layouts::guest`, `layouts::app`, `layouts::admin`.
- Students are the `users` table / `App\Models\User` / `web` guard.
  Administrators are the `admins` table / `App\Models\Admin` / `admin` guard.
- Create the first admin account with `php artisan admin:create`. Web account management requires the `admin` guard.
- Production database is MySQL; tests use in-memory SQLite. Keep queries portable.
- Run `php artisan test` and `vendor/bin/pint` before committing.
- MATH AI (student `/lessons`, admin `/admin/lessons`, `/admin/results`) lives in `App\*\MathAi` namespaces and
  `mathai_*` tables; content comes from `database/seeders/data/mathai/curriculum.json` via `MathAiSeeder`.
  Don't change the subjects/learning plans/skills tables for it.
