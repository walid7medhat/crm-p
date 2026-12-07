<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Company-wide settings for the agents' public QR card page (/card/{token}).
 *
 * One row per brand_key. Not BrandOwned on purpose: the public page is opened
 * from any host by an anonymous visitor, so it must read the settings of the
 * CARD OWNER's company explicitly (forBrand), not the request host's.
 */
class QrCardSetting extends Model
{
    public const STYLE_ICONS = 'icons';

    public const STYLE_CARDS = 'cards';

    /** Platforms the admin can pick; the public page and the CRM preview have an icon for each. */
    public const PLATFORMS = [
        'whatsapp', 'instagram', 'facebook', 'tiktok', 'youtube',
        'linkedin', 'x', 'snapchat', 'telegram', 'website',
    ];

    public const MAX_LINKS = 30;

    protected $guarded = [];

    protected $casts = [
        'is_enabled' => 'boolean',
        'show_mobile' => 'boolean',
        'show_whatsapp' => 'boolean',
        'show_email' => 'boolean',
        'show_branch' => 'boolean',
        'show_save_contact' => 'boolean',
        'show_social_links' => 'boolean',
        'show_company_link' => 'boolean',
        'links' => 'array',
    ];

    /** The settings row of a company; an unsaved row with defaults when none exists yet. */
    public static function forBrand(string $brandKey): self
    {
        return static::query()->where('brand_key', $brandKey)->first()
            ?? new static([
                'brand_key' => $brandKey,
                'is_enabled' => false,
                'link_style' => self::STYLE_ICONS,
                'show_mobile' => true,
                'show_whatsapp' => true,
                'show_email' => true,
                'show_branch' => true,
                'show_save_contact' => true,
                'show_social_links' => true,
                'show_company_link' => true,
                'company_email' => null,
                'links' => [],
            ]);
    }

    /** Links switched on, in the admin's order. */
    public function visibleLinks(): array
    {
        return array_values(array_filter(
            (array) ($this->links ?? []),
            fn ($l) => ! empty($l['enabled']) && ! empty($l['url'])
        ));
    }

    public function toFrontendArray(): array
    {
        return [
            'brand_key' => $this->brand_key,
            'is_enabled' => (bool) $this->is_enabled,
            'link_style' => $this->link_style ?: self::STYLE_ICONS,
            'show_mobile' => (bool) $this->show_mobile,
            'show_whatsapp' => (bool) $this->show_whatsapp,
            'show_email' => (bool) $this->show_email,
            'show_branch' => (bool) $this->show_branch,
            'show_save_contact' => (bool) $this->show_save_contact,
            'show_social_links' => (bool) ($this->show_social_links ?? true),
            'show_company_link' => (bool) ($this->show_company_link ?? true),
            'company_email' => $this->company_email,
            'links' => array_values((array) ($this->links ?? [])),
            'updated_at' => optional($this->updated_at)->toIso8601String(),
        ];
    }
}
