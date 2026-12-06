import styled from "styled-components";
import { NavLink } from "react-router";

const Navbar: React.FC = () => {
  return (
    <Container>
      <Nav>
        <Brand to={"/"}>MisterBin</Brand>
        <NavList>
          <NavItem>
            <Link to={"/"}>Accueil</Link>
          </NavItem>
          <NavItem>
            <Link to={"/map"}>Carte</Link>
          </NavItem>
          <NavItem>
            <Link to={"/login"}>Admin</Link>
          </NavItem>
        </NavList>
      </Nav>
    </Container>
  );
};

const Container = styled.div``;

const Nav = styled.nav`
  display: flex;
  height: 60px;
  margin: 0 auto;
  align-items: center;
  user-select: none;
  background-color: #6ede8a;
  border-bottom: 1px solid black;
  justify-content: space-between;
  padding-right: 25px;
  @media screen and (max-width: 480px) {
    padding-right: 14px;
  }
`;

const NavList = styled.ul`
  display: flex;
  align-items: center;
  text-align: center;

  white-space: nowrap;
  margin-right: 25px;
  @media screen and (max-width: 480px) {
    margin: 0;
    padding: 0;
  }

  @media screen and (max-width: 290px) {
    margin: 0px;
    padding: 0px;
    overflow-x: auto;
    overflow-y: hidden;
  }
`;

const NavItem = styled.span``;

const Link = styled(NavLink)`
  position: relative;
  color: #302225;
  font-weight: 400;
  display: flex;
  align-items: center;
  text-decoration: none;
  margin-left: 25px;
  &:hover,
  &.active {
    text-decoration: underline;
    text-underline-offset: 6px;
  }
  @media screen and (min-width: 1224px) {
    font-size: 20px;
  }
  @media screen and (max-width: 480px) {
    margin-left: 14px;
    font-size: 15px;
  }
`;

const Brand = styled(NavLink)`
  color: #302225;
  font-weight: 700;
  font-size: 20px;
  text-decoration: none;
  margin-left: 25px;
  @media screen and (max-width: 480px) {
    margin-left: 14px;
    font-size: 17px;
  }
`;

export default Navbar;
