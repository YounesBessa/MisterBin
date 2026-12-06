// Map settings, read from the Vite env at build time (see .env.example).
// Toulouse is the default so the app works without any configuration.

export const DEFAULT_CENTER: [number, number] = [1.4442, 43.6045];
export const DEFAULT_ZOOM = 11;
export const DEFAULT_CITY = "Toulouse";
// OpenFreeMap "positron": free vector tiles based on OpenStreetMap, no account or token.
export const DEFAULT_STYLE_URL = "https://tiles.openfreemap.org/styles/positron";

/** Parses "lon,lat" (e.g. "1.4442,43.6045"); falls back to the default centre. */
export function parseCenter(value: string | undefined): [number, number] {
  if (!value) return DEFAULT_CENTER;
  const parts = value.split(",").map((part) => Number(part.trim()));
  if (parts.length !== 2 || parts.some((n) => !Number.isFinite(n))) return DEFAULT_CENTER;
  const [lon, lat] = parts;
  if (Math.abs(lon) > 180 || Math.abs(lat) > 90) return DEFAULT_CENTER;
  return [lon, lat];
}

export function parseZoom(value: string | undefined): number {
  const zoom = Number(value);
  return value && Number.isFinite(zoom) && zoom >= 0 && zoom <= 22 ? zoom : DEFAULT_ZOOM;
}

const env = import.meta.env;

export const mapConfig = {
  cityName: env.VITE_CITY_NAME?.trim() || DEFAULT_CITY,
  center: parseCenter(env.VITE_MAP_CENTER),
  zoom: parseZoom(env.VITE_MAP_ZOOM),
  styleUrl: env.VITE_MAP_STYLE_URL?.trim() || DEFAULT_STYLE_URL,
};
