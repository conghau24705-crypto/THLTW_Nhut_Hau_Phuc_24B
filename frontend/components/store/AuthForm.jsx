"use client";
import { useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import Link from "next/link";
import { useStoreSession } from "./StoreFrame";
import { storeRequest, errorText } from "@/lib/store-api";

export default function AuthForm({ mode }) {
  const register = mode === "register";
  const { setMember } = useStoreSession();
  const router = useRouter();
  const params = useSearchParams();
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  async function submit(event) {
    event.preventDefault(); setError(""); setBusy(true);
    const values = Object.fromEntries(new FormData(event.currentTarget));
    try {
      const data = await storeRequest(`/auth/${register ? "register" : "login"}`, { method: "POST", body: values });
      setMember(data.member);
      const next = params.get("next");
      router.replace(next && /^\/(?!\/)[^\\]*$/.test(next) ? next : "/account");
    } catch (e) { setError(errorText(e)); } finally { setBusy(false); }
  }
  const next = params.get("next");
  const switchUrl = (register ? "/login" : "/register") + (next ? `?next=${encodeURIComponent(next)}` : "");
  return <div className="store-auth-wrap"><div className="store-form-card">
    <div className="store-eyebrow"><span/> TÀI KHOẢN KHÁCH</div>
    <h1>{register ? "Tạo tài khoản" : "Đăng nhập"}</h1>
    <p className="store-muted">{register ? "Đăng ký để lưu hồ sơ và mua hàng." : "Đăng nhập để quản lý hồ sơ và giỏ hàng."}</p>
    <form className="store-form" onSubmit={submit}>
      {register && <label>Họ và tên<input name="full_name" required maxLength={150} autoComplete="name"/></label>}
      <label>Email<input type="email" name="email" required maxLength={150} autoComplete="email"/></label>
      <label>Mật khẩu<input type="password" name="password" required minLength={register ? 6 : undefined} autoComplete={register ? "new-password" : "current-password"}/></label>
      {register && <>
        <label>Xác nhận mật khẩu<input type="password" name="password_confirmation" required autoComplete="new-password"/></label>
        <label>Số điện thoại<input name="phone" maxLength={20} autoComplete="tel"/></label>
        <label>Địa chỉ<input name="address" maxLength={255} autoComplete="street-address"/></label>
      </>}
      {error && <p className="store-error" role="alert">{error}</p>}
      <button className="store-primary" disabled={busy}>{busy ? "Đang xử lý..." : register ? "Đăng ký" : "Đăng nhập"}</button>
    </form>
    <p className="store-form-switch">{register ? "Đã có tài khoản?" : "Chưa có tài khoản?"} <Link href={switchUrl}>{register ? "Đăng nhập" : "Đăng ký"}</Link></p>
  </div></div>;
}
