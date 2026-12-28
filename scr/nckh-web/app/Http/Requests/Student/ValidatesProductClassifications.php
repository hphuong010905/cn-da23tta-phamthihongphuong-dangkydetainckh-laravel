<?php

namespace App\Http\Requests\Student;

use App\Enums\ResearchProductType;
use App\Models\ProjectDocument;
use Illuminate\Validation\Rule;

trait ValidatesProductClassifications
{
    protected function prepareProductClassifications(): void
    {
        if (! $this->boolean('product_form') || $this->has('product_classifications')) {
            return;
        }

        $types = $this->input('product_types', []);
        $quantities = $this->input('product_quantities', []);
        if (! is_array($types) || ! is_array($quantities)) {
            $this->merge(['product_classifications' => false]);

            return;
        }

        if ($types === []) {
            return;
        }

        $this->merge(['product_classifications' => array_map(
            fn ($type) => ['type' => $type, 'quantity' => is_string($type) ? ($quantities[$type] ?? null) : null],
            $types,
        )]);
    }

    protected function productClassificationRules(bool $required = false): array
    {
        if (! ProjectDocument::supportsProductClassifications()) {
            return ['product_classifications' => ['prohibited']];
        }

        return [
            'product_classifications' => [$required ? 'required' : 'sometimes', 'array', 'list', 'min:1', 'max:8'],
            'product_classifications.*' => ['required', 'array:type,quantity'],
            'product_classifications.*.type' => ['bail', 'required', 'string', Rule::enum(ResearchProductType::class), 'distinct:strict'],
            'product_classifications.*.quantity' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    protected function productClassificationMessages(): array
    {
        return [
            'product_classifications.required' => 'Vui lòng chọn ít nhất một loại sản phẩm dự kiến.',
            'product_classifications.min' => 'Vui lòng chọn ít nhất một loại sản phẩm dự kiến.',
            'product_classifications.prohibited' => 'Phân loại sản phẩm đang chờ cập nhật cơ sở dữ liệu.',
            'product_classifications.*.type.distinct' => 'Mỗi loại sản phẩm chỉ được chọn một lần.',
            'product_classifications.*.quantity.*' => 'Số lượng dự kiến phải là số nguyên dương, tối đa 2.147.483.647.',
            'product_classifications.*' => 'Danh mục sản phẩm được chọn không hợp lệ.',
            'product_classifications.*.*' => 'Loại sản phẩm hoặc số lượng dự kiến không hợp lệ.',
        ];
    }
}
