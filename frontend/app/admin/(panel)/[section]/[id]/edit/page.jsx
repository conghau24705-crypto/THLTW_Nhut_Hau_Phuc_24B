import { notFound } from "next/navigation";
import AdminPageHeader from "@/components/admin/AdminPageHeader";
import CatalogNavigation from "@/components/admin/CatalogNavigation";
import ProductForm from "@/components/admin/ProductForm";
import { products } from "@/data/admin-tables";

export const metadata = { title: "Sửa sản phẩm" };

export default async function EditProductPage({ params }) {
  const { section, id } = await params;
  if (section !== "products") notFound();
  const product = products.find((item) => String(item.id) === id);
  if (!product) notFound();

  return (
    <>
      <AdminPageHeader title={`Sửa sản phẩm #${product.id}`} />
      <CatalogNavigation section={section} />
      <ProductForm product={product} />
    </>
  );
}
