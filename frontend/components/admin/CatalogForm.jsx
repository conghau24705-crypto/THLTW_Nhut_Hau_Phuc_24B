import { catalogSections, categories } from "@/data/admin-tables";
import AdminDemoForm from "./AdminDemoForm";
import AdminField from "./AdminField";

export default function CatalogForm({ section, record }) {
  const label = catalogSections[section];
  const parents = categories.filter(({ id, parent_id: parentId }) => !parentId && id !== record?.id);
  const basePath = `/admin/${section}`;

  return (
    <AdminDemoForm
      key={record?.id ?? "new"}
      title={record ? `Sửa ${record.name}` : `Thêm ${label.toLocaleLowerCase("vi")}`}
      itemLabel={label}
      isEdit={Boolean(record)}
      backHref={record ? basePath : undefined}
    >
      <AdminField label={`Tên ${label.toLocaleLowerCase("vi")}`}><input name="name" defaultValue={record?.name} required /></AdminField>
      <AdminField label="Slug"><input name="slug" defaultValue={record?.slug} /></AdminField>
      {section === "categories" ? (
        <AdminField label="Danh mục cha">
          <select name="parent_id" defaultValue={record?.parent_id ?? ""}>
            <option value="">Không có (danh mục gốc)</option>
            {parents.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
          </select>
        </AdminField>
      ) : <AdminField label="Logo"><input name="logo" type="file" accept="image/*" /></AdminField>}
      <div className="admin-form-options">
        <label><input type="checkbox" name="status" defaultChecked={record?.status !== "hidden"} /> Hiển thị</label>
      </div>
    </AdminDemoForm>
  );
}
