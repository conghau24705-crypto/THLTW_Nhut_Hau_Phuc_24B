import "./globals.css";
import "./storefront.css";

export const metadata = {
  title: "THLTW Market",
  description: "Khám phá sản phẩm và quản lý tài khoản tại THLTW Market.",
};

export default function RootLayout({ children }) {
  return (
    <html lang="vi">
      <body>{children}</body>
    </html>
  );
}
