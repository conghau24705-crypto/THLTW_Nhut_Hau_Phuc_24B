"use client";

import { useEffect, useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import AdminBrandMark from "./AdminBrandMark";
import { adminRequest } from "@/lib/admin-api";

export default function DemoLogin({ previewAccounts }) {
  const router = useRouter();
  const searchParams = useSearchParams();
  const initialAdmin = searchParams.get("fill") === "admin" ? previewAccounts?.admin : null;
  const [error, setError] = useState("");
  const [welcoming, setWelcoming] = useState(false);
  const [username, setUsername] = useState(initialAdmin?.username ?? "");
  const [password, setPassword] = useState(initialAdmin?.password ?? "");
  const [pending, setPending] = useState(false);
  const [suggestedAccount, setSuggestedAccount] = useState(initialAdmin ? "admin" : "");

  useEffect(() => {
    if (!welcoming) return undefined;
    // Animation is decorative; a canceled or skipped animation must not trap a valid login.
    const timer = window.setTimeout(() => window.location.replace("/admin"), 1400);
    return () => window.clearTimeout(timer);
  }, [welcoming, router]);

  function fillAdminAccount() {
    const account = previewAccounts?.admin;
    if (!account) return;
    setSuggestedAccount("admin");
    setUsername(account.username);
    setPassword(account.password);
    setError("");
  }

  function chooseAccount(accountType) {
    if (accountType === "admin") {
      fillAdminAccount();
      return;
    }
    if (accountType === "user" && previewAccounts?.user) {
      router.replace("/login?fill=user");
    }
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
      window.location.replace("/admin");
      return;
    }
    setWelcoming(true);
  }

  if (welcoming) {
    return (
      <main className="admin-login-screen admin-scene admin-dark">
        <h1 className="admin-welcome" onAnimationEnd={() => window.location.replace("/admin")}>Chào mừng, Quản trị viên</h1>
      </main>
    );
  }

  return (
    <main className="admin-login-screen admin-scene admin-dark">
      <div className="admin-login-card admin-glass-panel">
        <AdminBrandMark />
        <h1>Đăng nhập quản trị</h1>
        <form onSubmit={submit} aria-describedby={previewAccounts ? "login-fill-hint" : undefined} aria-busy={pending}>
          <label htmlFor="admin-username">Tên đăng nhập</label>
          <input id="admin-username" name="username" autoComplete="username" value={username} onChange={(event) => setUsername(event.target.value)} required />
          <label htmlFor="admin-password">Mật khẩu</label>
          <input id="admin-password" name="password" type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
          {error && <p role="alert" className="login-error">{error}</p>}
          <button className="admin-primary" type="submit" disabled={pending}>{pending ? "Đang đăng nhập…" : "Đăng nhập"}</button>
        </form>
        {previewAccounts && <label className="admin-login-assist" id="login-fill-hint">
          <span>Gợi ý tài khoản kiểm tra</span>
          <select value={suggestedAccount} disabled={pending} onChange={(event) => chooseAccount(event.target.value)}>
            <option value="">Chọn User hoặc Admin…</option>
            <option value="user">User · {previewAccounts.user.email}</option>
            <option value="admin">Admin · {previewAccounts.admin.username}</option>
          </select>
        </label>}
      </div>
    </main>
  );
}
