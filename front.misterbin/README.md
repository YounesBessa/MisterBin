# MisterBin front

React 19 + TypeScript single-page app, built with [Vite](https://vite.dev/). See the [main README](../README.md) for the whole project.

## Setup

```bash
nvm use            # Node 24 (see .nvmrc)
cp .env.example .env
npm ci
```

Fill in `.env`:

| Variable | Description |
| --- | --- |
| `VITE_API_PATH` | Base URL of the Symfony API, without a trailing slash (default `http://127.0.0.1:8000`) |
| `VITE_ACCESS_TOKEN_MAPBOX` | Public Mapbox access token (`pk.…`) |
| `VITE_ADMIN_URL` | Optional. Admin login page of the API that the `/login` page links to (default `${VITE_API_PATH}/login`) |

Real environment variables win over `.env`, for example `VITE_API_PATH=http://127.0.0.1:8120 npm run dev`.

## Scripts

| Command | Description |
| --- | --- |
| `npm run dev` (or `npm start`) | Dev server on <http://localhost:3000> (`npm run dev -- --port 3109` for another port) |
| `npm run build` | Type-check (`tsc -b`), then production build in `build/` |
| `npm run preview` | Serve the production build locally |
| `npm run typecheck` | Type-check only |
| `npm test` | Run the Vitest tests once |

## Routes

| Path | Page |
| --- | --- |
| `/` | Home page and city list |
| `/map` | Mapbox map with the glass bins from `GET /getAllBin` (loaded on demand, mapbox-gl is large) |
| `/login` | "Admin" page: a link to the API's login page (`VITE_ADMIN_URL`). The admin itself is protected by the API (login + `ROLE_ADMIN`), see "Security" in the main README |
