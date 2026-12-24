export async function adminRequest(path, { body, headers, ...options } = {}) {
  const requestHeaders = new Headers(headers);
  requestHeaders.set("X-Admin-Request", "1");
  if (body && !(body instanceof FormData)) {
    requestHeaders.set("Content-Type", "application/json");
    if (typeof body !== "string") body = JSON.stringify(body);
  }

  const response = await fetch(`/api/admin-backend${path}`, {
    ...options, body, headers: requestHeaders, cache: "no-store",
  });
  const data = await response.json().catch(() => null);
  if (!response.ok) {
    if (response.status === 401 && path !== "/admin/login" && typeof window !== "undefined") {
      window.location.replace("/admin/login");
    }
    const error = new Error(data?.message || "Không thể hoàn thành yêu cầu.");
    error.status = response.status;
    error.errors = data?.errors;
    throw error;
  }
  return data;
}
