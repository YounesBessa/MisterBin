/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Base URL of the Symfony API, without a trailing slash. */
  readonly VITE_API_PATH: string;
  /** Public Mapbox access token (pk.*). */
  readonly VITE_ACCESS_TOKEN_MAPBOX: string;
  /** Optional: admin login page of the API (defaults to `${VITE_API_PATH}/login`). */
  readonly VITE_ADMIN_URL?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
