# Mô tả chức năng hệ thống NCKH phục vụ viết báo cáo đồ án

**Mốc đối chiếu 28/12/2026.** Tài liệu mô tả chức năng đã hiện thực để bàn giao và viết báo cáo đồ án. Căn cứ gồm mã nguồn, route, kiểm thử và checkpoint. Các quy trình chính thức của nhà trường cần được dẫn chiếu bằng văn bản đã xác nhận.

## 1. Thông tin chung

- **Tên đề tài:** Xây dựng ứng dụng đăng ký đề tài nghiên cứu khoa học của sinh viên dựa trên TailwindCSS và Laravel.
- **Tên hệ thống:** Hệ thống đăng ký đề tài nghiên cứu khoa học của sinh viên. Trên giao diện dùng tên **Cổng Đăng ký NCKH Sinh viên**.
- **Bối cảnh:** Nghiên cứu khoa học sinh viên tại Trường Đại học Trà Vinh. Hệ thống phục vụ việc gửi và xử lý hồ sơ, theo dõi đề tài từ đăng ký đến kết thúc, tra cứu văn bản theo quyền và lưu dấu vết qua các lần xử lý.
- **Môi trường phát triển:** Laravel 13, PHP 8.4, Blade, TailwindCSS 4, Vite, JavaScript và MySQL 8. Chạy cục bộ với Apache/Laragon. Mã nguồn ứng dụng nằm tại `scr/nckh-web`.

Nguồn đối chiếu của dự án gồm [hướng dẫn phạm vi](../AGENTS.md), [đặc tả yêu cầu SRS](../setup/analysis/AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md), [Use Case](../setup/analysis/AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md), [ma trận phân quyền](../setup/analysis/03_MA_TRAN_PHAN_QUYEN_v0.2.md) và [nhật ký quyết định nghiệp vụ](../setup/design/NCKH_DESIGN_V2/V2_CHANGELOG_AND_RULES.md). Một số dòng trong SRS và Use Case có từ giai đoạn thiết kế. Chức năng hiện hành bên dưới lấy theo bản triển khai và các quyết định cập nhật.

## 2. Tác nhân và phạm vi truy cập

| Tác nhân | Phạm vi sử dụng |
| --- | --- |
| Khách | Xem trang chủ, quy trình, lưu ý đăng ký, thông tin liên hệ và biểu mẫu đã công bố. Đăng ký tài khoản sinh viên hoặc giảng viên, hoặc đăng nhập bằng tài khoản đã có. |
| Sinh viên | Tự đăng ký tài khoản và xác minh email. Khi là **chủ nhiệm**, sinh viên gửi hồ sơ, bổ sung, nộp kế hoạch và báo cáo, gửi đề nghị gia hạn, nộp hồ sơ nghiệm thu và sản phẩm cuối. Khi là **thành viên**, sinh viên có quyền xem giới hạn đối với đề tài được gắn với tài khoản. |
| Giảng viên | Tự đăng ký, xác minh email và chờ quản trị viên xác nhận. Khi là **giảng viên hướng dẫn (GVHD)** đúng đề tài, giảng viên tra cứu văn bản được công bố, xem xét kế hoạch và báo cáo tiến độ, nhận xét đơn gia hạn và xác nhận chuyên môn hồ sơ nghiệm thu. |
| Cán bộ NCKH | Xử lý tập hồ sơ chung ở phạm vi hệ thống. Tiếp nhận, yêu cầu bổ sung, lập lịch, ghi nhận và công bố kết quả, quản lý biểu mẫu, xử lý văn bản thực hiện, kỳ báo cáo, gia hạn và nghiệp vụ nghiệm thu theo quyền. |
| Quản trị viên | Quản trị tài khoản. Xác nhận giảng viên, cấp tài khoản cán bộ, tìm kiếm và lọc tài khoản, khóa hoặc mở khóa. Quyền xử lý hồ sơ dựa trên vai trò cán bộ NCKH. |

**Chủ nhiệm**, **thành viên** và **GVHD** là quan hệ của một người dùng với từng đề tài. Vai trò tài khoản gồm bốn giá trị `student`, `lecturer`, `school_staff`, `admin`. Hội đồng, Hiệu trưởng và đơn vị có thẩm quyền là nguồn của kết quả hoặc văn bản nghiệp vụ. Cán bộ ghi nhận các căn cứ đã có vào hệ thống. Quyền trên một hồ sơ được kiểm tra theo vai trò, xác minh tài khoản và quan hệ với đề tài. [Chính sách quyền đề tài](../scr/nckh-web/app/Policies/ProjectPolicy.php)

## 3. Các chức năng đã triển khai

### 3.1. Trang chủ và tra cứu công khai

- Trang chủ giới thiệu mục đích của cổng, bốn nhóm người dùng và quy trình chính từ tạo tài khoản tới kết thúc đề tài. Có lưu ý về email, điều kiện chọn GVHD, tệp thuyết minh và giới hạn chủ nhiệm.
- Có điều hướng đến đăng nhập, đăng ký sinh viên, đăng ký giảng viên, danh mục biểu mẫu và thông tin liên hệ của Ban Khoa học và Công nghệ ở footer.
- Trang `/bieu-mau` hiển thị và cho tải phiên bản biểu mẫu đang được công bố. Danh mục lấy dữ liệu từ hệ thống, gồm tên, mã, nhóm, phiên bản và thông tin mô tả nếu có.
- Giao diện tiếng Việt dùng chung bố cục. Menu desktop và điện thoại thay đổi theo quyền. Header và footer dùng cùng hệ màu, mục đang chọn dùng nền nổi và bộ điều hướng giữ chỉ báo focus khi thao tác bàn phím.

