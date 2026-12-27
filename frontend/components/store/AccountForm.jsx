"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { useStoreSession } from "./StoreFrame";
import { storeRequest, errorText } from "@/lib/store-api";

export default function AccountForm() {
  const { member, setMember, logout } = useStoreSession();
  const [profile, setProfile] = useState(null);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    let active = true;
    storeRequest("/auth/me").then(data => {
      if (active) setProfile(data?.data || data);
    }).catch(e => { if (active && e.status !== 401) setError(errorText(e)); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, []);
  async function save(event) {
    event.preventDefault(); setError(""); setSuccess(""); setBusy(true);
    const form = new FormData(event.currentTarget);
    if (!form.get("avatar")?.size) form.delete("avatar");
    try {
      const data = await storeRequest("/auth/me", { method: "PATCH", body: form });
      setProfile(data.member); setMember(data.member); setSuccess(data.message || "Đã lưu hồ sơ.");
      const file = document.getElementById("member-avatar");
      if (file) file.value = "";
    } catch (e) { setError(errorText(e)); } finally { setBusy(false); }
  }
  async function signOut() {
    try { await logout(); setProfile(null); } catch (e) { setError(errorText(e)); }
  }
  if (loading) return <div className="store-notice">Đang tải hồ sơ...</div>;
  if (!profile) return <div className="store-empty"><h1>Hồ sơ khách hàng</h1>{error && <p className="store-error">{error}</p>}<p>Vui lòng đăng nhập để xem và sửa hồ sơ.</p><Link className="store-primary" href="/login?next=/account">Đăng nhập</Link></div>;
  return <div className="store-auth-wrap"><div className="store-form-card">
    <div className="store-eyebrow"><span/> TÀI KHOẢN KHÁCH</div>
    <h1>Hồ sơ cá nhân</h1>
    <form className="store-form" onSubmit={save}>
      <label>Họ và tên<input name="full_name" defaultValue={profile.full_name || ""} required maxLength={150} autoComplete="name"/></label>
      <label>Email<input value={profile.email || ""} readOnly type="email"/><small>Email không thể thay đổi.</small></label>
      <label>Số điện thoại<input name="phone" defaultValue={profile.phone || ""} maxLength={20} autoComplete="tel"/></label>
      <label>Địa chỉ<input name="address" defaultValue={profile.address || ""} maxLength={255} autoComplete="street-address"/></label>
      <label>Ảnh đại diện<input id="member-avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"/><small>JPG, PNG hoặc WEBP, tối đa 2 MB.</small></label>
      {error && <p className="store-error" role="alert">{error}</p>}
      {success && <p className="store-success" role="status">{success}</p>}
      <button className="store-primary" disabled={busy}>{busy ? "Đang lưu..." : "Lưu hồ sơ"}</button>
    </form>
    {member && <button className="store-logout" type="button" onClick={signOut}>Đăng xuất</button>}
  </div></div>;
}
