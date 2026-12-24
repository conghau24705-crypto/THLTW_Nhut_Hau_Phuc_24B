import { notFound } from "next/navigation";
import AdminCatalog from "@/components/admin/AdminCatalog";
import { catalogSections } from "@/components/admin/catalog-config";

const sections = { ...catalogSections, users: "Thành viên" };

export function generateStaticParams() {
  return Object.keys(sections).map((section) => ({ section }));
}

export async function generateMetadata({ params }) {
  return { title: sections[(await params).section] };
}

export default async function AdminSectionPage({ params, searchParams }) {
  const { section } = await params;
  if (!Object.hasOwn(sections, section)) notFound();
  const search = await searchParams;

  const query = typeof search.q === "string" ? search.q.trim().slice(0, 200) : "";
  const status = ["0", "1"].includes(search.status) ? search.status : "";
  const page = typeof search.page === "string" && /^[1-9]\d{0,5}$/.test(search.page) ? Number(search.page) : 1;
  const pageSize = ["5", "10", "20"].includes(search.per_page) ? Number(search.per_page) : 5;
  const editId = typeof search.edit === "string" && /^[1-9]\d*$/.test(search.edit) ? search.edit : null;

  return <AdminCatalog key={section} section={section} query={query} status={status} page={page} pageSize={pageSize} editId={editId} />;
}
