import { brands, categories } from "@/data/admin-tables";
import AdminDemoForm from "./AdminDemoForm";
import AdminField from "./AdminField";

export default function ProductForm({ product }) {
  return (
    <AdminDemoForm itemLabel="Sản phẩm" isEdit={Boolean(product)} backHref="/admin/products">
      <div className="admin-form-fields">
        <AdminField label="Tên sản phẩm"><input name="name" defaultValue={product?.name} required /></AdminField>
        <AdminField label="Slug"><input name="slug" defaultValue={product?.slug} /></AdminField>
        <AdminField label="Danh mục">
          <select name="category_id" defaultValue={product?.category_id ?? ""} required>
            <option value="">Chọn danh mục</option>
            {categories.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
          </select>
        </AdminField>
        <AdminField label="Thương hiệu">
          <select name="brand_id" defaultValue={product?.brand_id ?? ""}>
            <option value="">Chọn thương hiệu</option>
            {brands.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
          </select>
        </AdminField>
        <AdminField label="SKU"><input name="sku" defaultValue={product?.sku} /></AdminField>
        <AdminField label="Số lượng tồn"><input name="quantity" type="number" min="0" defaultValue={product?.quantity ?? 0} /></AdminField>
        <AdminField label="Giá bán"><input name="price" type="number" min="0" defaultValue={product?.price} required /></AdminField>
        <AdminField label="Giá khuyến mãi"><input name="sale_price" type="number" min="0" defaultValue={product?.sale_price} /></AdminField>
      </div>
      <AdminField label="Mô tả ngắn"><textarea name="short_description" rows={2} defaultValue={product?.short_description} /></AdminField>
      <AdminField label="Ảnh đại diện"><input name="thumbnail" type="file" accept="image/*" /></AdminField>
      <div className="admin-form-options">
        <label><input type="checkbox" name="is_featured" defaultChecked={Boolean(product?.is_featured)} /> Sản phẩm nổi bật</label>
        <label><input type="checkbox" name="status" defaultChecked={product?.status !== "hidden"} /> Hiển thị</label>
      </div>
    </AdminDemoForm>
  );
}
