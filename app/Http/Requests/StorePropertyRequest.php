<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePropertyRequest extends FormRequest
{
    public function authorize()
    {
        // Only authenticated owners allowed — prefer the Request helper for static analysis
        $user = $this->user();
        return $user && $user->role === 'owner';
    }

    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'location' => 'required|string|max:255',
            'type' => 'required|in:single,shared,apartment,short_stay',
            'stay_type' => 'required|in:monthly,daily',
            'availability' => 'sometimes|boolean',
        ];
    }
}