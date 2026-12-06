import { expect, test } from "vitest";
import { getAdminUrl } from "./adminUrl";

test("uses VITE_ADMIN_URL when it is set", () => {
  expect(
    getAdminUrl({
      VITE_ADMIN_URL: "https://api.example.test/login",
      VITE_API_PATH: "http://127.0.0.1:8000",
    })
  ).toBe("https://api.example.test/login");
});

test("falls back to the API login page", () => {
  expect(
    getAdminUrl({ VITE_ADMIN_URL: "", VITE_API_PATH: "http://127.0.0.1:8000/" })
  ).toBe("http://127.0.0.1:8000/login");
  expect(getAdminUrl({ VITE_API_PATH: "http://127.0.0.1:8000" })).toBe(
    "http://127.0.0.1:8000/login"
  );
});
