import styled from "styled-components";

const Footer: React.FC = () => {
  return (
    <Container>
      <Copyright>
        © Mister Bin · Projet Need for School 2.1
        <br />
        Données : <a href="https://data.toulouse-metropole.fr/explore/dataset/points-dapport-volontaire-dechets-et-moyens-techniques/" target="_blank" rel="noreferrer">Toulouse Métropole</a> (Licence Ouverte) · Fond de carte © <a href="https://openfreemap.org" target="_blank" rel="noreferrer">OpenFreeMap</a> / <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap</a>
      </Copyright>
    </Container>
  );
};

const Container = styled.footer`
  display: flex;
  align-items: center;
  user-select: none;
  background-color: #6ede8a;
  border-top: 1px solid black;
  margin-top: 80px;
  padding: 40px 20px;
`;

const Copyright = styled.p`
  width: 100%;
  margin: 0;
  text-align: center;
  line-height: 1.8;
  font-size: 14px;
  a {
    color: #302225;
  }
`;

export default Footer;
