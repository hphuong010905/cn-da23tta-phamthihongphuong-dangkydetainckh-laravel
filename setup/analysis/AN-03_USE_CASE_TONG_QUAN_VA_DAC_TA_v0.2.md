# AN-03 — Use Case tổng quan và đặc tả v0.2

**Ngày hợp nhất:** 10/11/2026 · **Cập nhật UC-13:** 05/12/2026. `Có`/`Một phần`/`Chưa` mô tả mức source. Quyền phía server được chi tiết ở [ma trận v0.2](03_MA_TRAN_PHAN_QUYEN_v0.2.md).

## Tác nhân và ranh giới

| Tác nhân | Mục tiêu trong ứng dụng |
|---|---|
| Sinh viên (`student`) | Đăng ký tài khoản, gửi và xem hồ sơ do mình làm chủ nhiệm, gửi bổ sung trước tiếp nhận và nộp bản hoàn thiện sau hội đồng khi có yêu cầu đủ điều kiện. |
| Giảng viên (`lecturer`) | Sau xác minh email và admin xác nhận, dự kiến xem đề tài được phân công hướng dẫn; hiện chưa có tra cứu đề tài. |
| Cán bộ NCKH (`school_staff`) | Dùng chung tập hồ sơ để xử lý/ghi nhận/công bố thông tin có căn cứ; không thay hội đồng hay cấp có thẩm quyền ra quyết định. |
| Quản trị viên (`admin`) | Duyệt tài khoản lecturer, cấp staff nội bộ; không mặc nhiên xét duyệt đề tài hoặc công bố văn bản. |

Hội đồng, Hiệu trưởng và Phòng KHCN không có tài khoản/Use Case tác nghiệp trong phạm vi hiện tại. Kết quả hội đồng, quyết định đã ban hành và hợp đồng đã ký là **đầu vào từ ngoài hệ thống** khi có căn cứ. Không tự tạo workflow chuyển hồ sơ hành chính. Không có Use Case quản lý tài chính.

## Danh mục và truy vết

| UC | Mục tiêu | FR | Module/mức source |
|---|---|---|---|
| UC-01 | Đăng ký, xác minh, đăng nhập, đăng xuất và quản lý mật khẩu cá nhân | FR-01,02 | Có |
| UC-02 | Đăng ký và gửi hồ sơ trực tiếp | FR-04,05,06 | BE-02/Có |
| UC-03 | Tra cứu hồ sơ của mình | FR-07 | BE-02/Có |
| UC-04 | Tiếp nhận/yêu cầu bổ sung trước tiếp nhận | FR-08,09,15 | BE-03B/Có |
| UC-05 | Bổ sung hồ sơ theo yêu cầu trước tiếp nhận | FR-06,11,15 | BE-03B/Có cho luồng hiện tại |
| UC-06 | Ghi nhận và công bố riêng kết quả hội đồng | FR-10,15 | BE-04B/Có |
| UC-07 | Xem thông báo và kết quả được công bố | FR-07,12 | NT-01/BE-04B/Có cho sự kiện hiện tại |
| UC-08 | Quản lý/tải biểu mẫu tham khảo | FR-13 | Có (BR-XN-18) |
| UC-09 | Quản trị tài khoản và trạng thái | FR-02,03 | Có |
| UC-10 | Giảng viên tra cứu đề tài hướng dẫn | FR-14 | Chưa; UC-ADD-04 nhập vào đây |
| UC-11 | Xem tổng quan, thống kê và kết xuất XLSX theo phạm vi | FR-16 | Có trong source |
| UC-12 | Cán bộ tìm kiếm/lọc hồ sơ | FR-08 | Có ở mức màn hình hiện tại |
| UC-13 | Hoàn thiện thuyết minh sau hội đồng | FR-17,18,19 | BE-04C/Có, migration hoàn thiện Pending trên MySQL thật |
| UC-14 | Ghi nhận, công bố và tra cứu quyết định đã ban hành | FR-20,22 | BE-05/Có |
| UC-15 | Ghi nhận, công bố và tra cứu hợp đồng đã ký | FR-21,22 | BE-05/Có |
| UC-16 | Báo cáo tiến độ | FR-23 | BE-06/Chưa |
| UC-17 | Đề nghị gia hạn và ghi nhận xử lý | FR-24 | BE-07/Chưa |
| UC-18 | Hồ sơ, ghi nhận và công bố kết quả nghiệm thu | FR-25,26 | BE-08/Có |

