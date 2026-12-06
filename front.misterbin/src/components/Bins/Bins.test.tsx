import { fireEvent, render, screen } from "@testing-library/react";
import { beforeEach, expect, test, vi } from "vitest";
import Bins from ".";
import { getAllBins } from "../../stores/bin";

vi.mock("../../stores/bin", () => ({ getAllBins: vi.fn() }));
// WebGL is not available in jsdom: replace the map with a stub that shows what it received.
vi.mock("../Map/index", () => ({
  default: ({ data, loading }: { data: unknown[]; loading: boolean }) => (
    <div data-testid="map">{loading ? "loading" : `${data.length} bins`}</div>
  ),
}));

const mocked = vi.mocked(getAllBins);

beforeEach(() => mocked.mockReset());

test("shows an error with a retry button when the API is unreachable, then recovers", async () => {
  mocked.mockResolvedValueOnce({ data: undefined, error: "Network Error" });
  mocked.mockResolvedValueOnce({
    data: [{ id: 1, Name: "a", adress: "1 Place du Capitole", lat: 43.6, lon: 1.44 }],
    error: "",
  });

  render(<Bins />);

  expect(await screen.findByRole("alert")).toHaveTextContent("Impossible de joindre l'API");
  expect(screen.queryByTestId("map")).toBeNull();

  fireEvent.click(screen.getByRole("button", { name: "Réessayer" }));

  expect(await screen.findByText("1 bins")).toBeInTheDocument();
  expect(screen.getByText(/1 benne sur la carte/)).toBeInTheDocument();
  expect(mocked).toHaveBeenCalledTimes(2);
});

test("shows a loading state while the bins are fetched", async () => {
  let resolve: (value: Awaited<ReturnType<typeof getAllBins>>) => void = () => {};
  mocked.mockReturnValue(new Promise((r) => (resolve = r)));

  render(<Bins />);

  expect(screen.getByText("Chargement des bennes…")).toBeInTheDocument();
  expect(screen.getByTestId("map")).toHaveTextContent("loading");

  resolve({ data: [], error: "" });
  expect(await screen.findByText("Aucune benne pour le moment.")).toBeInTheDocument();
});
