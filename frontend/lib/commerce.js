"use client";

import { useEffect, useState } from "react";

export async function commerceRequest(path, { method = "GET", body, signal } = {}) {
  const response = await fetch(`/api/commerce${path}`, {
    method,
    headers: {
      "X-Store-Request": "1",
      ...(body && { "Content-Type": "application/json" }),
    },
    body: body && JSON.stringify(body),
    cache: "no-store",
    signal,
  });
  if (response.status === 204) return null;
  const payload = await response.json().catch(() => null);
  if (!response.ok || !payload?.data) {
    const details = Object.values(payload?.errors ?? {}).flat().join(" ");
    const error = new Error(details || payload?.message || "Không tải được dữ liệu. Vui lòng thử lại.");
    error.status = response.status;
    throw error;
  }
  return payload.data;
}

// Đọc lại giỏ từ Laravel khi tải trang hoặc khi người mua chọn thử lại.
export function useCart() {
  const [result, setResult] = useState(null);
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    commerceRequest("/cart", { signal: controller.signal })
      .then(({ items }) => {
        if (!controller.signal.aborted) setResult({ items });
      })
      .catch((failure) => {
        if (!controller.signal.aborted) setResult({ failure });
      });
    return () => controller.abort();
  }, [attempt]);

  return {
    result,
    setItems: (items) => setResult({ items }),
    retry: () => {
      setResult(null);
      setAttempt((value) => value + 1);
    },
  };
}

const currency = new Intl.NumberFormat("vi-VN", {
  style: "currency",
  currency: "VND",
  maximumFractionDigits: 2,
});

// Tính phần hiển thị theo đơn giá Laravel trả về. Laravel tự tính lại tổng khi đặt hàng.
export function lineTotal({ product, quantity }) {
  return Math.round(Number(product?.sale_price ?? product?.price ?? 0) * 100) * quantity;
}

export function formatTotal(cents) {
  return currency.format(cents / 100);
}

export function canOrder({ product, quantity }) {
  return Boolean(product && Number(product.status) === 1 && Number(product.stock) >= quantity);
}
