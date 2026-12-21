import Link from "next/link";
import { notFound } from "next/navigation";
import AdminPageHeader from "@/components/admin/AdminPageHeader";
import AdminTable from "@/components/admin/AdminTable";
import StatusBadge from "@/components/admin/StatusBadge";
import { formatDate, formatPrice, getTotal, orders } from "@/data/admin-demo";

const columns = [
  { label: "Sản phẩm" },
  { label: "Số lượng", numeric: true },
  { label: "Đơn giá", numeric: true },
  { label: "Thành tiền", numeric: true },
];

export function generateStaticParams({ params }) {
  return params.section === "orders" ? orders.map((order) => ({ id: order.id })) : [];
}

export const metadata = { title: "Chi tiết đơn hàng" };

export default async function AdminOrderPage({ params }) {
  const { id, section } = await params;
  const order = orders.find((entry) => section === "orders" && entry.id === id);
  if (!order) notFound();

  return (
    <>
      <AdminPageHeader title={`Đơn hàng ${order.id}`} description={`Ngày đặt ${formatDate(order.date)}`} action={<Link className="admin-secondary" href="/admin/orders">Về danh sách đơn</Link>} />
      <div className="dashboard-grid">
        <section className="dashboard-panel">
          <div className="panel-heading"><h2>Sản phẩm trong đơn</h2></div>
          <AdminTable label="Sản phẩm trong đơn" columns={columns}>
            <tr>
              <td>{order.item}</td>
              <td className="numeric">{order.quantity}</td>
              <td className="numeric">{formatPrice(order.price)}</td>
              <td className="numeric">{formatPrice(getTotal(order))}</td>
            </tr>
          </AdminTable>
        </section>
        <section className="dashboard-panel status-panel">
          <div className="panel-heading"><h2>Thông tin đơn</h2></div>
          <dl className="order-details admin-order-summary">
            <div><dt>Khách hàng</dt><dd>{order.customer}</dd></div>
            <div><dt>Trạng thái</dt><dd><StatusBadge status={order.status} /></dd></div>
            <div><dt>Thanh toán</dt><dd>{order.paid ? "Đã thanh toán" : "Chưa thanh toán"}</dd></div>
            <div><dt>Tổng tiền</dt><dd>{formatPrice(getTotal(order))}</dd></div>
          </dl>
        </section>
      </div>
    </>
  );
}
