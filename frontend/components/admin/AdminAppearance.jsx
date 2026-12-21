"use client";

import { createContext, useContext, useEffect, useState } from "react";

export const defaultBlur = 9;
export const maxBlur = 24;
const defaults = { rain: true, blur: defaultBlur };
const storageKey = "mo-hinh-shop:admin-appearance";
const AppearanceContext = createContext(null);

function readAppearance() {
  try {
    const stored = JSON.parse(localStorage.getItem(storageKey));
    const value = typeof stored?.blur === "number" ? stored.blur : stored?.blur?.sidebar;
    const blur = Number.isInteger(value) && value >= 0 && value <= maxBlur ? value : defaultBlur;
    return { rain: typeof stored?.rain === "boolean" ? stored.rain : defaults.rain, blur };
  } catch {
    return defaults;
  }
}

export function AdminAppearanceProvider({ children }) {
  const [appearance, setAppearance] = useState(defaults);

  useEffect(() => {
    const frame = requestAnimationFrame(() => setAppearance(readAppearance()));
    return () => cancelAnimationFrame(frame);
  }, []);

  function update(next) {
    setAppearance(next);
    try {
      localStorage.setItem(storageKey, JSON.stringify(next));
    } catch {
      // Keep the current setting for this visit when browser storage is unavailable.
    }
  }

  return <AppearanceContext.Provider value={{ appearance, update }}>{children}</AppearanceContext.Provider>;
}

export function useAdminAppearance() {
  return useContext(AppearanceContext);
}
