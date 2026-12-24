import { notFound } from "next/navigation";
import AdminPageHeader from "@/components/admin/AdminPageHeader";
import CatalogNavigation from "@/components/admin/CatalogNavigation";
import CatalogEditor from "@/components/admin/CatalogEditor";

export const metadata = { title: "Sửa sản phẩm" };

export default async function EditProductPage({ params }) {
  const { section, id } = await params;
  if (section !== "products" || !/^[1-9]\d*$/.test(id)) notFound();

  return (
    <>
      <AdminPageHeader title={`Sửa sản phẩm #${id}`} />
      <CatalogNavigation section={section} />
      <CatalogEditor key={id} section={section} id={id} />
    </>
  );
}
