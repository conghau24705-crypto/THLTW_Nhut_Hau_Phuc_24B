import Link from "next/link";
import { catalogSections } from "@/data/admin-tables";

export default function CatalogNavigation({ section }) {
  return (
    <nav className="catalog-navigation" aria-label="Quản lý danh mục hàng hóa">
      {Object.entries(catalogSections).map(([key, label]) => (
        <Link key={key} href={`/admin/${key}`} aria-current={key === section ? "page" : undefined}>{label}</Link>
      ))}
    </nav>
  );
}
