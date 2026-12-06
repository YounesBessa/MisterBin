# Static build of the React front, served by nginx. Used by ../compose.demo.yaml.
# The VITE_* values are inlined at build time (pass them as build args).
FROM node:25-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
ARG VITE_API_PATH=http://localhost:4270
ARG VITE_ADMIN_URL=
ARG VITE_CITY_NAME=Toulouse
ARG VITE_MAP_CENTER=1.4442,43.6045
ARG VITE_MAP_ZOOM=11
ARG VITE_MAP_STYLE_URL=https://tiles.openfreemap.org/styles/positron
RUN npm run build

FROM nginx:1.29-alpine
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/build /usr/share/nginx/html
