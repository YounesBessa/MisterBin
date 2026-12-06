/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Base URL of the Symfony API, without a trailing slash. */
  readonly VITE_API_PATH: string;
  /** Public Mapbox access token (pk.*). */
  readonly VITE_ACCESS_TOKEN_MAPBOX: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