Màn hình minh họa [Trang chủ](../scr/nckh-web/resources/views/public/home.blade.php) và [Biểu mẫu công khai](../scr/nckh-web/resources/views/reference-templates/index.blade.php).

### 3.2. Đăng ký, xác minh và đăng nhập

- **Sinh viên** đăng ký bằng email thuộc `@st.tvu.edu.vn`. **Giảng viên** đăng ký bằng email thuộc `@tvu.edu.vn`. Người đăng ký điền họ tên, email, mật khẩu và xác nhận mật khẩu. Hệ thống chuẩn hóa email, kiểm tra trùng và gán vai trò từ luồng đăng ký.
- Sinh viên đăng ký mới phải khai **Mã số sinh viên** và **Lớp**. Mã số được chuẩn hóa, lưu dạng chuỗi để giữ số 0 ở đầu và được bảo vệ bằng chỉ mục `UNIQUE` trên `users.student_code`. Khi mã đã được dùng, biểu mẫu báo lỗi và tài khoản thứ hai không được tạo.
- Sau đăng ký, hệ thống gửi liên kết xác minh email. Người dùng chưa xác minh được hướng dẫn xác minh và có thể gửi lại email theo giới hạn. Giảng viên phải xác minh email và được quản trị viên xác nhận trước khi vào nghiệp vụ dành cho giảng viên.
- Người dùng đăng nhập bằng email và mật khẩu, có tùy chọn ghi nhớ đăng nhập. Hệ thống giới hạn lượt đăng nhập sai, kiểm tra trạng thái tài khoản và đưa người dùng vào đúng khu vực sau xác thực. Đăng xuất kết thúc phiên hiện tại.
- Tài khoản cán bộ được cấp nội bộ và cần xác minh email. Việc cấp tài khoản cán bộ thực hiện được trên màn hình quản trị. Dự án có lệnh nội bộ `user:provision` để cấp tài khoản cán bộ hoặc quản trị viên.

Nguồn mã [route xác thực](../scr/nckh-web/routes/web.php), [kiểm tra đăng ký](../scr/nckh-web/app/Http/Requests/Auth/RegistrationRequest.php) và [điều hướng theo vai trò](../scr/nckh-web/app/Http/Controllers/Auth/RoleHomeController.php).

### 3.3. Thông tin cá nhân và đổi mật khẩu

- Tài khoản mở **Thông tin cá nhân** qua menu tài khoản cạnh lời chào trên desktop hoặc qua menu trên điện thoại.
- Sinh viên xem **Họ và tên**, **Mã số sinh viên** và **Lớp**. Khi mã số hoặc lớp chưa có dữ liệu, màn hình hiển thị **Chưa cập nhật**. Các vai trò còn lại xem họ tên, email và vai trò.
- Dữ liệu hồ sơ cá nhân chỉ để xem. Trang này cung cấp thao tác đổi mật khẩu cho chính tài khoản đã đăng nhập, gồm nhập mật khẩu hiện tại, mật khẩu mới và xác nhận. Biểu tượng mắt hoặc mắt gạch chéo cho phép hiện hay che độc lập từng ô.
- Hệ thống kiểm tra mật khẩu hiện tại, kiểm tra xác nhận và các điều kiện của mật khẩu mới, giới hạn lượt thử rồi băm mật khẩu trước khi ghi. Sau khi đổi, phiên hiện tại kết thúc và các phiên cũ cùng token ghi nhớ mất hiệu lực. Người dùng đăng nhập lại bằng mật khẩu mới. Tính năng hoạt động riêng với quyền vào các màn hình nghiệp vụ.
- Mã số sinh viên và lớp được thu thập khi đăng ký sinh viên mới. Hai cột vẫn cho phép `NULL` cho tài khoản đã có. Xác minh email kiểm tra quyền truy cập hộp thư, còn mã số và lớp là thông tin người đăng ký tự khai.

Màn hình đại diện `/app/profile`. [Màn hình hồ sơ cá nhân](../scr/nckh-web/resources/views/accounts/profile.blade.php) · [Xử lý đổi mật khẩu](../scr/nckh-web/app/Actions/Accounts/ChangeOwnPassword.php) · [Kiểm thử hồ sơ cá nhân](../scr/nckh-web/tests/Feature/Auth/ProfileTest.php)

### 3.4. Quản trị tài khoản

- Xem danh sách giảng viên đã xác minh email đang chờ xác nhận và xác nhận từng tài khoản. Hệ thống ghi nhận người thực hiện và gửi thông báo cho giảng viên.
- Xem danh sách cán bộ NCKH, trạng thái xác minh và cấp mới tài khoản cán bộ.
- Xem danh sách tài khoản cùng trạng thái hoạt động hoặc đã khóa. Có tìm theo họ tên hoặc email, lọc theo vai trò, trạng thái, xác minh và xác nhận giảng viên. Các bộ lọc có thể kết hợp, phân trang và đặt lại. Sau thao tác khóa hoặc mở khóa, bộ lọc và trang đang xem được giữ.
- Khóa tài khoản chặn đăng nhập mới và làm mất hiệu lực phiên cũ. Mở khóa cho phép đăng nhập lại. Dữ liệu và liên kết với đề tài được giữ. Quy tắc hệ thống bảo vệ việc tự khóa và giữ ít nhất một quản trị viên xác minh email còn hoạt động. Lưu thời điểm và người thay đổi trạng thái.

