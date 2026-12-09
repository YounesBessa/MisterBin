# MisterBin

A web map of Toulouse's glass recycling bins ("bennes à verre"), built from the city's open data, that finds the bin nearest to you in one click.

**Live demo:** https://misterbin.demo.younesbessa.com (admin: https://misterbin-api.demo.younesbessa.com/login, demo account in “Run it locally”, data resets nightly)

![Map of the glass bins with the nearest bin popup](docs/screenshots/main.png)

> School project (Need For School 2.1, NFactory, 2021), team of 4. My role: front-end UI (React setup, home page, reusable components, visual design). Reworked in 2026.

## Features

- **Map of ~1,900 glass bins** across Toulouse Métropole, grouped into clusters when zoomed out; click a bin to see its address.
- **"Trouver la benne la plus proche"**: uses your location to show the nearest bin and its distance.
- **Open-data sync**: one button (or a CLI command) updates the bins from the Toulouse Métropole open data: new bins are added, moved ones updated, removed ones deleted.
- **Admin back office** to add, edit or delete bins, behind a login with throttling, "remember me" and a password reset by e-mail.
- Works without any API key (OpenStreetMap-based tiles), and shows clear loading and error states with a retry button.

<p>
  <img src="docs/screenshots/home.png" alt="Home page" width="49%">
  <img src="docs/screenshots/admin.png" alt="Admin: list of bins" width="49%">
</p>
<p><img src="docs/screenshots/map-mobile.png" alt="Map on a phone" width="260"></p>

## Tech stack

**PHP 8.4 · Symfony 7.4 LTS · EasyAdmin 5 · Doctrine · MariaDB · React 19 · TypeScript · Vite · MapLibre GL · Docker**

## Run it locally

```bash
cp .env.example .env    # then set APP_SECRET, DB_PASSWORD and DB_ROOT_PASSWORD
docker compose -f compose.demo.yaml up -d --build
```

- Map: <http://localhost:4271>
- Admin: <http://localhost:4270/login>, demo account **demo@example.com / demo-password**

The demo starts with a bundled snapshot of the open data (no network needed). `php bin/console app:demo:reset` wipes and reseeds it (run it nightly from cron: `docker compose -f compose.demo.yaml exec -T api php bin/console app:demo:reset`).

<details><summary>Without Docker (development)</summary>

API (PHP 8.4 with `intl` and `pdo_mysql`, Composer, MariaDB 10.6+ or MySQL 8+):

```bash
cd api.misterbin
composer install
# put APP_SECRET and your DATABASE_URL in .env.local
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console app:create-admin you@example.com   # asks the password (12+ characters)
php bin/console app:update-bins                    # live open data (or --source=data/toulouse-verre.json)
php -S 127.0.0.1:8000 -t public
php bin/phpunit                                     # functional tests, on SQLite
```

Front (Node 26):

```bash
cd front.misterbin
cp .env.example .env
npm ci
npm run dev        # http://localhost:3000
npm test           # Vitest
```

</details>

## How it works

```
Toulouse Métropole open data ──(app:update-bins / admin button)──► Symfony API ──► MariaDB
                                                                     │  GET /getAllBin (JSON, CORS)
React + MapLibre front (static site) ◄───────────────────────────────┘
```

The Symfony API stores the bins and serves them as JSON on `GET /getAllBin`. The import diffs the open-data feed by its stable id (`id_cav`): it creates, updates and deletes imported bins, never touches bins added by hand in the admin, and refuses an empty feed instead of wiping the map. The React front loads the bins once and draws them with MapLibre GL on OpenFreeMap vector tiles; the nearest bin is computed in the browser. The EasyAdmin back office (`/admin`) needs `ROLE_ADMIN`; its import button is a POST form with a CSRF token.

<details><summary>Project structure</summary>

```
MisterBin/
├── compose.demo.yaml            MariaDB + API + front, one command
├── .env.example                 settings for the demo compose file
├── api.misterbin/               Symfony API + admin
│   ├── Dockerfile, docker/      PHP 8.4 + Apache image (runs migrations, seeds the demo)
│   ├── data/toulouse-verre.json bundled open-data snapshot (Licence Ouverte)
│   ├── src/Controller/          /getAllBin, /updateBin, /login, /reset-password, Admin/ (EasyAdmin)
│   ├── src/Command/             app:create-admin, app:update-bins, app:demo:reset
│   ├── src/Service/BinImporter  open-data sync
│   ├── src/Security/            login authenticator, password reset tokens
│   ├── src/Entity/              Bin, User
│   ├── templates/               login / reset pages, reset e-mail, admin import button
│   ├── migrations/
│   └── tests/                   PHPUnit (WebTestCase on SQLite)
├── front.misterbin/             React app (Vite)
│   ├── Dockerfile, docker/      static build served by nginx
│   └── src/
│       ├── components/          Home, Bins (map page), Map, Login, Navbar, Footer...
│       ├── config.ts            city, map centre / zoom / style from the env
│       └── utils/geo.ts         distance and nearest bin
└── docs/screenshots/
```

