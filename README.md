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
- **Data import** (API): pulls the glass bins from the [Toulouse Métropole open data](https://data.toulouse-metropole.fr/) dataset `points-dapport-volontaire-dechets-et-moyens-techniques` (flux "Récup'verre") and stores them in MySQL. Run it with `php bin/console app:update-bins` or with the "Importer les bennes" button of the admin (`POST /updateBin`, admins only).
- **Admin back-office** (API, `/admin`): an EasyAdmin CRUD to add, edit and delete bins, behind a login form (`/login`) and the `ROLE_ADMIN` role. Admins are created with `php bin/console app:create-admin <email>`.

## Tech stack

The project was upgraded in December 2026 from its 2021 stack (Symfony 5.3, React 17 on Create React App 4) to current, supported versions. The API now runs on the Symfony 7.4 LTS line. `/getAllBin` did not change; the admin routes were secured (see "Security" and "Upgrade notes" below).

| Part | Stack |
| --- | --- |
| Front (`front.misterbin`) | Node 24 LTS, Vite 8, React 19, TypeScript 5.9, React Router 8, styled-components 6, mapbox-gl 3, axios 1, Vitest |
| API (`api.misterbin`) | PHP 8.4+, Symfony 7.4 LTS, Doctrine ORM 3 / DBAL 4 + Migrations (DoctrineBundle 3, MigrationsBundle 4), EasyAdmin 5, NelmioCorsBundle, PHPUnit 13, MariaDB (tested with 11.8) or MySQL |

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
│   │   ├── ApiVillesController.php   GET /getAllBin (all bins as JSON, public, CORS)
│   │   ├── BinController.php         POST /updateBin (import, ROLE_ADMIN + CSRF)
│   │   ├── Admin/                    EasyAdmin dashboard (/admin) + Bin CRUD, ROLE_ADMIN
│   │   └── SecurityController.php    /login (admin login form), /logout
│   ├── src/Command/            app:create-admin, app:update-bins
│   ├── src/Security/           UsersAuthenticator (login form, redirects to /admin)
│   ├── src/Service/            BinImporter (Toulouse open data import)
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
| `VITE_ADMIN_URL` | Optional. Admin login page the "Admin" page links to. Defaults to `${VITE_API_PATH}/login`. |

Before the move to Vite these were called `REACT_APP_API_PATH` and `REACT_APP_ACCESS_TOKEN_MAPBOX`. Rename them in your own `.env`. Vite only exposes variables that start with `VITE_`, and it inlines them in the built JavaScript, so never put a secret in them.

### API (`api.misterbin/.env`, override in `.env.local`)

| Variable | Description |
| --- | --- |
| `DATABASE_URL` | Doctrine connection string. The default is `mysql://root@127.0.0.1:3306/misterbin?serverVersion=11.8.0-MariaDB&charset=utf8mb4`. Set `serverVersion` to your server (for example `10.11.2-MariaDB`, or `8.4.0` for MySQL). |
| `APP_SECRET` | Symfony secret. It is empty in `.env`: set a random value in `.env.local`. |
| `CORS_ALLOW_ORIGIN` | Origins allowed to call `GET /getAllBin` (regex, defaults to localhost / 127.0.0.1, any port). No other route sends CORS headers. |
| `FRONT_URL` | URL of the React front, for the "Mister Bin" link of the admin menu (default `http://localhost:3000`) |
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
php bin/console app:create-admin you@example.com  # asks the password (12+ characters)
php bin/console app:update-bins                    # imports the bins from the open data
symfony server:start                              # or: php -S 127.0.0.1:8000 -t public
```

The admin is at <http://127.0.0.1:8000/admin> (it redirects to <http://127.0.0.1:8000/login>). `app:create-admin` on an existing email gives it `ROLE_ADMIN`; add `--reset-password` to also change its password.

### Front

```bash
cd front.misterbin
cp .env.example .env        # then fill in VITE_ACCESS_TOKEN_MAPBOX
nvm use                     # Node 24 (see .nvmrc)
npm ci
npm run dev                 # http://localhost:3000 (npm start does the same)
```

Other scripts: `npm run build` (type-check, then production build in `build/`), `npm run preview`, `npm run typecheck`, `npm test` (Vitest).

## Security

Until December 2026 the admin area was only hidden, not protected (see the git history). These changes keep the app's purpose and UX and put the protection on the server:

- **Admin area requires `ROLE_ADMIN`.** The EasyAdmin dashboard moved from a long "secret" URL to `/admin`. It is protected twice: `access_control` in `config/packages/security.yaml` (`^/admin` → `ROLE_ADMIN`) and `#[IsGranted('ROLE_ADMIN')]` on `DashboardController` and `BinCrudController`. A visitor who is not logged in is redirected to `/login`; a logged-in user without `ROLE_ADMIN` gets a 403.
- **One login page.** The duplicate `LoginController` (`GET /login` with a form the authenticator never read) was deleted. `/login` (`SecurityController`, route `app_login`) renders the EasyAdmin login page with the fields that `UsersAuthenticator` expects (`email`, `password`, CSRF token `authenticate`). After a successful login the authenticator redirects to the page the user asked for, or to the dashboard (it used to throw the maker's "TODO: provide a valid redirect" exception). `/logout` goes back to `/login`.
- **Admins are created on the command line.** `php bin/console app:create-admin <email>` creates the account with `ROLE_ADMIN`, or promotes an existing user. The password is asked twice with a hidden prompt (12 characters minimum), so it never appears in the shell history.
- **No public registration.** `/register` (`RegistrationController`, its form type and template) was removed: anyone could create an account there. `app:create-admin` replaces it.
- **The open-data import is admin-only.** `GET /updateBin` wrote to the database for anyone. It is now `POST /updateBin`, allowed to `ROLE_ADMIN` only (`access_control` + `#[IsGranted]`) and needs a valid CSRF token (`update-bin`, 403 otherwise). The admin's bin list has an "Importer les bennes (open data)" button that sends this form and shows the result. A client that sends `Accept: application/json` still gets `{"newBin": n}`. The same import runs from the CLI with `php bin/console app:update-bins`. `GET /updateBin` now returns 405.
- **No client-side admin code.** The front's "Admin" page used to compare the typed code with `667` in the browser and then open the secret dashboard URL. That code check and the URL were removed. The page now shows a link to the API's login page (`VITE_ADMIN_URL`, or `${VITE_API_PATH}/login` by default). The URL is not a secret: the login is the protection.
- **CORS only where the front needs it.** NelmioCorsBundle used to send CORS headers for every path and method. Only `GET /getAllBin` (and its preflight) is now allowed cross-origin, for `CORS_ALLOW_ORIGIN`. The admin and the login form are same-origin only.

## Upgrade notes (2026)

### Symfony 7.4 LTS (December 2026)

The API first moved to Symfony 8.2, then to the **Symfony 7.4 LTS** line (`extra.symfony.require: "7.4.*"`, bug fixes until November 2028 and security fixes until November 2029), which suits a project that is rarely touched. The other packages stayed on their newest versions, which all support Symfony 7.4: Doctrine ORM 3.8, DBAL 4.6, DoctrineBundle 3.4, DoctrineMigrationsBundle 4.0, EasyAdmin 5.10, NelmioCorsBundle 2.6, MonologBundle 4.1, MakerBundle 1.68 and PHPUnit 13.5.

**PHP 8.4 is still required.** Symfony 7.4 itself runs on PHP 8.2, but DoctrineBundle 3, DoctrineMigrationsBundle 4, doctrine/data-fixtures 2.3, symfony/ux-twig-component 3 (used by EasyAdmin 5) and PHPUnit 13 all require PHP 8.4. Supporting PHP 8.2 would mean going back to the previous majors (DoctrineBundle 2, MigrationsBundle 3, UX Twig Component 2, PHPUnit 11), so the API keeps `"php": ">=8.4"`.

The Flex recipes were moved back to their 7.4 versions (`composer recipes:update`): the `# yaml-language-server: $schema=...` comments that point to the 8.x-only `config/schema.json` were removed, the security route loader is `security.route_loader.logout` again, and the 7.4 `property_info.yaml` and web profiler settings were added. The 7.4 form recipe's `csrf.yaml` (stateless CSRF) was not kept: the login and import forms keep session-based CSRF tokens. `config/reference.php` and `config/schema.json` are still generated in debug mode and stay ignored by git. `User` has an empty `eraseCredentials()` again, because `UserInterface` still declares it in 7.4 (it was removed in 8.0).

### Symfony 8.2 / React 19 (December 2026)


- **API routes:** at the time of this upgrade, `debug:router` listed the same application routes as before (`/getAllBin`, `/updateBin`, `/login` twice, `/register`, `/logout`, the admin dashboard); the "Security" changes above then changed `/updateBin`, `/login`, `/register` and the dashboard URL. Two changes:
  - API Platform was removed because no entity was exposed with it. Its generated, empty routes (`/api`, `/api/docs`, `/api/contexts/{shortName}`) now return 404.
  - EasyAdmin 5 uses readable admin URLs. The dashboard URL is the same, but it now redirects to `<dashboard>/bin` instead of `<dashboard>?crudAction=index&crudControllerFqcn=...`.
- **Payloads:** `/getAllBin` returns the same JSON as before, byte for byte (including the `"Name"` key and `lat`/`lon` as strings). `/updateBin` returns `{"newBin": n}` to JSON clients (it is now `POST`, admin-only, see "Security").
- **Admin:** the Bin edit form now keeps 8 decimals for `lat`/`lon`. With the default number field (3 decimals), saving a bin rounded its coordinates.
- **Removed unused packages:** API Platform, SensioFrameworkExtraBundle, WebpackEncoreBundle (with the API's `package.json`, `webpack.config.js` and `assets/`), VerifyEmailBundle (with the unused `EmailVerifier`), Mailer, Notifier, WebLink, ExpressionLanguage, Process, the ProxyManager bridge and doctrine/annotations. The unused `ConferenceCrudController` and two unused maker templates were deleted too.
- **Migrations:** a fresh database can now be built with `doctrine:migrations:migrate`. `Version20211118000000` creates the `bin` and `city` tables (with `IF NOT EXISTS`), the duplicate `user` migration uses `IF NOT EXISTS`, and `Version20261206180012` moves `user.roles` to a JSON column (Doctrine DBAL 4). A database that was created with `doctrine:schema:update` (as the old README said) has no migration history: mark the five 2021 migrations as done with `php bin/console doctrine:migrations:version --add` (one class name each, for example `'DoctrineMigrations\Version20211118081659'`), then run `doctrine:migrations:migrate`.
- **Front:** Create React App was replaced by Vite. `yarn.lock` and the old `package-lock.json` were replaced by a new `package-lock.json`: use npm.

## Limitations and known issues

- **Before a real deployment:** the login form has no rate limiting (`login_throttling` needs `symfony/rate-limiter`), there is no "remember me" or password reset (use `app:create-admin <email> --reset-password`), and the API must be served over HTTPS so that the session cookie and the password are not sent in clear text.
- The `City` entity is not used.
- In `/updateBin`, the branch that removes bins that disappeared from the open-data feed can never run, because it only loops over records that come from the feed.
- Only Toulouse is supported. The map centre and the data source are hard-coded.
- The `/map` page shows nothing (no error message) if the API is unreachable.
