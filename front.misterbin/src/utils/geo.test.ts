import { describe, expect, test } from "vitest";
import { distanceInMeters, formatDistance, nearestBin } from "./geo";
import type { Bin } from "../types/bin";

const bin = (id: number, lon: number, lat: number): Bin => ({
  id,
  Name: `bin-${id}`,
  adress: `${id} rue de test`,
  lon,
  lat,
});

describe("geo utils", () => {
  test("distance between the Capitole and Jean-Jaurès is about 600 m", () => {
    const d = distanceInMeters([1.4442, 43.6045], [1.4515, 43.6059]);
    expect(d).toBeGreaterThan(550);
    expect(d).toBeLessThan(650);
  });

  test("finds the nearest bin (coordinates may come as strings from the API)", () => {
    const bins = [bin(1, 1.5, 43.7), bin(2, 1.445, 43.605), { ...bin(3, 0, 0), lon: "x" as unknown as number }];
    expect(nearestBin(bins, [1.4442, 43.6045])?.bin.id).toBe(2);
    expect(nearestBin([], [1.4442, 43.6045])).toBeNull();
  });

  test("formats distances in French", () => {
    expect(formatDistance(347)).toBe("350 m");
    expect(formatDistance(1234)).toBe("1,2 km");
  });
});
