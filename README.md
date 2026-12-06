# MisterBin

MisterBin is a small web app that shows the glass recycling bins ("bennes à verre") of Toulouse on a map and lets you centre the map on your own position to find the nearest one.

It was built in late 2021 as a **group school project** ("Need For School 2.1"). The brief was to build a "web-based solution" that helps people find the nearest glass bin. The UI is in French.

![App Screenshot](https://i.imgur.com/ITVKENt.png)

## Team

- **[Younes BESSA](https://github.com/YounesBessa/)**
- **[Lucas BELLIER](https://github.com/ImJustLucas/)**
- **[Theo MAUDET](https://github.com/CesTheo)**
- **[Benjamin HERVE](https://github.com/GreaterDogFr)**

### My contributions (Younes Bessa)

From the git history, I worked on the **front-end UI** (`front.misterbin`):

- Initial React setup: TypeScript, styled-components, React Router (`/`, `/map`, `/login` routes).
- The home page (`components/Home`), including the responsive layout, the media queries, the decorative shapes and the rotating "écologie" badge.
- The reusable UI components: `Navbar`, `Footer`, `Card`, `FeaturedCard`, `Button`, `GreyButton`, `Image`, `Wave`.
- The visual design (Figma-based styling, fonts, colours) and the links from the home page cards to the map.

My teammates built the rest. Lucas wrote the Symfony API, the bin data import and the Mapbox map. Theo set up EasyAdmin and wrote the admin login page.

## Features

- **Home page** listing the supported cities. Toulouse is available. Paris and Lyon are marked "À venir" (coming soon).
- **Map page** (`/map`): a Mapbox map centred on Toulouse with one marker per glass bin. Each marker has a popup with the bin's address.
- **"Se Géolocaliser" button**: uses the browser Geolocation API to fly to your position and drop a marker there.
- **Data import** (API): `GET /updateBin` pulls the glass bins from the [Toulouse Métropole open data](https://data.toulouse-metropole.fr/) dataset `points-dapport-volontaire-dechets-et-moyens-techniques` (flux "Récup'verre") and stores them in MySQL.
- **Admin back-office** (API): an EasyAdmin CRUD to add, edit and delete bins.

## Tech stack

The project was upgraded in December 2026 from its 2021 stack (Symfony 5.3, React 17 on Create React App 4) to current, supported versions. The API routes, payloads and status codes did not change (see "Upgrade notes" below).

| Part | Stack |
| --- | --- |
| Front (`front.misterbin`) | Node 24 LTS, Vite 8, React 19, TypeScript 5.9, React Router 8, styled-components 6, mapbox-gl 3, axios 1, Vitest |
| API (`api.misterbin`) | PHP 8.4+, Symfony 8.2, Doctrine ORM 3 / DBAL 4 + Migrations, EasyAdmin 5, NelmioCorsBundle, MariaDB (tested with 11.8) or MySQL |

### Colour palette

| Colour | Hex |
| --- | --- |
| Light Green | ![#6edd8a](https://via.placeholder.com/10/6edd8a?text=+) `#6edd8a` |
| Dark Green | ![#008001](https://via.placeholder.com/10/008001?text=+) `#008001` |
| White | ![#ffffff](https://via.placeholder.com/10/ffffff?text=+) `#ffffff` |
| Grey | ![#808080](https://via.placeholder.com/10/808080?text=+) `#808080` |
| Black | ![#302225](https://via.placeholder.com/10/302225?text=+) `#302225` |

## Project structure

```
MisterBin/
├── api.misterbin/              Symfony API
│   ├── src/Controller/
│   │   ├── ApiVillesController.php   GET /getAllBin (all bins as JSON)
│   │   ├── BinController.php         GET /updateBin (import from Toulouse open data)
│   │   ├── Admin/                    EasyAdmin dashboard + Bin CRUD
│   │   ├── LoginController.php       GET /login (the page that answers /login)
│   │   ├── SecurityController.php    /login (login form authenticator), /logout
│   │   └── RegistrationController.php /register
│   ├── src/Entity/             Bin, City, User (Doctrine attributes)
│   ├── migrations/
│   └── .env                    Symfony default config (DATABASE_URL, APP_SECRET...)
└── front.misterbin/            React app (Vite)
    ├── index.html              Vite entry page
    ├── public/static/images/   images, favicon, logos
    └── src/
        ├── components/         Home, Bins, Map, Login, Navbar, Footer, Card...
        ├── stores/bin.ts       API calls
        ├── utils/request.ts    axios wrapper (prefixes VITE_API_PATH)
        └── types/
```

## Environment variables

### Front (`front.misterbin/.env`, see `.env.example`)

| Variable | Description |
| --- | --- |
| `VITE_API_PATH` | Base URL of the Symfony API, without a trailing slash (default `http://127.0.0.1:8000`) |
| `VITE_ACCESS_TOKEN_MAPBOX` | Public Mapbox access token (`pk.…`). The map needs it to load. |

Before the move to Vite these were called `REACT_APP_API_PATH` and `REACT_APP_ACCESS_TOKEN_MAPBOX`. Rename them in your own `.env`. Vite only exposes variables that start with `VITE_`, and it inlines them in the built JavaScript, so never put a secret in them.

### API (`api.misterbin/.env`, override in `.env.local`)

| Variable | Description |
| --- | --- |
| `DATABASE_URL` | Doctrine connection string. The default is `mysql://root@127.0.0.1:3306/misterbin?serverVersion=11.8.0-MariaDB&charset=utf8mb4`. Set `serverVersion` to your server (for example `10.11.2-MariaDB`, or `8.4.0` for MySQL). |
| `APP_SECRET` | Symfony secret. It is empty in `.env`: set a random value in `.env.local`. |
| `CORS_ALLOW_ORIGIN` | Allowed origins regex (defaults to localhost / 127.0.0.1, any port) |
| `DEFAULT_URI` | Base URL used to generate URLs from the CLI (default `http://localhost`) |

## Run locally

You need PHP 8.4 or later with Composer (and optionally the Symfony CLI), the `ctype`, `iconv`, `intl` and `pdo_mysql` extensions, MariaDB 10.6+ or MySQL 8+, and **Node 24** (see `front.misterbin/.nvmrc`; Node 22.22+ also works) with npm.

```bash
git clone https://github.com/YounesBessa/MisterBin.git
cd MisterBin
```

### API

```bash
cd api.misterbin
composer install
# put APP_SECRET and your own DATABASE_URL in .env.local
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
symfony server:start                              # or: php -S 127.0.0.1:8000 -t public
```

Then import the bins once by opening <http://127.0.0.1:8000/updateBin>.

### Front

```bash
cd front.misterbin
cp .env.example .env        # then fill in VITE_ACCESS_TOKEN_MAPBOX
nvm use                     # Node 24 (see .nvmrc)
npm ci
npm run dev                 # http://localhost:3000 (npm start does the same)
```

Other scripts: `npm run build` (type-check, then production build in `build/`), `npm run preview`, `npm run typecheck`, `npm test` (Vitest).

## Upgrade notes (2026)

- **API routes:** `debug:router` lists the same application routes as before (`/getAllBin`, `/updateBin`, `/login` twice, `/register`, `/logout`, the admin dashboard). Two changes:
  - API Platform was removed because no entity was exposed with it. Its generated, empty routes (`/api`, `/api/docs`, `/api/contexts/{shortName}`) now return 404.
  - EasyAdmin 5 uses readable admin URLs. The dashboard URL is the same, but it now redirects to `<dashboard>/bin` instead of `<dashboard>?crudAction=index&crudControllerFqcn=...`.
- **Payloads:** `/getAllBin` returns the same JSON as before, byte for byte (including the `"Name"` key and `lat`/`lon` as strings). `/updateBin` still returns `{"newBin": n}`.
- **Admin:** the Bin edit form now keeps 8 decimals for `lat`/`lon`. With the default number field (3 decimals), saving a bin rounded its coordinates.
- **Removed unused packages:** API Platform, SensioFrameworkExtraBundle, WebpackEncoreBundle (with the API's `package.json`, `webpack.config.js` and `assets/`), VerifyEmailBundle (with the unused `EmailVerifier`), Mailer, Notifier, WebLink, ExpressionLanguage, Process, the ProxyManager bridge and doctrine/annotations. The unused `ConferenceCrudController` and two unused maker templates were deleted too.
- **Migrations:** a fresh database can now be built with `doctrine:migrations:migrate`. `Version20211118000000` creates the `bin` and `city` tables (with `IF NOT EXISTS`), the duplicate `user` migration uses `IF NOT EXISTS`, and `Version20261206180012` moves `user.roles` to a JSON column (Doctrine DBAL 4). A database that was created with `doctrine:schema:update` (as the old README said) has no migration history: mark the five 2021 migrations as done with `php bin/console doctrine:migrations:version --add` (one class name each, for example `'DoctrineMigrations\Version20211118081659'`), then run `doctrine:migrations:migrate`.
- **Front:** Create React App was replaced by Vite. `yarn.lock` and the old `package-lock.json` were replaced by a new `package-lock.json`: use npm.

## Limitations and known issues

- **Admin access is not secured.** The "Admin" page of the front compares the typed code with a hard-coded value (`667`) in the browser and then redirects to the EasyAdmin dashboard. On the API side, the `access_control` rules in `config/packages/security.yaml` are commented out. The dashboard route is only "hidden" behind a long random-looking URL, and `/register` is open to anyone. `GET /updateBin` also writes to the database without any authentication. Do not deploy this as is.
- **Login form:** two controllers declare the `/login` route. `LoginController` (route `login`) answers `GET /login`, so the form that the authenticator expects (`security/login.html.twig`, with `email`, `password` and a CSRF token) is never shown. A successful login would also end with the maker's "TODO: provide a valid redirect" exception. This behaviour was kept as it was.
- The `City` entity is not used.
- In `/updateBin`, the branch that removes bins that disappeared from the open-data feed can never run, because it only loops over records that come from the feed.
- Only Toulouse is supported. The map centre and the data source are hard-coded.
- The `/map` page shows nothing (no error message) if the API is unreachable.
