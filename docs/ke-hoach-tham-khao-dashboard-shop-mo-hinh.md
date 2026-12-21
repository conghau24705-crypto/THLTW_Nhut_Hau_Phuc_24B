# Kế hoạch tham khảo dashboard quản trị shop mô hình

Tài liệu dùng để duyệt ý tưởng giao diện trước khi triển khai dashboard bán mô hình anime. Phạm vi chính gồm trang đăng nhập quản trị, trang tổng quan và bố cục dùng chung cho các màn hình quản lý.

## Yêu cầu của nhóm chờ chốt

Mỗi đoạn yêu cầu mới được ghi thành một mục riêng. Bắt đầu triển khai khi có lời chốt **“CHốt thực hiện”**.

### Yêu cầu 01 — Lời chào toàn màn hình sau khi Admin đăng nhập

- Sau khi đăng nhập thành công bằng tài khoản có vai trò **Admin**, hiển thị một lời chào đơn giản trên toàn màn hình trước khi vào dashboard.
- Lời chào xuất hiện bằng animation giống hiệu ứng xuất hiện chữ hoặc chuyển cảnh của một slide PowerPoint.
- Khi hiệu ứng kết thúc, chuyển vào trang quản trị `/admin`.
- Nội dung lời chào, kiểu hiệu ứng cụ thể và thời lượng sẽ chốt sau.

### Yêu cầu 02 — Bảng màu chủ đề shop mô hình

Đề xuất dùng **xanh đêm, tím điện và cam san hô** để tạo cảm giác trưng bày mô hình sưu tầm. Khu quản trị giữ nền sáng để bảng và biểu mẫu dễ đọc.

| Màu | Mã HEX | Dùng ở đâu |
|---|---|---|
| Xanh đêm | `#0F172A` | Sidebar, nền lời chào và nền trưng bày |
| Tím điện | `#6D28D9` | Ánh sáng nền, mục đang chọn hoặc hiệu ứng chuyển cảnh |
| Cam san hô | `#F9735B` | Nút chính và điểm nhấn, dùng chữ xanh đêm trên nền cam |
| Xám sáng | `#F4F6FA` | Nền dashboard |
| Trắng | `#FFFFFF` | Nền thẻ thống kê, biểu mẫu và bảng |
| Xám xanh | `#475569` | Chữ phụ, mô tả và nhãn thông tin |

Hai cách pha màu đề xuất gồm `#0F172A → #6D28D9` cho màn hình chào Admin và `#6D28D9 → #F9735B` cho viền sáng hoặc điểm nhấn nhỏ. Giữ màu trạng thái đơn hàng riêng và kèm nhãn chữ. Bảng màu đang chờ chốt.

### Yêu cầu 03 — Thêm bảng màu dịu mắt

Phương án thứ hai dùng nền kem và xanh xô thơm để dashboard dễ nhìn lâu. Tím oải hương nhạt giữ nét riêng của shop mô hình, còn xanh rêu đậm tạo độ tương phản cho chữ và nút chính.

| Màu | Mã HEX | Dùng ở đâu |
|---|---|---|
| Kem sáng | `#F8F6F0` | Nền dashboard |
| Trắng ấm | `#FFFEFA` | Nền thẻ, bảng và biểu mẫu |
| Xanh xô thơm | `#DCE8DF` | Mục Sidebar đang chọn, nền khối thống kê |
| Tím oải hương nhạt | `#E9E2F4` | Nền phần trưng bày ảnh mô hình hoặc điểm nhấn nhẹ |
| Xanh rêu đậm | `#28564B` | Nút chính, dùng chữ trắng trên nền nút |
| Xám than | `#26332F` | Chữ chính trên nền sáng |

Màn hình chào Admin có thể pha `#F8F6F0 → #DCE8DF → #E9E2F4` và dùng chữ xám than để lời chào dễ đọc. Phương án này đang chờ chốt.

## 1. Yêu cầu từ bài giảng

- Dùng Next.js App Router, JavaScript JSX và Tailwind CSS 4. Khu vực Shop dùng route group `(shop)`, khu vực quản trị dùng `/admin`.
- Trang `/admin` có Sidebar, Topbar, bốn thẻ thống kê và danh sách năm đơn gần đây. Bốn chỉ số trong bài mẫu gồm doanh thu đơn hoàn tất, đơn chờ xác nhận, sản phẩm và thành viên.
- Trang `/admin/login` đặt form giữa màn hình và dùng tên đăng nhập quản trị. Trang này hiển thị riêng, không có Sidebar hay Topbar.
- Buổi 1 dùng dữ liệu mẫu từ `src/data/mock.js` và `DemoForm`. Tách các component dùng chung. Dùng Server Component mặc định, dùng Client Component cho phần cần hook hoặc tương tác.
- Dùng tham số URL để lưu tìm kiếm, bộ lọc và phân trang. Đối chiếu mẫu dashboard ở mục 7.2–7.3 và checklist ở mục 8 của bài giảng.