`UC-ADD-01/02/03/05/06/07` lần lượt thành `UC-13/14/15/16/17/18`. `UC-ADD-04` trùng mục tiêu `UC-10`. `FR-ADD-07` trùng FR-14; `FR-ADD-12` mở rộng FR-12 và UC-07. UC-01 và UC-08 giữ mã ghép hai mục tiêu cũ để bảo toàn truy vết; có thể tách thành UC con sau khi duyệt danh mục tổng thể. Không dùng hình Use Case cũ có liên kết ảnh thiếu trong bản này.

## Đặc tả tóm tắt các luồng hiện có

### UC-01 — Xác thực và quản lý mật khẩu cá nhân

- **Tác nhân/tiền điều kiện:** người có tài khoản hợp lệ; đăng xuất cần phiên đăng nhập.
- **Luồng chính:** nhập email/mật khẩu → server xác thực và tạo phiên → điều hướng khu vực theo role; khi đăng xuất, server hủy phiên.
- **Ngoại lệ/hậu điều kiện:** sai thông tin hoặc tài khoản chưa đủ điều kiện thì từ chối khu vực nghiệp vụ; logout xong route bảo vệ yêu cầu xác thực lại. Đăng ký Web cho sinh viên và giảng viên gán vai trò ở máy chủ. Sinh viên mới khai bắt buộc mã số sinh viên duy nhất và lớp. Giảng viên cần được quản trị viên xác nhận sau xác minh email.
- **Hồ sơ và mật khẩu.** Người dùng xem thông tin của mình và đổi mật khẩu bằng mật khẩu hiện tại. Sinh viên xem mã số và lớp dưới dạng chỉ đọc. Sau đổi mật khẩu, hệ thống vô hiệu phiên cũ và yêu cầu đăng nhập lại.

### UC-02 — Đăng ký và gửi hồ sơ trực tiếp

- **Tác nhân/tiền điều kiện:** student đã đăng nhập, xác minh email; có lecturer đã xác minh và được duyệt.
- **Luồng chính:** nhập đề tài và nhóm, chọn giảng viên, chọn loại sản phẩm dự kiến, nhập số lượng nếu có và chọn đúng một tệp → server kiểm tra → tạo project/member/document trong transaction → chuyển đến chi tiết hồ sơ.
- **Ngoại lệ/hậu điều kiện:** sai dữ liệu, file hoặc lecturer thì không lưu; lỗi DB sau khi ghi file phải dọn file. Không có bản nháp; chủ nhiệm lấy từ session. Không có idempotency token bền vững ở BE-02.

### UC-03 — Tra cứu hồ sơ của mình

- **Tác nhân/tiền điều kiện:** student hợp lệ có hồ sơ do mình làm chủ nhiệm.
- **Luồng chính:** mở danh sách/chi tiết → xem dữ liệu và tải tệp qua controller được kiểm tra quyền.
- **Ngoại lệ/hậu điều kiện:** hồ sơ/tệp người khác bị chặn; không lộ đường dẫn lưu private.

### UC-04 — Tiếp nhận hoặc yêu cầu bổ sung trước tiếp nhận

