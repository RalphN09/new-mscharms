<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The thin dark strip above the storefront header, edited on /admin/site-message.
 *
 * @phpstan-type Bar array{enabled: bool, text: ?string, link_label: ?string, link_url: ?string}
 */
class AnnouncementBar
{
    public const SETTING_KEY = 'announcement_bar';

    /**
     * @var Bar
     */
    public const DEFAULTS = [
        'enabled' => true,
        'text' => 'Cash on delivery anywhere in Lebanon',
        'link_label' => null,
        'link_url' => null,
    ];

    /**
     * @return Bar
     */
    public function all(): array
    {
        $json = Setting::valueOf(self::SETTING_KEY);
        $saved = $json ? (array) json_decode($json, true) : [];

        return array_replace(self::DEFAULTS, array_intersect_key($saved, self::DEFAULTS));
    }

    /**
     * The bar to show, or null when it is switched off or empty.
     *
     * @return Bar|null
     */
    public function current(): ?array
    {
        $bar = $this->all();

        return $bar['enabled'] && filled($bar['text']) ? $bar : null;
    }

    /**
     * @param  Bar  $bar
     */
    public function update(array $bar): void
    {
        Setting::put(self::SETTING_KEY, json_encode(array_intersect_key($bar, self::DEFAULTS), JSON_THROW_ON_ERROR));
    }
}