## 2. Hướng thiết kế dành cho shop mô hình

Tham khảo Adminator ở cách bố trí Sidebar, Topbar, thẻ thống kê và bảng. Phong cách đề xuất cho shop là nền sáng để dễ đọc, Sidebar xanh đen và màu nhấn cam san hô cho nút chính, chỉ mục đang chọn và liên kết quan trọng. Dùng chữ tiếng Việt và định dạng giá VNĐ nhất quán. Hình ảnh mô hình xuất hiện trong bảng sản phẩm và một số vị trí trưng bày để nhận ra chủ đề One Piece, Naruto và các dòng figure.

| Khu vực | Bố trí và nội dung |
|---|---|
| **Sidebar** | Logo shop ở trên, tiếp theo là Tổng quan. Nhóm Sản phẩm chứa Sản phẩm, Danh mục và Thương hiệu. Nhóm Bán hàng chứa Đơn hàng và Thành viên. Mục hiện tại có nền và dấu nhận diện rõ. Trên điện thoại, dùng nút mở menu. |
| **Topbar** | Bên trái có nút thu gọn menu hoặc tên trang. Bên phải có liên kết Xem shop và menu quản trị viên. Giữ cùng vị trí trên các trang quản lý. |
| **Tổng quan** | Bốn thẻ thống kê ở đầu trang, ưu tiên số liệu lớn và nhãn ngắn. Bên dưới là bảng năm đơn gần đây với mã đơn, khách hàng, tổng tiền, ngày đặt và trạng thái. Nếu cần điểm nhấn chủ đề, đặt một ảnh mô hình nhỏ ở phần mở đầu hoặc khối sản phẩm sắp hết hàng. |
| **Sản phẩm** | Thanh tìm theo tên hoặc SKU ở phía trên, bộ lọc danh mục và thương hiệu kế bên, nút Thêm sản phẩm ở đầu trang. Các dòng hiển thị ảnh nhỏ, tên mô hình, giá, tồn kho, trạng thái và nút Sửa. |
| **Danh mục và Thương hiệu** | Dùng khung danh sách chung. Tách thao tác thêm và sửa đủ rõ để tránh nhầm. Trên màn hình hẹp, xếp form và danh sách theo chiều dọc. |
| **Đơn hàng** | Danh sách có tìm kiếm, lọc trạng thái và phân trang. Trang chi tiết đặt danh sách mô hình bên trái. Thông tin người nhận, tổng tiền, tình trạng giao và thanh toán nằm bên phải trên màn hình rộng, xếp dọc trên điện thoại. |
| **Thành viên** | Danh sách có tìm kiếm, trạng thái hoạt động và phân trang. Nếu làm trang chi tiết theo bài tập, hiển thị hồ sơ và danh sách đơn của thành viên. |
| **Đăng nhập quản trị** | Form gọn, có nhãn Tên đăng nhập, Mật khẩu và nút Đăng nhập. Có thể dùng ảnh mô hình ở một bên trên màn hình rộng. Trên điện thoại ưu tiên form và thông báo lỗi. |

## 3. Animation và phản hồi tương tác

| Vị trí | Hiệu ứng tham khảo |
|---|---|
| **Sidebar** | Khi mở trên điện thoại, menu trượt từ trái và nền phía sau tối nhẹ. Khi chọn mục, màu nền mục chuyển trong khoảng 150–200 ms. |
| **Trang tổng quan** | Khi mở trang, các thẻ thống kê hiện nhẹ theo thứ tự trong khoảng 180–250 ms. Khi đã hiển thị, giữ số liệu ổn định để dễ đọc. |
| **Ảnh mô hình** | Ảnh thu nhỏ trong bảng có thể mở một bản xem lớn khi bấm. Hiệu ứng phóng nhẹ dùng ở ảnh trưng bày, giữ vị trí tên, giá và nút thao tác. |
| **Tìm kiếm và lọc** | Giữ nguyên vùng bảng khi đổi bộ lọc. Khi nối API có thể hiển thị trạng thái tải trong bảng và báo rõ khi danh sách trống. |
| **Thao tác đơn hàng** | Sau khi API xác nhận thành công, đổi nhãn trạng thái và hiện thông báo ngắn. Hiển thị trạng thái đơn và thanh toán bằng hai nhãn riêng. |

