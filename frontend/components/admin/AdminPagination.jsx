import Link from "next/link";

export default function AdminPagination({ basePath, page, pageCount, query, status, pageSize }) {
  if (pageCount <= 1) return null;

  function href(nextPage) {
    const parameters = new URLSearchParams();
    if (query) parameters.set("q", query);
    if (status) parameters.set("status", status);
    if (pageSize && pageSize !== 5) parameters.set("per_page", String(pageSize));
    if (nextPage > 1) parameters.set("page", String(nextPage));
    return parameters.size ? `${basePath}?${parameters}` : basePath;
  }

  return (
    <nav className="admin-pagination" aria-label="Phân trang">
      <span>Trang {page}/{pageCount}</span>
      <div>
        {page > 1 && <Link className="admin-secondary" href={href(page - 1)}>Trang trước</Link>}
        {page < pageCount && <Link className="admin-secondary" href={href(page + 1)}>Trang sau</Link>}
      </div>
    </nav>
  );
}
