import AdminAppearanceSettings from "@/components/admin/AdminAppearanceSettings";
import AdminPageHeader from "@/components/admin/AdminPageHeader";

export const metadata = { title: "Cài đặt" };

export default function AdminSettingsPage() {
  return (
    <>
      <AdminPageHeader title="Cài đặt" />
      <AdminAppearanceSettings />
    </>
  );
}
