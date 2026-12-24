"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import AdminPageHeader from "./AdminPageHeader";
import AdminPagination from "./AdminPagination";
import AdminTable from "./AdminTable";
import StatCard from "./StatCard";
import { chartMetrics, useAdminAppearance } from "./AdminAppearance";
import { adminRequest } from "@/lib/admin-api";

const orderStatuses = ["Chờ xác nhận", "Đã xác nhận", "Đang giao", "Đã hủy"];
const currency = new Intl.NumberFormat("vi-VN", { style: "currency", currency: "VND" });
const price = (amount) => amount == null || !Number.isFinite(Number(amount)) ? "—" : currency.format(Number(amount));
const status = (value) => orderStatuses[value] ?? "Không xác định";
const payment = (value) => {
  if (Number(value) === 1) return "Đã thanh toán";
  if (value === null || Number(value) === 0) return "Chưa thanh toán";
  return "Không xác định";
};
const orderColumns = ["Mã đơn", "Ngày đặt", "Trạng thái", "Thanh toán", "Tổng tiền"].map((label, i) => ({ label, numeric: i === 4 }));
const itemColumns = ["Sản phẩm", "Số lượng", "Đơn giá", "Thành tiền"].map((label, i) => ({ label, numeric: i > 0 }));

function useOrderRequest(path) {
  const [result, setResult] = useState(null);
  const [error, setError] = useState("");
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    adminRequest(path, { signal: controller.signal })
      .then((data) => { if (!controller.signal.aborted) setResult(data); })
      .catch((failure) => { if (!controller.signal.aborted) setError(failure.message || "Không thể tải đơn hàng."); });
    return () => controller.abort();
  }, [path, attempt]);

  function retry() {
    setError("");
    setAttempt((value) => value + 1);
  }
  return { result, setResult, error, retry };
}

function RequestStatus({ error, retry }) {
  if (!error) return <p className="admin-panel-message" role="status">Đang tải đơn hàng…</p>;
  return <div className="admin-panel-message" role="alert"><p>{error}</p><button className="admin-secondary" type="button" onClick={retry}>Thử lại</button></div>;
}

