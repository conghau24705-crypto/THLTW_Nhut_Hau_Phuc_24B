import Link from "next/link";

export default function AdminFilters({ basePath, searchLabel, query, status, statuses, pageSize }) {
  return (
    <form className="admin-filters" action={basePath} method="get">
      <label>
        <span className="visually-hidden">{searchLabel}</span>
        <input type="search" name="q" placeholder={searchLabel} defaultValue={query} />
      </label>
      <label>
        <span className="visually-hidden">Trạng thái</span>
        <select name="status" defaultValue={status}>
          <option value="">Tất cả trạng thái</option>
          {Object.entries(statuses).map(([value, item]) => <option key={value} value={value}>{item.label}</option>)}
        </select>
      </label>
      {pageSize && (
        <label className="admin-page-size">
          <span>Số dòng</span>
          <select name="per_page" defaultValue={pageSize}>
            {[5, 10, 20].map((size) => <option key={size} value={size}>{size}</option>)}
          </select>
        </label>
      )}
      <button className="admin-primary" type="submit">Lọc</button>
      {(query || status) && <Link className="admin-secondary" href={pageSize && pageSize !== 5 ? `${basePath}?per_page=${pageSize}` : basePath}>Xóa bộ lọc</Link>}
    </form>
  );
}
