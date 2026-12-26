import ProductList from "@/components/store/ProductList";
export const metadata = { title: "Sản phẩm | THLTW Market" };
export default async function ProductsPage({ searchParams }) {
  const query = await searchParams;
  const page = Math.min(100000, Math.max(1, Math.floor(Number(query?.page) || 1)));
  return <div className="store-page"><ProductList page={page}/></div>;
}
