export default function AdminTable({ label, columns, children, empty = false, emptyText = "Không tìm thấy dữ liệu phù hợp." }) {
  return (
    <div className="order-table-scroll" tabIndex={0} role="region" aria-label={label}>
      <table className="order-table">
        <thead>
          <tr>
            {columns.map(({ label, numeric }) => (
              <th key={label} scope="col" className={numeric ? "numeric" : undefined}>{label}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {empty ? <tr><td className="table-empty" colSpan={columns.length}>{emptyText}</td></tr> : children}
        </tbody>
      </table>
    </div>
  );
}
