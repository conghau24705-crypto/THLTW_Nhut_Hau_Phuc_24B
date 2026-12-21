import Link from "next/link";
import { usePathname } from "next/navigation";
import AdminBrandMark from "../AdminBrandMark";

const navigation = [
  { href: "/admin", label: "Tổng quan", icon: "▦" },
  { href: "/admin/products", label: "Sản phẩm", icon: "◇" },
  { href: "/admin/categories", label: "Danh mục", icon: "▱" },
  { href: "/admin/brands", label: "Thương hiệu", icon: "✦" },
  { href: "/admin/users", label: "Thành viên", icon: "◎" },
  { href: "/admin/orders", label: "Đơn hàng", icon: "▤" },
  { href: "/admin/settings", label: "Cài đặt", icon: "⚙" },
];

export default function AdminSidebar({ sidebarRef, onNavigate }) {
  const pathname = usePathname();

  return (
    <aside className="admin-sidebar" id="admin-sidebar" ref={sidebarRef}>
      <Link className="admin-brand" href="/admin" onClick={() => onNavigate()}>
        <AdminBrandMark />
        <span>Mô Hình Shop<small>Quản trị cửa hàng</small></span>
      </Link>
      <nav className="admin-nav" aria-label="Quản trị">
        {navigation.map(({ href, label, icon }) => {
          const active = pathname === href || (href !== "/admin" && pathname.startsWith(`${href}/`));
          return (
            <Link key={href} href={href} aria-current={active ? "page" : undefined} onClick={() => onNavigate()}>
              <span className="admin-nav-icon" aria-hidden="true">{icon}</span>
              {label}
            </Link>
          );
        })}
      </nav>
      <Link className="admin-sidebar-logout" href="/admin/login" replace onClick={() => onNavigate()}>
        <svg className="admin-nav-icon" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
          <path d="M11 4H5v16h6M10 12h10m-4-4 4 4-4 4" />
        </svg>
        Đăng xuất
      </Link>
    </aside>
  );
}
