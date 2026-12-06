import React, { useEffect, useRef, useState } from "react";
import styled from "styled-components";
import * as maplibregl from "maplibre-gl";
import type { ErrorEvent, GeoJSONSource, MapLayerMouseEvent } from "maplibre-gl";
import type { FeatureCollection, Point } from "geojson";
import "maplibre-gl/dist/maplibre-gl.css";
// MapLibre 6 loads its web worker from a separate file: let Vite emit it and pass its URL.
import workerUrl from "maplibre-gl/dist/maplibre-gl-worker.mjs?url";
import "../../style/map.css";
import type { Bin } from "../../types/bin";
import { mapConfig } from "../../config";
import { formatDistance, nearestBin } from "../../utils/geo";

type Props = {
  data: Bin[];
  loading?: boolean;
};

maplibregl.setWorkerUrl(workerUrl);

const SOURCE_ID = "bins";
const GREEN = "#008000";
const LIGHT_GREEN = "#6ede8a";

const HTML_ESCAPES: Record<string, string> = {
  "&": "&amp;",
  "<": "&lt;",
  ">": "&gt;",
  '"': "&quot;",
  "'": "&#39;",
};
const escapeHtml = (value: string) => value.replace(/[&<>"']/g, (c) => HTML_ESCAPES[c]);

const popupHtml = (address: string, extra = "") =>
  `<h2>Benne à verre</h2><p>${escapeHtml(address)}</p>${extra}`;

const toGeoJson = (bins: Bin[]): FeatureCollection<Point> => ({
  type: "FeatureCollection",
  features: bins
    .map((bin) => ({ bin, lon: Number(bin.lon), lat: Number(bin.lat) }))
    .filter(({ lon, lat }) => Number.isFinite(lon) && Number.isFinite(lat))
    .map(({ bin, lon, lat }) => ({
      type: "Feature" as const,
      geometry: { type: "Point" as const, coordinates: [lon, lat] },
      properties: { id: bin.id, adress: bin.adress },
    })),
});

const Map: React.FC<Props> = ({ data, loading = false }: Props) => {
  const mapContainer = useRef<HTMLDivElement>(null);
  const mapRef = useRef<maplibregl.Map | null>(null);
  const positionMarker = useRef<maplibregl.Marker | null>(null);
  const popup = useRef<maplibregl.Popup | null>(null);
  const dataRef = useRef<Bin[]>(data);
  const [mapReady, setMapReady] = useState(false);
  const [mapError, setMapError] = useState(false);
  const [locating, setLocating] = useState(false);
  const [message, setMessage] = useState("");

  useEffect(() => {
    dataRef.current = data;
  }, [data]);

  // Create the map once.
  useEffect(() => {
    const node = mapContainer.current;
    if (node === null) return;

    const map = new maplibregl.Map({
      container: node,
      style: mapConfig.styleUrl,
      center: mapConfig.center,
      zoom: mapConfig.zoom,
      attributionControl: { compact: true },
    });
    mapRef.current = map;
    popup.current = new maplibregl.Popup({ offset: 12, maxWidth: "260px", anchor: "bottom" });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), "bottom-right");

    map.on("error", (event: ErrorEvent) => {
      // A style failure before the first load would otherwise leave an empty grey box.
      if (!map.isStyleLoaded()) setMapError(true);
      console.error(event.error);
    });

    map.on("load", () => {
      map.addSource(SOURCE_ID, {
        type: "geojson",
        data: toGeoJson(dataRef.current),
        cluster: true,
        clusterRadius: 40,
        clusterMaxZoom: 14,
      });
      map.addLayer({
        id: "clusters",
        type: "circle",
        source: SOURCE_ID,
        filter: ["has", "point_count"],
        paint: {
          "circle-color": ["step", ["get", "point_count"], LIGHT_GREEN, 25, "#2dc653", 100, GREEN],
          "circle-radius": ["step", ["get", "point_count"], 15, 25, 19, 100, 24],
          "circle-stroke-width": 2,
          "circle-stroke-color": "#ffffff",
        },
      });
      map.addLayer({
        id: "cluster-count",
        type: "symbol",
        source: SOURCE_ID,
        filter: ["has", "point_count"],
        layout: {
          "text-field": ["get", "point_count_abbreviated"],
          "text-font": ["Noto Sans Bold"],
          "text-size": 12,
        },
        paint: { "text-color": ["step", ["get", "point_count"], "#302225", 100, "#ffffff"] },
      });
      map.addLayer({
        id: "bin",
        type: "circle",
        source: SOURCE_ID,
        filter: ["!", ["has", "point_count"]],
        paint: {
          "circle-color": GREEN,
          "circle-radius": ["interpolate", ["linear"], ["zoom"], 12, 5, 17, 9],
          "circle-stroke-width": 2,
          "circle-stroke-color": "#ffffff",
        },
      });

      map.on("click", "clusters", async (event: MapLayerMouseEvent) => {
        const feature = event.features?.[0];
        if (!feature || feature.geometry.type !== "Point") return;
        const source = map.getSource(SOURCE_ID) as GeoJSONSource;
        const zoom = await source.getClusterExpansionZoom(feature.properties.cluster_id);
        map.easeTo({ center: feature.geometry.coordinates as [number, number], zoom });
      });
      map.on("click", "bin", (event: MapLayerMouseEvent) => {
        const feature = event.features?.[0];
        if (!feature || feature.geometry.type !== "Point") return;
        popup.current
          ?.setLngLat(feature.geometry.coordinates as [number, number])
          .setHTML(popupHtml(String(feature.properties.adress)))
          .addTo(map);
      });
      for (const layer of ["clusters", "bin"]) {
        map.on("mouseenter", layer, () => (map.getCanvas().style.cursor = "pointer"));
        map.on("mouseleave", layer, () => (map.getCanvas().style.cursor = ""));
      }
      setMapReady(true);
    });

    return () => {
      map.remove();
      mapRef.current = null;
    };
  }, []);

  // Push new data into the existing source.
  useEffect(() => {
    if (!mapReady) return;
    (mapRef.current?.getSource(SOURCE_ID) as GeoJSONSource | undefined)?.setData(toGeoJson(data));
  }, [data, mapReady]);

  const handleLocate = () => {
    const map = mapRef.current;
    if (!map) return;
    if (!("geolocation" in navigator)) {
      setMessage("La géolocalisation n'est pas disponible sur cet appareil.");
      return;
    }
    setLocating(true);
    setMessage("");
    navigator.geolocation.getCurrentPosition(
      (position) => {
        setLocating(false);
        const here: [number, number] = [position.coords.longitude, position.coords.latitude];
        positionMarker.current?.remove();
        const el = document.createElement("div");
        el.className = "position-marker";
        el.title = "Vous êtes ici";
        positionMarker.current = new maplibregl.Marker({ element: el }).setLngLat(here).addTo(map);

        const nearest = nearestBin(dataRef.current, here);
        if (!nearest) {
          map.flyTo({ center: here, zoom: 15, essential: true });
          setMessage("Aucune benne connue autour de vous.");
          return;
        }
        const target: [number, number] = [Number(nearest.bin.lon), Number(nearest.bin.lat)];
        map.fitBounds(new maplibregl.LngLatBounds(here, here).extend(target), {
          padding: { top: 150, bottom: 60, left: 60, right: 60 },
          maxZoom: 16,
          essential: true,
        });
        popup.current
          ?.setLngLat(target)
          .setHTML(
            popupHtml(nearest.bin.adress, `<p class="distance">À ${formatDistance(nearest.distance)} de vous</p>`),
          )
          .addTo(map);
        setMessage(`Benne la plus proche à ${formatDistance(nearest.distance)} : ${nearest.bin.adress}`);
      },
      () => {
        setLocating(false);
        setMessage("Position introuvable : autorisez la géolocalisation dans votre navigateur.");
      },
      { enableHighAccuracy: true, timeout: 10000 },
    );
  };

  return (
    <section>
      <Toolbar>
        <LocateButton type="button" onClick={handleLocate} disabled={!mapReady || loading || locating}>
          {locating ? "Localisation…" : "Trouver la benne la plus proche"}
        </LocateButton>
        <Message aria-live="polite">{message}</Message>
      </Toolbar>
      <MapFrame>
        <MapArea ref={mapContainer} data-testid="map" />
        {mapError ? (
          <Overlay>Le fond de carte n'a pas pu être chargé.</Overlay>
        ) : (
          (loading || !mapReady) && <Overlay>Chargement de la carte…</Overlay>
        )}
      </MapFrame>
    </section>
  );
};

const Toolbar = styled.div`
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px 20px;
  margin-bottom: 16px;
`;

const LocateButton = styled.button`
  font: inherit;
  font-weight: 700;
  background: ${GREEN};
  color: white;
  border: 1px solid ${GREEN};
  border-radius: 10px;
  padding: 12px 20px;
  cursor: pointer;
  transition: all 0.2s;
  &:hover:not(:disabled) {
    background: white;
    color: ${GREEN};
  }
  &:disabled {
    opacity: 0.6;
    cursor: wait;
  }
`;

const Message = styled.p`
  margin: 0;
  color: #302225;
`;

const MapFrame = styled.div`
  position: relative;
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid rgba(0, 0, 0, 0.12);
  box-shadow: 0 4px 24px -6px rgba(0, 0, 0, 0.2);
`;

const MapArea = styled.div`
  width: 100%;
  height: clamp(420px, calc(100vh - 300px), 720px);
`;

const Overlay = styled.div`
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.7);
  font-weight: 700;
  color: #302225;
  pointer-events: none;
`;

export default Map;
