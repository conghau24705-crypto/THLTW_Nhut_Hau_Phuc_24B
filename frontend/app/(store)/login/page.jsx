import AuthForm from "@/components/store/AuthForm";
import { Suspense } from "react";
export const metadata = { title: "Đăng nhập | THLTW Market" };
export default function LoginPage() { return <Suspense><AuthForm mode="login"/></Suspense>; }
