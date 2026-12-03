<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,bmp', 'max:5120'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.uploaded' => 'Foto gagal diunggah karena ukuran file melebihi batas server PHP (maksimal 2MB). Silakan pilih foto yang lebih kecil atau kompres terlebih dahulu.',
            'avatar.image' => 'File foto profil harus berupa gambar yang valid.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, WEBP, GIF, atau BMP.',
            'avatar.max' => 'Ukuran foto profil maksimal 5MB.',
        ];
    }
}
