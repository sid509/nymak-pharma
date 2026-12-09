<?php

namespace App\Http\Requests\Admin;

use App\Support\ImageUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamMemberRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_leadership' => $this->boolean('is_leadership'),
            'slug' => Str::slug((string) $this->slug
                ?: preg_replace('/^(Mr\.|Ms\.|Dr\.)\s+/i', '', (string) $this->name)),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140',
                Rule::unique('team_members', 'slug')->ignore($this->route('team_member'))],
            'role' => ['required', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.ImageUpload::MAX_UPLOAD_KB],
            'bio' => ['nullable', 'string', 'max:10000'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_x' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_linkedin' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
            'is_leadership' => ['boolean'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['integer', 'min:0', 'max:65535'],
            // French/Spanish translations - merged into the model's i18n JSON column.
            'i18n' => ['sometimes', 'array'],
            'i18n.*' => ['array'],
            'i18n.*.*' => ['nullable', 'string', 'max:100000'],
        ];
    }
}
