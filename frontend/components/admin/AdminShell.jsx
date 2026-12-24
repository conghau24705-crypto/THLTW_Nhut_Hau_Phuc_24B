"use client";

import { useRef, useState } from "react";
import { useAdminAppearance } from "./AdminAppearance";
import DashboardRain from "./DashboardRain";
import AdminSidebar from "./sidebar/AdminSidebar";
import AdminTopbar from "./topbar/AdminTopbar";

export default function AdminShell({ children }) {
  const [menuOpen, setMenuOpen] = useState(false);
  const [sidebarHidden, setSidebarHidden] = useState(false);
  const { appearance } = useAdminAppearance();
  const menuButton = useRef(null);
  const sidebar = useRef(null);

  function closeMenu(restoreFocus = false) {
    setMenuOpen(false);
    if (restoreFocus) menuButton.current?.focus();
  }

  function toggleMenu() {
    if (menuOpen) {
      closeMenu(true);
      return;
    }
    setMenuOpen(true);
    requestAnimationFrame(() => sidebar.current?.querySelector("nav a")?.focus());
  }

  return (
    <div data-reduce-motion={appearance.reduceMotion} className={`admin-shell admin-glass admin-scene admin-dark${menuOpen ? " menu-open" : ""}${sidebarHidden ? " sidebar-hidden" : ""}`} style={{
      "--dashboard-blur": `${appearance.blur}px`,
      "--admin-sidebar-opacity": `${appearance.contrast ? 95 : appearance.shade - 10}%`,
      "--admin-panel-opacity": `${appearance.contrast ? 95 : Math.min(100, appearance.shade + 9)}%`,
      "--admin-metric-opacity": `${appearance.contrast ? 95 : appearance.shade - 17}%`,
    }} onKeyDown={(event) => {
      if (event.key === "Escape" && menuOpen) closeMenu(true);
    }}>
      <DashboardRain enabled={appearance.rain && !appearance.reduceMotion} />
      <a className="admin-skip" href="#admin-main">Đến nội dung chính</a>
      {menuOpen && <button className="admin-backdrop" tabIndex={-1} aria-label="Đóng điều hướng" onClick={() => closeMenu(true)} />}
      <AdminSidebar sidebarRef={sidebar} onNavigate={closeMenu} />
      <div className="admin-workspace">
        <AdminTopbar
          menuButtonRef={menuButton}
          menuOpen={menuOpen}
          sidebarHidden={sidebarHidden}
          onToggleMenu={toggleMenu}
          onToggleSidebar={() => setSidebarHidden((hidden) => !hidden)}
        />
        <main className="admin-main" id="admin-main" tabIndex={-1}>{children}</main>
      </div>
    </div>
  );
}
