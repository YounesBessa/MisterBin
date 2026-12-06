import styled from "styled-components";
import data from "../../data.json";
import { getAdminUrl } from "../../utils/adminUrl";

// The admin area lives on the API (EasyAdmin) and is protected there by a login form
// and the ROLE_ADMIN role. This page only links to the API's login page.
const Login: React.FC = () => {
  return (
    <Biggcontainer>
      <Container>
        <AdminLink href={getAdminUrl()}>Se connecter à l'espace admin</AdminLink>
      </Container>

      <Container>
        <Ptext>{data.LoginText}</Ptext>
      </Container>

      <Container>
        <ImgDashboard src="/static/images/dashboard.PNG" alt="Dashboard" width={1020}/>
      </Container>
    </Biggcontainer>
  );
};

const Biggcontainer = styled.div`
`;

const ImgDashboard = styled.img`
  border: 3px solid #eee;
`;

const Ptext = styled.div`
  font-size: 18px;
  margin: 0 200px;
`;

const AdminLink = styled.a`
  display: inline-block;
  padding: 12px 24px;
  background-color: #008000;
  color: white;
  border: 1px solid #008000;
  border-radius: 10px;
  text-decoration: none;
  &:hover {
    background-color: white;
    color: #008000;
    transition: all 0.2s;
  }
`;

const Container = styled.div`
  display: flex;
  justify-content: center;
  margin-top: 80px;
  font-size: 24px;
`;

export default Login;
