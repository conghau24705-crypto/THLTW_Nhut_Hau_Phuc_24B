import { notFound } from "next/navigation";
import { AdminOrderDetail } from "@/components/admin/AdminOrders";

export const metadata = { title: "Chi tiết đơn hàng" };

export default async function AdminOrderPage({ params }) {
  const { id, section } = await params;
  if (section !== "orders" || !/^[1-9]\d*$/.test(id)) notFound();
  return <AdminOrderDetail key={id} id={id} />;
}
