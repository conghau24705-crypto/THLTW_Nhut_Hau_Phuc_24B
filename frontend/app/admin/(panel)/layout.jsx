import AdminShell from "@/components/admin/AdminShell";
import { AdminAppearanceProvider } from "@/components/admin/AdminAppearance";

export default function AdminPanelLayout({ children }) {
  return (
    <AdminAppearanceProvider>
      <AdminShell>{children}</AdminShell>
    </AdminAppearanceProvider>
  );
}
