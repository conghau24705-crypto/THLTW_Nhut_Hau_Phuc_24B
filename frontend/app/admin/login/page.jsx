import DemoLogin from "@/components/admin/DemoLogin";
import { headers } from "next/headers";
import { redirect } from "next/navigation";

export const metadata = { title: "Đăng nhập quản trị" };

export default async function AdminLoginPage({ searchParams }) {
  const params = await searchParams;
  if (params?.email || params?.username || params?.password) redirect("/admin/login");
  const host = (await headers()).get("host") ?? "";
  const local = /^(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/i.test(host);
  const adminUsername = process.env.ADMIN_PREVIEW_USERNAME;
  const userEmail = process.env.USER_PREVIEW_EMAIL;
  const password = process.env.ADMIN_PREVIEW_PASSWORD;
  const previewAccounts = local && process.env.ADMIN_PREVIEW_ENABLED === "true" && adminUsername && userEmail && password
    ? { admin: { username: adminUsername, password }, user: { email: userEmail, password } }
    : null;

  return <DemoLogin previewAccounts={previewAccounts} />;
}
