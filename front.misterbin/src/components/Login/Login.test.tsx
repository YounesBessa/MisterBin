import { render, screen } from "@testing-library/react";
import { expect, test } from "vitest";
import Login from ".";

test("links to the API login page instead of checking a code in the browser", () => {
  render(<Login />);
  const link = screen.getByRole("link", { name: /espace admin/i });
  expect(link.getAttribute("href")).toMatch(/\/login$/);
  expect(document.querySelector("input")).toBeNull();
});
