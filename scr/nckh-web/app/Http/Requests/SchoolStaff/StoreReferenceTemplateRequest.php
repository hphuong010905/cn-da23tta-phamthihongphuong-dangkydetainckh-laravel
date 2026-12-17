<?php

namespace App\Http\Requests\SchoolStaff;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;

class StoreReferenceTemplateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('template_code'))) {
            $this->merge(['template_code' => Str::upper(trim($this->input('template_code')))]);
        }
    }

    public function rules(): array
    {
        $updating = $this->isMethod('PATCH');
        $presence = $updating ? ['sometimes', 'required'] : ['required'];

        return [
            'template_code' => [...$presence, 'string', 'max:50', 'regex:/\A[A-Z0-9_-]+\z/'],
            'template_name' => [...$presence, 'string', 'max:255'],
            'category' => [...$presence, 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:3000'],
            'file' => [$updating ? 'nullable' : 'required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'string' => ':Attribute phải là văn bản.',
            'max.string' => ':Attribute không được dài quá :max ký tự.',
            'template_code.regex' => 'Mã biểu mẫu chỉ gồm chữ cái không dấu, số, dấu gạch ngang hoặc gạch dưới.',
            'file.file' => 'Vui lòng chọn một tệp biểu mẫu.',
            'file.mimes' => 'Tệp biểu mẫu phải là PDF hoặc DOCX.',
            'file.extensions' => 'Phần mở rộng của tệp phải là .pdf hoặc .docx.',
            'file.max' => 'Tệp biểu mẫu không được vượt quá 10 MiB.',
        ];
    }

    public function attributes(): array
    {
        return ['template_code' => 'mã biểu mẫu', 'template_name' => 'tên biểu mẫu',
            'category' => 'danh mục', 'description' => 'mô tả', 'file' => 'tệp biểu mẫu'];
    }
}
