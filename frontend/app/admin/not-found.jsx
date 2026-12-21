import Link from "next/link";

export default function AdminNotFound() {
  return (
    <main className="admin-not-found admin-scene" aria-labelledby="admin-not-found-title">
      <strong>404</strong>
      <h1 id="admin-not-found-title">Không tìm thấy trang quản trị</h1>
      <p>Đường dẫn hoặc bản ghi bạn tìm không tồn tại. Hãy kiểm tra lại địa chỉ hoặc về trang Tổng quan.</p>
      <Link className="admin-primary" href="/admin">Về Tổng quan</Link>
    </main>
  );
}
