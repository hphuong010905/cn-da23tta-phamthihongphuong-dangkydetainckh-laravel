# AN-02 — Đặc tả yêu cầu hệ thống (SRS) v0.3

**Ngày hợp nhất:** 10/11/2026 · **Cập nhật BE-04C:** 05/12/2026. Bản làm việc cho đồ án. `[QC]` là quy chế cần đối chiếu hiệu lực, `[KS]` là khảo sát hoặc xác nhận của chủ dự án, `[TK]` là quyết định thiết kế đã duyệt trong từng module, `[CXN]` là phần chưa xác minh hoặc chưa được GVHD duyệt.

## 1. Mục tiêu, phạm vi và tác nhân

Hệ thống phục vụ đăng ký, theo dõi và lưu vết hồ sơ NCKH sinh viên. Bốn tài khoản Web là `student`, `lecturer`, `school_staff`, `admin`. Hội đồng, Hiệu trưởng và Phòng KHCN là các chủ thể ngoài ứng dụng ở giai đoạn này; cán bộ chỉ **ghi nhận** thông tin có căn cứ, ứng dụng không thay họ ra quyết định.

| Phạm vi | Tình trạng |
|---|---|
| Xác thực/role, gửi hồ sơ không nháp, tiếp nhận/bổ sung trước tiếp nhận, lịch thẩm định, ghi nhận và công bố riêng kết quả hội đồng, thông báo trong ứng dụng | Có source BE-01–BE-04B và NT-01; mức hoàn tất từng FR ở bảng dưới. |
| Lưu biên bản, lập yêu cầu và hoàn thiện thuyết minh sau hội đồng | Có source BE-04C. Migration hoàn thiện đang Pending trên MySQL thật. Chưa nghiệm thu trình duyệt. |
| Lưu văn bản quyết định/hợp đồng đã có, tra cứu của giảng viên, tiến độ, gia hạn và nghiệm thu | Phạm vi dự kiến. Các điều kiện còn mở được ghi ở [tài liệu quyết định nghiệp vụ](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md). |
| Tài chính, soạn/ký hợp đồng, tự ban hành quyết định, tự xét duyệt hội đồng, SSO, email/SMS nghiệp vụ | Ngoài phạm vi. |

BE-05 quản lý thông tin và tệp private của **quyết định đã ban hành, hợp đồng đã ký**, liên kết đề tài, công bố và tải theo quyền. Ngày 17/12/2026, phạm vi được chốt lại: thay thế, thu hồi và đính chính văn bản đã công bố nằm ngoài đồ án. Quản lý tài chính cũng nằm ngoài phạm vi. Một kết quả `passed` không tự tạo quyết định hoặc hợp đồng. `school_staff` hợp lệ cùng dùng tập hồ sơ, không áp dụng ranh giới khoa trong source hiện tại.

## 2. Quy tắc thiết kế và giới hạn xác nhận

