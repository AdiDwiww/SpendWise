<?php

namespace App\Http\Requests\Group;

use App\Enums\DurationType;
use App\Enums\GroupType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,bmp', 'max:5120'],
            'remove_photo' => ['nullable', 'boolean'],
            'type' => ['required', Rule::enum(GroupType::class)],
            'duration_type' => ['required', Rule::enum(DurationType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'privacy' => ['required', Rule::in(['private', 'invite_only'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.uploaded' => 'Foto grup gagal diunggah karena ukuran file melebihi batas server PHP (maksimal 2MB). Silakan pilih file yang lebih kecil.',
            'photo.image' => 'File foto grup harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto grup harus JPG, JPEG, PNG, WEBP, GIF, atau BMP.',
            'photo.max' => 'Ukuran foto grup maksimal 5MB.',
        ];
    }
}
