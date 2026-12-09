# MisterBin front

React 19 + TypeScript single-page app, built with [Vite](https://vite.dev/). See the [main README](../README.md) for the whole project.

## Setup

```bash
nvm use            # Node 26 (see .nvmrc)
cp .env.example .env
npm ci
```

Every variable is optional (defaults: local API, Toulouse, OpenFreeMap tiles — no token needed):

| Variable | Description |
| --- | --- |
| `VITE_API_PATH` | Base URL of the Symfony API, without a trailing slash (default `http://127.0.0.1:8000`) |
| `VITE_ADMIN_URL` | Admin login page of the API that the `/login` page links to (default `${VITE_API_PATH}/login`) |
| `VITE_CITY_NAME` | City shown in the UI (default `Toulouse`) |
| `VITE_MAP_CENTER` / `VITE_MAP_ZOOM` | Initial map view, `lon,lat` and zoom (default `1.4442,43.6045` / `11`) |
| `VITE_MAP_STYLE_URL` | MapLibre style URL (default `https://tiles.openfreemap.org/styles/positron`) |

Real environment variables win over `.env`, for example `VITE_API_PATH=http://127.0.0.1:8120 npm run dev`.

## Scripts

| Command | Description |
| --- | --- |
| `npm run dev` (or `npm start`) | Dev server on <http://localhost:3000> (`npm run dev -- --port 3109` for another port) |
| `npm run build` | Type-check (`tsc -b`), then production build in `build/` |
| `npm run preview` | Serve the production build locally |
| `npm run typecheck` | Type-check only |
| `npm test` | Run the Vitest tests once |

The output of `npm run build` (`build/`) is a static site, ready for Cloudflare Pages (build command `npm run build`, output directory `build`, `VITE_*` variables set in the Pages project; `public/_redirects` sends every path to `index.html`). `Dockerfile` builds the same site into an nginx image (used by `compose.demo.yaml`).

## Routes

| Path | Page |
| --- | --- |
| `/` | Home page and city list |
| `/map` | MapLibre map with the glass bins from `GET /getAllBin` (clustered points, address popup, "nearest bin" button; loading and error/retry states; loaded on demand) |
| `/login` | "Admin" page: a link to the API's login page (`VITE_ADMIN_URL`). The admin itself is protected by the API (login + `ROLE_ADMIN`), see "Security" in the main README |
