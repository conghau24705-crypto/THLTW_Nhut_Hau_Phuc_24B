"use client";

import { useRef, useState } from "react";
import { formatDate, formatPrice, getTotal, orderStatuses } from "@/data/admin-demo";
import AdminTable from "./AdminTable";
import StatusBadge from "./StatusBadge";

const recentColumns = ["Mã đơn", "Khách hàng", "Ngày đặt", "Tổng tiền", "Trạng thái"]
  .map((label) => ({ label, numeric: label === "Tổng tiền" }));

export default function RecentOrders({ orders }) {
  const dialog = useRef(null);
  const [selected, setSelected] = useState(null);
  const [status, setStatus] = useState("");
  const visibleOrders = status ? orders.filter((order) => order.status === status) : orders;

  function openOrder(order) {
    setSelected(order);
    dialog.current.showModal();
  }

  return (
    <section className="dashboard-panel" id="don-gan-day" aria-labelledby="recent-title">
      <div className="panel-heading recent-heading">
        <div>
          <h2 id="recent-title">Đơn hàng gần đây</h2>
          <p>5 đơn mới nhất</p>
        </div>
        <select aria-label="Lọc theo trạng thái đơn" value={status} onChange={(event) => setStatus(event.target.value)}>
          <option value="">Tất cả trạng thái</option>
          {Object.entries(orderStatuses).map(([key, value]) => <option value={key} key={key}>{value.label}</option>)}
        </select>
      </div>
      <AdminTable label="Bảng đơn hàng gần đây" columns={recentColumns} empty={!visibleOrders.length} emptyText="Không có đơn phù hợp.">
            {visibleOrders.map((order) => (
              <tr key={order.id}>
                <td><button className="order-link" type="button" onClick={() => openOrder(order)}>{order.id}</button></td>
                <td>{order.customer}</td>
                <td className="order-date">{formatDate(order.date)}</td>
                <td className="numeric">{formatPrice(getTotal(order))}</td>
                <td><StatusBadge status={orderStatuses[order.status]} /></td>
              </tr>
            ))}
      </AdminTable>
      <dialog className="admin-dialog" ref={dialog} aria-labelledby="order-dialog-title">
        {selected && (
          <>
            <div className="dialog-heading">
              <h2 id="order-dialog-title">Đơn {selected.id}</h2>
              <form method="dialog"><button className="admin-secondary" aria-label="Đóng chi tiết đơn">Đóng</button></form>
            </div>
            <dl className="order-details">
              <div><dt>Khách hàng</dt><dd>{selected.customer}</dd></div>
              <div><dt>Sản phẩm</dt><dd>{selected.item} × {selected.quantity}</dd></div>
              <div><dt>Trạng thái</dt><dd><StatusBadge status={orderStatuses[selected.status]} /></dd></div>
              <div><dt>Thanh toán</dt><dd>{selected.paid ? "Đã thanh toán" : "Chưa thanh toán"}</dd></div>
              <div><dt>Tổng tiền</dt><dd>{formatPrice(getTotal(selected))}</dd></div>
            </dl>
          </>
        )}
      </dialog>
    </section>
  );
}