function OrderTrend({ days, appearance }) {
  const [selectedDay, setSelectedDay] = useState(null);
  const { chartMetric, chartMode } = appearance;
  const values = days.map((day) => Number(day[chartMetric]));
  const currencyMetric = chartMetric === "paid_total";
  const max = Math.max(0, ...values);
  const rawStep = Math.max(1, max / 4);
  const magnitude = 10 ** Math.floor(Math.log10(rawStep));
  const step = ([1, 2, 2.5, 5, 10].find((tick) => tick >= rawStep / magnitude) ?? 10) * magnitude;
  const tickStep = currencyMetric ? step : Math.ceil(step);
  const ceiling = Math.max(1, Math.ceil(max / tickStep)) * tickStep;
  const ticks = Array.from({ length: Math.round(ceiling / tickStep) + 1 }, (_, i) => ceiling - i * tickStep);
  const index = selectedDay ?? days.length - 1;
  const format = (value) => currencyMetric ? price(value) : value.toLocaleString("vi-VN");
  const label = chartMetrics[chartMetric];
  const slot = 600 / days.length;
  const points = values.map((value, i) => [slot * (i + .5), 200 - value / ceiling * 200]);
  const line = points.reduce((path, [x, y], i) => {
    if (!i) return `M ${x} ${y}`;
    const [priorX, priorY] = points[i - 1];
    const middle = (priorX + x) / 2;
    return `${path} C ${middle} ${priorY}, ${middle} ${y}, ${x} ${y}`;
  }, "");
  const dateLabel = (date) => date.slice(5).split("-").reverse().join("/");
  const dateTicks = [0, Math.floor((days.length - 1) / 2), days.length - 1];
  const compact = new Intl.NumberFormat("vi-VN", { notation: "compact", maximumFractionDigits: 2 });
  const [selectedX, selectedY] = points[index];

  return (
    <>
      <div className="panel-heading"><h2>{label} · {days.length} ngày</h2></div>
      <div className="dashboard-panel-body">
        <p className="dashboard-overview-note">Theo ngày tạo đơn · Giờ Việt Nam · {currencyMetric ? "VND" : "Số đơn"}</p>
        {!max && <p className="dashboard-overview-note">Không phát sinh số liệu trong kỳ này.</p>}
        <div className="dashboard-chart-frame" aria-hidden="true">
          <div className="dashboard-chart-ticks">
            {ticks.map((tick) => <span key={tick}>{currencyMetric ? compact.format(tick) : tick}</span>)}
          </div>
          <div className="dashboard-chart-plot">
            <svg viewBox="0 0 600 200" preserveAspectRatio="none">
              {ticks.map((tick) => {
                const y = 200 - tick / ceiling * 200;
                return <line className="dashboard-chart-gridline" key={tick} x1="0" x2="600" y1={y} y2={y} vectorEffect="non-scaling-stroke" />;
              })}
              <line className="dashboard-chart-guide" x1={selectedX} x2={selectedX} y1="0" y2="200" vectorEffect="non-scaling-stroke" />
              <g key={`${chartMode}:${chartMetric}`} className="dashboard-chart-series">
                {chartMode === "line" ? (
                  <path d={line} fill="none" stroke="currentColor" strokeWidth="2" vectorEffect="non-scaling-stroke" />
                ) : points.map(([x, y], i) => (
                  <rect className="dashboard-chart-bar" key={days[i].date} x={x - slot * .3} y={y} width={slot * .6} height={200 - y} rx="3" opacity={index === i ? 1 : .6} />
                ))}
              </g>
            </svg>
            {chartMode === "line" && <span className="dashboard-chart-marker" style={{ left: `${selectedX / 6}%`, top: `${selectedY / 2}%` }} />}
            <div className="dashboard-chart-hit-area" onPointerMove={(event) => {
              if (event.pointerType !== "mouse") return;
              const { left, width } = event.currentTarget.getBoundingClientRect();
              const next = Math.floor((event.clientX - left) / width * days.length);
              setSelectedDay(Math.max(0, Math.min(days.length - 1, next)));
            }} />
          </div>
          <div className="dashboard-chart-dates">
            {dateTicks.map((i) => <time key={i} dateTime={days[i].date}>{dateLabel(days[i].date)}</time>)}
          </div>
        </div>
        <form className="dashboard-trend-date" onSubmit={(event) => {
          event.preventDefault();
          const date = new FormData(event.currentTarget).get("date");
          const match = days.findIndex((day) => day.date === date);
          if (match >= 0) setSelectedDay(match);
        }}>
          <label>
            <span>Tìm theo ngày</span>
            <input type="date" name="date" min={days[0].date} max={days.at(-1).date}
              defaultValue={days.at(-1).date} required />
          </label>
          <button className="admin-secondary" type="submit">Tìm</button>
        </form>
        <p className="dashboard-chart-reading" aria-live="polite">
          <time dateTime={days[index].date}>{days[index].date.split("-").reverse().join("/")}</time>
          <strong>{format(values[index])}</strong>
        </p>
        <details className="dashboard-chart-data">
          <summary>Xem bảng số liệu</summary>
          <AdminTable label={label} columns={[{ label: "Ngày" }, { label, numeric: true }]}>
            {days.map(({ date }, i) => <tr key={date}><td>{date.split("-").reverse().join("/")}</td><td className="numeric">{format(values[i])}</td></tr>)}
          </AdminTable>
        </details>
      </div>
    </>
  );
}

export function DashboardTrendPreview({ appearance }) {
  const { result, error, retry } = useOrderRequest(`/admin/dashboard?period=${appearance.chartPeriod}`);
  return result
    ? <OrderTrend days={result.order_days} appearance={appearance} />
    : <RequestStatus error={error} retry={retry} />;
}