- **Tác nhân/tiền điều kiện:** school_staff hợp lệ; hồ sơ ở trạng thái cho phép theo BE-03B.
- **Luồng chính:** xem hồ sơ → chọn tiếp nhận hoặc gửi yêu cầu bổ sung có nội dung → hệ thống ghi lịch sử và thông báo đúng người nhận.
- **Ngoại lệ/hậu điều kiện:** thao tác sai trạng thái/lặp hoặc thiếu nội dung bị từ chối; không tự coi tiếp nhận là hội đồng thông qua. Lịch thẩm định BE-04A là luồng phụ riêng có sự kiện lập/đổi/hủy và kiểm tra version, không thay mục tiêu UC-04.

### UC-05 — Sinh viên bổ sung theo yêu cầu

- **Tác nhân/tiền điều kiện:** student là chủ nhiệm; yêu cầu BE-03B còn hiệu lực.
- **Luồng chính:** xem yêu cầu → gửi tệp thuyết minh phiên bản mới và cập nhật loại sản phẩm nếu cần → server lưu lịch sử, cập nhật dữ liệu theo transition đã chốt và thông báo cán bộ.
- **Ngoại lệ/hậu điều kiện:** không có yêu cầu, sai chủ nhiệm hoặc file lỗi thì từ chối. Bản cũ vẫn còn. Hoàn thiện sau hội đồng thuộc UC-13.

### UC-06 — Ghi nhận và công bố kết quả hội đồng

- **Tác nhân/tiền điều kiện:** school_staff hợp lệ; hồ sơ và nguồn kết quả đáp ứng điều kiện BE-04B.
- **Luồng chính:** cán bộ ghi `passed`/`failed` kèm tham chiếu nguồn → lưu kết quả nội bộ → kiểm tra và chỉnh sửa bản đang chuẩn bị nếu cần → xác nhận công bố → chủ nhiệm được xem và nhận thông báo.
- **Ngoại lệ/hậu điều kiện:** sai quyền hoặc hồ sơ không phù hợp thì từ chối. Sau công bố, hệ thống khóa chỉnh sửa, xóa và ghi kết quả thay thế cho cùng lần xét duyệt. Ghi nội bộ không đổi `projects.status` hay tạo quyết định.

### UC-07 — Xem thông báo và kết quả

- **Tác nhân/tiền điều kiện:** người dùng đã xác thực là người nhận thông báo; kết quả chỉ hiển thị khi đã công bố.
- **Luồng chính:** mở trung tâm thông báo → xem nội dung/đánh dấu đã đọc → theo liên kết được kiểm tra lại quyền.
- **Ngoại lệ/hậu điều kiện:** thông báo của người khác hoặc tài nguyên đích ngoài quyền bị chặn. BE-04C gửi thông báo khi công bố yêu cầu, có lượt nộp mới và lưu kết quả kiểm tra.

### UC-08 — Quản lý và tải biểu mẫu tham khảo

- **Tác nhân và quyền.** Cán bộ NCKH đã xác minh email quản lý biểu mẫu và tải tệp lịch sử. Người dùng xem và tải phiên bản công khai tại `/bieu-mau`.
- **Luồng chính.** Thêm biểu mẫu → cập nhật tên, mã, danh mục hoặc mô tả khi cần → tải tệp mới thành phiên bản chờ → công bố phiên bản được phép cung cấp. Khi công bố bản mới, hệ thống ngừng công bố bản trước.
- **Luồng ngừng công bố và xóa.** Cán bộ có thể ngừng công bố một phiên bản hoặc xác nhận xóa logic cả nhóm biểu mẫu. URL công khai của các phiên bản ngừng công bố không còn tải được. Lịch sử và tệp được giữ lại. Muốn công bố lại, cán bộ tải tệp thành phiên bản mới.

### UC-09 — Quản trị tài khoản và vai trò

