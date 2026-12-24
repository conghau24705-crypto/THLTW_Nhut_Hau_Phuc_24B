"use client";

import { chartMetrics, chartPeriods, defaultAppearance, maxBlur, useAdminAppearance } from "./AdminAppearance";
import { DashboardTrendPreview } from "./AdminOrders";

export default function AdminAppearanceSettings() {
  const { appearance, update, storageFailed } = useAdminAppearance();

  return (
    <div className="admin-appearance-grid">
      <section className="dashboard-panel admin-appearance-settings" aria-labelledby="appearance-title">
        <h2 id="appearance-title">Hiệu ứng giao diện</h2>
        <label className="admin-rain-setting">
          <input type="checkbox" checked={appearance.rain} onChange={(event) => update({ ...appearance, rain: event.target.checked })} />
          Hiệu ứng mưa
        </label>
        <label className="admin-blur-setting">
          <span>Độ mờ phong cảnh</span>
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
        <label className="admin-blur-setting">
          <span>Độ đậm nền bảng</span>
          <input type="range" min={40} max={95} value={appearance.shade}
            disabled={appearance.contrast} aria-valuetext={`${appearance.shade}%`}
            onChange={(event) => update({ ...appearance, shade: event.target.valueAsNumber })} />
          <span aria-hidden="true">{appearance.shade}%</span>
        </label>
        <label className="admin-rain-setting">
          <input type="checkbox" checked={appearance.contrast} onChange={(event) => update({ ...appearance, contrast: event.target.checked })} />
          Tăng tương phản
        </label>
        <label className="admin-rain-setting">
          <input type="checkbox" checked={appearance.reduceMotion} onChange={(event) => update({ ...appearance, reduceMotion: event.target.checked })} />
          Giảm chuyển động
        </label>
        <p className="dashboard-overview-note">
          Khi bật, biểu đồ hiện ngay lúc đổi kiểu, chỉ số hoặc khoảng thời gian.
        </p>
        <fieldset className="admin-chart-preferences">
          <legend>Biểu đồ tổng quan</legend>
          <label>Kiểu biểu đồ
            <select value={appearance.chartMode} onChange={(event) => update({ ...appearance, chartMode: event.target.value })}>
              <option value="line">Đường</option><option value="bars">Cột</option>
            </select>
          </label>
          <label>Chỉ số mặc định
            <select value={appearance.chartMetric} onChange={(event) => update({ ...appearance, chartMetric: event.target.value })}>
              {Object.entries(chartMetrics).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
            </select>
          </label>
          <label>Khoảng thời gian
            <select value={appearance.chartPeriod} onChange={(event) => update({ ...appearance, chartPeriod: Number(event.target.value) })}>
              {chartPeriods.map((period) => <option key={period} value={period}>{period} ngày</option>)}
            </select>
          </label>
        </fieldset>
        <button className="admin-secondary" type="button" onClick={() => update(defaultAppearance)}>
          Khôi phục mặc định
        </button>
        <p className="dashboard-overview-note" role="status">{storageFailed ? "Không thể lưu trên trình duyệt này." : "Tự lưu trên trình duyệt này."}</p>
      </section>
      <section className="dashboard-panel admin-appearance-preview" aria-label="Xem trước hiệu ứng">
        <h2>Xem trước</h2>
        <DashboardTrendPreview key={appearance.chartPeriod} appearance={appearance} />
      </section>
    </div>
  );
}
