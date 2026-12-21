"use client";

import Link from "next/link";
import { useState } from "react";

export default function AdminDemoForm({ children, title, itemLabel, isEdit, backHref }) {
  const [message, setMessage] = useState("");

  function submit(event) {
    event.preventDefault();
    setMessage(`${isEdit ? "Đã gửi yêu cầu cập nhật" : "Đã gửi yêu cầu thêm"} ${itemLabel.toLocaleLowerCase("vi")} ở chế độ demo. Danh sách vẫn dùng dữ liệu mẫu.`);
  }

  return (
    <form className="dashboard-panel admin-demo-form" onSubmit={submit} onChange={() => setMessage("")}>
      {title && <h2>{title}</h2>}
      {children}
      <div className="admin-form-actions">
        <button className="admin-primary" type="submit">{isEdit ? "Cập nhật" : "Thêm mới"}</button>
        {backHref && <Link className="admin-secondary" href={backHref}>{isEdit ? "Hủy" : "Quay lại"}</Link>}
      </div>
      <p className="admin-form-message" role="status">{message}</p>
    </form>
  );
}
