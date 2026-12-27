// Gọi proxy Next.js để các màn khách dùng chung phiên Sanctum trong cookie HttpOnly.
export async function storeRequest(path, { body, headers, ...options } = {}) {
  const h = new Headers(headers);
  h.set("X-Store-Request", "1");
  if (body && !(body instanceof FormData)) {
    h.set("Content-Type", "application/json");
    if (typeof body !== "string") body = JSON.stringify(body);
  }
  const response = await fetch(`/api/store${path}`, { ...options, body, headers: h, cache: "no-store" });
  const data = response.status === 204 ? null : await response.json().catch(() => null);
  if (!response.ok) {
    const error = new Error(data?.message || "Không thể kết nối. Vui lòng thử lại.");
    error.status = response.status;
    error.errors = data?.errors;
    throw error;
  }
  return data;
}

export function errorText(error) {
  const details = Object.values(error?.errors || {}).flat().filter(Boolean);
  return details.length ? details.join(" ") : error?.message || "Đã xảy ra lỗi.";
}
export function money(value) {
  return new Intl.NumberFormat("vi-VN", { style: "currency", currency: "VND", maximumFractionDigits: 0 }).format(Number(value) || 0);
}
