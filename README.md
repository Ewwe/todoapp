# Todo

Laravel 13, Inertia, Vue 3 a SQLite. Autentizaci řeší Laravel Fortify: přihlášení, registrace, zapomenuté heslo a reset hesla.

## Lokálně

Potřebuješ PHP 8.3+ a Node.js 22.18+ (nebo 24.11+).

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
composer run dev
```

Aplikace běží na http://localhost:8000.

Po seedu je účet `test@example.com` / `password`.

Ověřovací a resetovací e-maily jdou v lokálním `.env` do logu (`MAIL_MAILER=log`).

## Docker

```bash
docker compose up --build
```

- aplikace: http://localhost:8000
- Vite: http://localhost:5173
- Mailpit (reset hesla): http://localhost:8025

Databáze je `database/database.sqlite`. Žádný databázový kontejner není potřeba.

## Todo

Úkol patří přihlášenému uživateli a má atributy `user_id`, `priority` (`low`, `medium`, `high`), `due_date`, `title`, `body` a `completed`.
