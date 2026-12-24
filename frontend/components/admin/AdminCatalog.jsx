"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { adminRequest } from "@/lib/admin-api";
import AdminFilters from "./AdminFilters";
import AdminPageHeader from "./AdminPageHeader";
import AdminPagination from "./AdminPagination";
import AdminTable from "./AdminTable";
import CatalogEditor from "./CatalogEditor";
import CatalogNavigation from "./CatalogNavigation";
import StatusBadge from "./StatusBadge";
import { catalogSections, catalogStatuses } from "./catalog-config";

const currency = new Intl.NumberFormat("vi-VN", { style: "currency", currency: "VND" });
const memberStatuses = {
  "0": { label: "Đã khóa", tone: "grey" },
  "1": { label: "Hoạt động", tone: "green" },
};

const configs = {
  products: {
    labels: ["ID", "SKU", "Tên sản phẩm", "Danh mục", "Thương hiệu", "Giá bán", "Tồn kho"],
    cells: (row) => [row.id, row.sku, row.name, row.category?.name, row.brand?.name, currency.format(row.price), row.stock],
    search: "Tìm theo tên hoặc SKU",
  },
  categories: {
    labels: ["ID", "Tên danh mục", "Slug", "Danh mục cha"],
    cells: (row) => [row.id, row.name, row.slug, row.parent?.name],
  },
  brands: {
    labels: ["ID", "Tên thương hiệu", "Slug"],
    cells: (row) => [row.id, row.name, row.slug],
  },
  users: {
    labels: ["Họ tên", "Email"],
    cells: (row) => [row.full_name, row.email],
  },
};

export default function AdminCatalog({ section, query, status, page, pageSize, editId }) {
  const router = useRouter();
  const [response, setResponse] = useState(null);
  const [revision, setRevision] = useState(0);
  const [notice, setNotice] = useState("");
  const members = section === "users";
  const inlineForm = section === "categories" || section === "brands";
  const product = section === "products";
  const label = catalogSections[section] ?? "Thành viên";
  const statuses = members ? memberStatuses : catalogStatuses;
  const basePath = `/admin/${section}`;
  const parameters = new URLSearchParams({ page: String(page), per_page: String(pageSize) });
  if (query && !members) parameters.set("keyword", query);
  if (status && !members) parameters.set("status", status);
  const endpoint = `/admin/${members ? "members" : section}?${parameters}`;
  const requestKey = `${endpoint}:${revision}`;
  const current = response?.key === requestKey ? response : null;
  const { labels, cells, search } = configs[section];
  const columns = [...labels, "Trạng thái", ...(members ? [] : ["Thao tác"])]
    .map((name) => ({ label: name, numeric: name === "Giá bán" || name === "Tồn kho" }));

  useEffect(() => {
    let ignore = false;
    adminRequest(endpoint).then((value) => {
      if (!ignore) setResponse({ key: requestKey, value });
    }).catch((error) => {
      if (!ignore) setResponse({ key: requestKey, error });
    });
    return () => { ignore = true; };
  }, [endpoint, requestKey]);

  function saved() {
    setNotice("Đã lưu vào hệ thống.");
    setRevision((previous) => previous + 1);
    router.replace(basePath);
  }

  const rows = current?.value?.data ?? [];
  const pageCount = current?.value?.meta?.last_page ?? 1;

  return (
    <>
      <AdminPageHeader
        title={`Quản lý ${label.toLocaleLowerCase("vi")}`}
        action={product && <Link className="admin-primary" href={`${basePath}/create`}>+ Thêm sản phẩm</Link>}
      />
      {!members && <CatalogNavigation section={section} />}
      {notice && <p role="status">{notice}</p>}
      <div className={inlineForm ? "admin-catalog-split" : undefined}>
        {inlineForm && <CatalogEditor key={`${editId ?? "new"}:${revision}`} section={section} id={editId} onSaved={saved} />}
        <section className="dashboard-panel admin-list-panel" aria-label={`Danh sách ${label.toLocaleLowerCase("vi")}`}>
          {!members && <AdminFilters key={`${query}:${status}:${pageSize}`} basePath={basePath} searchLabel={search ?? "Tìm theo tên"} query={query} status={status} statuses={catalogStatuses} pageSize={pageSize} />}
          {!current ? <p className="admin-panel-message" role="status">Đang tải danh sách…</p> : current.error ? (
            <>
              <p role="alert">{current.error.message}</p>
              <button className="admin-secondary" type="button" onClick={() => setRevision((value) => value + 1)}>Thử lại</button>
            </>
          ) : (
            <>
              <AdminTable label={`Bảng ${label.toLocaleLowerCase("vi")}`} columns={columns} empty={!rows.length}>
                {rows.map((row) => (
                  <tr key={row.id}>
                    {cells(row).map((value, index) => <td className={columns[index].numeric ? "numeric" : undefined} key={columns[index].label}>{value ?? "—"}</td>)}
                    <td><StatusBadge status={statuses[Number(row.status)] ?? statuses["0"]} /></td>
                    {!members && <td><Link className="order-link" href={product ? `${basePath}/${row.id}/edit` : `${basePath}?edit=${row.id}`}>Sửa</Link></td>}
                  </tr>
                ))}
              </AdminTable>
              {page > pageCount
                ? <Link className="admin-secondary" href={basePath}>Về trang đầu</Link>
                : <AdminPagination basePath={basePath} page={page} pageCount={pageCount} query={query} status={status} pageSize={pageSize} />}
            </>
          )}
        </section>
      </div>
    </>
  );
}