Màn hình đại diện `/app/admin/lecturers/pending`, `/app/admin/staff`, `/app/admin/accounts`. [Kiểm thử trạng thái tài khoản](../scr/nckh-web/tests/Feature/AccountStatusTest.php) · [Checkpoint BR-XN-19](2026-12-16-br-xn-19.md)

### 3.5. Đăng ký đề tài, thành viên và tra cứu hồ sơ sinh viên

- Sinh viên xác minh email có thể gửi hồ sơ đăng ký đề tài với tên đề tài, GVHD, danh sách thành viên nếu có và một tệp thuyết minh. Chủ nhiệm lấy từ tài khoản gửi. GVHD được chọn trong danh sách giảng viên đã xác minh và đã được quản trị viên xác nhận. Hồ sơ được tạo khi thao tác gửi thành công theo luồng gửi trực tiếp.
- Có thể khai tối đa bốn thành viên bổ sung ngoài chủ nhiệm. Với mỗi thành viên có họ tên, email và mã số sinh viên tùy chọn. Email thành viên được chuẩn hóa, kiểm tra trùng và đối chiếu tài khoản sinh viên đã có để liên kết khi phù hợp. Thành viên chưa có tài khoản vẫn có thể được khai trong hồ sơ.
- Tệp thuyết minh đăng ký và bổ sung nhận PDF hoặc DOCX tối đa 10 MiB. Mỗi lần nộp hợp lệ lưu bản tài liệu riêng, có thông tin phiên bản và người nộp.
- Mỗi sinh viên chỉ được chủ nhiệm **một đề tài chưa kết thúc tại một thời điểm**. Quy tắc được kiểm tra ở máy chủ khi gửi. Sinh viên có thể tham gia đề tài khác với tư cách thành viên. Việc hệ thống xác định đề tài đã kết thúc dựa trên mốc đóng đề tài được ghi nhận. Một kết luận xét duyệt riêng lẻ chưa đồng nghĩa với đã đóng.
- Mục **Hồ sơ đề tài của tôi** gộp đề tài do mình chủ nhiệm và đề tài mà tài khoản được liên kết làm thành viên. Mỗi mục có nhãn vai trò và trạng thái phù hợp. Chủ nhiệm mở chi tiết hồ sơ và tải thuyết minh của mình. Thành viên đã liên kết có quyền đọc tiến độ và thông tin nghiệm thu công bố theo phạm vi, quyền này được kiểm tra riêng với quyền xem chi tiết hồ sơ đăng ký.

Màn hình đại diện `/app/student/projects` và `/app/student/projects/create`. [Nộp hồ sơ](../scr/nckh-web/app/Actions/Projects/SubmitProject.php) · [Kiểm thử quyền hồ sơ](../scr/nckh-web/tests/Feature/Student/ProjectAccessTest.php)

### 3.6. Tiếp nhận và yêu cầu bổ sung trước thẩm định

- Cán bộ tra cứu hồ sơ theo tên đề tài, tên hoặc email chủ nhiệm, lọc theo trạng thái và lọc hồ sơ hoàn thiện đang chờ kiểm tra. Danh sách có phân trang. Trang chi tiết chia thành tổng quan, thẩm định và lịch sử.
- Với hồ sơ chờ tiếp nhận, cán bộ có thể tiếp nhận hoặc tạo yêu cầu bổ sung. Khi yêu cầu bổ sung, cán bộ nhập nội dung, hệ thống lưu lịch sử và thông báo cho chủ nhiệm.
- Chủ nhiệm gửi thuyết minh bổ sung qua yêu cầu hiện hành. Hệ thống giữ phiên bản trước, đánh dấu yêu cầu đã được giải quyết và chuyển hồ sơ về **Đã gửi** để cán bộ xem xét lại.
- Cán bộ tiếp nhận khi hồ sơ ở trạng thái phù hợp. Hồ sơ chuyển sang **Đã tiếp nhận**, ghi người xử lý, thời điểm và gửi thông báo. Tiếp nhận là bước xử lý hồ sơ trước thẩm định.

Màn hình đại diện `/app/school-staff/projects`. [Tra cứu hồ sơ của cán bộ](../scr/nckh-web/app/Http/Controllers/SchoolStaff/ProjectController.php) · [Kiểm thử tiếp nhận](../scr/nckh-web/tests/Feature/SchoolStaff/ProjectProcessingTest.php) · [Kiểm thử bổ sung](../scr/nckh-web/tests/Feature/Student/ProjectRevisionTest.php)

### 3.7. Lập lịch thẩm định, ghi nhận và công bố kết quả xét duyệt

- Cán bộ lập lịch thẩm định cho hồ sơ đã tiếp nhận, ghi thời gian, địa điểm và ghi chú phù hợp. Có thể đổi, hủy và lập lại lịch theo điều kiện. Mỗi thay đổi lưu lịch sử riêng cùng người thực hiện và lý do khi được yêu cầu.
- Chủ nhiệm xem lịch hiện hành hoặc trạng thái hủy và nhận thông báo khi lịch thay đổi. Ghi chú được hiển thị theo lịch hiện hành và phạm vi đã định.
- Đến thời điểm của lịch hợp lệ, cán bộ ghi nhận kết quả đã có từ hội đồng, chọn bản thuyết minh được đánh giá, ghi kết luận **Đạt** hoặc **Không đạt** và các nội dung theo mẫu. Kết quả soạn nội bộ có thể chỉnh sửa trước công bố.
- Cán bộ tải phiếu đánh giá BM8, phiếu nhận xét BM9 và tài liệu căn cứ khác theo quyền. Tệp được lưu riêng tư. Cơ chế tải lên, hoàn tất và dọn tệp tạm giúp tránh lộ tệp chưa được ghi nhận chính thức.
- Công bố là bước riêng có xác nhận. Chủ nhiệm mới thấy kết quả được công bố và nhận thông báo. Bản công bố bị khóa chỉnh sửa. Lịch sử các bản trước được giữ. Công bố kết quả xét duyệt và cho phép thực hiện là hai bước nghiệp vụ riêng.

