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

| Part | Stack |
| --- | --- |
| Front (`front.misterbin`) | React 17, TypeScript, Create React App 4 (`react-scripts` 4.0.3), React Router 6, styled-components 5, mapbox-gl 2, axios |
| API (`api.misterbin`) | PHP 7.4/8.0, Symfony 5.3, Doctrine ORM + Migrations, API Platform 2.6, EasyAdmin 3, MySQL/MariaDB |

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
│   │   ├── SecurityController.php    /login, /logout (Symfony form login)
│   │   └── RegistrationController.php /register
│   ├── src/Entity/             Bin, City, User
│   ├── migrations/
│   └── .env                    Symfony default config (DATABASE_URL, APP_SECRET...)
└── front.misterbin/            React app
    ├── public/static/images/   images, favicon, logos
    └── src/
        ├── components/         Home, Bins, Map, Login, Navbar, Footer, Card...
        ├── stores/bin.ts       API calls
        ├── utils/request.ts    axios wrapper (prefixes REACT_APP_API_PATH)
        └── types/
```

## Environment variables

### Front (`front.misterbin/.env`, see `.env.example`)

| Variable | Description |
| --- | --- |
| `REACT_APP_API_PATH` | Base URL of the Symfony API, without a trailing slash (default `http://127.0.0.1:8000`) |
| `REACT_APP_ACCESS_TOKEN_MAPBOX` | Public Mapbox access token (`pk.…`). The map needs it to load. |

### API (`api.misterbin/.env`, override in `.env.local`)

| Variable | Description |
| --- | --- |
| `DATABASE_URL` | Doctrine connection string. The default is `mysql://root@127.0.0.1:3306/misterbin?serverVersion=mariadb-10.4.21` |
| `APP_SECRET` | Symfony secret |
| `CORS_ALLOW_ORIGIN` | Allowed origins regex (defaults to localhost / 127.0.0.1) |
| `MAILER_DSN` | Unused in practice (`smtp://localhost`) |

## Run locally

You need PHP 7.4 or 8.0 with Composer (and optionally the Symfony CLI), MySQL or MariaDB, **Node 16** and Yarn 1.

```bash
git clone https://github.com/YounesBessa/MisterBin.git
cd MisterBin
```

### API

```bash
cd api.misterbin
composer install
# put your own DATABASE_URL in .env.local if the default does not match your setup
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force   # see "Limitations": the migrations are incomplete
symfony server:start                              # or: php -S 127.0.0.1:8000 -t public
```

Then import the bins once by opening <http://127.0.0.1:8000/updateBin>.

### Front

```bash
cd front.misterbin
cp .env.example .env        # then fill in REACT_APP_ACCESS_TOKEN_MAPBOX
nvm use                     # Node 16 (see .nvmrc)
yarn install --frozen-lockfile
yarn start                  # http://localhost:3000
```

Use Yarn: `yarn.lock` is the up-to-date lockfile. `package-lock.json` is out of date and `npm ci` fails with it.

## Limitations and known issues

- **Node version:** the front uses Create React App 4 (webpack 4). It does not build or start on Node 17+. The `ERR_PACKAGE_PATH_NOT_EXPORTED` error comes from `postcss-safe-parser`. Use Node 16.
- **Admin access is not secured.** The "Admin" page of the front compares the typed code with a hard-coded value (`667`) in the browser and then redirects to the EasyAdmin dashboard. On the API side, the `access_control` rules in `config/packages/security.yaml` are commented out. The dashboard route is only "hidden" behind a long random-looking URL, and `/register` is open to anyone. `GET /updateBin` also writes to the database without any authentication. Do not deploy this as is.
- **Migrations are incomplete.** No migration creates the `bin` or `city` tables, and two migrations create the `user` table. Use `doctrine:schema:update --force` (as above) on a fresh database instead of `doctrine:migrations:migrate`.
- Two controllers declare the `/login` route (`LoginController` and `SecurityController`), and the `City` entity is not used.
- In `/updateBin`, the branch that removes bins that disappeared from the open-data feed can never run, because it only loops over records that come from the feed.
- Only Toulouse is supported. The map centre and the data source are hard-coded.
- The `/map` page shows nothing (no error message) if the API is unreachable.
- The project was built and tested in 2021. The Toulouse open-data endpoint used by `/updateBin` (`api/records/1.0`) may have changed since.
