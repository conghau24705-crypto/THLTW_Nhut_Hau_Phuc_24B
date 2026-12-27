import Link from "next/link";
import { publicCatalog } from "@/lib/store-server";
import ProductCard from "./ProductCard";
import StoreIcon from "./StoreIcon";

export default async function ProductList({ home = false, page = 1 }) {
  let result;
  try { result = await publicCatalog(`/products?page=${page}`); }
  catch { return <div className="store-notice" role="alert">Chưa tải được sản phẩm. Vui lòng kiểm tra kết nối Laravel và thử lại. <Link href={home ? "/" : "/products"}>Thử lại</Link></div>; }
  const products = result?.data || [];
  const meta = result?.meta || {};
  return <section className="store-catalog">
    <div className="store-section-heading">
      <div><div className="store-eyebrow"><span/> DANH MỤC CỬA HÀNG</div><h2>{home ? "Sản phẩm tại cửa hàng" : "Tất cả sản phẩm"}</h2></div>
      {home && <Link className="store-text-link" href="/products">Xem tất cả <StoreIcon name="arrow" size={18}/></Link>}
    </div>
    {products.length ? <div className="store-product-grid">{(home ? products.slice(0, 8) : products).map(product => <ProductCard key={product.id} product={product}/>)}</div>
      : <div className="store-notice">Hiện chưa có sản phẩm đang bán.</div>}
    {!home && meta.last_page > 1 && <nav className="store-pagination" aria-label="Phân trang sản phẩm">
      {page > 1 && <Link href={`/products?page=${page - 1}`}>← Trang trước</Link>}
      <span>Trang {page} / {meta.last_page}</span>
      {page < meta.last_page && <Link href={`/products?page=${page + 1}`}>Trang sau →</Link>}
    </nav>}
  </section>;
}