Nguồn [quy tắc lịch thẩm định](../scr/nckh-web/app/Support/ReviewResultSchedule.php), [kiểm thử kết quả](../scr/nckh-web/tests/Feature/SchoolStaff/ProjectReviewResultTest.php) và [checkpoint khóa sau công bố](2026-12-17-lock-published-results.md).

### 3.8. Biên bản và hoàn thiện thuyết minh sau xét duyệt

- Cán bộ ghi nhận biên bản xét duyệt đã có, lưu tệp riêng tư và liên kết một biên bản với các kết quả phù hợp. Có màn hình xem chi tiết và tải biên bản theo quyền cán bộ.
- Khi đề tài có kết quả **Đạt đã công bố**, cán bộ lập yêu cầu hoàn thiện dựa trên kết quả, biên bản và bản thuyết minh nền. Ghi hướng dẫn cho sinh viên, hạn nếu có và ghi chú nội bộ. Cán bộ kiểm tra rồi công bố yêu cầu. Chủ nhiệm chỉ nhận và xem nội dung đã được công bố.
- Chủ nhiệm nộp bản hoàn thiện kèm nội dung khai báo gồm tên đề tài, lĩnh vực, mục tiêu, phương pháp và sản phẩm dự kiến. Hệ thống lưu bản chụp nội dung khai báo và tệp thuyết minh theo lượt.
- Tối đa **ba lượt nộp thành công trong cùng một vòng hoàn thiện**. Hệ thống kiểm tra hạn, yêu cầu đang hiệu lực, lượt còn lại và tình trạng lượt trước. Thay thế yêu cầu theo căn cứ hợp lệ giữ nguyên vòng và số lượt đã nộp. Bộ đếm chỉ tăng khi lưu thành công.
- Cán bộ đối chiếu nội dung khai báo với tệp. Có thể xác nhận đã hoàn thiện, trả lại để nộp tiếp khi còn điều kiện, hoặc ghi nhận chưa đáp ứng để xử lý tiếp. Lưu phản hồi, người kiểm tra, thời điểm và ghi chú nội bộ theo phạm vi. Chủ nhiệm xem kết quả kiểm tra và lịch sử của mình.
- Với trường hợp kết quả **Đạt** và chưa cần yêu cầu hoàn thiện, cán bộ ghi nhận **Không cần hoàn thiện** kèm căn cứ trên kết quả đã công bố. Bản được chấp nhận hoặc căn cứ miễn hoàn thiện là thông tin dùng cho bước tiếp theo.

Nguồn [luồng nghiệp vụ BE-04C](../scr/nckh-web/app/Support/PostReviewWorkflow.php), [kiểm thử biên bản và yêu cầu](../scr/nckh-web/tests/Feature/SchoolStaff/Be04cStaffWorkflowTest.php) và [kiểm thử nộp hoàn thiện](../scr/nckh-web/tests/Feature/Projects/Be04cCompletionTest.php).

### 3.9. Quyết định giao nhiệm vụ, hợp đồng và xác nhận thực hiện

- Cán bộ ghi nhận quyết định giao nhiệm vụ đã ban hành. Một quyết định có thể liên kết với nhiều đề tài, mỗi liên kết có phiên bản thuyết minh được chấp nhận và ngày theo văn bản của đề tài. Hợp đồng đã ký gắn với đề tài và liên kết quyết định phù hợp.
- Cán bộ chỉnh sửa thông tin nội bộ trong điều kiện cho phép. Công bố có xác nhận và thực hiện theo từng đề tài. Lần công bố đầu tiên khóa nội dung quyết định chung và các liên kết, trong khi các đề tài đã liên kết vẫn có thể được công bố riêng. Công bố khóa bản hợp đồng tương ứng. Văn bản đã dùng làm căn cứ xác nhận thực hiện cũng được khóa.
- Chủ nhiệm và GVHD đúng đề tài xem và tải quyết định, hợp đồng đã công bố. Cán bộ có quyền xử lý văn bản nội bộ. Mục **Văn bản đề tài hướng dẫn** liệt kê các đề tài của GVHD.
- Cán bộ chỉ xác nhận cho phép thực hiện khi căn cứ xét duyệt, thuyết minh, quyết định đang hiệu lực và hợp đồng đã ký đều phù hợp. Công bố văn bản cho người tham gia là thao tác tách riêng với xác nhận thực hiện. Khi các văn bản khác nhau về ngày, cán bộ chọn hoặc nhập ngày theo điều kiện và giải thích căn cứ.
- Xác nhận thành công ghi ngày bắt đầu, hạn gốc, hạn hiện hành và sự kiện vòng đời tham chiếu đúng văn bản và kết quả làm căn cứ. Đề tài chuyển sang **Đang thực hiện**.

Màn hình đại diện **Văn bản và thực hiện**. [Nghiệp vụ văn bản](../scr/nckh-web/app/Services/Projects/ExecutionDocuments.php) · [Báo cáo BE-05 và điều chỉnh ngày 17/12](2026-12-16-be-05.md)

