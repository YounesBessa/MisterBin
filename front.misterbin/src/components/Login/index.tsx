import styled from "styled-components";
import data from "../../data.json";
import { getAdminUrl } from "../../utils/adminUrl";

// The admin area lives on the API (EasyAdmin) and is protected there by a login form
// and the ROLE_ADMIN role. This page only links to the API's login page.
const Login: React.FC = () => {
  return (
    <Page>
      <h1>Espace administrateur</h1>
      <Text>{data.LoginText}</Text>
      <AdminLink href={getAdminUrl()}>Se connecter à l'espace admin</AdminLink>
      <Screenshot
        src="/static/images/admin.jpg"
        alt="Liste des bennes dans l'espace admin"
        width={1200}
        height={750}
        loading="lazy"
      />
    </Page>
  );
};

const Page = styled.main`
  max-width: 960px;
  margin: 0 auto;
  padding: 48px 24px 0;
  text-align: center;
  h1 {
    font-size: clamp(26px, 3vw, 36px);
    margin: 0 0 16px;
  }
`;

const Text = styled.p`
  font-size: 17px;
  line-height: 1.7;
  max-width: 720px;
  margin: 0 auto 28px;
`;

const AdminLink = styled.a`
  display: inline-block;
  padding: 12px 24px;
  background-color: #008000;
  color: white;
  border: 1px solid #008000;
  border-radius: 10px;
  font-weight: 700;
  text-decoration: none;
  transition: all 0.2s;
  &:hover {
    background-color: white;
    color: #008000;
  }
`;

const Screenshot = styled.img`
  display: block;
  width: 100%;
  height: auto;
  margin-top: 48px;
  border: 1px solid rgba(0, 0, 0, 0.12);
  border-radius: 12px;
  box-shadow: 0 4px 24px -6px rgba(0, 0, 0, 0.2);
`;

export default Login;
