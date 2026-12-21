export default function AdminField({ label, children }) {
  return <label className="admin-form-field"><span>{label}</span>{children}</label>;
}