### 3.10. Lập kế hoạch, theo dõi mốc và báo cáo tiến độ

- Chủ nhiệm nộp đợt kế hoạch dựa trên bản thuyết minh và khoảng thời gian thực hiện đã xác nhận. Một đợt gồm các mốc, thời gian và sản phẩm dự kiến. Giới hạn hiện tại của biểu mẫu là 30 mốc mỗi đợt.
- GVHD xác nhận hoặc trả lại từng đợt. Kế hoạch hiệu lực là đợt được xác nhận mới nhất. Các đợt đang chờ, bị trả lại hoặc đã thay thế vẫn được lưu để tra cứu theo quyền.
- Chủ nhiệm cập nhật tình trạng mốc, kết quả, khó khăn, công việc tiếp theo và tệp minh chứng tùy chọn. GVHD xem xét và ghi phản hồi. Lịch sử cập nhật gắn với từng mốc.
- Hệ thống đề xuất kỳ báo cáo theo tháng dương lịch, giới hạn tháng đầu và cuối theo thời gian thực hiện. Cán bộ thiết lập hạn, tạo kỳ, công bố hoặc hủy có lý do. Kỳ đề xuất chỉ có hiệu lực nộp sau thao tác công bố.
- Chủ nhiệm nộp báo cáo trong kỳ đủ điều kiện dựa trên kế hoạch hiệu lực. Hệ thống lưu bản chụp dữ liệu các mốc tại thời điểm gửi và giữ từng lần nộp. GVHD xử lý trước, cán bộ tiếp nhận hoặc trả lại sau. Lượt mới chỉ mở khi lượt trước bị trả lại và kỳ còn hạn. Luồng tiến độ áp dụng điều kiện riêng của kỳ báo cáo.
- Cán bộ có danh sách các đề tài đang thực hiện và số kỳ báo cáo theo đề tài, có thể xem chi tiết kết quả tiếp nhận. Thành viên được xem kế hoạch hiệu lực, cập nhật đã được GVHD xác nhận và báo cáo đã được cán bộ tiếp nhận theo quyền đọc.

Màn hình đại diện `/app/progress` và trang **Kế hoạch và tiến độ** từng đề tài. [Nghiệp vụ tiến độ](../scr/nckh-web/app/Services/Projects/ProjectProgress.php) · [Báo cáo BE-06](2026-12-16-be-06.md)

### 3.11. Đề nghị gia hạn đề tài

- Từ đề tài đang thực hiện có hợp đồng phù hợp, chủ nhiệm gửi đơn gia hạn gồm công việc đã làm, việc còn lại, lý do, hạn đề nghị và tệp đơn hoặc minh chứng. Hệ thống lưu hạn cũ và hợp đồng làm căn cứ. Mỗi đề tài chỉ có một đơn chờ tại một thời điểm.
- GVHD xác nhận hoặc ghi nhận xét cho đơn. Cán bộ ghi nhận quyết định chấp thuận hoặc từ chối, ngày và căn cứ thẩm quyền, phản hồi, tệp nếu có. Hệ thống cảnh báo khi từng được gia hạn hoặc vượt mốc sáu tháng tham chiếu và yêu cầu lý do ngoại lệ theo trường hợp. Đây là mốc kiểm tra trong ứng dụng. Mọi khẳng định về quy định hiện hành cần có nguồn của nhà trường.
- Cán bộ công bố quyết định qua bước riêng. Công bố quyết định chấp thuận cập nhật **hạn hiện hành** và ghi sự kiện. Hạn gốc tiếp tục là căn cứ đối chiếu. Công bố từ chối giữ hạn hiện tại. Chủ nhiệm và GVHD đúng đề tài được xem quyết định đã công bố và tải tệp nếu có.
- Khi có căn cứ hợp lệ, hệ thống lưu phiên bản hiệu chỉnh quyết định gia hạn theo lịch sử. Kiểm tra thứ tự áp dụng, hạn đang hiệu lực và xung đột với kế hoạch hoặc kỳ đã lưu. Hạn mới được sử dụng cho các thao tác tiến độ sau đó. Cán bộ có thể tạo các kỳ bổ sung theo phần thời gian phát sinh.

Màn hình đại diện **Gia hạn đề tài**. [Nghiệp vụ gia hạn](../scr/nckh-web/app/Services/Projects/ProjectExtensions.php) · [Báo cáo BE-07](2026-12-16-be-07.md)

### 3.12. Nộp hồ sơ, ghi nhận kết quả nghiệm thu và kết thúc đề tài

