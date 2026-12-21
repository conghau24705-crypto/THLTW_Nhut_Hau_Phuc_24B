import { catalog, formatPrice, getTotal, orders, orderStatuses } from "@/data/admin-demo";
import AdminPageHeader from "@/components/admin/AdminPageHeader";
import RecentOrders from "@/components/admin/RecentOrders";
import StatCard from "@/components/admin/StatCard";

export const metadata = { title: "Tổng quan" };

export default function AdminDashboard() {
  const completedRevenue = orders
    .filter((order) => order.status === "completed")
    .reduce((total, order) => total + getTotal(order), 0);
  const pendingCount = orders.filter((order) => order.status === "pending").length;

  const metrics = [
    { id: "doanh-thu", label: "Doanh thu đơn hoàn tất", value: formatPrice(completedRevenue), tone: "green", icon: "₫" },
    { id: "cho-xac-nhan", label: "Đơn chờ xác nhận", value: pendingCount, tone: "amber", icon: "◷" },
    { id: "san-pham", label: "Sản phẩm", value: catalog.products, tone: "blue", icon: "◇" },
    { id: "thanh-vien", label: "Thành viên", value: catalog.members, tone: "purple", icon: "◎" },
  ];

  return (
    <>
      <AdminPageHeader title="Tổng quan" description="Theo dõi đơn hàng và hoạt động của cửa hàng mô hình." />

      <dl className="dashboard-metrics" aria-label="Chỉ số cửa hàng">
        {metrics.map((metric) => <StatCard key={metric.id} metric={metric} />)}
      </dl>

      <div className="dashboard-grid">
        <RecentOrders orders={orders.slice(0, 5)} />
        <section className="dashboard-panel status-panel" id="trang-thai-don" aria-labelledby="status-title">
          <div className="panel-heading">
            <div>
              <h2 id="status-title">Trạng thái đơn</h2>
              <p>{orders.length} đơn trong dữ liệu mẫu</p>
            </div>
          </div>
          <ul className="status-list">
            {Object.entries(orderStatuses).map(([key, status]) => {
              const count = orders.filter((order) => order.status === key).length;
              return (
                <li key={key}>
                  <div className="status-row">
                    <span><i className={`status-dot tone-${status.tone}`} aria-hidden="true" />{status.label}</span>
                    <strong>{count}</strong>
                  </div>
                  <div className="status-track" aria-hidden="true">
                    <span className={`tone-${status.tone}`} style={{ width: `${(count / orders.length) * 100}%` }} />
                  </div>
                </li>
              );
            })}
          </ul>
        </section>
      </div>
    </>
  );
}
