"use client";

import Link from "next/link";
import { useState } from "react";
import CartStatus from "@/components/commerce/CartStatus";
import { canOrder, commerceRequest, formatTotal, lineTotal, useCart } from "@/lib/commerce";

export default function CheckoutPage() {
  const { result, retry } = useCart();
  const [busy, setBusy] = useState(false);
  const [failure, setFailure] = useState(null);
  const [order, setOrder] = useState(null);
  const items = result?.items ?? [];
  const ready = items.every(canOrder);

  // Chỉ gửi thông tin giao hàng. Laravel kiểm tra giỏ, tính tổng và trả mã đơn.
  async function placeOrder(event) {
    event.preventDefault();
    if (busy || !items.length || !ready) return;
    const delivery = Object.fromEntries(new FormData(event.currentTarget));
    setBusy(true);
    setFailure(null);
    try {
      setOrder(await commerceRequest("/orders", { method: "POST", body: delivery }));
    } catch (error) {
      setFailure(error);
    } finally {
      setBusy(false);
    }
  }

  if (order) {
    return (
      <section className="mx-auto w-full max-w-3xl space-y-4 px-4 py-8" role="status">
        <h1 className="text-2xl font-bold">Đặt hàng thành công</h1>
        <p>Mã đơn hàng <strong>#{order.id}</strong></p>
        <p>Tổng tiền {formatTotal(Math.round(Number(order.total) * 100))}</p>
        <Link className="underline" href="/products">Tiếp tục mua sắm</Link>
      </section>
    );
  }

  return (
    <section className="mx-auto w-full max-w-3xl space-y-5 px-4 py-8">
      <Link className="underline" href="/cart">Quay về giỏ hàng</Link>
      <h1 className="text-2xl font-bold">Xác nhận đặt hàng</h1>
      {!items.length ? <CartStatus result={result} retry={retry} next="/checkout" /> : (
        <>
          <ul className="space-y-2">
            {items.map((item) => (
              <li key={item.id} className="flex flex-wrap justify-between gap-2 border-b border-current/20 pb-2">
                <span>{item.product?.name ?? `Sản phẩm #${item.product_id}`} × {item.quantity}</span>
                {item.product && <span>{formatTotal(lineTotal(item))}</span>}
              </li>
            ))}
          </ul>
          <p className="font-semibold">Tạm tính {formatTotal(items.reduce((sum, item) => sum + lineTotal(item), 0))}</p>
          {!ready && <p role="alert">Giỏ hàng có sản phẩm không đủ điều kiện đặt hàng. Vui lòng cập nhật giỏ.</p>}
          <form onSubmit={placeOrder}>
            <fieldset disabled={busy || !ready} className="grid gap-4">
              <legend className="mb-3 text-lg font-semibold">Thông tin giao hàng</legend>
              <label className="grid gap-1">
                Họ tên người nhận
                <input className="rounded border p-2" name="customer_name" required maxLength={100} autoComplete="shipping name" />
              </label>
              <label className="grid gap-1">
                Số điện thoại
                <input className="rounded border p-2" name="phone" type="tel" required maxLength={20} autoComplete="shipping tel" />
              </label>
              <label className="grid gap-1">
                Địa chỉ giao hàng
                <textarea className="rounded border p-2" name="shipping_address" required maxLength={255} autoComplete="shipping street-address" />
              </label>
              <label className="grid gap-1">
                Phương thức thanh toán
                <select className="rounded border bg-background p-2" name="payment_method" defaultValue="cod">
                  <option value="cod">Thanh toán khi nhận hàng (COD)</option>
                </select>
              </label>
              <button className="justify-self-start rounded border px-4 py-2 font-semibold" type="submit">
                {busy ? "Đang đặt hàng…" : "Xác nhận đặt hàng"}
              </button>
            </fieldset>
            {failure && <p className="mt-3" role="alert">{failure.message} {failure.status === 401 &&
              <Link className="underline" href="/login?next=%2Fcheckout">Đăng nhập</Link>}</p>}
          </form>
        </>
      )}
    </section>
  );
}