Các hiệu ứng ưu tiên `opacity` và `transform`, hỗ trợ `prefers-reduced-motion` và dùng được bằng bàn phím. Hiệu ứng mở menu, đổi trạng thái hay báo đang tải cần giúp người dùng biết thao tác đã được nhận.

## 4. Dữ liệu mẫu và điểm cần chốt khi nối API

- Giữ bốn thẻ và năm đơn gần đây theo bài giảng. Dùng mẫu mô hình, ảnh tham khảo phù hợp và số tiền VNĐ trong dữ liệu trình bày.
- Backend đang dùng `status = 0` cho Chưa xác nhận, `1` cho Đã xác nhận, `2` cho Đang giao và `3` cho Đã hủy. Bài giảng dùng `3` cho Hoàn tất. Khi chuyển sang dữ liệu thật, ánh xạ theo Laravel để đơn đã hủy không được tính là hoàn tất.
- Chốt cách tính thẻ doanh thu trước khi nối API. Nếu dùng số tiền đã ghi nhận thanh toán theo backend hiện tại, đặt nhãn **Doanh thu đã thanh toán** và dựa trên `payment_status = 1`. Nếu cần chỉ số **Doanh thu đơn hoàn tất** đúng tên trong bài, cần thống nhất thêm tiêu chí hoàn tất.
- Khi nối API đặt hàng thật, hiển thị phương thức COD theo tính năng backend hiện có. Các hành động xác nhận, giao hàng và ghi nhận thanh toán cần phản ánh đúng kết quả API.

## 5. Trình tự thực hiện sau khi duyệt

1. Chốt màu, kiểu chữ, danh mục Sidebar và các thẻ thống kê. Phác bố cục desktop và điện thoại cho `/admin` và `/admin/login`.
2. Dựng các component dùng chung `AdminShell`, `Sidebar`, `Topbar`, `StatCard`, `StatusBadge` và `Table`. Dùng dữ liệu mẫu để hoàn thiện trang tổng quan.
3. Dùng lại khung giao diện cho Sản phẩm, Danh mục, Thương hiệu, Đơn hàng và Thành viên. Kiểm tra menu, tìm kiếm, bộ lọc, phân trang và luồng mở chi tiết.
4. Thêm animation sau khi bố cục và thao tác cơ bản đã ổn. Kiểm tra bàn phím, màn hình hẹp và chế độ giảm chuyển động.
5. Chạy `npm run dev` và `npm run build`. Đối chiếu yêu cầu Buổi 1 trước khi chuyển sang tích hợp API theo từng nhóm.

## 6. Kế hoạch thực hiện ba bảng theo mục 7.4–7.7

1. Đặt tiêu đề và thanh chuyển Sản phẩm, Danh mục, Thương hiệu về bên trái. Thêm nút ẩn hoặc hiện Sidebar trên Topbar.
2. Dùng chung bảng, nhãn trạng thái, bộ lọc và phân trang. Sản phẩm mặc định 5 dòng, có thể chọn 10 hoặc 20 dòng. Mỗi bảng có liên kết Sửa theo từng dòng.
3. Dùng chung form thêm và sửa sản phẩm theo hai URL riêng. Với danh mục và thương hiệu, đặt form bên trái danh sách trên màn hình rộng, dùng tham số `edit` để điền sẵn dữ liệu.
4. Kiểm tra chuyển bảng, ẩn hiện Sidebar, gửi các form demo và mở URL sửa với ID sai. Form demo xác nhận thao tác trên giao diện, dữ liệu mẫu giữ nguyên theo Buổi 1.
5. Hiển thị trang 404 tiếng Việt khi URL, bản ghi hoặc số trang không tồn tại. Nếu bộ lọc không có kết quả, báo ngay trong bảng để người dùng có thể đổi từ khóa.

## Tài liệu tham khảo

- [Adminator của Colorlib](https://preview.colorlib.com/theme/adminator/)
- [Ảnh dashboard Adminator](https://raw.githubusercontent.com/puikinsh/Adminator-admin-dashboard/master/screenshots/adminator-2026-dashboard-light.png)
- Bài giảng Next.js Ecommerce Buổi 1, mục 7.2–7.3 trang 46–48, mục 8–11 trang 67–69.
