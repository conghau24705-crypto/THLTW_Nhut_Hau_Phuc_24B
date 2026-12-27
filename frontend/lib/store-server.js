import "server-only";

// Đọc danh mục công khai trực tiếp từ Laravel khi dựng trang trên máy chủ.
export async function publicCatalog(path) {
  const base = (process.env.LARAVEL_API_URL || "http://127.0.0.1:8000/api").replace(/\/+$/, "");
  const response = await fetch(`${base}${path}`, {
    headers: { Accept: "application/json" }, cache: "no-store",
    signal: AbortSignal.timeout(12000),
  });
  if (response.status === 404) return null;
  if (!response.ok) throw new Error("Không tải được sản phẩm.");
  return response.json();
}