- **Tác nhân/tiền điều kiện:** admin đã xác minh email.
- **Luồng chính.** Quản trị viên xem giảng viên đã xác minh đang chờ, xác nhận và ghi nhận người xử lý. Quản trị viên cấp `school_staff` nội bộ, lọc danh sách và khóa hoặc mở khóa tài khoản theo điều kiện hiện hành.
- **Ngoại lệ và hậu điều kiện.** Yêu cầu duyệt sai đối tượng, tự cấp vai trò hoặc tự khóa tài khoản bị từ chối. Hệ thống bảo vệ tài khoản quản trị viên cuối còn hoạt động. Khóa tài khoản vô hiệu phiên cũ.

### UC-10 — Giảng viên tra cứu đề tài hướng dẫn

- **Tác nhân/tiền điều kiện dự kiến:** lecturer đã xác minh và được admin duyệt, có quan hệ hướng dẫn.
- **Luồng chính dự kiến:** xem danh sách → mở hồ sơ được phân công với các thông tin cho phép.
- **Ngoại lệ và hậu điều kiện.** Hồ sơ ngoài phạm vi `supervisor_lecturer_id` bị chặn. Danh sách đề tài hướng dẫn có bộ lọc loại sản phẩm. Quyền thống kê và kết xuất thuộc UC-11.

### UC-11 — Xem tổng quan, thống kê và kết xuất theo phạm vi

- **Tác nhân và tiền điều kiện.** Sinh viên, GVHD đã được duyệt, cán bộ NCKH hoặc quản trị viên đăng nhập hợp lệ và đã xác minh email.
- **Luồng sinh viên.** Mở trang chủ để xem chỉ số chủ nhiệm và thành viên, hồ sơ chờ xử lý, công việc tiếp theo và kỳ sắp đến hạn. Chỉ chủ nhiệm nhận gợi ý thao tác nộp.
- **Luồng GVHD.** Mở Thống kê, chọn thời gian, giai đoạn, sản phẩm hoặc chủ nhiệm, xem danh sách thuộc phạm vi hướng dẫn và xuất XLSX.
- **Luồng cán bộ.** Chọn một trong bốn nhóm thống kê, lọc dữ liệu và mở hồ sơ chi tiết hoặc tải một trong năm tệp XLSX. Đề tài có thể xuất hiện ở nhiều nhóm sản phẩm hoặc kỳ, tổng đề tài vẫn đếm duy nhất.
- **Luồng quản trị viên.** Mở Trạng thái tài khoản, lọc theo tên, email, vai trò, trạng thái, xác minh và xác nhận giảng viên, rồi xuất XLSX từ cùng bộ lọc.
- **Ngoại lệ và hậu điều kiện.** Khi dữ liệu rỗng, hiển thị danh sách rỗng và số liệu bằng 0. Từ chối URL khác vai trò. Chỉ xuất trường được phép và kết quả đã công bố. Tệp tải về bao phủ toàn bộ kết quả lọc.

### UC-12 — Tìm kiếm và lọc hồ sơ quản lý

- **Tác nhân/tiền điều kiện:** school_staff hợp lệ.
- **Luồng chính:** mở danh sách dùng chung → tìm/lọc theo khả năng màn hình hiện có → mở hồ sơ để xử lý.
- **Ngoại lệ/hậu điều kiện:** dữ liệu ngoài quyền bị chặn; chưa suy rộng sang bộ lọc nâng cao hoặc phân chia khoa.

### UC-13 — Hoàn thiện thuyết minh sau hội đồng (BE-04C)

