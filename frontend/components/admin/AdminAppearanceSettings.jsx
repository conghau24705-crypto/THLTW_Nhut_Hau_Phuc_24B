"use client";

import { defaultBlur, maxBlur, useAdminAppearance } from "./AdminAppearance";

export default function AdminAppearanceSettings() {
  const { appearance, update } = useAdminAppearance();

  return (
    <div className="admin-appearance-grid">
      <section className="dashboard-panel admin-appearance-settings" aria-labelledby="appearance-title">
        <h2 id="appearance-title">Hiệu ứng giao diện</h2>
        <label className="admin-rain-setting">
          <input type="checkbox" checked={appearance.rain} onChange={(event) => update({ ...appearance, rain: event.target.checked })} />
          Hiệu ứng mưa
        </label>
        <label className="admin-blur-setting">
          <span>Độ mờ nền</span>
          <input
            type="range"
            min={0}
            max={maxBlur}
            value={appearance.blur}
            aria-valuetext={`${appearance.blur} px`}
            onChange={(event) => update({ ...appearance, blur: event.target.valueAsNumber })}
          />
          <span aria-hidden="true">{appearance.blur} px</span>
        </label>
        <button className="admin-secondary" type="button" onClick={() => update({ ...appearance, blur: defaultBlur })}>
          Đặt lại độ mờ
        </button>
      </section>
      <section className="dashboard-panel admin-appearance-preview" aria-label="Xem trước độ mờ">
        <h2>Xem trước</h2>
        <p>{appearance.blur} px</p>
      </section>
    </div>
  );
}
