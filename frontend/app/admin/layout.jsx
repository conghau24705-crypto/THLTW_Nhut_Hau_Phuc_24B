import "./admin.css";
import "./admin-glass.css";
import "@/components/admin/sidebar/sidebar.css";
import "@/components/admin/topbar/topbar.css";

export const metadata = {
  title: { default: "Quản trị", template: "%s | Mô Hình Shop" },
  description: "Dashboard quản trị giỏ hàng và đơn hàng của shop mô hình.",
};

export default function AdminLayout({ children }) {
  return <div className="admin-app">{children}</div>;
}
