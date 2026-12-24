import { notFound } from "next/navigation";
import AdminPageHeader from "@/components/admin/AdminPageHeader";
import CatalogNavigation from "@/components/admin/CatalogNavigation";
import CatalogEditor from "@/components/admin/CatalogEditor";

export const metadata = { title: "Thêm sản phẩm" };

export default async function CreateProductPage({ params }) {
  const { section } = await params;
  if (section !== "products") notFound();

  return (
    <>
      <AdminPageHeader title="Thêm sản phẩm" />
      <CatalogNavigation section={section} />
      <CatalogEditor section={section} />
    </>
  );
}
