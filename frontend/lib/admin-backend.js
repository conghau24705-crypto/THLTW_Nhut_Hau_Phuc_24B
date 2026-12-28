import "server-only";

export const tokenCookie = "thltw_admin_session";

export function requestLaravelAdmin(path, { token, headers, ...options } = {}) {
  const base = (process.env.LARAVEL_API_URL || "http://127.0.0.1:8000/api").replace(/\/+$/, "");
  const upstreamHeaders = new Headers(headers);
  upstreamHeaders.set("Accept", "application/json");
  if (token) upstreamHeaders.set("Authorization", `Bearer ${token}`);
  return fetch(`${base}${path}`, {
    ...options,
    headers: upstreamHeaders,
    cache: "no-store",
    redirect: "error",
    signal: AbortSignal.timeout(15000),
  });
}

export async function readLaravelAdmin(path, token) {
  if (!token) return null;
  try {
    const response = await requestLaravelAdmin(path, { token });
    return response.ok ? await response.json() : null;
  } catch {
    return null;
  }
}
