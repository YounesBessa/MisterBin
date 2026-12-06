import type { Bin } from "../types/bin";

const EARTH_RADIUS_M = 6371000;
const toRad = (deg: number) => (deg * Math.PI) / 180;

/** Great-circle distance in metres between two [lon, lat] points (haversine). */
export function distanceInMeters(a: [number, number], b: [number, number]): number {
  const dLat = toRad(b[1] - a[1]);
  const dLon = toRad(b[0] - a[0]);
  const h =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(a[1])) * Math.cos(toRad(b[1])) * Math.sin(dLon / 2) ** 2;
  return 2 * EARTH_RADIUS_M * Math.asin(Math.sqrt(h));
}

/** The bin closest to `position` ([lon, lat]), or null when there is none. */
export function nearestBin(bins: Bin[], position: [number, number]) {
  let best: { bin: Bin; distance: number } | null = null;
  for (const bin of bins) {
    const distance = distanceInMeters(position, [Number(bin.lon), Number(bin.lat)]);
    if (!Number.isFinite(distance)) continue;
    if (best === null || distance < best.distance) best = { bin, distance };
  }
  return best;
}

/** "350 m" / "1,2 km" (French formatting, like the rest of the UI). */
export function formatDistance(meters: number): string {
  if (meters < 1000) return `${Math.round(meters / 10) * 10} m`;
  return `${(meters / 1000).toLocaleString("fr-FR", { maximumFractionDigits: 1 })} km`;
}
