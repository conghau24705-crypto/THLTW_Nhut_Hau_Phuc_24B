"use client";
import { useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { money } from "@/lib/store-api";
import StoreIcon from "./StoreIcon";

export function productImage(image) {
  if (!image || typeof image !== "string") return null;
  if (/^https?:\/\//i.test(image)) return image;
  const base = (process.env.NEXT_PUBLIC_LARAVEL_ASSET_URL || "http://127.0.0.1:8000").replace(/\/+$/, "");
  return image.startsWith("/storage/") ? `${base}${image}` : image.startsWith("storage/") ? `${base}/${image}` : `${base}/storage/${image.replace(/^\/+/, "")}`;
}

export function ProductVisual({ product, large = false }) {
  const src = productImage(product.image);
  const [failedSrc, setFailedSrc] = useState(null);
  return <div className={`store-product-visual ${large ? "large" : ""}`}>
    {src && failedSrc !== src ? <Image src={src} alt={product.name} fill unoptimized sizes={large ? "50vw" : "(max-width: 680px) 50vw, 25vw"} onError={() => setFailedSrc(src)}/> :
      <div className="store-image-placeholder" aria-label="Chưa có ảnh sản phẩm"><StoreIcon name="box" size={large ? 72 : 46}/><span>THLTW MARKET</span></div>}
  </div>;
}
export function ProductPrice({ product }) {
  const sale = product.sale_price != null && Number(product.sale_price) < Number(product.price);
  return <div className="store-price"><strong>{money(sale ? product.sale_price : product.price)}</strong>{sale && <del>{money(product.price)}</del>}</div>;
}
export default function ProductCard({ product }) {
  return <article className="store-product-card">
    <Link href={product.slug ? `/products/${encodeURIComponent(product.slug)}` : `/products/id/${product.id}`} className="store-product-link">
      <ProductVisual product={product}/>
      <div className="store-card-body">
        <span className="store-category">{product.category?.name || "Sản phẩm"}</span>
        <h3>{product.name}</h3>
        <ProductPrice product={product}/>
        <span className="store-card-arrow" aria-hidden="true"><StoreIcon name="arrow" size={17}/></span>
      </div>
    </Link>
  </article>;
}
