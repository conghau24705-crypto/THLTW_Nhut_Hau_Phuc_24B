import { notFound } from "next/navigation";
import ProductDetail from "@/components/store/ProductDetail";
export default async function ProductByIdPage({ params }) {
  const { id } = await params;
  if (!/^\d+$/.test(id)) notFound();
  return <ProductDetail lookup={`id/${id}`}/>;
}
