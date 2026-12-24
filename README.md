# THLTW_Nhut_Hau_Phuc_24B

## Dựng backend User và CRUD trên MySQL

1. Bật MySQL hoặc MariaDB và tạo một database trống. Ví dụ, chạy câu SQL sau trong phpMyAdmin.

   ```sql
   CREATE DATABASE thltw_btvn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Từ thư mục dự án, vào backend và cài thư viện.

   ```powershell
   cd backend
   composer install
   ```

   Nếu đang cài trên máy mới và chưa có `.env`, tạo cấu hình local và khóa ứng dụng.

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Điền thông tin kết nối trong `backend/.env`. Đặt mật khẩu MySQL của máy ở `DB_PASSWORD` nếu tài khoản yêu cầu.

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=thltw_btvn
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Chạy các lệnh sau. Laravel sẽ tạo bảng tài khoản, bảng danh mục, thương hiệu, sản phẩm, token Sanctum và OTP.

   ```powershell
   php artisan config:clear
   php artisan migrate
   php artisan migrate:status
   php artisan storage:link
   ```

5. Tạo quản trị viên đầu tiên bằng `php artisan tinker`. Thay mật khẩu mẫu bằng mật khẩu local của mình trước khi chạy.

   ```php
   (new \App\Models\Admin())->forceFill([
       'username' => 'admin-demo',
       'full_name' => 'Quản trị viên',
       'password' => 'ThayBangMatKhauRieng',
       'role' => 'admin',
       'status' => 1,
   ])->save();
   ```

6. Thoát Tinker bằng `exit`, rồi chạy `php artisan serve --port=8000`. Trong Postman, dùng `http://127.0.0.1:8000` làm `base_url`. Gửi `POST /api/admin/login` để lấy Bearer token cho API quản trị. Thành viên tự đăng ký qua `POST /api/auth/register`.

### Dùng database đã import SQL của nhóm

Giữ database hiện có nếu các bảng tài khoản, danh mục, thương hiệu và sản phẩm đã hoạt động. Bộ SQL cũ và migration dựng mới cùng định nghĩa một số bảng. Dùng database trống riêng nếu muốn chạy toàn bộ bước dựng mới ở trên.

Với database cũ, kiểm tra `php artisan migrate:status`. Nếu thiếu bảng token hoặc OTP và migration tương ứng chưa chạy, chỉ chạy lệnh dành cho bảng đang thiếu.

```powershell
php artisan migrate --path=database/migrations/2026_11_29_145516_create_personal_access_tokens_table.php
php artisan migrate --path=database/migrations/2026_12_14_000001_create_password_change_otps_table.php
```

Luồng OTP gửi qua SMTP, kể cả khi `MAIL_MAILER=log`. Để thử chức năng này, cấu hình `MAIL_HOST`, `MAIL_PORT` và `MAIL_FROM_ADDRESS` theo hộp thư thử nghiệm hoặc máy chủ SMTP đang dùng.

### Chạy giao diện quản trị với database dự án

1. Mở MySQL và giữ cấu hình `DB_*` trong `backend/.env` trỏ tới database của nhóm. Với database đã import SQL, đối chiếu trạng thái migration theo hướng dẫn ngay phía trên trước khi chạy migration.
2. Trong `backend`, chạy `php artisan serve --host=127.0.0.1 --port=8000`. Trong `frontend`, chạy `npm run dev`.
3. Mở `http://localhost:3000/admin/login` và dùng tài khoản admin đang hoạt động trong database. Giao diện gọi Laravel qua Next.js, token được giữ trong cookie HttpOnly.
4. Nếu Laravel chạy ở địa chỉ khác, đặt `LARAVEL_API_URL` trong `frontend/.env.local` (gồm hậu tố `/api`) rồi khởi động lại Next.js. Cấu hình mặc định là `http://127.0.0.1:8000/api`.
5. Để hiện nút **Tự điền tài khoản mẫu**, đặt `ADMIN_PREVIEW_ENABLED=true`, `ADMIN_PREVIEW_USERNAME` và `ADMIN_PREVIEW_PASSWORD` trong `frontend/.env.local`, rồi khởi động lại Next.js khi chạy dev hoặc build lại khi chạy bản production. Dùng tài khoản trình diễn riêng, có sẵn trong MySQL, và chỉ bật trên bản chạy localhost. Giá trị mật khẩu được gửi tới trình duyệt để điền form, vì vậy hãy để tính năng tắt trên máy chủ dùng chung.