function DashboardStatistics({ appearance }) {
  const { result, error, retry } = useOrderRequest(`/admin/dashboard?period=${appearance.chartPeriod}`);
  if (!result) return (
    <section className="dashboard-panel dashboard-overview-loading" aria-label="Thống kê cửa hàng">
      {error ? <RequestStatus error={error} retry={retry} /> : <p className="admin-panel-message" role="status">Đang tải thống kê…</p>}
    </section>
  );

  const metrics = [
    { id: "paid-total", label: "Giá trị đơn đã thanh toán", value: price(result.paid_order_total), icon: "₫", tone: "green" },
    { id: "all-orders", label: "Tổng đơn hàng", value: result.order_count, icon: "≡", tone: "blue" },
    { id: "pending-orders", label: "Đơn chờ xác nhận", value: result.pending_count, icon: "◷", tone: "amber" },
    { id: "active-products", label: "Sản phẩm đang bán", value: result.active_products, icon: "□", tone: "blue" },
  ];

  return (
    <>
      <dl className="dashboard-metrics" aria-label="Chỉ số cửa hàng">
        {metrics.map((metric) => <StatCard key={metric.id} metric={metric} />)}
      </dl>
      <div className="dashboard-overview-grid">
        <section className="dashboard-panel">
          <OrderTrend days={result.order_days} appearance={appearance} />
        </section>
        <section className="dashboard-panel">
          <div className="panel-heading"><h2>Trạng thái đơn hàng</h2></div>
          <dl className="dashboard-overview-counts dashboard-panel-body">
            {orderStatuses.map((label, id) => (
              <div key={label}><dt>{label}</dt><dd>{Number(result.order_statuses[id] ?? 0).toLocaleString("vi-VN")}</dd></div>
            ))}
            <div><dt>Tổng số thành viên</dt><dd>{result.members}</dd></div>
          </dl>
        </section>
      </div>
      <section className="dashboard-panel dashboard-stock-panel">
        <div className="panel-heading">
          <h2>Tồn kho cần chú ý</h2>
          <Link className="admin-secondary" href="/admin/products">Xem sản phẩm</Link>
        </div>
        <p className="dashboard-overview-note dashboard-panel-body">
          {result.low_stock_count} sản phẩm đang bán còn tối đa 5 chiếc, trong đó {result.out_of_stock} đã hết hàng.
          {result.low_stock_count > 5 && " Hiển thị 5 sản phẩm có tồn kho thấp nhất."}
        </p>
        <AdminTable label="Sản phẩm tồn kho thấp" columns={[{ label: "Sản phẩm" }, { label: "SKU" }, { label: "Tồn kho", numeric: true }]} empty={!result.low_stock_products.length} emptyText="Không có sản phẩm đang bán ở dưới hoặc bằng ngưỡng cảnh báo.">
          {result.low_stock_products.map(({ id, name, sku, stock }) => (
            <tr key={id}>
              <td><Link className="order-link" href={`/admin/products/${id}/edit`}>{name}</Link></td>
              <td>{sku || "—"}</td>
              <td className="numeric">{stock === 0 ? "0 · Hết hàng" : stock}</td>
            </tr>
          ))}
        </AdminTable>
      </section>
    </>
  );
}

export default function AdminOrders({ dashboard = false, page = 1 }) {
  const { appearance } = useAdminAppearance();
  const { result, error, retry } = useOrderRequest(`/admin/orders?per_page=${dashboard ? 5 : 15}&page=${page}`);
  return (
    <>
      <AdminPageHeader title={dashboard ? "Tổng quan" : "Đơn hàng"} description="Theo dõi đơn hàng của cửa hàng." />
      {dashboard && <DashboardStatistics key={appearance.chartPeriod} appearance={appearance} />}
      <section className="dashboard-panel">
        <div className="panel-heading">
          <h2>{dashboard ? "Đơn gần đây" : "Danh sách đơn hàng"}</h2>
          {dashboard && <Link className="admin-secondary" href="/admin/orders">Xem tất cả</Link>}
        </div>
        {!result ? <RequestStatus error={error} retry={retry} /> : (
          <>
            <AdminTable label="Danh sách đơn hàng" columns={orderColumns} empty={!result.data.length} emptyText="Chưa có đơn hàng trên trang này.">
              {result.data.map((order) => (
                <tr key={order.id}>
                  <td><Link className="order-link" href={`/admin/orders/${order.id}`}>#{order.id}</Link></td>
                  <td>{order.created_at ?? "—"}</td>
                  <td>{status(order.status)}</td>
                  <td>{payment(order.payment_status)}</td>
                  <td className="numeric">{price(order.total)}</td>
                </tr>
              ))}
            </AdminTable>
            {!dashboard && <AdminPagination basePath="/admin/orders" page={page} pageCount={result.meta.last_page} />}
          </>
        )}
      </section>
    </>
  );
}

