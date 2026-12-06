import type { ReactNode } from "react";
import styled from "styled-components";

type Props = {
  children?: ReactNode;
};

const Button: React.FC<Props> = ({ children }: Props) => {
  // Rendered inside a router link, so it is a styled span (no <button> inside <a>).
  return <Container>{children}</Container>;
};

const Container = styled.span`
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
  background-color: #008000;
  color: white;
  width: 157px;
  height: 50px;
  outline: none;
  border: 1px solid #008000;
  border-radius: 10px;
  font-family: inherit;
  font-weight: 700;
  font-size: 16px;
  letter-spacing: 0.04em;
  cursor: pointer;
  &:hover {
    background-color: white;
    color: #008000;
    transition: all 0.2s;
  }
`;

export default Button;
