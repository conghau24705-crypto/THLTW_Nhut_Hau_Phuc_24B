import AuthForm from "@/components/store/AuthForm";
import { Suspense } from "react";
export const metadata = { title: "Đăng ký | THLTW Market" };
export default function RegisterPage() { return <Suspense><AuthForm mode="register"/></Suspense>; }
