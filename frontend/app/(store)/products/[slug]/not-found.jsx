import Link from "next/link";
export default function ProductNotFound() {
  return <div className="store-empty"><div className="store-eyebrow"><span/> 404</div><h1>Không tìm thấy sản phẩm</h1><p>Sản phẩm có thể đã ngừng bán hoặc đường dẫn không còn đúng.</p><Link className="store-primary" href="/products">Về danh sách sản phẩm</Link></div>;
}
