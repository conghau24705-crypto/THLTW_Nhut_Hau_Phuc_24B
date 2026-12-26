import ProductDetail from "@/components/store/ProductDetail";
export default async function ProductPage({ params }) {
  const { slug } = await params;
  return <ProductDetail lookup={`slug/${encodeURIComponent(slug)}`}/>;
}
