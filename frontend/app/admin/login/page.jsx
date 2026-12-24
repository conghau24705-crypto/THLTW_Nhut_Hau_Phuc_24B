import DemoLogin from "@/components/admin/DemoLogin";
import { headers } from "next/headers";

export const metadata = { title: "Đăng nhập quản trị" };

export default async function AdminLoginPage() {
  const host = (await headers()).get("host") ?? "";
  const local = /^(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/i.test(host);
  const username = process.env.ADMIN_PREVIEW_USERNAME;
  const password = process.env.ADMIN_PREVIEW_PASSWORD;
  const previewAccount = local && process.env.ADMIN_PREVIEW_ENABLED === "true" && username && password
    ? { username, password }
    : null;

  return <DemoLogin previewAccount={previewAccount} />;
}
