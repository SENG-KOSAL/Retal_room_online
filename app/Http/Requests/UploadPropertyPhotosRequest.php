<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadPropertyPhotosRequest extends FormRequest
{
    public function authorize()
    {
        $user = $this->user();
        return $user && $user->role === 'owner';
    }

    public function rules()
    {
        return [
            'photos' => 'required|array',
            'photos.*' => 'required|image|max:5120', // max 5MB per image
        ];
    }
}