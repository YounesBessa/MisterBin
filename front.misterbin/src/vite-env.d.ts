/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Base URL of the Symfony API, without a trailing slash. */
  readonly VITE_API_PATH: string;
  /** Optional: admin login page of the API (defaults to `${VITE_API_PATH}/login`). */
  readonly VITE_ADMIN_URL?: string;
  /** Optional: city shown in the UI (default "Toulouse"). */
  readonly VITE_CITY_NAME?: string;
  /** Optional: initial map centre as "lon,lat" (default Toulouse). */
  readonly VITE_MAP_CENTER?: string;
  /** Optional: initial map zoom (default 11). */
  readonly VITE_MAP_ZOOM?: string;
  /** Optional: MapLibre style URL (default OpenFreeMap positron, no token needed). */
  readonly VITE_MAP_STYLE_URL?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
