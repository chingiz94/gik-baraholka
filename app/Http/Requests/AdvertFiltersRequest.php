<?php

namespace App\Http\Requests;

use App\Enums\AdvertStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvertFiltersRequest extends FormRequest
{
    protected $redirectRoute = 'adverts.index';

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'array', 'max:3'],
            'status.*' => ['required', Rule::enum(AdvertStatus::class)],
            'category' => ['nullable', 'integer', 'min:1', 'max:'.PHP_INT_MAX],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'price_to' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2', Rule::when($this->filled('price_from'), 'gte:price_from')],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('date_from'), 'after_or_equal:date_from')],
            'active' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:created_desc,created_asc,price_desc,price_asc,views_desc,views_asc'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status.*' => 'статус',
            'price_from' => 'цена от',
            'price_to' => 'цена до',
            'date_from' => 'дата от',
            'date_to' => 'дата до',
        ];
    }
}
