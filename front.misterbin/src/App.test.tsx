import { render, screen } from "@testing-library/react";
import { MemoryRouter } from "react-router";
import { expect, test } from "vitest";
import Home from "./components/Home";

test("renders the home page with the city list", () => {
  render(
    <MemoryRouter>
      <Home />
    </MemoryRouter>
  );
  expect(
    screen.getByText(/Trouvez la benne à verre la plus proche/i)
  ).toBeInTheDocument();
  expect(screen.getByText("TOULOUSE")).toBeInTheDocument();
});
