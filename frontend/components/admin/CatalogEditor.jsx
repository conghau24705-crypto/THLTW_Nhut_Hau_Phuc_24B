"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { adminRequest } from "@/lib/admin-api";
import AdminField from "./AdminField";
import { catalogSections } from "./catalog-config";

function inputValue(data, name) {
  const value = data.get(name);
  return typeof value === "string" ? value.trim() || null : null;
}

function payload(section, form) {
  const data = new FormData(form);
  const values = {
    name: inputValue(data, "name"),
    slug: inputValue(data, "slug"),
    status: Number(data.has("status")),
  };

  if (section === "products") {
    return {
      ...values,
      category_id: inputValue(data, "category_id"),
      brand_id: inputValue(data, "brand_id"),
      sku: inputValue(data, "sku"),
      stock: inputValue(data, "stock") ?? "0",
      price: inputValue(data, "price"),
      sale_price: inputValue(data, "sale_price"),
      description: inputValue(data, "description"),
      image: inputValue(data, "image"),
      is_featured: data.has("is_featured"),
    };
  }
  return section === "categories"
    ? { ...values, parent_id: inputValue(data, "parent_id") }
    : { ...values, logo: inputValue(data, "logo") };
}

function Options({ records }) {
  return records.map(({ id, name }) => <option key={id} value={id}>{name}</option>);
}

function ProductFields({ record, categories, brands }) {
  return (
    <>
      <div className="admin-form-fields">
        <AdminField label="Danh mục">
          <select name="category_id" defaultValue={record?.category_id ?? ""} required>
            <option value="">Chọn danh mục</option>
            <Options records={categories} />
          </select>
        </AdminField>
        <AdminField label="Thương hiệu">
          <select name="brand_id" defaultValue={record?.brand_id ?? ""}>
            <option value="">Không có thương hiệu</option>
            <Options records={brands} />
          </select>
        </AdminField>
        <AdminField label="SKU"><input name="sku" defaultValue={record?.sku ?? ""} maxLength={100} /></AdminField>
        <AdminField label="Tồn kho"><input name="stock" type="number" min="0" max="2147483647" defaultValue={record?.stock ?? 0} required /></AdminField>
        <AdminField label="Giá bán"><input name="price" type="number" min="0" max="9999999999.99" step="0.01" defaultValue={record?.price} required /></AdminField>
        <AdminField label="Giá khuyến mãi"><input name="sale_price" type="number" min="0" max="9999999999.99" step="0.01" defaultValue={record?.sale_price ?? ""} /></AdminField>
      </div>
      <AdminField label="Mô tả"><textarea name="description" rows={3} defaultValue={record?.description ?? ""} maxLength={16000} /></AdminField>
      <AdminField label="Đường dẫn ảnh sản phẩm"><input name="image" defaultValue={record?.image ?? ""} maxLength={255} /></AdminField>
      <label><input type="checkbox" name="is_featured" defaultChecked={Boolean(Number(record?.is_featured))} /> Sản phẩm nổi bật</label>
    </>
  );
}

export default function CatalogEditor({ section, id, onSaved }) {
  const router = useRouter();
  const [result, setResult] = useState(null);
  const [saveError, setSaveError] = useState(null);
  const [saving, setSaving] = useState(false);
  const product = section === "products";
  const category = section === "categories";
  const base = `/admin/${section}`;
  const path = id ? `${base}/${id}` : base;
  const label = catalogSections[section].toLocaleLowerCase("vi");

  useEffect(() => {
    let ignore = false;
    Promise.all([
      id ? adminRequest(path) : null,
      product || category ? adminRequest("/admin/categories?all=1") : null,
      product ? adminRequest("/admin/brands?all=1") : null,
    ]).then(([record, categories, brands]) => {
      if (!ignore) setResult({ record: record?.data, categories: categories?.data ?? [], brands: brands?.data ?? [] });
    }).catch((error) => {
      if (!ignore) setResult({ error });
    });
    return () => { ignore = true; };
  }, [id, path, product, category]);

  async function save(event) {
    event.preventDefault();
    if (saving) return;
    const form = event.currentTarget;
    setSaveError(null);
    setSaving(true);
    try {
      await adminRequest(path, { method: id ? "PATCH" : "POST", body: payload(section, form) });
      if (!id) form.reset();
      if (onSaved) onSaved();
      else router.push(base);
    } catch (error) {
      setSaveError(error);
    } finally {
      setSaving(false);
    }
  }

  if (!result) return <p role="status">Đang tải biểu mẫu…</p>;
  if (result.error) return <p role="alert">{result.error.status === 404 ? "Không tìm thấy bản ghi." : result.error.message}</p>;
  const { record, categories, brands } = result;
  const parents = categories.filter((entry) => !entry.parent_id && String(entry.id) !== String(id));

  return (
    <form className="dashboard-panel admin-demo-form" onSubmit={save}>
      {!product && <h2>{record ? `Sửa ${record.name}` : `Thêm ${label}`}</h2>}
      <AdminField label={`Tên ${label}`}><input name="name" defaultValue={record?.name} maxLength={product ? 200 : 150} required /></AdminField>
      <AdminField label="Slug"><input name="slug" defaultValue={record?.slug ?? ""} maxLength={product ? 200 : 170} /></AdminField>
      {product ? <ProductFields record={record} categories={categories} brands={brands} /> : category ? (
        <AdminField label="Danh mục cha">
          <select name="parent_id" defaultValue={record?.parent_id ?? ""}>
            <option value="">Không có (danh mục gốc)</option>
            <Options records={parents} />
          </select>
        </AdminField>
      ) : <AdminField label="Đường dẫn logo"><input name="logo" defaultValue={record?.logo ?? ""} maxLength={255} /></AdminField>}
      <label><input type="checkbox" name="status" defaultChecked={!record || Boolean(Number(record.status))} /> Hiển thị</label>
      {saveError && (
        <div role="alert">
          <p>{saveError.message}</p>
          {saveError.errors && <ul>{Object.entries(saveError.errors).flatMap(([field, messages]) =>
            [messages].flat().map((message, index) => <li key={`${field}-${index}`}>{message}</li>))}</ul>}
        </div>
      )}
      <div className="admin-form-actions">
        <button className="admin-primary" type="submit" disabled={saving}>{saving ? "Đang lưu…" : id ? "Cập nhật" : "Thêm mới"}</button>
        {(product || id) && <Link className="admin-secondary" href={base}>Quay lại</Link>}
      </div>
    </form>
  );
}
