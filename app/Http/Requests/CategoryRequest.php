<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'parent_id' => ['nullable', 'integer', 'min:1']];
    }

    public function attributes(): array
    {
        return ['name' => 'название', 'parent_id' => 'родительская категория'];
    }
}
