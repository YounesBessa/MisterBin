/**
 * URL of the admin login page of the Symfony API.
 *
 * The admin area is protected on the server (login form + ROLE_ADMIN), so this
 * link is not a secret: the front only sends the visitor to the API's login page.
 * VITE_ADMIN_URL wins; otherwise it is `${VITE_API_PATH}/login`.
 */
export const getAdminUrl = (
  env: Pick<ImportMetaEnv, "VITE_ADMIN_URL" | "VITE_API_PATH"> = import.meta.env
): string => {
  const explicit = env.VITE_ADMIN_URL?.trim();
  if (explicit) {
    return explicit;
  }
  const apiPath = (env.VITE_API_PATH ?? "").replace(/\/+$/, "");
  return `${apiPath}/login`;
};
