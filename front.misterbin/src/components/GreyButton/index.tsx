import type { ReactNode } from "react";
import styled from "styled-components";

type Props = {
  children?: ReactNode;
};

const GreyButton: React.FC<Props> = ({ children }: Props) => {
  // "Coming soon" label: looks like a button but is not one.
  return <Container aria-disabled="true">{children}</Container>;
};

const Container = styled.span`
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
  background-color: grey;
  color: white;
  width: 157px;
  height: 50px;
  outline: none;
  border: 1px solid grey;
  border-radius: 10px;
  font-family: inherit;
  font-weight: 700;
  font-size: 16px;
  letter-spacing: 0.04em;
  cursor: default;
  opacity: 0.85;
`;

export default GreyButton;
