import { useState } from "react";
import { adminRequest } from "@/lib/admin-api";

export default function AdminTopbar({ menuButtonRef, menuOpen, sidebarHidden, onToggleMenu, onToggleSidebar }) {
  const [error, setError] = useState("");
  const [pending, setPending] = useState(false);

  async function logout() {
    setPending(true);
    setError("");
    try {
      await adminRequest("/admin/logout", { method: "POST" });
      window.location.replace("/admin/login");
    } catch (failure) {
      setError(failure.message);
      setPending(false);
    }
  }

  return (
    <header className="admin-topbar">
      <div className="topbar-start">
        <button className="admin-sidebar-toggle" type="button" aria-expanded={!sidebarHidden} aria-controls="admin-sidebar" onClick={onToggleSidebar}>
          <svg className="admin-sidebar-toggle-icon" width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"
            fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round">
            <path d="M3 5h14" />
            <path d="M3 10h14" />
            <path d="M3 15h14" />
          </svg>
          <span className="visually-hidden">{sidebarHidden ? "Hiện Sidebar" : "Ẩn Sidebar"}</span>
        </button>
        <button className="admin-menu-toggle" ref={menuButtonRef} type="button" aria-expanded={menuOpen} aria-controls="admin-sidebar" onClick={onToggleMenu}>
          <span aria-hidden="true">☰</span><span className="visually-hidden">{menuOpen ? "Đóng menu" : "Mở menu"}</span>
        </button>
        <span className="topbar-label">Quản trị cửa hàng</span>
      </div>
      <div className="topbar-actions">
        {error && <span role="alert">{error}</span>}
        <button className="admin-secondary" type="button" disabled={pending} onClick={logout}>Đăng xuất</button>
      </div>
    </header>
  );
}
