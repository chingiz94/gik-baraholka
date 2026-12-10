<?php

namespace App\Http\Requests;

use App\Enums\AdvertStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStatusRequest extends FormRequest
{
    public function rules(): array
    {
        $declining = $this->input('status') === AdvertStatus::Declined->value;
        $fromModeration = $this->input('expected_status') === AdvertStatus::Moderation->value;

        return [
            'expected_status' => ['required', Rule::enum(AdvertStatus::class)],
            'status' => ['required', Rule::enum(AdvertStatus::class)],
            'reason' => [
                Rule::requiredIf($declining),
                'nullable', 'string', 'max:3000',
                Rule::when($declining && $fromModeration, 'min:10'),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'статус', 'expected_status' => 'исходный статус', 'reason' => 'причина отклонения'];
    }
}
