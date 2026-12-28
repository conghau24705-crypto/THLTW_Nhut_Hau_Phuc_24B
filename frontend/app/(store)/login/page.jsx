import AuthForm from "@/components/store/AuthForm";
import { Suspense } from "react";
import { headers } from "next/headers";
import { redirect } from "next/navigation";

export const metadata = { title: "Đăng nhập | THLTW Market" };

export default async function LoginPage({ searchParams }) {
  const params = await searchParams;
  if (params?.email || params?.username || params?.password) redirect("/login");
  const host = (await headers()).get("host") ?? "";
  const local = /^(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/i.test(host);
  const adminUsername = process.env.ADMIN_PREVIEW_USERNAME;
  const email = process.env.USER_PREVIEW_EMAIL;
  const password = process.env.ADMIN_PREVIEW_PASSWORD;
  const previewAccounts = local && process.env.ADMIN_PREVIEW_ENABLED === "true" && adminUsername && email && password
    ? { admin: { username: adminUsername, password }, user: { email, password } }
    : null;

  return <Suspense><AuthForm mode="login" previewAccounts={previewAccounts}/></Suspense>;
}
