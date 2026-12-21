import Link from "next/link";

export default function AdminTopbar({ menuButtonRef, menuOpen, sidebarHidden, onToggleMenu, onToggleSidebar }) {
  return (
    <header className="admin-topbar">
      <div className="topbar-start">
        <button className="admin-sidebar-toggle" type="button" aria-expanded={!sidebarHidden} aria-controls="admin-sidebar" onClick={onToggleSidebar}>
          <span aria-hidden="true">☰</span><span className="visually-hidden">{sidebarHidden ? "Hiện Sidebar" : "Ẩn Sidebar"}</span>
        </button>
        <button className="admin-menu-toggle" ref={menuButtonRef} type="button" aria-expanded={menuOpen} aria-controls="admin-sidebar" onClick={onToggleMenu}>
          <span aria-hidden="true">☰</span><span className="visually-hidden">{menuOpen ? "Đóng menu" : "Mở menu"}</span>
        </button>
        <span className="topbar-label">Quản trị cửa hàng</span>
      </div>
      <div className="topbar-actions">
        <span className="demo-label">Dữ liệu mẫu</span>
        <Link className="admin-profile" href="/admin/login">
          <span className="profile-avatar" aria-hidden="true">AD</span>
          <span className="profile-title">Quản trị viên</span>
        </Link>
      </div>
    </header>
  );
}
