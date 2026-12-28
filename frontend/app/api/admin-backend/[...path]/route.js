import { NextResponse } from "next/server";
import { requestLaravelAdmin, tokenCookie } from "@/lib/admin-backend";

const routes = {
  GET: /^admin\/(me|dashboard|members|(?:categories|brands|products)(?:\/(?:\d+|trash))?|orders(?:\/\d+)?)$/,
  POST: /^admin\/(login|logout|categories|brands|products|products\/\d+)$/,
  PATCH: /^admin\/(?:(?:categories|brands|products)\/\d+(?:\/restore)?|orders\/\d+\/(?:status|payment-status))$/,
  PUT: /^admin\/(?:categories|brands|products)\/\d+$/,
  DELETE: /^admin\/(?:(?:categories|brands|products)\/\d+|categories\/\d+\/force|(?:brands|products)\/\d+\/force-delete)$/,
};
const noCache = { "Cache-Control": "no-store" };

function reply(message, status) {
  return NextResponse.json({ message }, { status, headers: noCache });
}

async function handle(request, { params }) {
  const path = (await params).path.join("/");
  const method = request.method;
  if (!routes[method]?.test(path)) return reply("Không tìm thấy API.", 404);
  if (request.headers.get("X-Admin-Request") !== "1") return reply("Yêu cầu không hợp lệ.", 403);

  const login = path === "admin/login";
  const logout = path === "admin/logout";
  const token = request.cookies.get(tokenCookie)?.value;
  if (!login && !token) return reply("Vui lòng đăng nhập.", 401);

  try {
    const type = request.headers.get("content-type");
    const upstream = await requestLaravelAdmin(`/${path}${request.nextUrl.search}`, {
      method,
      token: login ? undefined : token,
      headers: type ? { "Content-Type": type } : {},
      body: method === "GET" ? undefined : await request.arrayBuffer(),
    });
    if (upstream.status >= 500) return reply("Laravel gặp lỗi khi xử lý yêu cầu.", 502);
    const data = await upstream.json().catch(() => null);
    if (login && upstream.ok) {
      if (!data?.token) return reply("Laravel không trả về phiên đăng nhập.", 502);
      const response = NextResponse.json({ admin: data.admin }, { headers: noCache });
      response.cookies.set(tokenCookie, data.token, {
        httpOnly: true, sameSite: "lax", path: "/",
        secure: request.nextUrl.protocol === "https:",
      });
      return response;
    }

    const response = upstream.status === 204
      ? new NextResponse(null, { status: 204, headers: noCache })
      : NextResponse.json(data ?? { message: "Laravel trả về dữ liệu không hợp lệ." }, {
        status: data ? upstream.status : 502,
        headers: noCache,
      });
    if (upstream.status === 401 || (logout && upstream.ok)) {
      response.cookies.delete(tokenCookie);
    }
    return response;
  } catch {
    return reply("Không kết nối được với API Laravel.", 502);
  }
}

export { handle as GET, handle as POST, handle as PATCH, handle as PUT, handle as DELETE };
