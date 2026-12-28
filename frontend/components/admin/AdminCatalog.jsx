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
const deletedDate = new Intl.DateTimeFormat("vi-VN", { dateStyle: "short", timeStyle: "short" });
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

export default function AdminCatalog({ section, query, status, page, pageSize, editId, endpoint: preloadedEndpoint = null, initialList = null, trash = false }) {
  const router = useRouter();
  const [response, setResponse] = useState(null);
  const [revision, setRevision] = useState(0);
  const [notice, setNotice] = useState("");
  const [mutationError, setMutationError] = useState("");
  const [pending, setPending] = useState(false);
  const members = section === "users";
  const inlineForm = !trash && (section === "categories" || section === "brands");
  const product = section === "products";
  const label = catalogSections[section] ?? "Thành viên";
  const statuses = members ? memberStatuses : catalogStatuses;
  const basePath = `/admin/${section}`;
  const trashPath = `${basePath}/trash`;
  const listPath = trash ? trashPath : basePath;
  const parameters = new URLSearchParams({ page: String(page), per_page: String(pageSize) });
  if (query && !members) parameters.set("keyword", query);
  if (status && !members) parameters.set("status", status);
  const endpoint = preloadedEndpoint ?? `/admin/${members ? "members" : section}?${parameters}`;
  const requestKey = `${endpoint}:${revision}`;
  const useInitial = revision === 0 && initialList !== null;
  const current = useInitial ? { value: initialList } : response?.key === requestKey ? response : null;
  const { labels, cells, search } = configs[section];
  const columns = [...labels, trash ? "Ngày xóa" : "Trạng thái", ...(members ? [] : ["Thao tác"])]
    .map((name) => ({ label: name, numeric: name === "Giá bán" || name === "Tồn kho" }));

  useEffect(() => {
    if (useInitial) return;
    const controller = new AbortController();
    adminRequest(endpoint, { signal: controller.signal }).then((value) => {
      if (!controller.signal.aborted) setResponse({ key: requestKey, value });
    }).catch((error) => {
      if (!controller.signal.aborted) setResponse({ key: requestKey, error });
    });
    return () => controller.abort();
  }, [endpoint, requestKey, useInitial]);

  function saved() {
    setMutationError("");
    setNotice("Đã lưu vào hệ thống.");
    setRevision((previous) => previous + 1);
    router.replace(basePath);
  }

  // Danh sách chỉ xóa mềm. Hai thao tác còn lại luôn đi qua màn thùng rác.
  async function changeTrash(row, action) {
    if (pending || members) return;
    const itemPath = `${basePath}/${row.id}`;
    let method = "DELETE";
    let path = itemPath;
    let success = "Đã chuyển vào thùng rác.";
    if (!trash) {
      if (!window.confirm(`Chuyển “${row.name}” vào thùng rác?`)) return;
    } else if (action === "restore") {
      method = "PATCH";
      path = `${itemPath}/restore`;
      success = "Đã khôi phục.";
    } else {
      if (!window.confirm(`Xóa vĩnh viễn “${row.name}”? Thao tác này không thể hoàn tác.`)) return;
      path = `${itemPath}/${section === "categories" ? "force" : "force-delete"}`;
      success = "Đã xóa vĩnh viễn.";
    }

    setPending(true);
    setNotice("");
    setMutationError("");
    try {
      await adminRequest(path, { method });
      setNotice(success);
      setRevision((previous) => previous + 1);
      if (String(row.id) === editId) router.replace(basePath);
    } catch (error) {
      setMutationError(error.message);
    } finally {
      setPending(false);
    }
  }

  const rows = current?.value?.data ?? [];
  const pageCount = current?.value?.meta?.last_page ?? 1;

  return (
    <>
      <AdminPageHeader
        title={`${trash ? "Thùng rác" : "Quản lý"} ${label.toLocaleLowerCase("vi")}`}
        action={!members && (
          <div className="admin-form-actions">
            <Link className="admin-secondary" href={trash ? basePath : trashPath}>{trash ? "Về danh sách" : "Thùng rác"}</Link>
            {!trash && product && <Link className="admin-primary" href={`${basePath}/create`}>+ Thêm sản phẩm</Link>}
          </div>
        )}
      />
      {!members && <CatalogNavigation section={section} />}
      {notice && <p role="status">{notice}</p>}
      {mutationError && <p role="alert">{mutationError}</p>}
      <div className={inlineForm ? "admin-catalog-split" : undefined}>
        {inlineForm && <CatalogEditor key={`${editId ?? "new"}:${revision}`} section={section} id={editId} onSaved={saved} />}
        <section className="dashboard-panel admin-list-panel" aria-label={`Danh sách ${label.toLocaleLowerCase("vi")}`}>
          {!members && !trash && <AdminFilters key={`${query}:${status}:${pageSize}`} basePath={basePath} searchLabel={search ?? "Tìm theo tên"} query={query} status={status} statuses={catalogStatuses} pageSize={pageSize} />}
          {!current ? <p className="admin-panel-message" role="status">Đang tải danh sách…</p> : current.error ? (
            <>
              <p role="alert">{current.error.message}</p>
              <button className="admin-secondary" type="button" onClick={() => setRevision((value) => value + 1)}>Thử lại</button>
            </>
          ) : (
            <>
              <AdminTable label={`Bảng ${label.toLocaleLowerCase("vi")}`} columns={columns} empty={!rows.length} emptyText={trash ? "Thùng rác trống." : undefined}>
                {rows.map((row) => (
                  <tr key={row.id}>
                    {cells(row).map((value, index) => <td className={columns[index].numeric ? "numeric" : undefined} key={columns[index].label}>{value ?? "—"}</td>)}
                    <td>{trash ? (row.deleted_at ? deletedDate.format(new Date(row.deleted_at)) : "—") : <StatusBadge status={statuses[Number(row.status)] ?? statuses["0"]} />}</td>
                    {!members && <td>
                      <div className="admin-form-actions">
                        {trash ? (
                          <>
                            <button type="button" className="order-link" disabled={pending} onClick={() => changeTrash(row, "restore")}>Khôi phục</button>
                            <button type="button" className="order-link" disabled={pending} onClick={() => changeTrash(row, "force")}>Xóa vĩnh viễn</button>
                          </>
                        ) : (
                          <>
                            <Link className="order-link" href={product ? `${basePath}/${row.id}/edit` : `${basePath}?edit=${row.id}`}>Sửa</Link>
                            <button type="button" className="order-link" disabled={pending} onClick={() => changeTrash(row, "delete")}>Xóa</button>
                          </>
                        )}
                      </div>
                    </td>}
                  </tr>
                ))}
              </AdminTable>
              {page > pageCount
                ? <Link className="admin-secondary" href={listPath}>Về trang đầu</Link>
                : <AdminPagination basePath={listPath} page={page} pageCount={pageCount} query={query} status={status} pageSize={pageSize} />}
            </>
          )}
        </section>
      </div>
    </>
  );
}
