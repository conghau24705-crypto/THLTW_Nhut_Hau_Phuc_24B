"use client";

import Link from "next/link";
import { useState } from "react";
import CartStatus from "@/components/commerce/CartStatus";
import { canOrder, commerceRequest, formatTotal, lineTotal, useCart } from "@/lib/commerce";

function CartLine({ item, busy, onChange }) {
  const [quantity, setQuantity] = useState(String(item.quantity));

  return (
    <li className="space-y-3 border-b border-current/20 py-4">
      <div className="flex flex-wrap justify-between gap-2">
        <h2 className="font-semibold">{item.product?.name ?? `Sản phẩm #${item.product_id}`}</h2>
        {item.product && <p>{formatTotal(lineTotal(item))}</p>}
      </div>
      {!canOrder(item) && <p>Sản phẩm đã ngừng bán hoặc số lượng trong giỏ vượt tồn kho.</p>}
      <form
        className="flex flex-wrap items-end gap-3"
        onSubmit={(event) => {
          event.preventDefault();
          onChange(item.id, "PATCH", { quantity: Number(quantity) });
        }}
      >
        <label className="grid gap-1">
          Số lượng
          <input className="w-24 rounded border px-2 py-1" type="number" min="1" step="1" required
            value={quantity} disabled={busy} onChange={(event) => setQuantity(event.target.value)} />
        </label>
        <button type="submit" className="rounded border px-3 py-1"
          disabled={busy || Number(quantity) === item.quantity}>Cập nhật</button>
        <button type="button" className="rounded border px-3 py-1" disabled={busy}
          onClick={() => onChange(item.id, "DELETE")}>Xóa</button>
      </form>
    </li>
  );
}

export default function CartPage() {
  const { result, setItems, retry } = useCart();
  const [busy, setBusy] = useState(false);
  const [failure, setFailure] = useState(null);
  const [feedback, setFeedback] = useState("");
  const items = result?.items ?? [];
  const total = items.reduce((sum, item) => sum + lineTotal(item), 0);
  const ready = items.every(canOrder);

  // PATCH và DELETE dùng ID của dòng giỏ, còn thao tác thêm trên trang sản phẩm dùng product_id.
  async function changeItem(id, method, body) {
    setBusy(true);
    setFailure(null);
    setFeedback("");
    try {
      const saved = await commerceRequest(`/cart/items/${id}`, { method, body });
      setItems(saved
        ? items.map((item) => item.id === id ? saved : item)
        : items.filter((item) => item.id !== id));
      setFeedback(saved ? "Đã cập nhật số lượng." : "Đã xóa sản phẩm khỏi giỏ.");
    } catch (error) {
      setFailure(error);
    } finally {
      setBusy(false);
    }
  }

  return (
    <section className="mx-auto w-full max-w-3xl space-y-5 px-4 py-8">
      <h1 className="text-2xl font-bold">Giỏ hàng</h1>
      {failure && <p role="alert">{failure.message} {failure.status === 401 &&
        <Link className="underline" href="/login?next=%2Fcart">Đăng nhập</Link>}</p>}
      {feedback && <p role="status">{feedback}</p>}
      {!items.length ? <CartStatus result={result} retry={retry} next="/cart" /> : (
        <>
          <ul>
            {items.map((item) => <CartLine key={`${item.id}:${item.quantity}`} item={item} busy={busy} onChange={changeItem} />)}
          </ul>
          <p className="text-lg font-semibold">Tạm tính {formatTotal(total)}</p>
          {ready && !busy && <Link className="inline-block rounded border px-4 py-2 font-semibold" href="/checkout">Tiến hành đặt hàng</Link>}
          {!ready && <p>Điều chỉnh hoặc xóa các sản phẩm không đủ điều kiện trước khi đặt hàng.</p>}
        </>
      )}
    </section>
  );
}
