"use client";
import { createContext, useContext, useEffect, useState } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { storeRequest } from "@/lib/store-api";
import StoreBrand from "./StoreBrand";
import StoreIcon from "./StoreIcon";

const Session = createContext(null);
export function useStoreSession() { return useContext(Session); }

export default function StoreFrame({ children }) {
  const [member, setMember] = useState(null);
  const [menu, setMenu] = useState(false);
  const pathname = usePathname();
  useEffect(() => {
    let active = true;
    storeRequest("/auth/me").then(data => { if (active) setMember(data?.data || data); }).catch(() => {});
    return () => { active = false; };
  }, []);
  async function logout() {
    try {
      await storeRequest("/auth/logout", { method: "POST" });
      setMember(null);
    } catch (error) {
      if (error.status === 401) setMember(null);
      else throw error;
    }
  }
  return <Session.Provider value={{ member, setMember, logout }}>
    <div className="store-app">
      <a className="store-skip" href="#store-main">Đến nội dung chính</a>
      <header className="store-header">
        <div className="store-container store-header-inner">
          <StoreBrand />
          <button className="store-menu-toggle" type="button" aria-label={menu ? "Đóng menu" : "Mở menu"} aria-expanded={menu} onClick={() => setMenu(!menu)}><StoreIcon name={menu ? "close" : "menu"}/></button>
          <nav className={`store-nav ${menu ? "is-open" : ""}`} aria-label="Điều hướng cửa hàng">
            <Link className={pathname === "/" ? "active" : ""} href="/" onClick={() => setMenu(false)}>Trang chủ</Link>
            <Link className={pathname.startsWith("/products") ? "active" : ""} href="/products" onClick={() => setMenu(false)}>Sản phẩm</Link>
          </nav>
          <div className="store-actions">
            <Link className="store-account-link" href={member ? "/account" : "/login"}><StoreIcon name="user"/><span>{member ? "Tài khoản" : "Đăng nhập"}</span></Link>
            <Link className="store-cart-link" href="/cart" aria-label="Giỏ hàng"><StoreIcon name="bag"/><span>Giỏ hàng</span></Link>
          </div>
        </div>
      </header>
      <main id="store-main" className="store-container store-main">{children}</main>
      <footer className="store-footer"><div className="store-container store-footer-inner"><StoreBrand/><span>THLTW Market · Cửa hàng trực tuyến</span><Link href="/products">Xem sản phẩm <StoreIcon name="arrow" size={16}/></Link></div></footer>
    </div>
  </Session.Provider>;
}
