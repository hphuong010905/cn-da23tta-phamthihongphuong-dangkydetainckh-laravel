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

BE-05 chỉ lưu metadata cơ bản, tệp private, liên kết đề tài, tra cứu/tải/công bố theo quyền và lịch sử phù hợp của **văn bản đã ban hành hoặc đã ký**. Không quản lý kinh phí, tạm ứng, giải ngân, thanh toán, quyết toán hoặc thanh lý tài chính. Hợp đồng mặc định nội bộ. Một kết quả `passed` không tự tạo quyết định hoặc hợp đồng. `school_staff` hợp lệ cùng dùng tập hồ sơ, không áp dụng ranh giới khoa trong source hiện tại.

## 2. Quy tắc thiết kế và giới hạn xác nhận

- `[TK]` DFD nằm ngoài phạm vi thiết kế chính thức và không phải điều kiện nghiệm thu hoặc chuyển giai đoạn.
- `[TK]` Hồ sơ BE-02 chỉ được tạo khi gửi hợp lệ; không có `DRAFT`. Chủ nhiệm lấy từ tài khoản đang đăng nhập; giảng viên hướng dẫn là tài khoản lecturer đã xác minh email và được admin xác nhận. Tối đa bốn thành viên bổ sung theo quyết định BE-02; thành viên không cần tài khoản.
- `[TK]` Tệp thuyết minh lưu private, phiên bản mới không ghi đè bản cũ. Quyền xem/tải dựa trên vai trò **và** quan hệ với hồ sơ; không dựa vào việc ẩn nút trên Blade.
- `[TK]` BE-03B phân biệt `submitted`, `supplementation_requested`, `received`; BE-04A lưu sự kiện lập/đổi/hủy lịch; BE-04B lưu kết quả `passed`/`failed` tách bước công bố. Đây là dữ liệu/transition source đã có, **không phải toàn bộ workflow chính thức**.
- `[KS][TK]` BE-04C áp dụng bộ quy tắc [BR-04C-01–10](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md#quy-tắc-be-04c-đã-chốt). Chỉ chuyển sang thực hiện khi có quyết định giao nhiệm vụ và hợp đồng đã ký. BE-04C không thực hiện chuyển trạng thái này.
- `[CXN]` Quy chế và mẫu đang dùng, thẩm quyền ký, thời điểm chuyển hồ sơ lên Phòng KHCN, thời hạn báo cáo/gia hạn/nghiệm thu và phạm vi công bố văn bản cần xác minh. Biểu mẫu tham khảo chưa đủ căn cứ để quy định validation bắt buộc.
- `[CXN]` Phạm vi BE-05 ở mức chỉ lưu văn bản có đáp ứng đề cương hay không cần GVHD xác nhận. Chưa có căn cứ cho cardinality quyết định–đề tài hoặc quyền sinh viên tải hợp đồng.

## 3. Yêu cầu chức năng

**Mức source:** `Có` = luồng cốt lõi hiện có, `Một phần` = đã có một phần, `Chưa` = chưa có source nghiệp vụ. Đối chiếu nền ngày 10/11, cập nhật FR-17–19 ngày 05/12. Tình trạng migration và kiểm thử xem ở [checklist nghiệm thu BE-04C](../../progress-report/2026-12-05-be-04c-uat.md). FR-01–FR-16 giữ mã và mục tiêu SRS v0.2.

| Mã | Yêu cầu, điều kiện và đầu ra tối thiểu | Tác nhân | Mức source | Kiểm tra/giới hạn |
|---|---|---|---|---|
| FR-01 | Đăng nhập/đăng xuất bằng tài khoản, phiên và mật khẩu băm; điều hướng phù hợp vai trò. | Cả bốn role | Có | Đúng/sai mật khẩu, hết phiên, logout không còn vào route bảo vệ. `[TK]` |
| FR-02 | Chặn truy cập theo `auth`, email đã xác minh, role và quyền trên bản ghi. | Cả bốn role | Có cho route hiện có | Thử đổi URL/ID, role sai, người chưa verify; quyền mới phải test riêng. `[TK]` |
| FR-03 | Quản trị tài khoản/vai trò. Hiện có duyệt lecturer và cấp `school_staff` nội bộ; không có màn hình quản trị tổng quát mọi role. | admin | Một phần | Chỉ admin duyệt đúng lecturer/cấp staff; không nhận role/approval tùy ý từ form. `[TK]` |
| FR-04 | Sinh viên tạo và **gửi trực tiếp** một hồ sơ; không lưu nháp. | student chủ nhiệm | Có | POST hợp lệ tạo một hồ sơ; lỗi không tạo bản ghi dở. `[TK]` |
| FR-05 | Khai báo tên đề tài, chủ nhiệm, thành viên, giảng viên hướng dẫn. | student | Có ở mức trường BE-02 | Chủ nhiệm từ session; lecturer phải verified+approved; nhóm tối đa bốn thành viên bổ sung. Không tự thêm trường mẫu chưa chốt. `[TK]` |
| FR-06 | Gửi 01 tệp thuyết minh hiện hành khi nộp, lưu phiên bản thay thế khi được yêu cầu. | student | Có cho nộp đầu và BE-03B | PDF/DOCX tối đa 10 MiB theo thiết kế BE-02; private, tải qua controller; phiên bản cũ còn lưu. `[TK]` |
| FR-07 | Xem danh sách, chi tiết và tệp của hồ sơ do mình làm chủ nhiệm. | student | Có | Không xem/tải hồ sơ sinh viên khác. `[TK]` |
| FR-08 | Cán bộ tìm kiếm, lọc, xem hồ sơ cần xử lý. | school_staff | Có ở mức giao diện/source hiện tại | Tập hồ sơ dùng chung cho staff hợp lệ; tiêu chí lọc nâng cao cần kiểm tra từng màn hình. `[TK]` |
| FR-09 | Cán bộ tiếp nhận hoặc yêu cầu bổ sung hồ sơ trước tiếp nhận, có lý do và lịch sử. | school_staff | Có | Chỉ transition BE-03B được phép; thao tác lặp/sai trạng thái bị chặn. `[TK]` |
| FR-10 | Cán bộ ghi nhận kết quả hội đồng có nguồn tham chiếu; **công bố là thao tác riêng**, không tự chuyển trạng thái hay tạo quyết định. | school_staff | Có (BE-04B) | `passed`/`failed`, version và quyền ghi/công bố; sinh viên chỉ thấy kết quả đã công bố. Thông báo phát khi công bố, không phải khi ghi nội bộ. `[TK]` |
| FR-11 | Sinh viên bổ sung hồ sơ theo yêu cầu. Source hiện áp dụng cho yêu cầu BE-03B trước tiếp nhận; hoàn thiện sau hội đồng được tách ở FR-18/19. | student | Một phần | Chỉ chủ nhiệm, đúng yêu cầu còn hiệu lực, tệp mới không ghi đè. `[TK][CXN]` |
| FR-12 | Thông báo trong ứng dụng và hiển thị thông tin đã được phép công bố, đúng tài khoản nhận. | hệ thống, người nhận | Có cho sự kiện hiện tại; sự kiện mới chưa có | Không tiết lộ ghi chú/tệp nội bộ, không gửi trùng khi thao tác thất bại; mở liên kết phải kiểm tra quyền. `[TK]` |
| FR-13 | Cán bộ quản lý biểu mẫu tham khảo; sinh viên xem/tải. | school_staff, student | Chưa | Chỉ công bố mẫu đã được xác minh, ghi rõ nguồn/phiên bản. `[KS][CXN]` |
| FR-14 | Giảng viên tra cứu đề tài mình được phân công hướng dẫn. | lecturer | Chưa (mới có trang khu vực role) | Chỉ lecturer verified+approved; query theo `supervisor_lecturer_id`; không có quyền xét duyệt. `[TK]` |
| FR-15 | Lưu và hiển thị lịch sử xử lý hồ sơ có người/thời điểm. | school_staff; student phần được phép | Một phần | Source có lịch sử trạng thái, lịch thẩm định, kết quả; sự kiện module mới cần audit riêng. `[TK]` |
| FR-16 | Thống kê hồ sơ theo trạng thái và kỳ. | school_staff | Chưa | Đếm đúng phạm vi và không trùng; kỳ/định nghĩa chỉ tiêu cần chốt. `[TK][CXN]` |
| FR-17 | Lưu metadata và tệp private của biên bản xét duyệt đã có, liên kết với kết quả và cho cán bộ tra cứu. | school_staff | Có (BE-04C) | Quyền sinh viên/giảng viên xem biên bản vẫn cần xác minh. `[TK][CXN]` |
| FR-18 | Lập và công bố yêu cầu hoàn thiện dựa trên kết quả Đạt hiện hành và biên bản, ghi hạn nếu có. Khi kết quả được hiệu chỉnh, dừng yêu cầu cũ và giữ lịch sử. Với kết quả Đạt không cần hoàn thiện, lưu căn cứ, người và thời điểm xác nhận. | school_staff | Có (BE-04C) | Bản thay thế giữ nguyên vòng và số lượt đã dùng. Xác nhận không cần hoàn thiện thuộc phiên bản công bố. `[KS][TK]` |
| FR-19 | Chủ nhiệm nộp bản thuyết minh và bản khai theo phiên bản. Cán bộ đối chiếu bản khai với tệp, ghi kết quả và lý do khi chưa đáp ứng. | student, school_staff | Có (BE-04C, migration hoàn thiện Pending) | Tối đa ba lượt thành công trong cùng vòng. Khóa nộp khi hết hạn hoặc hết lượt. Chỉ trả để nộp lại khi còn hạn và còn lượt. Bản khai không khớp tệp không được xác nhận đạt. Giữ hồ sơ và kết quả kiểm tra để xử lý tiếp, không tự hủy đề tài. `[KS][TK]` |
| FR-20 | Ghi nhận metadata và tệp private của **quyết định đã ban hành**, liên kết đề tài, người nhập/thời điểm. | school_staff | Chưa (BE-05) | Số/ký hiệu, ngày, loại/trích yếu; không tự ban hành, duyệt, ký hoặc suy từ `passed`. Cardinality chờ xác minh. `[CXN]` |
| FR-21 | Ghi nhận metadata và tệp private của **hợp đồng đã ký**, liên kết đề tài. | school_staff | Chưa (BE-05) | Số/ký hiệu, ngày ký, tên/loại; không xử lý ký kết hay dữ liệu tài chính; mặc định nội bộ. `[CXN]` |
| FR-22 | Tra cứu, tải/công bố văn bản BE-05 theo quyền, giữ lịch sử khi sửa nhập sai/thay tệp. | school_staff; student nếu được phép | Chưa (BE-05) | Tệp private, không public URL; quyền xem khác quyền ghi/công bố; hợp đồng không tự mở cho sinh viên. `[CXN]` |
| FR-23 | Chủ nhiệm gửi báo cáo tiến độ theo đợt; cán bộ nhận/tra cứu và tổng hợp cơ bản. | student, school_staff | Chưa (BE-06) | Không thu thập chi phí để quản lý tài chính; đợt, hạn và mẫu cần xác minh. `[CXN]` |
| FR-24 | Chủ nhiệm gửi đề nghị gia hạn/minh chứng; cán bộ ghi nhận kết quả xử lý và hạn mới khi có văn bản/căn cứ. | student, school_staff | Chưa (BE-07) | Không tự phê duyệt, không hard-code số lần/tháng khi ngoại lệ chưa rõ. `[CXN]` |
| FR-25 | Chủ nhiệm nộp báo cáo tổng kết, sản phẩm và đề nghị nghiệm thu. | student | Chưa (BE-08) | Tệp private, quan hệ/phiên bản cần thiết kế riêng; mẫu và điều kiện nộp cần xác minh. `[CXN]` |
| FR-26 | Cán bộ ghi nhận lịch, biên bản, kết quả/xếp loại nghiệm thu từ nguồn có thẩm quyền. | school_staff | Chưa (BE-08) | Không tự chấm điểm hội đồng; nghiệm thu cuối kỳ khác xét duyệt đầu kỳ. `[CXN]` |

## 4. Đối chiếu mã phụ lục và Use Case

| Phụ lục 10/11 | Mã hợp nhất | Use Case | Ghi chú |
|---|---|---|---|
| FR-ADD-01/02/03 | FR-17/18/19 | UC-13 | BE-04C. |
| FR-ADD-04/05/06 | FR-20/21/22 | UC-14/15 | BE-05. |
| FR-ADD-07 | FR-14 | UC-10 | Cùng mục tiêu cũ; không tạo FR mới. |
| FR-ADD-08/09 | FR-23/24 | UC-16/17 | BE-06/07. |
| FR-ADD-10/11 | FR-25/26 | UC-18 | BE-08. |
| FR-ADD-12 | FR-12 | UC-07 và UC mới khi triển khai | Mở rộng loại thông báo, không tạo FR mới. |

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