</details>

<details><summary>Configuration</summary>

Demo (`.env` next to `compose.demo.yaml`, see `.env.example`):

| Variable | Description |
| --- | --- |
| `APP_SECRET`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Required secrets (random values) |
| `APP_DEMO` | `1` (default): e-mails disabled, demo credentials on the login page, `app:demo:reset` allowed |
| `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD` | Demo admin created by `app:demo:reset` |
| `API_URL`, `FRONT_URL`, `API_PORT`, `FRONT_PORT` | Public URLs and ports (default 4270 / 4271) |
| `BINS_SOURCE_URL` | Source of the admin sync button (default: the bundled snapshot) |
| `CITY_NAME`, `MAP_CENTER`, `MAP_ZOOM` | Front build: city label and initial map view |
| `MAILER_DSN` | Password reset e-mails outside demo mode |

API (`api.misterbin/.env`, override in `.env.local` or real env vars):

| Variable | Description |
| --- | --- |
| `DATABASE_URL` | Doctrine connection string (MariaDB/MySQL) |
| `APP_SECRET` | Symfony secret (empty in `.env`, set it in `.env.local`) |
| `BINS_SOURCE_URL` | Opendatasoft URL or local JSON file to import from. Default: Toulouse Métropole, glass bins (`type_flux = verre`). Any Opendatasoft dataset with the same field names works |
| `CORS_ALLOW_ORIGIN` | Origins allowed to call `GET /getAllBin` (regex, default localhost) |
| `FRONT_URL` | Front URL, for the "Voir la carte" link of the admin |
| `APP_DEMO`, `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD` | Demo mode (see above) |
| `MAILER_DSN`, `MAILER_FROM` | Password reset e-mails (`null://null` sends nothing) |
| `TRUSTED_PROXIES` | Reverse proxies whose `X-Forwarded-*` headers are trusted (login throttling is per IP) |
| `DEFAULT_URI` | Base URL for URLs generated from the CLI |

Front (`front.misterbin/.env`, inlined at build time, all optional):

| Variable | Description |
| --- | --- |
| `VITE_API_PATH` | API base URL (default `http://127.0.0.1:8000`) |
| `VITE_ADMIN_URL` | Admin login page (default `${VITE_API_PATH}/login`) |
| `VITE_CITY_NAME` | City shown in the UI (default `Toulouse`) |
| `VITE_MAP_CENTER`, `VITE_MAP_ZOOM` | Initial view, `lon,lat` and zoom (default `1.4442,43.6045`, `11`) |
| `VITE_MAP_STYLE_URL` | MapLibre style (default OpenFreeMap "positron", no token) |

</details>

## Notes

- The bins come from Toulouse Métropole's open data ([dataset](https://data.toulouse-metropole.fr/explore/dataset/points-dapport-volontaire-dechets-et-moyens-techniques/), Licence Ouverte 2.0); their accuracy and freshness depend on the city.
- Another city works by changing `BINS_SOURCE_URL` and the map centre, as long as its dataset uses the same Opendatasoft field names; other formats need a small change in `BinImporter`.
- Map tiles come from the free OpenFreeMap service (OpenStreetMap data); a self-hosted or paid style can be set with `VITE_MAP_STYLE_URL`.

## Team & credits

- **[Younes Bessa](https://github.com/YounesBessa/)**: front-end UI (React/TypeScript setup, routing, home page and responsive layout, Navbar/Footer/Card/Button components, visual design)
- **[Lucas Bellier](https://github.com/ImJustLucas/)**: Symfony API, open-data import, first map
- **[Théo Maudet](https://github.com/CesTheo)**: EasyAdmin setup, admin login
- **[Benjamin Hervé](https://github.com/GreaterDogFr)**

Original team repository: [ImJustLucas/MisterBin](https://github.com/ImJustLucas/MisterBin). In 2026 the project was upgraded (Symfony 7.4 LTS, React 19 + Vite, MapLibre instead of Mapbox), secured (admin role, CSRF, login throttling, password reset), given a working open-data sync, tests and a Docker demo. Data: Toulouse Métropole. Map: OpenFreeMap, © OpenMapTiles, © OpenStreetMap contributors.
