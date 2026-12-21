import Link from "next/link";
import { notFound } from "next/navigation";
import AdminFilters from "@/components/admin/AdminFilters";
import AdminPageHeader from "@/components/admin/AdminPageHeader";
import AdminPagination from "@/components/admin/AdminPagination";
import AdminTable from "@/components/admin/AdminTable";
import CatalogForm from "@/components/admin/CatalogForm";
import CatalogNavigation from "@/components/admin/CatalogNavigation";
import StatusBadge from "@/components/admin/StatusBadge";
import { adminTables, brands, catalogSections, categories } from "@/data/admin-tables";

export function generateStaticParams() {
  return Object.keys(adminTables).map((section) => ({ section }));
}

export async function generateMetadata({ params }) {
  const { section } = await params;
  return { title: adminTables[section]?.title };
}

export default async function AdminSectionPage({ params, searchParams }) {
  const { section } = await params;
  if (!Object.hasOwn(adminTables, section)) notFound();

  const table = adminTables[section];
  const basePath = `/admin/${section}`;
  const search = await searchParams;
  const isProductList = section === "products";
  const catalogLabel = catalogSections[section];
  const inlineRecords = { categories, brands }[section];
  const editId = typeof search.edit === "string" ? search.edit : "";
  const editing = inlineRecords?.find(({ id }) => String(id) === editId);
  if (inlineRecords && search.edit !== undefined && !editing) notFound();
  const pageSize = isProductList && ["5", "10", "20"].includes(search.per_page)
    ? Number(search.per_page)
    : isProductList ? 5 : 6;
  const query = typeof search.q === "string" ? search.q.trim() : "";
  const status = typeof search.status === "string" && Object.hasOwn(table.statuses, search.status) ? search.status : "";
  const keyword = query.toLocaleLowerCase("vi");
  const filtered = table.rows.filter((row) => (
    (!status || row.status === status) &&
    (!keyword || row.cells.some((cell) => String(cell).toLocaleLowerCase("vi").includes(keyword)))
  ));
  const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
  const page = search.page === undefined ? 1
    : typeof search.page === "string" && /^\d+$/.test(search.page) ? Number(search.page) : 0;
  if (page < 1 || page > pageCount) notFound();
  const visible = filtered.slice((page - 1) * pageSize, page * pageSize);
  const columns = catalogLabel ? [...table.columns, { label: "Thao tác" }] : table.columns;

  return (
    <>
      <AdminPageHeader
        title={catalogLabel ? `Quản lý ${catalogLabel.toLocaleLowerCase("vi")}` : table.title}
        description={table.description}
        action={isProductList && <Link className="admin-primary" href="/admin/products/create">+ Thêm sản phẩm</Link>}
      />
      {catalogLabel && <CatalogNavigation section={section} />}
      <div className={inlineRecords ? "admin-catalog-split" : undefined}>
        {inlineRecords && <CatalogForm section={section} record={editing} />}
        <section className="dashboard-panel admin-list-panel" aria-label={`Danh sách ${table.title.toLocaleLowerCase("vi")}`}>
          <AdminFilters key={`${query}:${status}:${pageSize}`} basePath={basePath} searchLabel={table.searchLabel} query={query} status={status} statuses={table.statuses} pageSize={isProductList ? pageSize : undefined} />
          <AdminTable
            label={`Bảng ${table.title.toLocaleLowerCase("vi")}`}
            columns={columns}
            empty={!visible.length}
            emptyText={query || status ? "Không có kết quả phù hợp. Hãy đổi từ khóa hoặc xóa bộ lọc." : undefined}
          >
            {visible.map((row) => (
              <tr key={row.id}>
                {row.cells.map((cell, index) => (
                  <td key={table.columns[index].label} className={table.columns[index].numeric ? "numeric" : undefined}>
                    {index === 0 && row.href ? <Link className="order-link" href={row.href}>{cell}</Link> : cell}
                  </td>
                ))}
                <td><StatusBadge status={table.statuses[row.status]} /></td>
                {catalogLabel && (
                  <td><Link className="order-link" href={isProductList ? `${basePath}/${row.id}/edit` : `${basePath}?edit=${row.id}`}>Sửa</Link></td>
                )}
              </tr>
            ))}
          </AdminTable>
          <AdminPagination basePath={basePath} page={page} pageCount={pageCount} query={query} status={status} pageSize={isProductList ? pageSize : undefined} />
        </section>
      </div>
    </>
  );
}
