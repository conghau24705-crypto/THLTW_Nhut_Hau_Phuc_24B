"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import AdminBrandMark from "./AdminBrandMark";

const demoAccount = { username: "demo-admin", password: "mo-hinh-demo" };

export default function DemoLogin() {
  const router = useRouter();
  const [error, setError] = useState("");
  const [welcoming, setWelcoming] = useState(false);
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");

  function fillDemoAccount() {
    setUsername(demoAccount.username);
    setPassword(demoAccount.password);
    setError("");
  }

  function submit(event) {
    event.preventDefault();
    if (username !== demoAccount.username || password !== demoAccount.password) {
      setError("Thông tin đăng nhập demo chưa khớp.");
      return;
    }

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      router.replace("/admin");
      return;
    }
    setWelcoming(true);
  }

  if (welcoming) {
    return (
      <main className="admin-login-screen admin-scene admin-dark">
        <h1 className="admin-welcome" onAnimationEnd={() => router.replace("/admin")}>Chào mừng, Quản trị viên</h1>
      </main>
    );
  }

  return (
    <main className="admin-login-screen admin-scene admin-dark">
      <div className="admin-login-card admin-glass-panel">
        <AdminBrandMark />
        <h1>Đăng nhập quản trị</h1>
        <form onSubmit={submit} aria-describedby="demo-credentials">
          <label htmlFor="admin-username">Tên đăng nhập</label>
          <input id="admin-username" name="username" autoComplete="username" value={username} onChange={(event) => setUsername(event.target.value)} required />
          <label htmlFor="admin-password">Mật khẩu</label>
          <input id="admin-password" name="password" type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
          {error && <p role="alert" className="login-error">{error}</p>}
          <button className="admin-primary" type="submit">Đăng nhập</button>
        </form>
        <div className="admin-demo-credentials" id="demo-credentials">
          <p>Tài khoản mẫu</p>
          <dl>
            <div><dt>Tên đăng nhập</dt><dd><code>{demoAccount.username}</code></dd></div>
            <div><dt>Mật khẩu</dt><dd><code>{demoAccount.password}</code></dd></div>
          </dl>
          <button className="admin-secondary" type="button" onClick={fillDemoAccount}>Điền tài khoản mẫu</button>
        </div>
      </div>
    </main>
  );
}
