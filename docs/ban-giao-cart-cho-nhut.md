# Bàn giao phần Cart cho Nguyễn Minh Nhựt

## Mốc bàn giao

- `origin/main` đã cập nhật đến `ef931ea`, gồm danh sách hóa đơn của Phúc, Order Detail của Hậu và 7 route hóa đơn. Bộ tích hợp đạt 49/49 kiểm tra trên MySQL qua Postman cổng 8000.
- Nhánh `Nguyen-Minh-Nhut` đang ở `fdcb19e`. Phần còn lại của Nhựt là **Cart**. Cập nhật nhánh cá nhân với `origin/main` trước khi làm. Cart có thể triển khai độc lập với phần hóa đơn.

## 1. Phạm vi và file phụ trách

Nhựt phụ trách model `Cart`, `CartItem`, controller, request, resource giỏ hàng, migration cho `carts` và `cart_items`, và khai báo route trong `backend/routes/cart.php`. Khi route sẵn sàng, bàn giao đường dẫn cho Hậu để Hậu đăng ký trong `backend/routes/api.php`. Phần đặt hàng từ giỏ thuộc đợt sau nếu được giao.

| Phương thức | Đường dẫn | Kết quả |
|---|---|---|
| `GET` | `/api/cart` | Xem giỏ của User hiện tại. Giỏ trống trả `items: []`. |
| `POST` | `/api/cart/items` | Thêm sản phẩm theo `product_id` và `quantity`. Sản phẩm đã có trong giỏ thì cộng số lượng. |
| `PATCH` | `/api/cart/items/{item}` | Gán số lượng mới cho dòng giỏ dựa trên `cart_items.id`. |
| `DELETE` | `/api/cart/items/{item}` | Xóa một dòng khỏi giỏ của User hiện tại. |
| `DELETE` | `/api/cart` | Xóa tất cả dòng hàng trong giỏ của User hiện tại. |

Ví dụ thêm sản phẩm với body JSON `{"product_id": 10, "quantity": 2}`. Khi sửa số lượng, gửi `{"quantity": 3}`. Dùng ID sản phẩm và ID dòng giỏ do API trả về khi chạy kiểm thử.

## 2. Quy ước dữ liệu và phân quyền

- Đăng nhập bằng `POST /api/user/login` để lấy Bearer token có quyền `user:self`. Dùng cùng middleware User hiện có. Lấy `user_id` từ token, rồi kiểm tra dòng giỏ thuộc User đó trước khi sửa hoặc xóa. Nếu dòng không tồn tại hoặc thuộc User khác, trả `404`.
- Giữ liên kết `carts.user_id → users.id`, `cart_items.cart_id → carts.id` và `cart_items.product_id → products.id`. Giữ tên cột tương thích với MySQL đã nhập SQL và kiểm tra migration trên database dựng mới. Dùng một giỏ cho mỗi User đã đăng nhập và một dòng cho mỗi cặp `cart_id`, `product_id`. Nếu dữ liệu cũ có dòng trùng, báo nhóm trước khi thêm ràng buộc duy nhất để thống nhất cách xử lý.
- `quantity` phải là số nguyên dương. Khi thêm lại, kiểm tra **tổng số lượng sau khi cộng**. Khi tăng số lượng, kiểm tra trạng thái bán và tồn kho hiện tại. Xóa dòng vẫn thực hiện được nếu sản phẩm ngừng bán. Giỏ hàng không trừ tồn kho.
- Kiểm tra hai lần thêm cùng sản phẩm gửi gần nhau không tạo hai dòng hoặc làm mất số lượng. Ghi lại cách đồng bộ trong phần mô tả PR để nhóm dễ kiểm tra.

## 3. Kiểm thử và bàn giao

Chạy bằng Postman trên `http://127.0.0.1:8000`, lưu request vào thư mục **Cart**. Dùng hai User mẫu và lưu token, ID sản phẩm, ID dòng giỏ vào biến để chạy lại.

| Ca kiểm thử | Kết quả mong đợi |
|---|---|
| Xem giỏ trống, thêm sản phẩm và xem lại | Dòng hàng xuất hiện đúng tài khoản và đúng số lượng. |
| Thêm lại cùng sản phẩm | Vẫn một dòng, số lượng được cộng đúng. |
| Sửa số lượng hợp lệ | Giá trị mới thay thế giá trị cũ. |
| Gửi số lượng bằng 0, số âm hoặc vượt tồn kho | API từ chối, số lượng cũ giữ nguyên. |
| Thêm sản phẩm ngừng bán hoặc đã xóa mềm | API từ chối. |
| User khác sửa hoặc xóa ID dòng giỏ | Trả `404`. |
| Xóa một dòng, sau đó xóa toàn bộ giỏ | Sau bước đầu vẫn còn dòng khác. Sau bước cuối, giỏ trống và giỏ của User khác vẫn nguyên. |

Khi xong, push phần Cart lên `Nguyen-Minh-Nhut` và gửi Hậu mã commit hoặc PR, danh sách file đổi, tên migration đã chạy và kết quả Postman. Hậu sẽ đăng ký nhóm route và chạy kiểm thử tích hợp với phần Order và Order Detail.