- `[TK]` DFD nằm ngoài phạm vi thiết kế chính thức và không phải điều kiện nghiệm thu hoặc chuyển giai đoạn.
- `[TK]` Hồ sơ BE-02 chỉ được tạo khi gửi hợp lệ; không có `DRAFT`. Chủ nhiệm lấy từ tài khoản đang đăng nhập; giảng viên hướng dẫn là tài khoản lecturer đã xác minh email và được admin xác nhận. Tối đa bốn thành viên bổ sung theo quyết định BE-02; thành viên không cần tài khoản.
- `[TK]` Tệp thuyết minh lưu private, phiên bản mới không ghi đè bản cũ. Quyền xem/tải dựa trên vai trò **và** quan hệ với hồ sơ; không dựa vào việc ẩn nút trên Blade.
- `[TK]` BE-03B phân biệt `submitted`, `supplementation_requested`, `received`; BE-04A lưu sự kiện lập/đổi/hủy lịch; BE-04B lưu kết quả `passed`/`failed` tách bước công bố. Đây là dữ liệu/transition source đã có, **không phải toàn bộ workflow chính thức**.
- `[KS][TK]` BE-04C áp dụng bộ quy tắc [BR-04C-01–10](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md#quy-tắc-be-04c-đã-chốt). Chỉ chuyển sang thực hiện khi có quyết định giao nhiệm vụ và hợp đồng đã ký. BE-04C không thực hiện chuyển trạng thái này.
- `[CXN]` Quy chế và mẫu đang dùng, thẩm quyền ký, thời điểm chuyển hồ sơ lên Phòng KHCN, thời hạn báo cáo/gia hạn/nghiệm thu và phạm vi công bố văn bản cần xác minh. Biểu mẫu tham khảo chưa đủ căn cứ để quy định validation bắt buộc.
- `[CXN]` Phạm vi BE-05 ở mức chỉ lưu văn bản có đáp ứng đề cương hay không cần GVHD xác nhận. Thiết kế đã chốt một quyết định có thể liên kết nhiều đề tài. Chủ nhiệm và GVHD đúng đề tài được tải hợp đồng đã công bố.

## 3. Yêu cầu chức năng

**Mức source:** `Có` = luồng cốt lõi hiện có, `Một phần` = đã có một phần, `Chưa` = chưa có source nghiệp vụ. Đối chiếu nền ngày 10/11, cập nhật FR-17–19 ngày 05/12. Tình trạng migration và kiểm thử xem ở [checklist nghiệm thu BE-04C](../../progress-report/2026-12-05-be-04c-uat.md). FR-01–FR-16 giữ mã và mục tiêu SRS v0.2.

| Mã | Yêu cầu, điều kiện và đầu ra tối thiểu | Tác nhân | Mức source | Kiểm tra/giới hạn |
|---|---|---|---|---|
| FR-01 | Đăng ký, xác minh email, đăng nhập, đăng xuất, xem hồ sơ cá nhân và đổi mật khẩu. Điều hướng phù hợp vai trò. | Cả bốn role, đăng ký Web cho student và lecturer | Có | Khi tạo tài khoản student bắt buộc mã số sinh viên duy nhất và lớp. Đổi mật khẩu kiểm tra mật khẩu hiện tại và vô hiệu phiên cũ. `[KS][TK]` |
| FR-02 | Chặn truy cập theo `auth`, email đã xác minh, role và quyền trên bản ghi. | Cả bốn role | Có cho route hiện có | Thử đổi URL/ID, role sai, người chưa verify; quyền mới phải test riêng. `[TK]` |
| FR-03 | Quản trị tài khoản. Duyệt giảng viên, cấp `school_staff` nội bộ, lọc danh sách và khóa/mở khóa tài khoản theo quyền. | admin | Có | Kiểm tra đúng vai trò, ngăn tự khóa và bảo vệ quản trị viên cuối còn hoạt động. Quản trị viên không tự cấp vai trò qua form công khai. `[TK]` |
| FR-04 | Sinh viên gửi trực tiếp một hồ sơ và khai báo các loại sản phẩm dự kiến theo bản thuyết minh. | student chủ nhiệm | Có | POST hợp lệ tạo một hồ sơ; lỗi không tạo bản ghi dở. `[TK]` |
| FR-05 | Khai báo tên đề tài, chủ nhiệm, thành viên, giảng viên hướng dẫn. | student | Có ở mức trường BE-02 | Chủ nhiệm từ session; lecturer phải verified+approved; nhóm tối đa bốn thành viên bổ sung. Không tự thêm trường mẫu chưa chốt. `[TK]` |
| FR-06 | Gửi 01 tệp thuyết minh hiện hành khi nộp, lưu phiên bản thay thế khi được yêu cầu. | student | Có cho nộp đầu và BE-03B | PDF/DOCX tối đa 10 MiB theo thiết kế BE-02; private, tải qua controller; phiên bản cũ còn lưu. `[TK]` |
| FR-07 | Xem danh sách, chi tiết và tệp của hồ sơ do mình làm chủ nhiệm. | student | Có | Không xem/tải hồ sơ sinh viên khác. `[TK]` |
| FR-08 | Cán bộ tìm kiếm, lọc, xem hồ sơ cần xử lý. | school_staff | Có ở mức giao diện/source hiện tại | Tập hồ sơ dùng chung cho staff hợp lệ; tiêu chí lọc nâng cao cần kiểm tra từng màn hình. `[TK]` |
| FR-09 | Cán bộ tiếp nhận hoặc yêu cầu bổ sung hồ sơ trước tiếp nhận, có lý do và lịch sử. | school_staff | Có | Chỉ transition BE-03B được phép; thao tác lặp/sai trạng thái bị chặn. `[TK]` |
| FR-10 | Cán bộ ghi nhận kết quả chính thức có nguồn tham chiếu và chỉnh sửa trên cùng bản ghi khi chưa công bố. Công bố là thao tác riêng, có xác nhận trước khi khóa kết quả. | school_staff | Có (BE-04B) | `passed`/`failed`; chủ nhiệm nhận thông báo và xem sau công bố. Backend chặn sửa, xóa và ghi bản thay thế cho cùng lần xét duyệt đã công bố. Giữ phiên bản lịch sử và xử lý sai sót sau công bố ngoài hệ thống. `[TK]` |
| FR-11 | Sinh viên bổ sung hồ sơ theo yêu cầu. Source hiện áp dụng cho yêu cầu BE-03B trước tiếp nhận; hoàn thiện sau hội đồng được tách ở FR-18/19. | student | Một phần | Chỉ chủ nhiệm, đúng yêu cầu còn hiệu lực, tệp mới không ghi đè. `[TK][CXN]` |
| FR-12 | Thông báo trong ứng dụng và hiển thị thông tin đã được phép công bố, đúng tài khoản nhận. | hệ thống, người nhận | Có cho sự kiện hiện tại; sự kiện mới chưa có | Không tiết lộ ghi chú/tệp nội bộ, không gửi trùng khi thao tác thất bại; mở liên kết phải kiểm tra quyền. `[TK]` |
| FR-13 | Cán bộ thêm, sửa thông tin, tải tệp phiên bản mới, công bố, ngừng công bố, xóa logic và tra cứu lịch sử biểu mẫu tham khảo. | school_staff quản lý, người dùng xem/tải công khai | Có (BR-XN-18) | Mỗi mã có tối đa một phiên bản đang công bố. Chỉ bản đó được xem và tải tại `/bieu-mau`. Ngừng công bố và xóa logic giữ bản ghi, tệp private và lịch sử. `[KS][TK]` |
| FR-14 | Giảng viên tra cứu đề tài mình được phân công hướng dẫn. | lecturer | Chưa (mới có trang khu vực role) | Chỉ lecturer verified+approved; query theo `supervisor_lecturer_id`; không có quyền xét duyệt. `[TK]` |
| FR-15 | Lưu và hiển thị lịch sử xử lý hồ sơ có người/thời điểm. | school_staff; student phần được phép | Một phần | Source có lịch sử trạng thái, lịch thẩm định, kết quả; sự kiện module mới cần audit riêng. `[TK]` |
| FR-16 | Tổng quan sinh viên, thống kê và kết xuất XLSX theo phạm vi của GVHD, cán bộ NCKH và quản trị viên. | student, lecturer, school_staff, admin | Có trong source | Đếm hồ sơ duy nhất, lọc toàn tập dữ liệu và bảo toàn quyền xem. Migration phân loại đã áp dụng ở batch 19. `[KS][TK]` |
| FR-17 | Lưu metadata và tệp private của biên bản xét duyệt đã có, liên kết với kết quả và cho cán bộ tra cứu. | school_staff | Có (BE-04C) | Quyền sinh viên/giảng viên xem biên bản vẫn cần xác minh. `[TK][CXN]` |
| FR-18 | Lập và công bố yêu cầu hoàn thiện dựa trên kết quả Đạt hiện hành và biên bản, ghi hạn nếu có. Đối với lịch sử có nhiều bản đã công bố, dùng căn cứ công bố hiện hành và giữ yêu cầu cũ để truy vết. Với kết quả Đạt không cần hoàn thiện, lưu căn cứ, người và thời điểm xác nhận. | school_staff | Có (BE-04C) | Bản yêu cầu thay thế hợp lệ dựa trên căn cứ công bố đã có trong lịch sử, giữ nguyên vòng và số lượt đã dùng. Xác nhận không cần hoàn thiện thuộc phiên bản công bố. `[KS][TK]` |
| FR-19 | Chủ nhiệm nộp bản thuyết minh và bản khai theo phiên bản. Cán bộ đối chiếu bản khai với tệp, ghi kết quả và lý do khi chưa đáp ứng. | student, school_staff | Có (BE-04C, migration hoàn thiện Pending) | Tối đa ba lượt thành công trong cùng vòng. Khóa nộp khi hết hạn hoặc hết lượt. Chỉ trả để nộp lại khi còn hạn và còn lượt. Bản khai không khớp tệp không được xác nhận đạt. Giữ hồ sơ và kết quả kiểm tra để xử lý tiếp, không tự hủy đề tài. `[KS][TK]` |
| FR-20 | Ghi nhận quyết định **đã ban hành** và lưu tệp private. Một quyết định liên kết được nhiều đề tài; cán bộ có thể chỉnh sửa thông tin nội bộ trước khi văn bản bị khóa. | school_staff | Có (BE-05) | Công bố theo đề tài sau xác nhận. Lần công bố đầu khóa nội dung chung và thông tin trên mọi liên kết. Các đề tài đã liên kết hợp lệ vẫn có thể được công bố riêng. `[KS][TK]` |
| FR-21 | Ghi nhận và chỉnh sửa thông tin của **hợp đồng đã ký** khi văn bản còn nội bộ và chưa dùng làm căn cứ thực hiện. | school_staff | Có (BE-05) | Công bố có xác nhận và khóa văn bản. Tệp private gắn với đúng liên kết quyết định giao nhiệm vụ. `[KS][TK]` |
| FR-22 | Tra cứu, công bố và tải quyết định, hợp đồng theo quyền. Bảo toàn lịch sử đã lưu. | school_staff; chủ nhiệm và GVHD đúng đề tài sau công bố | Có (BE-05) | Văn bản đã công bố hoặc đã dùng làm căn cứ thực hiện chỉ được xem theo quyền. Chặn sửa, xóa và tạo bản thay thế sau công bố. `[KS][TK]` |
| FR-23 | Chủ nhiệm gửi báo cáo tiến độ theo đợt; cán bộ nhận/tra cứu và tổng hợp cơ bản. | student, school_staff | Chưa (BE-06) | Không thu thập chi phí để quản lý tài chính; đợt, hạn và mẫu cần xác minh. `[CXN]` |
| FR-24 | Chủ nhiệm gửi đề nghị gia hạn/minh chứng; cán bộ ghi nhận kết quả xử lý và hạn mới khi có văn bản/căn cứ. | student, school_staff | Chưa (BE-07) | Không tự phê duyệt, không hard-code số lần/tháng khi ngoại lệ chưa rõ. `[CXN]` |
| FR-25 | Chủ nhiệm nộp báo cáo tổng kết, sản phẩm và đề nghị nghiệm thu. | student | Chưa (BE-08) | Tệp private, quan hệ/phiên bản cần thiết kế riêng; mẫu và điều kiện nộp cần xác minh. `[CXN]` |
| FR-26 | Cán bộ ghi nhận lịch, căn cứ và kết quả nghiệm thu do Hội đồng xác lập. Cho chỉnh sửa trên bản chưa công bố và yêu cầu xác nhận trước khi công bố. | school_staff | Có (BE-08) | Khóa bản công bố, chặn bản thay thế cho cùng lượt. Kết quả Đạt đi tiếp sang hoàn thiện. Nghiệm thu lại cần căn cứ có thẩm quyền và tạo lượt mới. `[KS][TK]` |

## 4. Đối chiếu mã phụ lục và Use Case

| Phụ lục 10/11 | Mã hợp nhất | Use Case | Ghi chú |
|---|---|---|---|
| FR-ADD-01/02/03 | FR-17/18/19 | UC-13 | BE-04C. |
| FR-ADD-04/05/06 | FR-20/21/22 | UC-14/15 | BE-05. |
| FR-ADD-07 | FR-14 | UC-10 | Cùng mục tiêu cũ; không tạo FR mới. |
| FR-ADD-08/09 | FR-23/24 | UC-16/17 | BE-06/07. |
| FR-ADD-10/11 | FR-25/26 | UC-18 | BE-08. |
| FR-ADD-12 | FR-12 | UC-07 và UC mới khi triển khai | Mở rộng loại thông báo, không tạo FR mới. |

**Điều chỉnh phạm vi ngày 17/12/2026.** FR-10 và FR-26 áp dụng quy tắc khóa sau công bố. Mọi phiên bản kết quả đã phát sinh tiếp tục được lưu để tra cứu theo quyền.

**Diễn giải FR-04, FR-06 và FR-16 ngày 24/12/2026.** Chủ nhiệm chọn một hoặc nhiều loại sản phẩm dự kiến. Số lượng theo loại là số nguyên dương tùy chọn. Khai báo gắn với phiên bản thuyết minh, hồ sơ cũ có thể chưa phân loại. Sinh viên xem chỉ số đề tài của mình tại trang chủ. GVHD thống kê và xuất đề tài được hướng dẫn. Cán bộ xem đăng ký, xét duyệt, sản phẩm, tiến độ, nghiệm thu và xuất năm báo cáo nghiệp vụ. Quản trị viên thống kê và xuất dữ liệu tài khoản được phép. XLSX sử dụng bộ lọc hiện hành và chỉ lấy kết quả đã công bố. Ngày đăng ký là chiều thời gian mặc định, kỳ tiến độ có tiêu chí thời gian riêng. Các mẫu BM11 và BM15 dùng để tham khảo bố cục, tệp được tạo là báo cáo tham khảo của hệ thống.

Truy vết FR cũ: FR-01→UC-01; FR-02→mọi UC có kiểm tra quyền; FR-03→UC-09; FR-04/05/06→UC-02 (FR-06 còn UC-05); FR-07→UC-03/07; FR-08→UC-04/12; FR-09→UC-04; FR-10→UC-06; FR-11→UC-05; FR-12→UC-07; FR-13→UC-08; FR-14→UC-10; FR-15→UC-04/05/06 và các UC mới có audit; FR-16→UC-11.

## 5. Yêu cầu phi chức năng và tiêu chí chấp nhận

Giữ mã NFR-01–NFR-11 từ SRS v0.2. Áp dụng cho phần đã có và module mới khi triển khai; không tuyên bố các tiêu chí chưa chạy đã đạt.

| Mã | Yêu cầu | Cách kiểm tra |
|---|---|---|
| NFR-01 | Mật khẩu băm, phiên đăng nhập an toàn. | Test login/logout, kiểm tra lưu trữ không có mật khẩu rõ. |
| NFR-02 | Phân quyền ở server theo role và sở hữu/phân công. | Truy cập trực tiếp endpoint, thay ID, test 403/404. |
| NFR-03 | Tệp private, kiểm tra loại/dung lượng và quyền tải. | Không lộ `stored_path`/public URL, kiểm thử tệp và role. |
| NFR-04 | Toàn vẹn DB và Storage khi nhiều bản ghi/tệp. | Transaction, lỗi giữa chừng phải rollback/dọn file; kiểm tra gửi lặp theo cơ chế của từng module, không tự khẳng định BE-02 có idempotency token. |
| NFR-05 | Truy vết người/thời điểm/sự kiện quan trọng. | So đối chiếu lịch sử và tệp phiên bản; xác định phạm vi audit từng module. |
| NFR-06 | Giao diện tiếng Việt, thông báo rõ. | Kiểm tra hành trình chính theo vai trò. |
| NFR-07 | Responsive desktop/mobile khoảng 390 px, bổ sung kiểm tra 347 px cho menu. | Manual test không tràn ngang, các điều khiển thao tác được. |
| NFR-08 | Lỗi validation/quyền/lưu trữ rõ, không báo thành công giả. | Test dữ liệu sai, lỗi lưu và quyền. |
| NFR-09 | Laravel MVC và test tự động cho luồng quan trọng. | Kiểm tra route/controller/model/view và chạy test thực tế. |
| NFR-10 | Hiệu năng danh sách/chi tiết phù hợp môi trường. | Ngưỡng định lượng và dữ liệu đo **chưa chốt**. |
| NFR-11 | Có phương án sao lưu/khôi phục DB và tệp. | Diễn tập trước nghiệm thu; chưa chốt RPO/RTO. |

**Chấp nhận theo module:** trước khi code phần `Chưa`, phải chốt nguồn nghiệp vụ, thiết kế dữ liệu/transition/quyền và test; chỉ áp migration MySQL sau checkpoint riêng. Các luồng có file phải chứng minh kiểm soát truy cập và cleanup; các luồng công bố phải chứng minh dữ liệu nội bộ không rò rỉ. Test source hiện có không xác nhận nội dung mới đã được nhà trường phê duyệt.

Xem [Use Case v0.2](AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md), [ma trận quyền](03_MA_TRAN_PHAN_QUYEN_v0.2.md) và [các quyết định chưa chốt](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md).
