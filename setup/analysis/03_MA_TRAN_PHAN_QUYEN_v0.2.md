# Ma trận phân quyền v0.2

**Ngày:** 10/11/2026 · **Phạm vi:** Quyền Web theo source hiện tại và dự kiến của BE-04C–BE-08. Bảng này không tự cấp quyền mới. `C` = có source cho luồng nêu; `D` = dự kiến, chưa triển khai/chưa duyệt chi tiết; `—` = không cấp trong phạm vi này; `?` = cần xác minh. Mọi `C` vẫn phải kiểm tra `auth`, `verified`, role và quyền trên bản ghi tại server.

| Tài nguyên/thao tác | student | lecturer | school_staff | admin | Điều kiện, trạng thái |
|---|---|---|---|---|---|
| Đăng ký Web | C: student | C: lecturer | — | — | Role do server quyết định; lecturer chờ admin xác nhận sau verify. |
| Đăng nhập/khu vực role | C | C khi approved | C | C | Email đã xác minh; staff/admin cấp nội bộ. |
| Xem danh sách/chi tiết hồ sơ | C: chủ nhiệm | D: đề tài mình hướng dẫn | C: tập hồ sơ chung | — | Source `ProjectPolicy` cho student chủ nhiệm và staff; giảng viên chưa có màn hình tra cứu. Không chia staff theo khoa. |
| Tạo/gửi hồ sơ, nhóm, tệp đầu | C: chủ nhiệm | — | — | — | Không lưu nháp; lecturer hướng dẫn phải verified+approved. |
| Tải thuyết minh | C: chủ nhiệm | ?: nếu UC-10 được duyệt | C: phục vụ xử lý | — | Private disk; controller/policy phải kiểm tra hồ sơ và tệp thuộc hồ sơ. |
| Tiếp nhận/yêu cầu bổ sung trước tiếp nhận | — | — | C | — | BE-03B, có trạng thái/điều kiện riêng. |
| Gửi bản bổ sung trước tiếp nhận | C: chủ nhiệm khi có yêu cầu | — | — | — | Không ghi đè phiên bản cũ. |
| Lập/đổi/hủy lịch thẩm định | — | — | C | — | BE-04A; version chống thao tác đồng thời, lịch sử giữ nguyên. |
| Xem lịch thẩm định được phép | C: chủ nhiệm | — | C | — | Lịch đang hiệu lực/lịch hủy được trình bày theo dữ liệu hiện có. |
| Ghi nhận kết quả hội đồng | — | — | C | — | BE-04B, có tham chiếu nguồn; ghi nội bộ **khác** công bố. |
| Công bố kết quả hội đồng | — | — | C | — | BE-04B, thao tác riêng; không tự đổi `projects.status` hay tạo quyết định. |
| Xem kết quả hội đồng | C: chủ nhiệm sau công bố | — | C | — | Kết quả chưa công bố không lộ cho sinh viên. |
| Xem/đánh dấu thông báo | C: của mình | C: của mình | C: của mình | C: của mình | NT-01; không mở thông báo hoặc đích của tài khoản khác. |
| Duyệt tài khoản giảng viên | — | — | — | C | Chỉ lecturer đã verify đang chờ, lưu admin thực hiện. |
| Cấp tài khoản cán bộ nội bộ | — | — | — | C | BE-03A; không đồng nghĩa admin có quyền duyệt nghiệp vụ. |
| Lưu/xem biên bản xét duyệt | ?: xem/tải chưa chốt | ? | D: lưu/tra cứu | — | BE-04C chưa triển khai; quyền sinh viên/giảng viên xem biên bản cần xác minh, không tự cấp hoặc phủ nhận. |
| Yêu cầu hoàn thiện sau hội đồng | — | — | D | — | BE-04C; tách khỏi BE-03B. |
| Gửi thuyết minh hoàn thiện | D: chủ nhiệm khi có yêu cầu | — | D: xác nhận đã kiểm tra | — | BE-04C; bản cũ vẫn lưu, không tự được giao nhiệm vụ. |
| Ghi nhận/sửa metadata và tệp quyết định đã ban hành | — | — | D | — | BE-05; không soạn, duyệt, ban hành hay ký. |
| Xem/tải quyết định | D: chủ nhiệm nếu công bố | ?: cần duyệt | D | — | Tệp private; quyết định được phép công bố cần căn cứ và quyền riêng. |
| Ghi nhận/sửa metadata và tệp hợp đồng đã ký | — | — | D | — | BE-05; không ký kết trực tuyến hoặc quản lý tài chính. |
| Xem/tải hợp đồng nguyên bản | ?: mặc định **không** | ?: mặc định **không** | D: nội bộ | — | Có thể chứa thông tin cá nhân/tài chính; chỉ mở quyền khi duyệt cụ thể. |
| Nộp/xem báo cáo tiến độ | D: chủ nhiệm | ?: cần duyệt | D: nhận/tra cứu | — | BE-06, đợt và mẫu chưa chốt. |
| Gửi/xử lý đề nghị gia hạn | D: chủ nhiệm gửi | — | D: ghi nhận xử lý | — | BE-07; staff không tự có thẩm quyền phê duyệt. |
| Nộp báo cáo tổng kết/sản phẩm | D: chủ nhiệm | ?: cần duyệt | D: nhận/tra cứu | — | BE-08, điều kiện nộp cần xác minh. |
| Ghi nhận lịch/biên bản/kết quả nghiệm thu | — | — | D | — | BE-08; lấy từ nguồn có thẩm quyền, không tự chấm điểm. |
| Quản lý/tải biểu mẫu tham khảo | D: tải | — | D: quản lý | — | FR-13 chưa có source; mẫu chính thức và quyền cần xác minh. |
| Thống kê hồ sơ | — | — | D | — | FR-16 chưa có source; định nghĩa chỉ số/kỳ cần chốt. |

## Quy tắc bất biến

1. Quan hệ **chủ nhiệm** quyết định quyền sinh viên đối với hồ sơ hiện có; quan hệ **giảng viên hướng dẫn** chỉ mở quyền xem khi UC-10 được triển khai, không cho sửa/duyệt. `school_staff` hợp lệ truy cập tập hồ sơ chung; không thêm giới hạn khoa nếu chưa có thiết kế/duyệt mới.
2. Quyền **xem**, **ghi nhận**, **sửa**, **công bố** và **tải tệp** là các quyền khác nhau. File private không có URL public; route tải phải xác thực quyền và quan hệ tài nguyên, bao gồm document thuộc project.
3. Admin quản lý tài khoản. `passed` là kết quả hội đồng, **không** là quyết định chính thức. Admin hoặc staff không tự nhận quyền của hội đồng/Hiệu trưởng.
4. Hợp đồng mặc định nội bộ; quyền sinh viên xem bản nguyên gốc cần xác nhận riêng trước khi triển khai. Các ô `D`/`?` không được dùng trực tiếp làm Policy khi chưa chốt module.

Đối chiếu [SRS v0.3](AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md) và [quyết định chưa chốt](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md).
