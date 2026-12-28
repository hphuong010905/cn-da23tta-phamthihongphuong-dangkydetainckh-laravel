# Chỉ mục tài liệu phân tích NCKH sinh viên

**Cập nhật ngày 28/12/2026.** Bộ tài liệu v0.2/v0.3 ghi yêu cầu, quyết định của chủ dự án và các phần còn phải xác minh với nhà trường hoặc giảng viên hướng dẫn. Đối chiếu chức năng đã triển khai ở [mô tả chức năng và kiểm thử](../../progress-report/TINH_NANG_HE_THONG_NCKH_PHUC_VU_VIET_BAO_CAO.md).

## Thứ tự đọc

1. [Mô tả bài toán v0.2](MO_TA_BAI_TOAN_v0.2.md): mục tiêu, ranh giới chuyên môn và phần loại trừ.
2. [SRS AN-02 v0.3](AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md): yêu cầu, nguồn, mức triển khai và truy vết.
3. [Use Case AN-03 v0.2](AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md): tác nhân và luồng sử dụng.
4. [Ma trận phân quyền v0.2](03_MA_TRAN_PHAN_QUYEN_v0.2.md): quyền hiện có và quyền dự kiến.
5. [Quyết định và dữ liệu chưa chốt v0.2](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md): căn cứ và câu hỏi cần duyệt trước khi mã hóa.
6. [Kế hoạch triển khai theo giai đoạn](../../progress-report/KE_HOACH_TRIEN_KHAI_THEO_GIAI_DOAN.md) và [checklist nghiệm thu BE-04C](../../progress-report/2026-12-05-be-04c-uat.md): tiến độ, tình trạng migration, đối chiếu schema và việc cần làm trước nghiệm thu.
7. Khi thiết kế dữ liệu, đọc [README bộ V2](../design/NCKH_DESIGN_V2/README.md), sau đó đọc [nhật ký quyết định 09/12/2026](../design/NCKH_DESIGN_V2/V2_CHANGELOG_AND_RULES.md) trước từ điển gốc. Xem [bảng đối chiếu 36 bảng](../design/DOI_CHIEU_SCHEMA_NCKH_V2_2026-12-09.md) để phân biệt baseline, migration và MySQL đang chạy.

Kế hoạch `KE_HOACH_HOAN_THIEN_2026-11-10.md` là nguồn tham khảo **chỉ có trên máy hiện tại**, chưa được Git theo dõi. Các mốc trong đó là đề xuất, không phải xác nhận hoàn tất.

Đọc cùng [AGENTS.md](../../AGENTS.md) khi triển khai. Kiểm tra source, migration và test thực tế trước khi kết luận một chức năng đã hoàn tất.

## Tình trạng tài liệu

| Nhóm | Tài liệu | Cách sử dụng |
|---|---|---|
| Hiện hành để lập kế hoạch | Năm tài liệu v0.2/v0.3 được liên kết ở trên và chỉ mục này | Là bộ tài liệu hợp nhất; các mục `[CXN]` vẫn cần xác minh. |
| Nguồn đối chiếu, giữ nguyên | `MO_TA_BAI_TOAN.md`, `AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.2.md`, `AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.1.md`, `03_MA_TRAN_PHAN_QUYEN.md`, `05_QUYET_DINH_DU_LIEU_CHUA_CHOT.md` | Có trên máy, **chưa được Git theo dõi**; chỉ dùng truy vết, không khẳng định hiện trạng source hoặc phạm vi mới. |
| Phụ lục đề xuất ngày 10/11 | `AN-02_PHU_LUC_SRS_PHAM_VI_v0.1.md`, `AN-03_PHU_LUC_USE_CASE_v0.1.md` | Có trên máy, **chưa được Git theo dõi**; nghiệp vụ BE-04C–BE-08 chưa được xác nhận đầy đủ. |
| Kế hoạch đề xuất | `KE_HOACH_HOAN_THIEN_2026-11-10.md` | Có trên máy, **chưa được Git theo dõi**; mốc thời gian và baseline cần kiểm tra lại trước khi đưa vào Git. |
| Tham khảo lịch sử | `AN-03.3_DFD_MUC_NGU_CANH_VA_MUC_0_v0.1.md` | Có trên máy, **chưa được Git theo dõi**. DFD mô tả MVP cũ, nằm ngoài phạm vi thiết kế chính thức. Nghiệm thu và chuyển giai đoạn không yêu cầu DFD. |
| Cần cập nhật sau | Sơ đồ quy trình được duyệt | Theo phạm vi đã thống nhất. |
| Thiết kế dữ liệu V2 | [36 bảng nghiệp vụ, PDM/LDM/CDM, DDL thiết kế, từ điển và JSON](../design/NCKH_DESIGN_V2/README.md) | Giữ baseline 01/12 và nhật ký 09/12. Các thuộc tính BS/ĐK cần được phê duyệt riêng. |
| Lịch sử | `archive/` | Có trên máy, **chưa được Git theo dõi**; không thay thế bản hiện hành. |

