import { lazy, Suspense } from "react";
import styled from "styled-components";
import { Route, Routes } from "react-router";
import Navbar from "./components/Navbar";
import Home from "./components/Home";
import Login from "./components/Login";
import Footer from "./components/Footer";

// The map page pulls in mapbox-gl (~1.7 MB), so it is loaded on demand.
const Bins = lazy(() => import("./components/Bins"));

function App() {
  return (
    <Container>
      <Navbar />
      <Suspense fallback={null}>
        <Routes>
          <Route path="/" element={<Home />} />
          <Route path="/map" element={<Bins />} />
          <Route path="/login" element={<Login />} />
        </Routes>
      </Suspense>
      <Footer />
    </Container>
  );
}

const Container = styled.div``;

export default App;
