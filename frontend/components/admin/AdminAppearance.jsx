"use client";

import { createContext, useContext, useEffect, useState } from "react";

export const defaultBlur = 9;
export const maxBlur = 24;
export const chartMetrics = {
  orders: "Đơn đã tạo",
  paid_orders: "Đơn đã thanh toán",
  paid_total: "Giá trị đơn đã thanh toán",
  shipping: "Đơn đang giao",
  cancelled: "Đơn đã hủy",
};
export const chartPeriods = [7, 14, 30];
export const defaultAppearance = {
  rain: true, blur: defaultBlur, shade: 68, contrast: false, reduceMotion: false,
  chartMode: "bars", chartMetric: "orders", chartPeriod: 7,
};
const storageKey = "mo-hinh-shop:admin-appearance";
const AppearanceContext = createContext(null);

function readAppearance() {
  try {
    const stored = JSON.parse(localStorage.getItem(storageKey));
    const value = typeof stored?.blur === "number" ? stored.blur : stored?.blur?.sidebar;
    const blur = Number.isInteger(value) && value >= 0 && value <= maxBlur ? value : defaultBlur;
    return {
      rain: typeof stored?.rain === "boolean" ? stored.rain : defaultAppearance.rain,
      blur,
      shade: Number.isInteger(stored?.shade) && stored.shade >= 40 && stored.shade <= 95 ? stored.shade : defaultAppearance.shade,
      contrast: stored?.contrast === true,
      reduceMotion: stored?.reduceMotion === true,
      chartMode: stored?.chartMode === "line" ? "line" : defaultAppearance.chartMode,
      chartMetric: Object.hasOwn(chartMetrics, stored?.chartMetric) ? stored.chartMetric : defaultAppearance.chartMetric,
      chartPeriod: chartPeriods.includes(stored?.chartPeriod) ? stored.chartPeriod : defaultAppearance.chartPeriod,
    };
  } catch {
    return defaultAppearance;
  }
}

export function AdminAppearanceProvider({ children }) {
  const [appearance, setAppearance] = useState(defaultAppearance);
  const [storageFailed, setStorageFailed] = useState(false);

  useEffect(() => {
    const frame = requestAnimationFrame(() => setAppearance(readAppearance()));
    return () => cancelAnimationFrame(frame);
  }, []);

  function update(next) {
    setAppearance(next);
    try {
      localStorage.setItem(storageKey, JSON.stringify(next));
      setStorageFailed(false);
    } catch {
      setStorageFailed(true);
    }
  }

  return <AppearanceContext.Provider value={{ appearance, update, storageFailed }}>{children}</AppearanceContext.Provider>;
}

export function useAdminAppearance() {
  return useContext(AppearanceContext);
}