1. **Nộp hồ sơ nghiệm thu.** Chủ nhiệm gửi báo cáo và sản phẩm hoặc gói minh chứng. Hồ sơ giữ thời hạn tại lúc nộp, căn cứ hợp đồng và thuyết minh. Báo cáo nhận PDF/DOCX. Tệp sản phẩm nhận PDF/DOCX/ZIP. Giới hạn hiện tại là 10 MiB mỗi tệp.
2. **Xác nhận và tiếp nhận.** GVHD xem xét chuyên môn. Sau bước GVHD, cán bộ kiểm tra tệp và căn cứ để tiếp nhận hoặc trả lại theo điều kiện. Trả lại cho phép sinh viên tạo lượt nộp tiếp theo khi đủ điều kiện và giữ các lượt trước. Tiếp nhận nghiệm thu chuyển đề tài vào giai đoạn nghiệm thu và khóa các thao tác của giai đoạn trước theo quy tắc.
3. **Hội đồng và lịch nghiệm thu.** Cán bộ ghi nhận văn bản làm căn cứ hội đồng, lập, đổi hoặc hủy lịch. Ghi nhận kết quả tại thời điểm phù hợp với lịch và căn cứ hiện hành. Tệp chứng cứ hội đồng được lưu theo quyền.
4. **Ghi nhận và công bố kết quả.** Cán bộ nhập **Đạt** hoặc **Không đạt** theo hội đồng. Có thể chỉnh sửa bản nội bộ trước công bố. Công bố cần xác nhận và khóa kết quả của lượt. Người tham gia đúng đề tài được xem phần kết quả đã công bố trong quyền của mình. Thành viên có quyền đọc giới hạn. Tệp nguồn hội đồng và văn bản thẩm quyền được bảo vệ theo quyền dành cho cán bộ.
5. **Nhánh Đạt.** Đề tài chuyển sang **Chờ hoàn thiện sau nghiệm thu**. Chủ nhiệm nộp bản báo cáo và sản phẩm cuối, có hạn nếu kết quả ghi hạn hoàn thiện. Cán bộ kiểm tra và có thể trả lại có lý do. Chỉ khi xác nhận hoàn thiện đủ tệp hợp lệ thì đề tài được ghi **Đã hoàn thành** và có thời điểm kết thúc.
6. **Nhánh Không đạt.** Đề tài chờ xử lý theo văn bản thẩm quyền. Có thể ghi nhận căn cứ cho phép nghiệm thu lại để mở lượt mới, tham chiếu kết quả trước, hoặc đóng do nghiệm thu không đạt khi đủ căn cứ. Lượt nghiệm thu lại lưu hồ sơ và kết quả riêng.
7. **Các trường hợp kết thúc khác.** Cán bộ ghi nhận hủy hoặc dừng đề tài theo văn bản và lý do. Các lý do kết thúc được phân biệt bằng mã trạng thái và sự kiện vòng đời. Đề tài đã đóng chuyển sang chế độ đọc theo quyền, với hồ sơ và lịch sử được bảo toàn.

Màn hình đại diện **Nghiệm thu đề tài**. [Nghiệp vụ nghiệm thu](../scr/nckh-web/app/Services/Projects/ProjectAcceptance.php) · [Kiểm thử quyền và kết thúc](../scr/nckh-web/tests/Feature/Projects/ProjectAcceptanceTest.php) · [Báo cáo BE-08](2026-12-16-be-08.md)

### 3.13. Trung tâm thông báo

- Chuông thông báo trên header hiển thị số chưa đọc và danh sách gần đây. Trang **Thông báo** liệt kê theo tài khoản, có phân trang, trạng thái đọc, thao tác mở nội dung, đánh dấu một thông báo hoặc tất cả đã đọc.
- Các nhóm sự kiện tiêu biểu gồm hồ sơ mới, bổ sung, tiếp nhận, lịch và kết quả xét duyệt, xác nhận giảng viên, hoàn thiện thuyết minh, văn bản thực hiện, kế hoạch, tiến độ, gia hạn và nghiệm thu. Người nhận được xác định theo từng nghiệp vụ.
- Khi chọn mở, hệ thống đánh dấu đã đọc và kiểm tra lại quyền tới trang đích. Thông báo nghiệp vụ được ghi cùng giao dịch và có cơ chế tránh ghi trùng theo sự kiện và người nhận. Email xác minh tài khoản là luồng xác thực riêng.

Màn hình đại diện `/app/notifications`. [Trung tâm thông báo](../scr/nckh-web/app/Http/Controllers/Notifications/NotificationController.php) · [Các sự kiện thông báo](../scr/nckh-web/app/Enums/InAppNotificationType.php)

### 3.14. Quản lý biểu mẫu tham khảo

- Cán bộ quản lý danh sách theo mã biểu mẫu, gồm tên, nhóm, mô tả và tệp PDF/DOCX. Có thêm, sửa thông tin, tải xuống, tạo phiên bản từ tệp mới, công bố, ngừng công bố và xóa logic.
- Mỗi mã chỉ có một phiên bản đang công khai. Bản mới được ghi nhận trước và công bố bằng thao tác riêng. Công bố phiên bản mới ngừng công bố phiên bản cũ. Xóa logic đưa biểu mẫu khỏi danh sách công khai và giữ dữ liệu, tệp lịch sử cho cán bộ có quyền.
- Người dùng tại `/bieu-mau` chỉ xem và tải phiên bản đang công bố. Đường dẫn tải cũng kiểm tra trạng thái, kể cả khi người dùng đã lưu URL cũ.

Màn hình quản lý `/app/school-staff/bieu-mau`. [Mã nguồn quản lý biểu mẫu](../scr/nckh-web/app/Actions/Projects/ManageReferenceTemplate.php) · [Checkpoint BR-XN-18](2026-12-16-br-xn-18.md)

### 3.15. Phân loại sản phẩm dự kiến, thống kê và kết xuất XLSX

