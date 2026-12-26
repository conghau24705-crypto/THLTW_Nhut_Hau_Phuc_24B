import { NextResponse } from "next/server";

const allowed = {
  GET: /^cart$/,
  PATCH: /^cart\/items\/\d+$/,
  DELETE: /^cart\/items\/\d+$/,
  POST: /^orders$/,
};
const headers = { "Cache-Control": "no-store" };

function reply(message, status) {
  return NextResponse.json({ message }, { status, headers });
}

// Dùng chung cookie HttpOnly với /api/store. Token Sanctum chỉ được gửi từ máy chủ Next.js đến Laravel.
async function handle(request, { params }) {
  const path = (await params).path.join("/");
  if (!allowed[request.method]?.test(path)) return reply("Không tìm thấy API.", 404);
  if (request.headers.get("X-Store-Request") !== "1") return reply("Yêu cầu không hợp lệ.", 403);

  const token = request.cookies.get("thltw_member_session")?.value;
  if (!token) return reply("Vui lòng đăng nhập để tiếp tục.", 401);

  const base = (process.env.LARAVEL_API_URL || "http://127.0.0.1:8000/api").replace(/\/+$/, "");
  const hasBody = request.method === "POST" || request.method === "PATCH";

  try {
    const upstream = await fetch(`${base}/${path}`, {
      method: request.method,
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
        ...(hasBody && { "Content-Type": "application/json" }),
      },
      body: hasBody ? await request.text() : undefined,
      cache: "no-store",
      redirect: "error",
      signal: AbortSignal.timeout(15000),
    });
    if (upstream.status >= 500) return reply("Máy chủ đang gặp sự cố. Vui lòng thử lại.", 502);
    if (upstream.status === 204) return new NextResponse(null, { status: 204, headers });

    const response = NextResponse.json(await upstream.json(), { status: upstream.status, headers });
    if (upstream.status === 401) response.cookies.delete("thltw_member_session");
    return response;
  } catch {
    return reply("Không kết nối được với API Laravel. Vui lòng thử lại.", 502);
  }
}

export { handle as GET, handle as PATCH, handle as DELETE, handle as POST };
