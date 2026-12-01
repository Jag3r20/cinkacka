# Cinkačka

Jednoduchá self-hosted aplikace na vystavování faktur (inspirovaná Fakturoidem).
Laravel 13 + Livewire/Volt, PostgreSQL, běží jako Docker Compose stack.

## Funkce (MVP)

- Evidence klientů
- Vystavování faktur s položkami, DPH a automatickým číslováním (formát `RRRRCCCC`)
- Stavy faktur: koncept / vystavena / zaplacena / po splatnosti / zrušena
- Generování PDF faktury
- Nastavení údajů vlastní firmy (IČO, DIČ, bankovní účet, výchozí splatnost)
- Přehledový dashboard (nezaplacené faktury, po splatnosti, zaplaceno za měsíc)

Víceuživatelské: každý registrovaný uživatel má vlastní klienty, faktury a
firemní profil — data se navzájem nevidí.

## Spuštění na vlastním serveru (Docker Compose)

Předpoklad: nainstalovaný Docker a Docker Compose na serveru.

```bash
git clone https://github.com/Jag3r20/cinkacka.git
cd cinkacka
cp .env.example .env
```

V `.env` nastav:

- `APP_URL` — adresa, na které appka poběží (např. `http://192.168.1.50:8080`)
- `APP_PORT` — port, na kterém bude appka naslouchat (výchozí `8080`)
- `DB_PASSWORD` — heslo do databáze (vymysli si vlastní)
- `APP_KEY` — vygeneruje se v dalším kroku

Vygeneruj aplikační klíč (potřebné pro šifrování session apod.):

```bash
docker compose run --rm app php artisan key:generate --show
```

Vypsaný řetězec (`base64:...`) vlož do `.env` jako hodnotu `APP_KEY`.

Sestav a spusť stack:

```bash
docker compose up -d --build
```

Appka poběží na `http://<ip-serveru>:<APP_PORT>`. Při startu kontejneru se
automaticky spustí databázové migrace.

Vytvoř si účet přes `/register` a v menu „Moje firma“ vyplň fakturační
údaje — bez nich nejde vytvořit fakturu (potřebují se pro PDF a číslování).

## Import z Fakturoidu

Appka umí jednorázově stáhnout klienty a faktury (včetně položek) z Fakturoid
API a naimportovat je k lokálnímu účtu.

1. Ve Fakturoidu: **Nastavení → Uživatelský účet → OAuth 2** (nebo sekce pro
   vývojáře/API) si vygeneruj **Client ID** a **Client Secret** (OAuth 2,
   Client Credentials — žádná aplikace/redirect URL se nezakládá).
2. Zjisti **slug** účtu — je to část URL: `app.fakturoid.cz/<slug>/...`.
3. V `.env` nastav `FAKTUROID_USER_AGENT` — Fakturoid API vyžaduje
   identifikaci volajícího, formát `"Nazev appky (tvuj@email.cz)"`.
   Po úpravě `.env` kontejner restartuj (`docker compose up -d`).
4. Spusť import (hesla se nikam neukládají, platí jen pro tento běh):

   ```bash
   docker compose exec app php artisan fakturoid:import --slug=<slug>
   ```

   Chybějící Client ID/Secret nebo cílový účet appka interaktivně doptá.
   Užitečné volby:

   - `--user=<id-nebo-email>` — ke kterému lokálnímu účtu data přiřadit
     (když appka má víc uživatelů)
   - `--document-type=all` — importovat i proformy/dobropisy/daňové doklady
     (výchozí je jen běžné faktury, `regular`)
   - `--skip-clients` / `--skip-invoices` — přeskočit část importu

   Import je idempotentní — opakované spuštění existující záznamy jen
   aktualizuje (párování podle Fakturoid ID), takže se dá bezpečně spustit
   víckrát.

   Firemní profil (vlastní IČO, DIČ, účet...) se ze Fakturoidu automaticky
   nenačítá — to zůstává doplnit ručně v „Moje firma“.

## Aktualizace

```bash
git pull
docker compose up -d --build
```

Migrace proběhnou automaticky při startu kontejneru.

## Zálohování

Veškerá perzistentní data jsou v Docker volumes:

- `db_data` — databáze PostgreSQL
- `storage_data` — nahrané soubory (storage/app)

```bash
docker compose exec db pg_dump -U faktury faktury > backup.sql
```

## Vývoj

Lokální vývoj probíhá přes stejný `docker-compose.yml` (žádné PHP/Composer
není potřeba mít nainstalované na hostiteli). Pro změny v PHP závislostech:

```bash
docker run --rm -v "$(pwd)":/app -w /app composer:2 composer require <balíček>
docker compose up -d --build
```

Pro úpravy frontend assetů (Tailwind/Vite) stačí upravovat soubory v
`resources/` — při dalším buildu image se znovu zkompilují.

## Architektura

- `app/Models` — Eloquent modely (Client, Invoice, InvoiceItem, BusinessProfile)
- `app/Services/InvoiceNumberGenerator.php` — generování čísel faktur
- `app/Policies` — autorizace (uživatel vidí jen svá data)
- `resources/views/livewire` — Livewire/Volt komponenty (UI logika)
- `resources/views/pdf/invoice.blade.php` — šablona PDF faktury (dompdf)
- `docker/` — Dockerfile, nginx a supervisor konfigurace pro produkční image