- Chủ nhiệm khai báo một hoặc nhiều loại sản phẩm dự kiến khi đăng ký. Có thể nhập số lượng theo loại. Khi nộp thuyết minh bổ sung hoặc hoàn thiện, phân loại được lưu ở bản mới. Hồ sơ lịch sử có thể ở trạng thái Chưa phân loại.
- Sinh viên xem chỉ số đề tài tham gia, phân biệt chủ nhiệm và thành viên, công việc tiếp theo và kỳ tiến độ sắp đến hạn. GVHD thống kê và xuất danh sách đề tài mình hướng dẫn. Cán bộ xem bốn nhóm thống kê và tải năm báo cáo XLSX. Quản trị viên thống kê và xuất danh sách tài khoản với bộ lọc.
- Đếm đề tài theo hồ sơ duy nhất, sử dụng thuyết minh theo căn cứ nghiệp vụ, hạn hiện hành sau gia hạn và kết quả đã công bố. Số lượng sản phẩm là dự kiến. XLSX do hệ thống tạo nhằm tra cứu, không có chữ ký hoặc giá trị văn bản chính thức.
- Phân loại đã được kiểm thử trên SQLite và MySQL biệt lập. MySQL vận hành đã áp dụng cột JSON ở batch 19. Các phiên bản thuyết minh cũ giữ nguyên dữ liệu và hiện **Chưa phân loại** khi giá trị còn trống. [Checkpoint phân loại và thống kê](2026-12-24-phan-loai-thong-ke-xlsx.md).

## 4. Phân biệt các loại trạng thái khi viết báo cáo

| Loại trạng thái | Ý nghĩa |
| --- | --- |
| Trạng thái tiếp nhận hồ sơ | **Đã gửi**, **Cần bổ sung**, **Đã tiếp nhận**. Phục vụ việc nhận và xử lý hồ sơ ban đầu. |
| Kết quả hội đồng | **Đạt** hoặc **Không đạt**. Hệ thống ghi nhận kết quả của lần xét duyệt hoặc nghiệm thu, lưu trạng thái nội bộ và việc công bố riêng. |
| Giai đoạn thực tế của đề tài | Sau xác nhận thực hiện, các giai đoạn có thể gồm **Đang thực hiện**, **Đang nghiệm thu**, **Chờ hoàn thiện sau nghiệm thu**, **Không đạt · chờ xử lý có thẩm quyền** và các trạng thái đã đóng. Hồ sơ cũ có thể chưa có giá trị giai đoạn. |
| Kết quả xử lý từng nghiệp vụ | Mỗi kế hoạch, mốc, kỳ báo cáo, đơn gia hạn hoặc lượt hồ sơ có trạng thái, kết luận và điều kiện riêng. |
| Trạng thái tài khoản | Có ba khía cạnh riêng là xác minh email, xác nhận giảng viên và trạng thái hoạt động hoặc khóa. |

Luồng chính để vẽ sơ đồ trong báo cáo là **Đăng ký tài khoản → Xác minh → Gửi hồ sơ → Tiếp nhận → Thẩm định → Công bố kết quả → Hoàn thiện hoặc xác nhận miễn hoàn thiện → Ghi nhận quyết định và hợp đồng → Xác nhận thực hiện → Kế hoạch và tiến độ → Nghiệm thu → Hoàn thiện sản phẩm → Xác nhận kết thúc**. Thể hiện bổ sung, trả lại, gia hạn, nghiệm thu lại, hủy hoặc dừng ở các nhánh có điều kiện tương ứng.

## 5. Kiến trúc, dữ liệu và các điểm kỹ thuật phục vụ báo cáo

- **Kiến trúc MVC.** Route định tuyến vào Controller. Middleware xử lý điều kiện tài khoản và quyền truy cập nhóm chức năng. Form Request kiểm tra dữ liệu. Controller điều phối Action hoặc Service đối với nghiệp vụ có nhiều bước. Eloquent Model mô tả bảng và quan hệ. Blade trình bày giao diện với TailwindCSS và JavaScript nhẹ.
- **Cấu trúc dữ liệu.** Thiết kế V2 gồm 36 bảng nghiệp vụ và schema đang chạy có thêm 8 bảng kỹ thuật Laravel, tổng cộng 44 bảng. Bảng `users` liên kết với đề tài theo chủ nhiệm, GVHD và thành viên; `projects` liên kết hồ sơ, tài liệu, lịch và kết quả; các bảng văn bản, tiến độ, gia hạn, nghiệm thu và lịch sử vòng đời giữ căn cứ và phiên bản. Thông báo và biểu mẫu có bảng riêng.
- **Phiên bản và lịch sử.** Lưu phiên bản thuyết minh, lịch, chứng cứ, kết quả nội bộ hoặc công bố, kỳ, lượt, báo cáo, quyết định và biểu mẫu theo logic của từng nhóm. Dữ liệu lịch sử tham chiếu đúng bản và người thực hiện. Các bản công bố được khóa theo từng quy tắc nghiệp vụ.
- **Tệp và kiểm soát quyền.** Thuyết minh, tài liệu hội đồng, văn bản và minh chứng lưu riêng tư. Đường tải qua Controller kiểm tra quyền, quan hệ với đề tài và trạng thái công bố. Các quy tắc định dạng, dung lượng và phiên bản được kiểm ở máy chủ. Biểu mẫu công khai chỉ tải qua phiên bản đang công bố.
- **Xác thực và toàn vẹn.** Hệ thống băm mật khẩu, kiểm tra CSRF trên biểu mẫu thay đổi dữ liệu, kiểm tra phiên và quyền mỗi yêu cầu. Các nghiệp vụ thay đổi nhiều dữ liệu dùng giao dịch, có kiểm tra phiên bản và khóa bản ghi ở những bước cần chống thao tác đồng thời. Các luồng tải tệp có xử lý lưu và dọn tệp phù hợp với tình trạng giao dịch.
- **Vận hành.** Có migration Laravel, bản SQL cấu trúc bàn giao và hướng dẫn hai cách khởi tạo. Bản SQL ngày 28/12/2026 phản ánh đủ 51 migration, 44 bảng và 472 cột. Khi nhập bản SQL vào database rỗng, ghi nhận đúng 51 migration đã có trong schema theo hướng dẫn. Cài bằng migration trên MySQL mới tạo ra cùng schema. Bản SQL cấu trúc phục vụ cài mới. Bản sao dữ liệu và kho tệp dùng để phục hồi và được giữ ngoài repository.

