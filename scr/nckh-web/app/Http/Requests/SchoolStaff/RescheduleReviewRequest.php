<?php

namespace App\Http\Requests\SchoolStaff;

class RescheduleReviewRequest extends StoreReviewScheduleRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'note' => ['required', 'string', 'max:5000'],
        ]);
    }
}
