<?php

namespace App\Http\Requests\SchoolStaff;

class CancelReviewScheduleRequest extends StoreReviewScheduleRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'scheduled_at' => ['prohibited'],
            'location' => ['prohibited'],
            'note' => ['required', 'string', 'max:5000'],
        ]);
    }
}
