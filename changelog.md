# Changelog

## 2026-12-14

- Úkoly po termínu jsou v seznamu, kanbanu i náhledu vizuálně odlišené (červený štítek "Overdue" a zvýrazněný termín).
- Přechod z npm na pnpm (`pnpm-lock.yaml`, `engines`/`packageManager` v `package.json`, Docker Compose `vite` služba).
- Databáze v Dockeru běží jako samostatná PostgreSQL služba (`db`) s volume a healthcheckem, místo sdíleného SQLite souboru v app kontejneru.
- Vlastní Inertia stránka pro 403/404/419/429/500/503 v produkčním prostředí, aby se neleakoval stack trace (`bootstrap/app.php`, `resources/js/pages/Error.vue`).

## 2026-12-13

- Počáteční Laravel 13 projekt s Inertia (Vue 3), Fortify autentizací a SQLite.
- Přihlášení, registrace, zapomenuté heslo a reset hesla ze starter kitu.
- Model Todo s atributy `user_id`, `priority`, `due_date`, `title`, `body` a `completed`, včetně stránek pro založení, úpravu a smazání úkolu.
- Základní Docker Compose: PHP aplikace, Vite a Mailpit. Databáze je soubor SQLite.
