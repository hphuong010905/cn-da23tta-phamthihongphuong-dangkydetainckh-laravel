<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\ReviewResultAttachmentType;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreReviewResultAttachmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    public function rules(): array
    {
        return [
            'attachments' => ['required', 'array', 'min:1', 'max:10'],
            'attachments.*' => ['required', 'array:type,file'],
            'attachments.*.type' => ['required', Rule::in(array_column(ReviewResultAttachmentType::cases(), 'value'))],
            'attachments.*.file' => ['required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'],
            'stored_path' => ['prohibited'],
            'uploaded_by_user_id' => ['prohibited'],
            'uploaded_at' => ['prohibited'],
            'project_review_result_id' => ['prohibited'],
            'upload_batch_id' => ['prohibited'],
            'status' => ['prohibited'],
            'deletion_requested_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.required' => 'Vui lòng chọn ít nhất một tệp chứng cứ.',
            'attachments.array' => 'Danh sách tệp chứng cứ không hợp lệ.',
            'attachments.min' => 'Vui lòng chọn ít nhất một tệp chứng cứ.',
            'attachments.max' => 'Mỗi lượt chỉ được tải tối đa 10 tệp.',
            'attachments.*.required' => 'Thông tin tệp chứng cứ không được để trống.',
            'attachments.*.array' => 'Thông tin tệp chứng cứ không hợp lệ.',
            'attachments.*.type.required' => 'Vui lòng chọn loại chứng cứ.',
            'attachments.*.type.in' => 'Loại chứng cứ không hợp lệ.',
            'attachments.*.file.required' => 'Vui lòng chọn tệp chứng cứ.',
            'attachments.*.file.file' => 'Chứng cứ tải lên phải là một tệp hợp lệ.',
            'attachments.*.file.mimes' => 'Tệp chứng cứ phải là PDF hoặc DOCX.',
            'attachments.*.file.extensions' => 'Phần mở rộng tệp phải là PDF hoặc DOCX.',
            'attachments.*.file.max' => 'Mỗi tệp chứng cứ không được quá 10 MiB.',
            'stored_path.prohibited' => 'Không được tự chỉ định đường dẫn lưu tệp.',
            'uploaded_by_user_id.prohibited' => 'Không được tự chỉ định người tải lên.',
            'uploaded_at.prohibited' => 'Không được tự chỉ định thời điểm tải lên.',
            'project_review_result_id.prohibited' => 'Không được tự chỉ định kết quả hội đồng.',
            'upload_batch_id.prohibited' => 'Không được tự chỉ định nhóm tải lên.',
            'status.prohibited' => 'Không được tự chỉ định trạng thái chứng cứ.',
            'deletion_requested_at.prohibited' => 'Không được tự chỉ định trạng thái xóa.',
        ];
    }
}
