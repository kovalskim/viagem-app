Mapa parcel – okres Jičín
=================================

Webová aplikace zobrazující parcely vybraných katastrálních území okresu Jičín na mapě (Mapy.com). Data o parcelách se synchronizují z INSPIRE CPX WFS služby ČÚZK a ukládají do PostgreSQL/PostGIS.

Požadavky
---------
- **Docker** a **Docker Compose**
- **Node.js 18+** (pro build frontendových assetů přes Vite) — je potřeba nainstalovaný
  přímo na hostitelském stroji, v Docker kontejneru s PHP Node běžet nemusí
- **API klíč pro Mapy.com** — zdarma na https://developer.mapy.com

Technologie
-----------
- **Backend:** PHP 8.4, Nette 3.3, Nextras ORM/Dbal
- **Databáze:** PostgreSQL + PostGIS (`postgis/postgis:19-3.7`)
- **Frontend:** Vite, MapLibre GL JS
- **Zdroj dat:** ČÚZK INSPIRE CPX WFS (`GetSpatialDataSet` stored query) a
  registr číselníků ČÚZK (`services.cuzk.gov.cz/registry/codelist`)
- **Statická analýza:** PHPStan level 8

Instalace
---------
1. **Zkopírovat konfigurační šablony a dopsat potřebné hodnoty:**

   ```bash
   cp .docker/.env.sample .docker/.env
   cp config/local.neon.sample config/local.neon
   ```

   V `config/local.neon` doplnit Mapy.com API klíč (`parameters.mapy.apiKey`).
   Přihlašovací údaje k databázi v `local.neon` musí odpovídat hodnotám v `.docker/.env`
   (výchozí hodnoty v šablonách jsou již vzájemně konzistentní, stačí jen doplnit API klíč).

2. **Spustit kontejnery:**

   ```bash
   docker compose -f .docker/docker-compose.yml up -d --build
   ```

   Aplikace (Apache) poběží na `http://localhost:80`, PostgreSQL na portu `5432`.

3. **Nainstalovat PHP závislosti:**

   ```bash
   docker compose -f .docker/docker-compose.yml exec app composer install
   ```

4. **Vytvořit databázové schéma a naplnit počáteční data (katastrální území):**

   ```bash
   docker compose -f .docker/docker-compose.yml exec -T postgres psql -U viagem -d viagem < sql/db.sql
   docker compose -f .docker/docker-compose.yml exec -T postgres psql -U viagem -d viagem < sql/data.sql
   ```

5. **Nainstalovat a zbuildit frontend (na hostitelském stroji, ne v kontejneru):**

   ```bash
   npm install
   npm run build
   ```

Synchronizace dat z ČÚZK
-------------------------

Po instalaci je potřeba stáhnout reálná data — nic se nestahuje automaticky za běhu
aplikace, je to samostatný CLI krok.

1. **Číselníky** (druh pozemku / způsob využití — český překlad kódů z WFS):

   ```bash
   docker compose -f .docker/docker-compose.yml exec app php bin/sync-cuzk-codelists.php
   ```

2. **Parcely** pro všechna katastrální území v databázi (viz `sql/data.sql`):

   ```bash
   docker compose -f .docker/docker-compose.yml exec app php bin/sync-cadastral-parcels.php
   ```

   Lze spustit i jen pro konkrétní katastrální území (podle `code` v `cadastral_zoning`):

   ```bash
   docker compose -f .docker/docker-compose.yml exec app php bin/sync-cadastral-parcels.php 659541 740217
   ```

   U větších katastrálních území (desítky tisíc parcel) sync trvá řádově minuty —
   skript průběžně vypisuje postup stahování i ukládání.

Pro přidání dalšího katastrálního území stačí přidat řádek do `cadastral_zoning`
(`code`, `label`, `administrative_unit` — viz `sql/data.sql`) a spustit sync pro jeho kód.

Statická analýza
----------------

```bash
docker compose -f .docker/docker-compose.yml exec app vendor/bin/phpstan analyse app bin --level 8
```

Poznámky z vývoje
------------------
**Rozhodnutí:**
- Parcely jednoho k.ú. se stahují přes stored query `GetSpatialDataSet` +
  `zipped=true`, ne ručním bbox dotazem. Sice se tím stáhnou i nepotřebné typy prvků
  (hranice, budovy, geodetické body...), ale má to přesný rozsah (žádný přesah přes
  hranici k.ú.) a menší objem díky kompresi.
- České popisky druhu pozemku/využití nejsou ruční tabulka v kódu, ale synchronizují
  se z JSON exportu ČÚZK registru do vlastní DB tabulky — čtení parcel pak nezávisí
  na externím volání při každém requestu.

**Co mě překvapilo:**
- `GetSpatialDataSet` vrací kompletní dataset k.ú. (parcely + hranice + věcná
  břemena + geodetické body + budovy), ne jen parcely — i pro malé k.ú. to bylo
  řádově stovky MB nekomprimovaně.

**Co by šlo udělat lépe:**
- Načítání všech parcel najednou přes jeden `/api/parcels` request nebude škálovat
  s přibývajícími katastrálními územími — bude potřeba dotazování podle
  viewportu.
- Žádná inkrementální synchronizace — stored query `GetChangedZonings` existuje
  a šlo by ji využít, teď se vždy dělá plný re-sync celého k.ú.
- Žádný scheduler — sync se spouští čistě ručně přes CLI, bez cronu.
