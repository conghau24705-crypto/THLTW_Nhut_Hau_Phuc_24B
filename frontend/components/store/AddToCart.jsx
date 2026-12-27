"use client";
import { useState } from "react";
import { useRouter, usePathname } from "next/navigation";
import Link from "next/link";
import { useStoreSession } from "./StoreFrame";
import { storeRequest, errorText } from "@/lib/store-api";
import StoreIcon from "./StoreIcon";

export default function AddToCart({ product }) {
  const { member } = useStoreSession();
  const [quantity, setQuantity] = useState(1);
  const [message, setMessage] = useState("");
  const [failed, setFailed] = useState(false);
  const [busy, setBusy] = useState(false);
  const router = useRouter();
  const pathname = usePathname();
  const stock = Number(product.stock) || 0;
  async function add(event) {
    event.preventDefault();
    setMessage("");
    if (!member) { router.push(`/login?next=${encodeURIComponent(pathname)}`); return; }
    setBusy(true);
    try {
      await storeRequest("/cart/items", { method: "POST", body: { product_id: product.id, quantity } });
      setFailed(false); setMessage("Đã thêm vào giỏ hàng.");
    } catch (error) {
      setFailed(true); setMessage(errorText(error));
      if (error.status === 401) router.push(`/login?next=${encodeURIComponent(pathname)}`);
    } finally { setBusy(false); }
  }
  return <form onSubmit={add} className="store-add-form">
    <div className="store-add-row">
      <label className="store-quantity">Số lượng
        <input type="number" min="1" max={stock || 1} required value={quantity} disabled={!stock} onChange={e => setQuantity(Number(e.target.value))}/>
      </label>
      <button className="store-primary" disabled={!stock || busy} type="submit"><StoreIcon name="bag"/>{busy ? "Đang thêm..." : "Thêm vào giỏ"}</button>
    </div>
    {message && <p className={failed ? "store-error" : "store-success"} role={failed ? "alert" : "status"}>{message} {!failed && <Link href="/cart">Xem giỏ hàng</Link>}</p>}
  </form>;
}
