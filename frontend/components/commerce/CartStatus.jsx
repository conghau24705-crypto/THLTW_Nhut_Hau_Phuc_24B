import Link from "next/link";

export default function CartStatus({ result, retry, next }) {
  if (!result) return <p role="status">Đang tải giỏ hàng…</p>;
  if (result.failure) {
    return (
      <div className="space-y-3">
        <p role="alert">{result.failure.message}</p>
        {result.failure.status === 401 ? (
          <Link className="underline" href={`/login?next=${encodeURIComponent(next)}`}>Đăng nhập</Link>
        ) : (
          <button type="button" className="underline" onClick={retry}>Thử lại</button>
        )}
      </div>
    );
  }
  return (
    <div className="space-y-3">
      <p>Giỏ hàng đang trống.</p>
      <Link className="underline" href="/products">Xem sản phẩm</Link>
    </div>
  );
}
