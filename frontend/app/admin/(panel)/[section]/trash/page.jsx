import { cookies } from "next/headers";
import { notFound } from "next/navigation";
import AdminCatalog from "@/components/admin/AdminCatalog";
import { catalogSections } from "@/components/admin/catalog-config";
import { readLaravelAdmin, tokenCookie } from "@/lib/admin-backend";

export const metadata = { title: "Thùng rác" };

export default async function CatalogTrashPage({ params, searchParams }) {
  const { section } = await params;
  if (!Object.hasOwn(catalogSections, section)) notFound();

  const { page: requested } = await searchParams;
  const page = typeof requested === "string" && /^[1-9]\d{0,5}$/.test(requested) ? Number(requested) : 1;
  const endpoint = `/admin/${section}/trash?page=${page}`;
  const token = (await cookies()).get(tokenCookie)?.value;
  const initialList = await readLaravelAdmin(endpoint, token);
  return <AdminCatalog key={section} section={section} page={page} endpoint={endpoint} initialList={initialList} trash />;
}
