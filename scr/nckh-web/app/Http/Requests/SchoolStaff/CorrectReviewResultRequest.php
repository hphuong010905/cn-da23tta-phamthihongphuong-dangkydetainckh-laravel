<?php

namespace App\Http\Requests\SchoolStaff;

class CorrectReviewResultRequest extends StoreReviewResultRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['expected_version'] = ['required', 'integer', 'min:1'];
        $rules['correction_reason'] = ['required', 'string', 'max:5000'];

        return $rules;
    }
}