Các tên file ghi bằng mã ở bảng trên không phải liên kết tới tài liệu có trong bản Git hiện tại. Không tự thêm các nguồn nội bộ vào commit chỉ vì được dẫn tên tại đây.

## Đối chiếu module và mã

| Mã cũ trong PROMPTS_CODEX_NCKH.md | Mã hiện dùng | Nội dung |
|---|---|---|
| BE-01 | BE-01 | Xác thực, vai trò, xác minh email, duyệt tài khoản giảng viên. |
| BE-02/BE-03 cũ | BE-02 | Sinh viên gửi đề tài và tệp; BE-03A/03B thực tế là cấp cán bộ và tiếp nhận/bổ sung. |
| BE-04 cũ | BE-03B/BE-04A | Tiếp nhận, bổ sung và lịch thẩm định. |
| BE-05 cũ | BE-04B | Ghi nhận/công bố kết quả hội đồng. BE-05 **mới** là lưu văn bản quyết định/hợp đồng đã có. |
| BE-06 cũ | NT-01, BR-XN-18, UC-10 và FR-16 | Thông báo, biểu mẫu, tra cứu đề tài hướng dẫn và thống kê theo vai trò đã có mã nguồn. Migration phân loại sản phẩm trong FR-16 đã áp dụng trên MySQL vận hành ở batch 19. BE-06 **mới** là báo cáo tiến độ. |
| BE-07 cũ | QA/UI theo kế hoạch | BE-07 **mới** là yêu cầu gia hạn; BE-08 mới là nghiệm thu. |

FR-01–FR-16 và UC-01–UC-12 giữ mã và mục tiêu từ bản cũ. Mã `FR-ADD-*`/`UC-ADD-*` được đối chiếu trong SRS/Use Case mới; các mục trùng được nhập vào FR/UC cũ, không tạo hai yêu cầu cho cùng mục tiêu.

## Quy tắc xử lý mâu thuẫn

- Phân biệt **quy định/biểu mẫu đã xác minh** `[QC]`, **khảo sát hoặc xác nhận từ người dùng** `[KS]`, **quyết định thiết kế** `[TK]` và **chưa xác minh** `[CXN]`. Một biểu mẫu tham khảo không tự thành quy định bắt buộc.
- Source và test xác định mức **đã triển khai**; tài liệu mới xác định phạm vi **đề xuất**. Khi hai nguồn mâu thuẫn về thẩm quyền, dữ liệu nhạy cảm hoặc workflow, ghi vào danh sách chưa chốt và xin duyệt theo từng module.
- Kết quả hội đồng `passed` không phải quyết định phê duyệt/giao nhiệm vụ. BE-05 chỉ lưu văn bản đã ban hành/ký; không quản lý tài chính.
- Quyền tải quyết định và hợp đồng của chủ nhiệm và GVHD đúng đề tài đã được xác nhận theo điều kiện công bố ngày 09/12/2026. Dùng quyết định mới này khi gặp dòng BE-05 còn mở trong SRS, Use Case, ma trận hoặc tài liệu quyết định trước đó. [Quyết định và các điểm BE-05 còn mở](../design/DOI_CHIEU_SCHEMA_NCKH_V2_2026-12-09.md#chuẩn-bị-be-05)
- Các tài liệu cũ và phụ lục được giữ để truy vết. Những mục yêu cầu DFD trong tài liệu lịch sử, kể cả kế hoạch ngày 10/11, đã hết hiệu lực. Không suy diễn rằng phạm vi BE-04C–BE-08 đã được GVHD chấp thuận.
