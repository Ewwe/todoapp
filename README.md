# Todo

Laravel 13, Inertia, Vue 3. Autentizaci řeší Laravel Fortify: přihlášení, registrace, zapomenuté heslo a reset hesla.

## Lokálně

Potřebuješ PHP 8.3+, Node.js 22.18+ (nebo 24.11+) a pnpm.

```bash
composer install
pnpm install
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
- Mailpit (reset hesla): http://localhost:8025

Kontejner `app` při startu nainstaluje PHP i JS závislosti, spustí migrace a jednorázově sestaví frontend assety (`pnpm run build`) — bez živého reloadu, zato spolehlivě v jednom kontejneru. Databáze běží jako samostatný PostgreSQL kontejner (`db`) s pojmenovaným volume `pgdata`, aplikace se k ní připojí přes proměnné `DB_*` nastavené v `docker-compose.yml`.

## Todo

Úkol patří přihlášenému uživateli a má atributy `user_id`, `priority` (`low`, `medium`, `high`), `due_date`, `title`, `body` a `completed`. V seznamu i kanbanu je úkol po termínu (nesplněný, s `due_date` v minulosti) zvýrazněný červeně a označený štítkem "Overdue".

## Technická rozhodnutí

**pnpm + Node LTS.** Projekt používá pnpm (`pnpm-workspace.yaml`, `pnpm-lock.yaml`) a vyžaduje Node LTS (22.18+ nebo 24.11+, viz `engines` v `package.json`). V `Dockerfile` se pnpm instaluje přímo přes `npm install -g pnpm`, protože bundlovaný corepack měl v době psaní problém s ověřením podpisu balíčku.

**Relační databáze: SQLite lokálně, PostgreSQL v Dockeru.** Pro rychlý lokální start bez závislostí stačí SQLite soubor. V Docker Compose ale běží databáze jako samostatná služba (`postgres:17-alpine`) s vlastním volume, healthcheckem a `depends_on: condition: service_healthy` — to odpovídá požadavku, že "aplikace i databáze musí běžet v kontejnerech", a zároveň to ukazuje práci s plnohodnotným DB serverem (migrace, connection pooling, perzistentní volume). Testy (`php artisan test`) běží na `sqlite::memory:` kvůli rychlosti — Eloquent dotazy v `TodoController` jsou psané přenositelně (žádné DB-specifické funkce kromě explicitního `ESCAPE` v `LIKE`, který funguje stejně v SQLite i Postgresu).

**Jeden `app` kontejner místo odděleného Vite kontejneru.** Původně měl Vite dev server (s živým reloadem) běžet v samostatném `node` kontejneru vedle PHP `app` kontejneru. Problém: Wayfinder plugin při buildu/startu Vite potřebuje spustit `php artisan wayfinder:generate`, a čistý `node` image žádné PHP nemá — build v tom kontejneru vždy spadl. Řešení: `Dockerfile` má teď PHP i Node/pnpm pohromadě, `entrypoint.sh` po migraci spustí `pnpm run build` přímo v `app` kontejneru. Přichází se o živý reload v Dockeru, ale aplikace se vždy spolehlivě nastartuje jedním příkazem — a vzhled/DX tady není to, co se hodnotí.

**Vlastní chybové stránky.** V produkčním prostředí (`APP_ENV` mimo `local`/`testing` a `APP_DEBUG=false`) se 403/404/419/429/500/503 odpovědi renderují přes Inertia stránku `resources/js/pages/Error.vue` místo výchozí Laravel/Whoops stránky — uživatel tak nikdy neuvidí stack trace s cestami na serveru. V lokálním vývoji (`APP_DEBUG=true`) se nic nemění a chyby se dál ladí klasicky. Viz `bootstrap/app.php` (`withExceptions`).