Nguồn [thiết kế 36 bảng V2](../setup/design/NCKH_DESIGN_V2/README.md), [hướng dẫn CSDL](../setup/database/README.md), [danh sách route](../scr/nckh-web/routes/web.php) và [migration hồ sơ cá nhân](../scr/nckh-web/database/migrations/2026_12_21_000001_add_profile_and_password_version_to_users_table.php).

## 6. Kiểm thử và hiện trạng có thể ghi trong báo cáo

| Hạng mục | Kết quả đã xác nhận |
| --- | --- |
| Kiểm thử toàn bộ ngày 28/12/2026 | **301 test, 4.621 assertion đạt** trên PHP 8.4 và SQLite in-memory với storage biệt lập. Bộ kiểm thử bao phủ xác thực, quyền theo vai trò, hồ sơ, thẩm định và hoàn thiện, văn bản, tiến độ, gia hạn, nghiệm thu, biểu mẫu và thông báo. |
| Cơ sở dữ liệu vận hành ngày 28/12/2026 | MySQL 8.0.30 có **51 Ran, 0 Pending**, 44 bảng và 472 cột. Batch 17 bổ sung hồ sơ cá nhân. Batch 18 bổ sung chỉ mục duy nhất cho mã số sinh viên. Batch 19 áp dụng phân loại sản phẩm. Bản sao đầy đủ đã phục hồi thử trước nâng cấp. |
| Kiểm thử trên MySQL biệt lập ngày 28/12/2026 | **17 test, 206 assertion đạt** cho đăng ký, chống trùng mã số, phiên bản phân loại, thống kê, phân quyền và XLSX. Dựng mới bằng migration và nhập SQL cấu trúc mới rồi ghi nhận đúng 51 migration cho cùng schema 44 bảng và 472 cột. |
| Kiểm thử đăng ký sinh viên ngày 28/12/2026 | Chrome tại 390 và 1366 px đã kiểm tra đăng ký, xem mã số và lớp trên hồ sơ, báo lỗi trùng mã và biểu mẫu giảng viên. MySQL biệt lập đã thử thêm và gỡ chỉ mục, giữ tài khoản cũ, cùng các ca đăng ký, nhập lỗi và xung đột khi ghi. |
| Giao diện và tài nguyên | PHP lint, Blade cache và Vite build đạt trong lần rà soát cuối. Các checkpoint trước ghi nhận Chrome ở 390, 768, 1366 và 1920 px, gồm đổi mật khẩu, vô hiệu phiên cũ, phân quyền và mở các tệp XLSX. |

Các cơ chế đã kiểm thử là phạm vi có thể trình bày trong chương kiểm thử. Mốc thời gian xử lý, khả năng phục vụ tải lớn, tỷ lệ hài lòng người dùng, RPO/RTO và kết quả nghiệm thu chính thức cần số liệu hoặc biên bản riêng nếu đưa vào báo cáo.

## 7. Phạm vi loại trừ và những điểm cần giữ đúng

- Kết quả hội đồng, quyết định giao nhiệm vụ, hợp đồng, quyết định gia hạn và văn bản thẩm quyền bắt nguồn từ quy trình bên ngoài. Hệ thống hỗ trợ lưu căn cứ, xử lý hồ sơ và công bố theo quyền. Ngoài phạm vi hiện tại gồm họp, bỏ phiếu hoặc chấm điểm hội đồng trực tuyến, phát hành văn bản pháp lý, ký số và tự cấp các quyết định.
- Ngoài phạm vi gồm quản lý kinh phí, tạm ứng, giải ngân, quyết toán, thanh lý tài chính, kết nối SSO, tích hợp chuyển hồ sơ tự động sang hệ thống khác và thông báo nghiệp vụ bằng SMS hoặc email.
- XLSX xét duyệt và tiến độ tham chiếu bố cục BM11 và BM15. Mẫu chính thức ký ban hành và tự phục hồi mật khẩu khi quên nằm ngoài phần đã triển khai.
- Chỉnh sửa, thay thế hoặc thu hồi quyết định giao nhiệm vụ, hợp đồng sau công bố nằm ngoài luồng hiện hành. Kết quả xét duyệt và nghiệm thu bị khóa sau công bố. Giữ riêng trường hợp hiệu chỉnh quyết định gia hạn có căn cứ và trường hợp nghiệm thu lại hợp lệ.
- Mã số sinh viên và lớp trên trang cá nhân là dữ liệu chỉ đọc. Chức năng nhập hoặc đồng bộ các trường này qua giao diện quản trị hoặc hệ thống đào tạo cần thiết kế riêng nếu bổ sung.
- Nhóm route `/prototype/*` là các màn hình nguyên mẫu để đối chiếu thiết kế. Khi chụp ảnh minh họa chương kết quả, ưu tiên chụp trang nghiệp vụ hiện hành bằng tài khoản thử nghiệm.
- Có thể dùng Use Case, luồng nghiệp vụ, sơ đồ kiến trúc và ERD V2 trong phần phân tích, thiết kế. DFD v0.1 là tài liệu tham khảo lịch sử và nằm ngoài phạm vi thiết kế chính thức.
