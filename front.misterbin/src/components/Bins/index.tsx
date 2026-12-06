import React, { useCallback, useEffect, useState } from "react";
import styled from "styled-components";
import { getAllBins } from "../../stores/bin";
import type { Bin } from "../../types/bin";
import { mapConfig } from "../../config";
import Map from "../Map/index";

type State =
  | { status: "loading" }
  | { status: "error"; message: string }
  | { status: "ready"; bins: Bin[] };

const Bins: React.FC = () => {
  const [state, setState] = useState<State>({ status: "loading" });

  const load = useCallback(async () => {
    setState({ status: "loading" });
    const { data, error } = await getAllBins();
    if (error || !Array.isArray(data)) {
      setState({ status: "error", message: error || "réponse inattendue de l'API" });
      return;
    }
    setState({ status: "ready", bins: data });
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  return (
    <Page>
      <Header>
        <h1>Bennes à verre · {mapConfig.cityName}</h1>
        <Subtitle aria-live="polite">
          {state.status === "loading" && "Chargement des bennes…"}
          {state.status === "ready" &&
            (state.bins.length > 0
              ? `${state.bins.length.toLocaleString("fr-FR")} benne${state.bins.length > 1 ? "s" : ""} sur la carte. Cliquez sur un point pour voir son adresse.`
              : "Aucune benne pour le moment.")}
          {state.status === "error" && "La liste des bennes n'a pas pu être chargée."}
        </Subtitle>
      </Header>

      {state.status === "error" ? (
        <Panel role="alert">
          <strong>Impossible de joindre l'API MisterBin.</strong>
          <p>Vérifiez votre connexion puis réessayez ({state.message}).</p>
          <RetryButton type="button" onClick={load}>
            Réessayer
          </RetryButton>
        </Panel>
      ) : (
        <Map data={state.status === "ready" ? state.bins : []} loading={state.status === "loading"} />
      )}
    </Page>
  );
};

const Page = styled.main`
  max-width: 1200px;
  margin: 0 auto;
  padding: 32px 24px 0;
`;

const Header = styled.header`
  margin-bottom: 20px;
  h1 {
    font-size: clamp(24px, 3vw, 34px);
    font-weight: 700;
    margin: 0 0 6px;
  }
`;

const Subtitle = styled.p`
  margin: 0;
  color: #5b5d5e;
`;

const Panel = styled.div`
  border: 1px solid #f0c2c2;
  background: #fff6f6;
  border-radius: 16px;
  padding: 40px 24px;
  text-align: center;
  color: #302225;
  p {
    margin: 8px 0 20px;
    color: #5b5d5e;
  }
`;

const RetryButton = styled.button`
  font: inherit;
  font-weight: 700;
  background: #008000;
  color: white;
  border: 1px solid #008000;
  border-radius: 10px;
  padding: 10px 22px;
  cursor: pointer;
  transition: all 0.2s;
  &:hover {
    background: white;
    color: #008000;
  }
`;

export default Bins;
