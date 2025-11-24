<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize()
    {
        // Will check ownership inside controller too
        $user = $this->user();
        return $user && $user->role === 'owner';
    }

    public function rules()
    {
        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'location' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:single,shared,apartment,short_stay',
            'stay_type' => 'sometimes|required|in:monthly,daily',
            'availability' => 'sometimes|boolean',
        ];
    }
}