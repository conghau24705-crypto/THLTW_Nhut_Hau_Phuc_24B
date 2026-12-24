import AdminShell from "@/components/admin/AdminShell";
import { AdminAppearanceProvider } from "@/components/admin/AdminAppearance";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { requestLaravelAdmin, tokenCookie } from "@/lib/admin-backend";

export default async function AdminPanelLayout({ children }) {
  const token = (await cookies()).get(tokenCookie)?.value;
  if (!token) redirect("/admin/login");

  const session = await requestLaravelAdmin("/admin/me", { token }).catch(() => null);
  if (session?.status === 401 || session?.status === 403) redirect("/admin/login");
  if (!session?.ok) {
    return <p role="alert">Không kiểm tra được phiên quản trị. Hãy kiểm tra API Laravel rồi tải lại trang.</p>;
  }
  return (
    <AdminAppearanceProvider>
      <AdminShell>{children}</AdminShell>
    </AdminAppearanceProvider>
  );
}
