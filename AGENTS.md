# AGENTS.md — Hướng dẫn Codex cho dự án NCKH sinh viên

> **Cập nhật:** 10/11/2026. Đọc [chỉ mục tài liệu](setup/analysis/README.md), [SRS AN-02 v0.3](setup/analysis/AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md), [Use Case v0.2](setup/analysis/AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md), [ma trận quyền v0.2](setup/analysis/03_MA_TRAN_PHAN_QUYEN_v0.2.md) và [quyết định chưa chốt v0.2](setup/analysis/05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md). Những bản v0.1/v0.2 cũ và phụ lục 10/11 được giữ để truy vết. Nếu tài liệu cũ mâu thuẫn với quyết định đã chốt hoặc source, **dừng và báo người dùng**, không tự chọn phương án nghiệp vụ.

## 1. Định danh chính thức
- **Tên hệ thống:** HỆ THỐNG ĐĂNG KÝ ĐỀ TÀI NGHIÊN CỨU KHOA HỌC CỦA SINH VIÊN.
- **Tên đồ án:** Xây dựng ứng dụng đăng ký đề tài nghiên cứu khoa học của sinh viên dựa trên TailwindCSS và Laravel.
- Đối tượng nghiệp vụ: đề tài NCKH của sinh viên theo Điều 29 Quy chế hoạt động KH&CN Trường Đại học Trà Vinh ban hành cùng Quyết định 5692/QĐ-ĐHTV ngày 29/6/2023; lưu ý có thể có thay đổi quy định sau thời điểm ban hành.

## 2. Công nghệ và cấu trúc KHÔNG được tự ý thay đổi
- **Laravel MVC**: Model/Eloquent ORM, Controller, View Blade + TailwindCSS 4, MySQL 8; PHP 8.4, Laravel 13, Vite; Laragon/VS Code.
- Root repository chứa `setup/`, `scr/`, `progress-report/`, `thesis/`; Laravel ở **`scr/nckh-web`** (giữ nguyên `scr`, KHÔNG đổi `src`).
- Giữ các trang UI-01, UI-02, UI-03 prototype tại `/prototype/*` để so sánh, trừ khi người dùng duyệt việc thay thế. Không chuyển framework sang React/Vue/Inertia, không tái cấu trúc toàn dự án.
- Lấy `scr/nckh-web` làm working directory khi chạy Artisan, Composer, npm. Không suy đoán tên file, version hay migration chưa kiểm tra thực tế.

## 3. Phạm vi đã chốt và phần đang lập kế hoạch
- Đăng nhập, phân quyền `student`, `lecturer`, `school_staff`, `admin`.
- Sinh viên **đăng ký và gửi hồ sơ trực tiếp**, **KHÔNG có lưu nháp** (`DRAFT`). Hồ sơ chỉ được tạo khi một lần gửi thành công.
- Sinh viên cung cấp thông tin đề tài, nhóm, giảng viên hướng dẫn và **01 tệp thuyết minh hiện hành**; lần thay thế khi có yêu cầu phải có dấu vết.
- Cán bộ NCKH tiếp nhận hồ sơ hoặc yêu cầu bổ sung trước tiếp nhận; quản lý lịch thẩm định; **ghi nhận** kết quả xét duyệt **đã có từ hội đồng** (`Đạt` / `Không đạt`) và công bố bằng bước riêng. NT-01 thông báo trong ứng dụng theo tài khoản. Kiểm tra source/test từng mục trước khi tuyên bố hoàn tất.
- `school_staff` hợp lệ xử lý chung tập hồ sơ hiện có, **không phân chia theo khoa**. Quản trị viên duyệt tài khoản giảng viên và cấp cán bộ nội bộ; không mặc nhiên có quyền phê duyệt nghiệp vụ. Giảng viên tra cứu đề tài được hướng dẫn, biểu mẫu tham khảo và thống kê vẫn là mục tiêu chưa có đầy đủ source.
- **Dự kiến, chưa triển khai/chưa xác minh toàn bộ:** BE-04C hoàn thiện thuyết minh sau hội đồng; BE-05 ghi nhận metadata và tệp private của quyết định **đã ban hành** và hợp đồng **đã ký**; BE-06 báo cáo tiến độ; BE-07 yêu cầu gia hạn; BE-08 hồ sơ và kết quả nghiệm thu. Chốt quyền, dữ liệu, trạng thái và migration riêng cho từng module trước khi code.
- BE-05 **chỉ quản lý văn bản**: liên kết đề tài, tra cứu/tải/công bố theo quyền và lịch sử phù hợp. Hợp đồng mặc định nội bộ, không tự mở quyền tải cho sinh viên. Việc mức này đáp ứng đề cương chi tiết vẫn cần GVHD xác nhận.
- **Không đồng nhất**: tiếp nhận hồ sơ ≠ hội đồng xét duyệt đạt ≠ Hiệu trưởng phê duyệt giao nhiệm vụ.
- Không tự làm API chuyển hồ sơ lên Phòng KHCN, không tự lập tài khoản hội đồng/Hiệu trưởng, không tự ban hành quyết định/ký hợp đồng, không tự ra quyết định gia hạn/nghiệm thu, không làm SSO hoặc email/SMS nghiệp vụ. **Không triển khai quản lý kinh phí, tạm ứng, giải ngân, thanh toán, quyết toán hoặc thanh lý tài chính.**

