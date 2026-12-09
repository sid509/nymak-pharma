<?php

namespace App\Models;

use App\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'slug', 'role', 'photo', 'bio', 'is_leadership', 'sort_order',
        'meta_title', 'meta_description', 'i18n', 'social_facebook', 'social_x', 'social_instagram', 'social_linkedin', 'social_youtube'];

    protected $translatable = ['role', 'bio', 'meta_title', 'meta_description'];

    protected $casts = ['is_leadership' => 'boolean', 'i18n' => 'array'];

    /** Member-specific social profile URLs, keyed by network. */
    public function socialLinks(): array
    {
        return array_filter([
            'facebook' => $this->social_facebook,
            'x' => $this->social_x,
            'instagram' => $this->social_instagram,
            'linkedin' => $this->social_linkedin,
            'youtube' => $this->social_youtube,
        ]);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim(preg_replace('/^(Mr\.|Ms\.|Dr\.)\s+/i', '', $this->name))))
            ->filter()->map(fn ($w) => $w[0])->take(2)->implode('');
    }
}
