<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PropertySearchRequest extends FormRequest
{
    public function authorize()
    {
        // Public endpoint: everyone can search
        return true;
    }

    public function rules()
    {
        return [
            'q' => 'nullable|string|max:255',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'location' => 'nullable|string|max:255',
            'type' => 'nullable|string', // comma-separated allowed (we parse)
            'stay_type' => 'nullable|in:monthly,daily',
            'facilities' => 'nullable|string', // comma-separated IDs e.g. 1,2,3
            'sort' => 'nullable|in:price_asc,price_desc,newest',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ];
    }
}