## 4. Căn cứ và các phần CHƯA chốt
- Nguồn [QC]: Điều 29 và các điều liên quan; [KS]: khảo sát sinh viên và thông tin người dùng xác nhận; [TK]: thiết kế phần mềm; [CXN]: chưa xác minh.
- Việc cô Duyên (cán bộ Trường Kỹ thuật và Công nghệ) nhận hồ sơ từ sinh viên/giảng viên và chuyển lên Phòng KHCN là thông tin đã được người dùng xác nhận, **nhưng thời điểm chuyển chưa rõ**. Không tự mã hóa bước chuyển trạng thái hoặc thông báo hành chính này.
- Mẫu thuyết minh chính thức **chưa được cung cấp trong đặc tả đã chốt**. Khi chưa có, chỉ dùng các trường cốt lõi ở SRS, đánh dấu giả định, giới hạn kiểm tra chỉ ở mức đủ dùng và bảo mật.
- Biểu mẫu và quy trình sau hội đồng, quyết định/hợp đồng, tiến độ, gia hạn và nghiệm thu cần đối chiếu văn bản hiện hành. Không suy diễn thẩm quyền, điều kiện, thời hạn, số lần hoặc trạng thái từ biểu mẫu tham khảo. Không tự coi kế hoạch 10/11 đã được GVHD phê duyệt.
- **AN-04.1 ERD v0.1/v0.2 chưa được người dùng chấp thuận**; không triển khai theo các sơ đồ này như thiết kế bắt buộc. Khi cần schema, lập thiết kế bảng tối thiểu cho module được giao, trình duyệt rồi mới tạo migration.
- Các trạng thái đã có trong source chỉ áp dụng cho các module tương ứng; trạng thái/transition mở rộng trong SRS là **dự thảo**, không là workflow chính thức để lập trình toàn bộ một lượt. `passed` không tự tạo quyết định hoặc đổi `projects.status`.
- Nếu có mâu thuẫn tài liệu hoặc dữ liệu nghiệp vụ còn thiếu khiến thay đổi thiết kế quan trọng, trình bày tác động và phương án an toàn trước khi sửa.

## 5. Quy tắc kỹ thuật
- Route nghiệp vụ → Controller; validation qua Form Request khi phù hợp; quan hệ dữ liệu qua Eloquent Model; View Blade chỉ hiển thị, không truy vấn DB/ghi thay đổi trạng thái trong View; middleware/policy bảo vệ quyền **ở phía server**.
- Kiểm tra quyền theo **vai trò + quyền sở hữu/phạm vi hồ sơ**; không chỉ ẩn nút. Tệp lưu private disk, tải qua Controller có authorization và kiểm tra loại tệp/dung lượng.
- Có transaction khi cập nhật nhiều bản ghi; thiết kế rollback/dọn tệp khi upload thất bại; bảo vệ thao tác gửi lặp; lưu audit cho xử lý quan trọng.
- Bảo vệ CSRF, session, mật khẩu hashed, chống mass assignment; không hard-code khóa/mật khẩu/tài khoản sản xuất; không đưa `.env`, dữ liệu thật, `vendor`, `node_modules` vào Git.
- Không chạy `migrate:fresh`, `db:wipe`, `migrate:refresh`, `drop`, xóa file dữ liệu hoặc đổi cấu hình MySQL có nguy cơ mất dữ liệu; phải xin duyệt nếu có rủi ro.
- Ưu tiên kiểm thử PHP/Laravel bằng `php artisan test`, `php artisan route:list`, `php artisan view:cache`; giao diện bằng `npm.cmd run build` (PowerShell trên Windows) và kiểm tra responsive 390px.
- Khi PHP CLI trên Windows chưa tự nạp SQLite extensions, chạy PHPUnit trong `scr/nckh-web` bằng `php -d extension=pdo_sqlite -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-progress` để kiểm thử với SQLite theo cấu hình test; không trỏ test vào MySQL thật.
- Trước migration MySQL thật: sao lưu ra ngoài repository, kiểm tra lệnh sao lưu thành công và tệp không rỗng; chạy `php artisan migrate:status` và `php artisan migrate --pretend`, báo SQL/ảnh hưởng, **chờ người dùng phê duyệt** rồi mới chạy migration. Không tự rollback hoặc xóa dữ liệu.

## 6. Cách phối hợp với người dùng — BẮT BUỘC
1. Đọc `setup/analysis/README.md`, SRS AN-02 v0.3, AN-03 Use Case v0.2, ma trận phân quyền v0.2, quyết định chưa chốt v0.2, kế hoạch và mã nguồn hiện có. Chỉ mở tài liệu lịch sử/nguồn khi cần truy vết; `00_BAT_DAU_CODEX.md` cũ nằm trong `setup/analysis/archive/`.
2. Mỗi lần làm **một module**. Trước sửa: nêu file định tạo/sửa, quyền, dữ liệu/migration, lệnh test và giả định; **CHỜ NGƯỜI DÙNG PHÊ DUYỆT**.
3. Chỉ sau khi được duyệt mới lập trình phần đã duyệt; không tự mở rộng sang module khác, không làm refactor diện rộng, không tự sửa `.env` hay tài liệu gốc.
4. Khi xong: báo `git diff --stat`, danh sách thay đổi, kết quả test **thực tế** (không tự nhận pass nếu chưa chạy), rủi ro/còn thiếu, cách kiểm tra thủ công.
5. **KHÔNG tự `git add`, `git commit` hoặc `git push`**; chủ dự án tự thực hiện sau khi kiểm tra.
6. Tài liệu Markdown trong `setup/analysis/` là **nội bộ**, không tự stage/commit/xóa. `AGENTS.md` và `PROMPTS_CODEX_NCKH.md` ở gốc cũng được `.gitignore` hiện tại bỏ qua. Nếu chủ dự án muốn đưa phiên bản tài liệu được duyệt vào Git, chỉ đề xuất danh sách file cụ thể và cách stage chọn lọc; không tự sửa `.gitignore` hoặc force-add cả thư mục.
