<?php

namespace App\Enums;

enum ReviewResultAttachmentType: string
{
    case EvaluationSheet = 'bm8';
    case CommentSheet = 'bm9';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::EvaluationSheet => 'BM8 · Phiếu đánh giá',
            self::CommentSheet => 'BM9 · Phiếu nhận xét',
            self::Other => 'Tài liệu căn cứ khác',
        };
    }
}
