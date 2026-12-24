"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import AdminBrandMark from "./AdminBrandMark";
import { adminRequest } from "@/lib/admin-api";

export default function DemoLogin({ previewAccount }) {
  const router = useRouter();
  const [error, setError] = useState("");
  const [welcoming, setWelcoming] = useState(false);
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [pending, setPending] = useState(false);

  function fillDemoAccount() {
    setUsername(previewAccount.username);
    setPassword(previewAccount.password);
    setError("");
  }

  async function submit(event) {
    event.preventDefault();
    if (pending) return;
    setPending(true);
    setError("");
    try {
      await adminRequest("/admin/login", { method: "POST", body: { username, password } });
    } catch (failure) {
      setError(failure.message);
      setPending(false);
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
        <form onSubmit={submit} aria-describedby={previewAccount ? "demo-credentials" : undefined} aria-busy={pending}>
          <label htmlFor="admin-username">Tên đăng nhập</label>
          <input id="admin-username" name="username" autoComplete="username" value={username} onChange={(event) => setUsername(event.target.value)} required />
          <label htmlFor="admin-password">Mật khẩu</label>
          <input id="admin-password" name="password" type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
          {error && <p role="alert" className="login-error">{error}</p>}
          <button className="admin-primary" type="submit" disabled={pending}>{pending ? "Đang đăng nhập…" : "Đăng nhập"}</button>
        </form>
        {previewAccount && <div className="admin-demo-credentials" id="demo-credentials">
          <p>Tài khoản mẫu</p>
          <dl>
            <div><dt>Tên đăng nhập</dt><dd><code>{previewAccount.username}</code></dd></div>
            <div><dt>Mật khẩu</dt><dd><code>••••••••</code></dd></div>
          </dl>
          <button className="admin-secondary" type="button" disabled={pending} onClick={fillDemoAccount}>Tự điền tài khoản mẫu</button>
        </div>}
      </div>
    </main>
  );
}
