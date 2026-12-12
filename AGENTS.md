# AGENTS.md — Hướng dẫn Codex cho dự án NCKH sinh viên

> **Cập nhật:** 09/12/2026. Bắt đầu từ [chỉ mục tài liệu](setup/analysis/README.md). Dùng SRS, Use Case, ma trận quyền và quy tắc đã chốt được liên kết ở đó để xác định nghiệp vụ. Dùng [kế hoạch theo giai đoạn](progress-report/KE_HOACH_TRIEN_KHAI_THEO_GIAI_DOAN.md) và checkpoint để tra tiến độ. Source, migration và kết quả kiểm tra xác định tình trạng kỹ thuật thực tế. Khi có mâu thuẫn nghiệp vụ chưa giải quyết, dừng phần liên quan và báo người dùng.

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
- DFD nằm ngoài phạm vi phân tích và thiết kế chính thức. Bản DFD v0.1 chỉ dùng để tham khảo lịch sử. Nghiệm thu và chuyển giai đoạn không yêu cầu DFD.
- Đăng nhập, phân quyền `student`, `lecturer`, `school_staff`, `admin`.
- Sinh viên **đăng ký và gửi hồ sơ trực tiếp**, **KHÔNG có lưu nháp** (`DRAFT`). Hồ sơ chỉ được tạo khi một lần gửi thành công.
- Sinh viên cung cấp thông tin đề tài, nhóm, giảng viên hướng dẫn và **01 tệp thuyết minh hiện hành**; lần thay thế khi có yêu cầu phải có dấu vết.
- Cán bộ NCKH tiếp nhận hồ sơ hoặc yêu cầu bổ sung trước tiếp nhận; quản lý lịch thẩm định; **ghi nhận** kết quả xét duyệt **đã có từ hội đồng** (`Đạt` / `Không đạt`) và công bố bằng bước riêng. NT-01 thông báo trong ứng dụng theo tài khoản. Kiểm tra source/test từng mục trước khi tuyên bố hoàn tất.
- `school_staff` hợp lệ xử lý chung tập hồ sơ hiện có, **không phân chia theo khoa**. Quản trị viên duyệt tài khoản giảng viên và cấp cán bộ nội bộ; không mặc nhiên có quyền phê duyệt nghiệp vụ. Giảng viên tra cứu đề tài được hướng dẫn, biểu mẫu tham khảo và thống kê vẫn là mục tiêu chưa có đầy đủ source.
- BE-04C có source. Theo dõi migration, kiểm thử và điều kiện nghiệm thu tại [checklist BE-04C](progress-report/2026-12-05-be-04c-uat.md). Quy tắc BE-04C nằm trong tài liệu quyết định nghiệp vụ.
- **Các nhóm tiếp theo:** BE-05 ghi nhận quyết định **đã ban hành** và hợp đồng **đã ký**. BE-06 theo dõi kế hoạch và tiến độ. BE-07 ghi nhận gia hạn. BE-08 hồ sơ, kết quả nghiệm thu và kết thúc. Chốt quyền, dữ liệu, trạng thái và migration theo từng nhóm trước khi code.
- BE-05 **chỉ quản lý văn bản**. Một quyết định có thể liên kết nhiều đề tài. Chủ nhiệm và GVHD đúng đề tài được tải quyết định và hợp đồng theo quyền công bố. Cán bộ xác nhận cho phép thực hiện sau khi có cả quyết định giao nhiệm vụ và hợp đồng đã ký. Tải văn bản lên không tự chuyển giai đoạn. Việc phạm vi này đáp ứng đề cương chi tiết vẫn cần GVHD xác nhận.
- **Không đồng nhất**: tiếp nhận hồ sơ ≠ hội đồng xét duyệt đạt ≠ Hiệu trưởng phê duyệt giao nhiệm vụ.
- Không tự làm API chuyển hồ sơ lên Phòng KHCN, không tự lập tài khoản hội đồng/Hiệu trưởng, không tự ban hành quyết định/ký hợp đồng, không tự ra quyết định gia hạn/nghiệm thu, không làm SSO hoặc email/SMS nghiệp vụ. **Không triển khai quản lý kinh phí, tạm ứng, giải ngân, thanh toán, quyết toán hoặc thanh lý tài chính.**

## 4. Căn cứ và các phần CHƯA chốt
- Nguồn [QC]: Điều 29 và các điều liên quan; [KS]: khảo sát sinh viên và thông tin người dùng xác nhận; [TK]: thiết kế phần mềm; [CXN]: chưa xác minh.
- Việc cô Duyên (cán bộ Trường Kỹ thuật và Công nghệ) nhận hồ sơ từ sinh viên/giảng viên và chuyển lên Phòng KHCN là thông tin đã được người dùng xác nhận, **nhưng thời điểm chuyển chưa rõ**. Không tự mã hóa bước chuyển trạng thái hoặc thông báo hành chính này.
- Mẫu thuyết minh chính thức **chưa được cung cấp trong đặc tả đã chốt**. Khi chưa có, chỉ dùng các trường cốt lõi ở SRS, đánh dấu giả định, giới hạn kiểm tra chỉ ở mức đủ dùng và bảo mật.
- Biểu mẫu và quy trình sau hội đồng, quyết định/hợp đồng, tiến độ, gia hạn và nghiệm thu cần đối chiếu văn bản hiện hành. Không suy diễn thẩm quyền, điều kiện, thời hạn, số lần hoặc trạng thái từ biểu mẫu tham khảo. Không tự coi kế hoạch 10/11 đã được GVHD phê duyệt.
- Bộ thiết kế V2 gồm 36 bảng nghiệp vụ nằm tại [setup/design/NCKH_DESIGN_V2](setup/design/NCKH_DESIGN_V2/README.md). Đọc [nhật ký quyết định 09/12/2026](setup/design/NCKH_DESIGN_V2/V2_CHANGELOG_AND_RULES.md) trước từ điển gốc. Các mục BS và ĐK cần phê duyệt riêng. Dùng [bảng đối chiếu V2](setup/design/DOI_CHIEU_SCHEMA_NCKH_V2_2026-12-09.md) để kiểm tra khác biệt với migration và MySQL. Các ERD AN-04.1 v0.1/v0.2 chỉ dùng để truy vết.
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
6. Phân biệt tài liệu hiện hành đã được Git theo dõi và bản tham chiếu nội bộ. Dùng `git ls-files` để xác định phạm vi. Chỉ stage hoặc commit đúng các file được chủ dự án cho phép. Giữ nguyên tài liệu gốc, tài liệu tham chiếu nội bộ và cấu hình ignore ngoài phạm vi.
