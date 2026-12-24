import AdminOrders from "@/components/admin/AdminOrders";

export const metadata = { title: "Đơn hàng" };

export default async function AdminOrdersPage({ searchParams }) {
  const { page } = await searchParams;
  const parsed = typeof page === "string" && /^[1-9]\d*$/.test(page) ? Number(page) : 1;
  const pageNumber = Number.isSafeInteger(parsed) ? parsed : 1;
  return <AdminOrders key={pageNumber} page={pageNumber} />;
}
