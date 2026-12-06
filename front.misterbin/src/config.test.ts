import { expect, test } from "vitest";
import { DEFAULT_CENTER, DEFAULT_ZOOM, parseCenter, parseZoom } from "./config";

test("parses a lon,lat centre and falls back to Toulouse", () => {
  expect(parseCenter("4.8357, 45.764")).toEqual([4.8357, 45.764]);
  expect(parseCenter(undefined)).toEqual(DEFAULT_CENTER);
  expect(parseCenter("nope")).toEqual(DEFAULT_CENTER);
  expect(parseCenter("200,10")).toEqual(DEFAULT_CENTER);
});

test("parses the zoom", () => {
  expect(parseZoom("13")).toBe(13);
  expect(parseZoom("")).toBe(DEFAULT_ZOOM);
  expect(parseZoom("99")).toBe(DEFAULT_ZOOM);
});
