# NCKH — Bộ tài liệu thiết kế V2 dành cho Codex

Ngày đóng gói: 09/12/2026. Baseline thiết kế: 01/12/2026. Đây là tài liệu tham chiếu thiết kế đích, KHÔNG phải schema MySQL đang vận hành, migration hay backup. Giữ 36 bảng nghiệp vụ; 8 bảng kỹ thuật Laravel (nếu tồn tại) không tính vào phạm vi ERD. Không triển khai DFD.

## Đọc theo thứ tự

1. Đọc AGENTS.md, SRS, Use Case, BR, ma trận quyền, kế hoạch sáu giai đoạn và checkpoint hiện hành trong repository. Không thay thế tài liệu đã được đồng bộ tại cbd8a12 hoặc commit mới hơn bằng tài liệu cũ trong gói này.
2. Đọc `V2_CHANGELOG_AND_RULES.md`: quyết định đã chốt sau baseline, các sai khác đã báo cáo, các điểm còn cần xác minh. Quyết định mới được người dùng xác nhận có ưu tiên hơn đề xuất cũ. Nếu có mâu thuẫn chưa được giải quyết, báo cáo thay vì tự chọn.
3. Đọc `reference/AN-04_TU_DIEN_DU_LIEU_NCKH_36_BANG.md`: 398 cột V2 gốc cùng phương án BS (bổ sung đề xuất), ĐK (có điều kiện). Giữ nguyên bản gốc, không coi BS/ĐK là cột đã duyệt hoặc đã triển khai. Một số nội dung nghiệp vụ trong bản ngày 01/12 đã được thay thế theo bước 2 (đặc biệt BR-XN-03).
4. Dùng `V2_SCHEMA_INDEX.json` để tra cứu nhanh cấu trúc gốc, PK, UNIQUE, index, quan hệ và bản số. Tệp này trích từ SQL và PDM, không phải kết quả introspection MySQL. Dùng bản gốc trong `reference/` khi cần xác minh.

## Tệp nguồn (giữ nguyên byte và tên)

| Tệp | Công dụng |
|---|---|
| `reference/VatLy_NCKH_V2(1).pdm` | PDM đã hiệu chỉnh 7 bản số 0..1; nguồn chính cho bảng, cột, khóa và quan hệ vật lý của baseline. |
| `reference/Logic_NCKH_V2(1).ldm` | LDM cùng bộ thiết kế; nguồn tham chiếu logic. |
| `reference/ERD_NCKH_V2(4).cdm` | CDM sau khi hiệu chỉnh định danh; dùng cho ERD báo cáo. |
| `reference/NCKH_ERD_PowerDesigner_16_7_5.sql` | DDL đầu vào reverse engineering MySQL 5.0 profile, mô tả đích MySQL 8.x. Không phải SQL xuất lại từ PDM sau hiệu chỉnh, không chạy trực tiếp. |
| `reference/AN-04_TU_DIEN_DU_LIEU_NCKH_36_BANG.md` | Từ điển V2 ngày 01/12/2026, gồm baseline và đề xuất. |

Tên hậu tố `(1)` và `(4)` là tên bản sao đã có trong cuộc trao đổi; không đổi tên hoặc sửa nội dung mô hình PowerDesigner gốc. Không dùng bản `VatLy_NCKH_V2.pdm` cũ chưa hiệu chỉnh bản số. Số lượng kiểm tra trực tiếp XML: PDM 36 bảng, 398 cột, 36 PK + 38 UNIQUE, 104 index thường, 95 reference (88 có cardinality 0..*, 7 có cardinality 0..1); LDM 36 thực thể, 398 thuộc tính, 74 identifier, 95 relationship; CDM 36 thực thể, 303 thuộc tính, 50 identifier, 95 relationship. Các con số này không chứng minh mô hình đã đáp ứng mọi nghiệp vụ.

Kiểm tra tĩnh SQL đối với PDM: tên/thứ tự cột của 36 bảng, kiểu dữ liệu kể cả UNSIGNED, nullable, tự tăng của 398 cột, tập cột PK/UNIQUE/index, tên và cặp cột của 95 FK đều khớp. SQL không khai báo DEFAULT tường minh ở các cột; không suy ra giá trị mặc định thực tế của MySQL từ đó. Không chạy SQL, không mở bằng PowerDesigner trong lượt đóng gói. Bản số lấy từ PDM đã chỉnh sửa, không suy ra từ riêng tên FK. `SHA256SUMS.txt` dùng kiểm tra toàn vẹn nội dung gói.

## Cách tích hợp

Đề xuất đặt cả thư mục `NCKH_DESIGN_V2` trong thư mục tài liệu thiết kế đang dùng của repository (nếu chưa có vị trí phù hợp, dùng `docs/design-v2/`). Codex phải kiểm tra cấu trúc hiện hành trước khi chốt đường dẫn. Cập nhật chỉ mục và AGENTS.md bằng liên kết đến README này, không tạo một AGENTS.md thay thế hoặc một SRS song song. Giữ tài liệu DFD cũ ở trạng thái tham khảo, không phải điều kiện nghiệm thu. Không tự đưa thư mục setup/references/ và README_CODEX_CAP_NHAT_2026-11-10.md vào Git.

## An toàn

- Không import/chạy DDL V2 vào `nckh_management`. Không tạo toàn bộ 36 bảng một lượt. Schema thật chỉ được cập nhật bằng migration Laravel mới đã kiểm tra, sao lưu và được phê duyệt riêng.
- Đối chiếu theo ba lớp: baseline V2 / migration đã commit / schema MySQL thật. Kiểm tra read-only trước; không ép schema thật khớp từng tên hoặc kiểu V2 nếu chưa có quyết định chuyển đổi.
- Không sửa migration đã chạy; không migrate:fresh, refresh, rollback, db:wipe trên dữ liệu thật. Không seed, factory/demo hoặc kiểm thử trên database/storage thật. Kiểm thử biệt lập và xác minh cấu hình nạp thực tế.
- Gói không chứa dữ liệu thực tế, thông tin đăng nhập hoặc bản sao lưu. Không tự commit/push; tuân thủ quy trình review và chỉ stage file đã duyệt.
