<?php

namespace App\Enums;

enum ResearchProductType: string
{
    case DomesticArticle = 'domestic_article';
    case InternationalArticle = 'international_article';
    case OtherScientific = 'other_scientific';
    case Prototype = 'prototype';
    case Software = 'software';
    case TechnologyProcess = 'technology_process';
    case Design = 'design';
    case OtherApplied = 'other_applied';

    public function group(): string
    {
        return match ($this) {
            self::DomesticArticle, self::InternationalArticle, self::OtherScientific => 'Sản phẩm khoa học',
            default => 'Sản phẩm ứng dụng',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::DomesticArticle => 'Bài báo khoa học trong nước',
            self::InternationalArticle => 'Bài báo khoa học quốc tế',
            self::OtherScientific => 'Sản phẩm khoa học khác',
            self::Prototype => 'Nguyên mẫu (Prototype)',
            self::Software => 'Chương trình máy tính',
            self::TechnologyProcess => 'Quy trình công nghệ',
            self::Design => 'Sơ đồ, bản thiết kế',
            self::OtherApplied => 'Sản phẩm ứng dụng khác',
        };
    }
}