- **Tiền điều kiện:** cán bộ NCKH có kết quả Đạt hiện hành đã công bố. Khi cần yêu cầu hoàn thiện, cán bộ sử dụng tệp thuyết minh nền và biên bản đã liên kết với kết quả. Sinh viên nộp phải là chủ nhiệm.
- **Luồng chính:** cán bộ lập và công bố yêu cầu → chủ nhiệm xem căn cứ, nội dung, hạn và số lượt còn lại → nộp tệp thuyết minh cùng bản khai → hệ thống lưu phiên bản và tính một lượt khi giao dịch thành công → cán bộ đối chiếu tệp và bản khai, ghi kết quả kiểm tra. Nếu đáp ứng và nội dung khớp, cán bộ có thể xác nhận hoàn thiện.
- **Trả và nộp lại:** cán bộ nêu lý do khi hồ sơ chưa đáp ứng. Hệ thống cho nộp lại khi còn hạn và còn lượt, tối đa ba lượt thành công trong cùng vòng. Hết hạn hoặc hết lượt thì khóa nộp và lưu lý do, bản nộp cùng kết quả kiểm tra để cán bộ xem xét. Hồ sơ lỗi hoặc giao dịch thất bại không mất lượt.
- **Yêu cầu thay thế:** với hồ sơ lịch sử có căn cứ Đạt đã công bố mới hơn và hợp lệ, cán bộ có thể lập yêu cầu thay thế trong cùng vòng. Lưu toàn bộ bản trước và giữ số lượt đã sử dụng. Một bản kết quả cũ chưa công bố không đổi căn cứ đang áp dụng.
- **Không cần hoàn thiện:** với kết quả Đạt không yêu cầu chỉnh sửa, cán bộ xác nhận và lưu căn cứ, người xác nhận, thời điểm trên bản công bố.
- **Hậu điều kiện:** hồ sơ hoàn thiện hoặc xác nhận không cần hoàn thiện là căn cứ cho bước sau. Chỉ chuyển sang thực hiện khi có cả quyết định giao nhiệm vụ và hợp đồng đã ký. Quy tắc chi tiết ở [BR-04C-01–10](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md#quy-tắc-be-04c-đã-chốt).

## Đặc tả tóm tắt các luồng từ quyết định giao nhiệm vụ đến nghiệm thu

### UC-14 — Ghi nhận và tra cứu quyết định đã ban hành (BE-05)

- **Tác nhân và tiền điều kiện:** cán bộ NCKH có quyết định đã ban hành và kết quả xét duyệt, hoàn thiện hợp lệ cho các đề tài được liên kết.
- **Luồng chính:** nhập thông tin, chọn một hoặc nhiều đề tài và lưu tệp private → kiểm tra và chỉnh sửa thông tin nội bộ nếu cần → xác nhận công bố cho từng đề tài. Chủ nhiệm và GVHD chỉ xem, tải các văn bản đã công bố đúng đề tài.
- **Hậu điều kiện:** lần công bố đầu tiên khóa văn bản chung và ngày trên mọi liên kết. Cán bộ có thể tiếp tục công bố cho những đề tài đã liên kết hợp lệ. Sau khi khóa, việc áp dụng sang đề tài mới, sửa, thay thế và xóa nằm ngoài luồng.

### UC-15 — Lưu và tra cứu hợp đồng đã ký (BE-05)

- **Tác nhân và tiền điều kiện:** cán bộ NCKH có hợp đồng đã ký và quyết định hợp lệ của đề tài.
- **Luồng chính:** lưu thông tin, tệp private và liên kết quyết định → chỉnh sửa thông tin nội bộ nếu cần → xác nhận công bố. Chủ nhiệm và GVHD đúng đề tài được xem và tải.
- **Hậu điều kiện:** hợp đồng đã công bố bị khóa. Văn bản đã dùng làm căn cứ xác nhận thực hiện cũng bị khóa nội dung. Thay thế, thu hồi và đính chính văn bản đã công bố nằm ngoài phạm vi từ 17/12/2026.

### UC-16 — Báo cáo tiến độ (BE-06)

- **Tác nhân/tiền điều kiện dự kiến:** student chủ nhiệm và school_staff; đợt báo cáo đã xác định.
- **Luồng chính dự kiến:** chủ nhiệm nộp báo cáo → cán bộ nhận/tra cứu và tổng hợp tình trạng cơ bản.
- **Ngoại lệ/hậu điều kiện:** sai chủ nhiệm/đợt hoặc file lỗi thì từ chối; lịch, mẫu và quyền giảng viên xem `[CXN]`. Không quản lý chi phí.

### UC-17 — Đề nghị gia hạn (BE-07)

- **Tác nhân/tiền điều kiện dự kiến:** student chủ nhiệm; school_staff có căn cứ xử lý.
- **Luồng chính dự kiến:** sinh viên gửi đơn/minh chứng → cán bộ ghi nhận kết quả xử lý và hạn mới khi văn bản cho phép.
- **Ngoại lệ/hậu điều kiện:** không tự phê duyệt; điều kiện, số lần, ngoại lệ và thẩm quyền `[CXN]`.

### UC-18 — Hồ sơ và kết quả nghiệm thu (BE-08)

- **Tác nhân và tiền điều kiện:** chủ nhiệm nộp báo cáo và sản phẩm, GVHD xác nhận chuyên môn, cán bộ tiếp nhận hồ sơ và có nguồn kết quả Hội đồng.
- **Luồng chính:** ghi nhận căn cứ Hội đồng và lịch → ghi kết luận chính thức vào bản nội bộ → kiểm tra và chỉnh sửa trước công bố nếu cần → xác nhận công bố và khóa kết quả của lượt.
- **Hậu điều kiện:** Đạt chuyển sang tiếp nhận hoàn thiện sau nghiệm thu. Không đạt cần văn bản thẩm quyền để mở lượt nghiệm thu lại hoặc đóng. Lượt nghiệm thu lại có kết quả riêng và giữ nguyên kết quả công bố của lượt cũ. Sai sót sau công bố được xử lý ngoài hệ thống.

## Lược đồ Use Case cán bộ quản lý NCKH phần 1

Phạm vi xử lý hồ sơ, xét duyệt và hoàn thiện kể từ ngày 17/12/2026. Việc chỉnh sửa trước công bố nằm trong luồng ghi nhận của UC-06.

```mermaid
flowchart LR
    Staff["Cán bộ quản lý NCKH"]
    subgraph P1["Hồ sơ, xét duyệt và hoàn thiện"]
        Find(["Tìm và lọc hồ sơ"])
        Receive(["Tiếp nhận hoặc yêu cầu bổ sung"])
        Schedule(["Quản lý lịch thẩm định"])
        Result(["Ghi nhận kết quả xét duyệt"])
        Publish(["Xác nhận và công bố kết quả xét duyệt"])
        Minutes(["Ghi nhận biên bản xét duyệt"])
        Complete(["Quản lý yêu cầu và hồ sơ hoàn thiện"])
    end
    Staff --- Find & Receive & Schedule & Result & Publish & Minutes & Complete
```

## Lược đồ Use Case cán bộ quản lý NCKH phần 2

Phạm vi từ giao nhiệm vụ đến kết thúc đề tài. Việc chỉnh sửa trước công bố nằm trong luồng ghi nhận của UC-18.

```mermaid
flowchart LR
    Staff["Cán bộ quản lý NCKH"]
    subgraph P2["Thực hiện, nghiệm thu và kết thúc"]
        Assign(["Quản lý quyết định và hợp đồng"])
        Progress(["Theo dõi tiến độ"])
        Extend(["Ghi nhận xử lý đề nghị gia hạn"])
        Intake(["Tiếp nhận hồ sơ và lập lịch nghiệm thu"])
        Result(["Ghi nhận kết quả nghiệm thu"])
        Publish(["Xác nhận và công bố kết quả nghiệm thu"])
        Complete(["Xử lý hoàn thiện, nghiệm thu lại hoặc đóng đề tài"])
    end
    Staff --- Assign & Progress & Extend & Intake & Result & Publish & Complete
```

Xem [SRS v0.3](AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md) để đối chiếu từng FR. Mọi UC mới cần thiết kế và duyệt module riêng trước khi triển khai.
