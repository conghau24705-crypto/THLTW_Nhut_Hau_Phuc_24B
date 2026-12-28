# Kế hoạch nhóm — Giỏ hàng, hóa đơn và chi tiết hóa đơn

## 1. Phân công

| Thành viên | Phần phụ trách | File và dữ liệu phụ trách |
|---|---|---|
| **Nhựt** | **Cart** — Xem giỏ, thêm sản phẩm, sửa số lượng, xóa một sản phẩm và xóa toàn bộ giỏ. | Model, controller, request và resource của giỏ hàng, migration cho `carts` và `cart_items`, nhóm route trong `routes/cart.php`. |
| **Phúc** | **Order** — Xem danh sách hóa đơn của User và danh sách hóa đơn cho Admin, có phân trang. Chốt các trường trả về ở danh sách và bàn giao model đơn hàng cho Hậu. | Model `Order`, controller và resource danh sách, migration cho `orders`, nhóm route trong `routes/orders.php`. |
| **Hậu** | **Order Detail** — Xem chi tiết hóa đơn, cập nhật tình trạng đơn hàng, ghi nhận thanh toán và hủy đơn chưa xác nhận. Ghi lịch sử khi đổi trạng thái. | Model `OrderItem`, controller, request và resource chi tiết, service chuyển trạng thái, migration cho `order_items` và `order_status_histories`, nhóm route trong `routes/order-details.php`. Hậu đăng ký ba nhóm route trong `routes/api.php`. |

Các đường dẫn file trên là phạm vi thực hiện. Mỗi người sửa file thuộc phần mình. Hậu dùng model `Order` của Phúc. Nếu cần thay đổi model này, Hậu và Phúc thống nhất trước để Phúc cập nhật trên nhánh của mình.

## 2. Dữ liệu và phân quyền dùng chung

- **User mua hàng** dùng token từ `POST /api/user/login`. `carts.user_id` và `orders.user_id` liên kết với `users.id`. Backend lấy ID tài khoản từ token. User chỉ thao tác trên giỏ và đơn của mình.
- **Giỏ hàng** liên kết với `products.id` qua `cart_items.product_id`. Thêm lại cùng sản phẩm thì cộng số lượng. Khi sửa, `quantity` là số lượng mới và phải lớn hơn 0. Backend kiểm tra sản phẩm còn bán và số lượng đủ trong kho. Xóa toàn bộ giỏ sẽ xóa các dòng sản phẩm trong giỏ hiện tại.
- **Danh sách và chi tiết hóa đơn** dùng chung `orders.id`. Phúc bàn giao các trường `id`, `user_id`, `total`, `status`, `payment_status` và `created_at`. Hậu đọc tên, giá và số lượng đã lưu từ `order_items` để hóa đơn cũ giữ đúng thông tin khi sản phẩm thay đổi.
- **Trạng thái đơn hàng** theo luồng **Chưa xác nhận → Đã xác nhận → Đang giao**. User có thể hủy đơn của mình khi đơn còn **Chưa xác nhận**. Admin cập nhật trạng thái vận hành và ghi nhận **Đã thanh toán** qua `payment_status`. Phúc và Hậu chốt mã số của từng trạng thái trước khi viết API. Hậu lưu thay đổi trạng thái đơn và bản ghi lịch sử trong cùng một giao dịch.
- **Migration** cần hỗ trợ cả database trống và database đã nhập SQL. Ba người đối chiếu tên cột, khóa ngoại và thứ tự migration trước khi gộp. Tạo `carts` trước `cart_items`, tạo `orders` trước `order_items` và `order_status_histories`. Giữ dữ liệu hiện có khi cập nhật database.

## 3. Các API dự kiến

| Phụ trách | Phương thức và đường dẫn | Chức năng |
|---|---|---|
| Nhựt | `GET /api/cart` | Xem giỏ hàng hiện tại |
| Nhựt | `POST /api/cart/items` | Thêm sản phẩm |
| Nhựt | `PATCH /api/cart/items/{item}` | Sửa số lượng |
| Nhựt | `DELETE /api/cart/items/{item}` | Xóa một sản phẩm |
| Nhựt | `DELETE /api/cart` | Xóa toàn bộ giỏ |
| Phúc | `GET /api/orders` | User xem danh sách hóa đơn của mình |
| Phúc | `GET /api/admin/orders` | Admin xem danh sách hóa đơn |
| Hậu | `GET /api/orders/{order}` | User xem chi tiết hóa đơn của mình |
| Hậu | `GET /api/admin/orders/{order}` | Admin xem chi tiết hóa đơn |
| Hậu | `PATCH /api/admin/orders/{order}/status` | Admin cập nhật tình trạng đơn |
| Hậu | `PATCH /api/admin/orders/{order}/payment-status` | Admin ghi nhận thanh toán |
| Hậu | `PATCH /api/orders/{order}/cancel` | User hủy đơn của mình khi chưa xác nhận |

## 4. Trình tự làm và kiểm thử

1. Cả nhóm cập nhật từ cùng một commit `main`, chốt API, phân quyền, mã trạng thái và thứ tự migration. Phúc gửi model `Order` và cấu trúc JSON danh sách cho Hậu sớm.
2. Mỗi người làm trên nhánh riêng, kiểm thử phần mình bằng Postman và lưu request theo ba thư mục **Cart**, **Order**, **Order Detail**. Tất cả dùng `base_url=http://127.0.0.1:8000`.
3. Hậu đăng ký các route và chạy lại trên MySQL sau khi tích hợp. Kiểm tra thêm trùng sản phẩm, vượt tồn kho, xóa từng dòng và xóa cả giỏ, xem danh sách và chi tiết đúng tài khoản, cập nhật trạng thái và thanh toán, hủy trước xác nhận và từ chối hủy sau xác nhận.
4. Dùng đơn mẫu để kiểm thử hóa đơn trong đợt này. Nếu bài yêu cầu luồng **Giỏ hàng → Đặt hàng → Hóa đơn**, cả nhóm chốt thêm API đặt hàng và quy tắc tính tiền, trừ tồn kho, làm trống giỏ trước khi triển khai.

## 5. Hợp đồng Order Detail để tích hợp với Order

- Mã trạng thái đang dùng trong Order Detail là `0` Chưa xác nhận, `1` Đã xác nhận, `2` Đang giao và `3` Đã hủy. Phúc dùng cùng các mã này cho danh sách. `payment_status` dùng `0` Chưa thanh toán và `1` Đã thanh toán.
- Admin gửi `{"status":1}` để xác nhận và `{"status":2}` để chuyển sang đang giao. Gửi `{"payment_status":1}` để ghi nhận thanh toán sau khi đã xác nhận. User hủy đơn của mình qua route `cancel` với body trống khi đơn chưa xác nhận và chưa thanh toán.
- Khi tích hợp, chạy các migration theo thứ tự tạo `orders`, bổ sung các cột hóa đơn còn thiếu, rồi tạo `order_items` và `order_status_histories`. Với database nhập SQL cũ, các migration giữ các bảng và dữ liệu sẵn có.
- Danh sách và chi tiết dùng chung model `Order` và các trường của `OrderResource`. Từ `data[].id` trong danh sách, gọi `GET /api/orders/{order}` hoặc `GET /api/admin/orders/{order}` để lấy các dòng hàng thuộc hóa đơn đó.