export function AdminOrderDetail({ id }) {
  const path = `/admin/orders/${id}`;
  const { result, setResult, error, retry } = useOrderRequest(path);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState("");
  const [saveError, setSaveError] = useState("");
  const order = result?.data;

  async function update(suffix, body) {
    setSaving(true);
    setSaveError("");
    setMessage("");
    try {
      setResult(await adminRequest(`${path}/${suffix}`, { method: "PATCH", body }));
      setMessage("Đã cập nhật đơn hàng.");
    } catch (failure) {
      setSaveError(failure.message || "Không thể cập nhật đơn hàng.");
    } finally {
      setSaving(false);
    }
  }

  const current = order?.status;
  const canMarkPaid = [1, 2].includes(Number(current)) && Number(order?.payment_status) === 0;
  const fields = order && [
    ["Người nhận", order.customer_name],
    ["Email", order.email],
    ["Điện thoại", order.phone],
    ["Địa chỉ giao hàng", order.shipping_address],
    ["Phương thức thanh toán", order.payment_method],
    ["Thanh toán", payment(order.payment_status)],
    ["Trạng thái", status(order.status)],
    ["Tổng tiền", price(order.total)],
  ];

  return (
    <>
      <AdminPageHeader title={`Đơn hàng #${id}`} description={order?.created_at ? `Ngày đặt ${order.created_at}` : undefined} action={<Link className="admin-secondary" href="/admin/orders">Về danh sách đơn</Link>} />
      {!order ? <RequestStatus error={error} retry={retry} /> : (
        <div className="dashboard-grid">
          <section className="dashboard-panel">
            <div className="panel-heading"><h2>Sản phẩm trong đơn</h2></div>
            <AdminTable label="Sản phẩm trong đơn" columns={itemColumns} empty={!order.items.length}>
              {order.items.map((item) => (
                <tr key={item.id}>
                  <td>{item.product_name ?? `#${item.product_id}`}</td>
                  <td className="numeric">{item.quantity}</td>
                  <td className="numeric">{price(item.price)}</td>
                  <td className="numeric">{price(Number(item.price) * Number(item.quantity))}</td>
                </tr>
              ))}
            </AdminTable>
          </section>
          <section className="dashboard-panel">
            <div className="panel-heading"><h2>Thông tin đơn</h2></div>
            <dl className="order-details admin-order-summary">
              {fields.map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value ?? "—"}</dd></div>)}
            </dl>
            <div className="admin-form-actions">
              {current != null && Number(current) === 0 && <button type="button" className="admin-primary" disabled={saving} onClick={() => update("status", { status: 1 })}>Xác nhận đơn</button>}
              {Number(current) === 1 && <button type="button" className="admin-primary" disabled={saving} onClick={() => update("status", { status: 2 })}>Chuyển sang đang giao</button>}
              {canMarkPaid && <button type="button" className="admin-secondary" disabled={saving} onClick={() => update("payment-status", { payment_status: 1 })}>Ghi nhận đã thanh toán</button>}
            </div>
            {saveError && <p role="alert">{saveError}</p>}
            <p role="status">{saving ? "Đang cập nhật…" : message}</p>
          </section>
        </div>
      )}
    </>
  );
}
