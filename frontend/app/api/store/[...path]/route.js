import { NextResponse } from "next/server";

const cookie = "thltw_member_session";
const allowed = {
  GET: /^(auth\/me|cart)$/,
  POST: /^(auth\/(login|register|logout)|cart\/items)$/,
  PATCH: /^(auth\/me|cart\/items\/\d+)$/,
  DELETE: /^cart(?:\/items\/\d+)?$/,
};
const headers = { "Cache-Control": "no-store" };
function reply(message, status) { return NextResponse.json({ message }, { status, headers }); }

async function handle(request, { params }) {
  const path = (await params).path.join("/");
  if (!allowed[request.method]?.test(path)) return reply("Không tìm thấy API.", 404);
  if (request.headers.get("X-Store-Request") !== "1") return reply("Yêu cầu không hợp lệ.", 403);
  const login = path === "auth/login" || path === "auth/register";
  const token = request.cookies.get(cookie)?.value;
  if (!login && !token) return reply("Vui lòng đăng nhập.", 401);
  const base = (process.env.LARAVEL_API_URL || "http://127.0.0.1:8000/api").replace(/\/+$/, "");
  try {
    const upstreamHeaders = new Headers({ Accept: "application/json" });
    if (!login) upstreamHeaders.set("Authorization", `Bearer ${token}`);
    const type = request.headers.get("content-type");
    if (type) upstreamHeaders.set("Content-Type", type);
    let method = request.method;
    let body;
    // PHP nhận tệp multipart qua POST và Laravel đọc _method để xử lý PATCH.
    if (method === "PATCH" && type?.includes("multipart/form-data")) {
      const form = await request.clone().formData().catch(() => null);
      if (!form) return reply("Không đọc được tệp tải lên.", 400);
      form.set("_method", "PATCH");
      method = "POST";
      body = form;
      upstreamHeaders.delete("Content-Type");
    } else {
      body = ["GET", "DELETE"].includes(method) ? undefined : await request.arrayBuffer();
    }
    const upstream = await fetch(`${base}/${path}`, {
      method, body, headers: upstreamHeaders, cache: "no-store",
      redirect: "error", signal: AbortSignal.timeout(15000),
    });
    if (upstream.status >= 500) return reply("Máy chủ đang gặp sự cố. Vui lòng thử lại.", 502);
    const data = upstream.status === 204 ? null : await upstream.json().catch(() => null);
    if (login && upstream.ok) {
      if (!data?.token) return reply("Không nhận được phiên đăng nhập.", 502);
      const response = NextResponse.json({ member: data.member, message: data.message }, { headers });
      response.cookies.set(cookie, data.token, {
        httpOnly: true, sameSite: "lax", path: "/", secure: request.nextUrl.protocol === "https:",
      });
      return response;
    }
    const response = upstream.status === 204 ? new NextResponse(null, { status: 204, headers })
      : NextResponse.json(data || { message: "Dữ liệu trả về không hợp lệ." }, {
        status: data ? upstream.status : 502, headers,
      });
    if (upstream.status === 401 && !login || path === "auth/logout" && upstream.ok) response.cookies.delete(cookie);
    return response;
  } catch {
    return reply("Không kết nối được với API Laravel.", 502);
  }
}
export { handle as GET, handle as POST, handle as PATCH, handle as DELETE };
