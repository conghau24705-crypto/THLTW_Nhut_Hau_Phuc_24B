import Link from "next/link";
import { notFound } from "next/navigation";
import { publicCatalog } from "@/lib/store-server";
import { ProductVisual, ProductPrice } from "./ProductCard";
import AddToCart from "./AddToCart";

export default async function ProductDetail({ lookup }) {
  let result;
  try { result = await publicCatalog(`/products/${lookup}`); }
  catch { return <div className="store-notice" role="alert">Không tải được sản phẩm. <Link href="/products">Về danh sách</Link></div>; }
  if (!result?.data) notFound();
  const product = result.data;
  return <div className="store-page">
    <nav className="store-breadcrumb" aria-label="Đường dẫn"><Link href="/">Trang chủ</Link><span>/</span><Link href="/products">Sản phẩm</Link><span>/</span><span>{product.name}</span></nav>
    <div className="store-detail">
      <ProductVisual product={product} large/>
      <div className="store-detail-copy">
        <div className="store-eyebrow"><span/> {product.category?.name || "SẢN PHẨM"}</div>
        <h1>{product.name}</h1>
        {product.brand?.name && <p className="store-muted">Thương hiệu: {product.brand.name}</p>}
        <ProductPrice product={product}/>
        <p className="store-description">{product.description || "Sản phẩm chưa có mô tả."}</p>
        <p className="store-stock">{Number(product.stock) > 0 ? `Còn ${product.stock} sản phẩm` : "Hết hàng"}</p>
        <AddToCart product={product}/>
      </div>
    </div>
  </div>;
}
