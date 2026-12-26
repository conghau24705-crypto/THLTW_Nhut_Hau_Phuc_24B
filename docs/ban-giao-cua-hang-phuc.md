# Bàn giao phần Phúc — Cửa hàng và tài khoản khách

## Phạm vi

- Trang chủ `/` và danh sách `/products` lấy sản phẩm đang bán từ Laravel, có phân trang.
- Trang `/products/[slug]` hiển thị chi tiết, tồn kho và xử lý 404. Nếu dữ liệu cũ chưa có slug, giao diện dùng `/products/id/[id]`.
- Trang `/register`, `/login`, `/account` nối API thành viên, sửa họ tên, điện thoại, địa chỉ và ảnh đại diện. Email chỉ đọc.
- Nút Thêm vào giỏ gửi `product_id` và `quantity` tới API giỏ hàng.

## Chạy thử

1. Chuẩn bị MySQL và cấu hình `backend/.env` theo README chung. Với database mới chạy `composer install`, `php artisan key:generate` nếu chưa có khóa và `php artisan migrate`. Với SQL cũ, kiểm tra hướng dẫn migration trong README trước khi chạy.
2. Trong `backend`, chạy `php artisan serve --host=127.0.0.1 --port=8000`.
3. Trong `frontend`, chạy `npm ci` rồi `npm run dev`. Mở http://localhost:3000.
4. Nếu Laravel dùng địa chỉ khác, đặt `LARAVEL_API_URL` trong `frontend/.env.local` gồm hậu tố `/api`. Với ảnh lưu trên Laravel, có thể đặt `NEXT_PUBLIC_LARAVEL_ASSET_URL` bằng địa chỉ gốc Laravel và chạy `php artisan storage:link` nếu cần.
5. Hậu tạo sản phẩm đang bán trong admin. Mở cửa hàng, chọn sản phẩm và kiểm tra chi tiết. Đăng ký, đăng nhập, sửa hồ sơ rồi tải lại trang. Thử slug không tồn tại để kiểm tra trang 404.

## Ghép với Nhựt

- Trang chi tiết gửi `POST /api/store/cart/items` với JSON `{ "product_id": 1, "quantity": 2 }`. Next chuyển tiếp tới `POST /api/cart/items` của Laravel.
- Phiên thành viên dùng cookie HttpOnly `thltw_member_session` tại Next. Token Sanctum được chuyển tiếp phía máy chủ. Dùng `storeRequest` trong `frontend/lib/store-api.js` cho các thao tác giỏ.
- Proxy hiện hỗ trợ xem giỏ, thêm, sửa, xóa dòng và xóa toàn bộ giỏ. Nhựt nối màn `/cart`, checkout và tạo đơn khi ghép. Liên kết Giỏ hàng trong đầu trang trỏ tới `/cart`.
- Trang chi tiết ưu tiên slug. Nhờ Hậu nhập slug khi tạo sản phẩm để có đường dẫn đẹp.

## Kiểm tra

- `frontend` chạy `npm run lint` và `npm run build`.
- `backend` chạy `php artisan test --filter StorefrontApiTest`. Test dùng SQLite trong bộ nhớ theo cấu hình PHPUnit.
- Nghiệm thu chung cần MySQL và các màn giỏ, checkout, quản trị đã ghép.
