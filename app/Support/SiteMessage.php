<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * The admin's pop-up message, shown when the site opens (<x-storefront.site-message>).
 *
 * How often it shows is decided in the browser (resources/js/app.js): once per visitor,
 * once per visit (browser session) or on every page load. `version` goes up whenever the
 * message changes, so an edited message reaches visitors who closed the previous one.
 *
 * @phpstan-type Message array{enabled: bool, title: ?string, message: ?string, image: ?string, button_label: ?string, button_url: ?string, frequency: string, where: string, starts_at: ?string, ends_at: ?string, version: int}
 */
class SiteMessage
{
    public const SETTING_KEY = 'site_message';

    /**
     * @var array<string, array{label: string, hint: string}>
     */
    public const FREQUENCIES = [
        'once' => ['label' => 'Once per visitor', 'hint' => 'Shown once. It shows again only after you edit it.'],
        'session' => ['label' => 'Once per visit', 'hint' => 'Shown again each time the visitor comes back in a new browser session.'],
        'always' => ['label' => 'Every page load', 'hint' => 'Shown on every page they open, even after closing it.'],
    ];

    /**
     * @var array<string, string>
     */
    public const PLACES = [
        'home' => 'Home page only',
        'everywhere' => 'Every page of the shop',
    ];

    /**
     * @var Message
     */
    public const DEFAULTS = [
        'enabled' => false,
        'title' => null,
        'message' => null,
        'image' => null,
        'button_label' => null,
        'button_url' => null,
        'frequency' => 'once',
        'where' => 'home',
        'starts_at' => null,
        'ends_at' => null,
        'version' => 0,
    ];

    /**
     * @return Message
     */
    public function all(): array
    {
        $json = Setting::valueOf(self::SETTING_KEY);
        $saved = $json ? (array) json_decode($json, true) : [];

        return array_replace(self::DEFAULTS, array_intersect_key($saved, self::DEFAULTS));
    }

    /**
     * The message to show on the page with this route name, or null when it is switched off,
     * outside its dates or not meant for this page.
     *
     * @return Message|null
     */
    public function current(?string $routeName): ?array
    {
        $message = $this->all();
        $now = now();

        if (! $message['enabled'] || blank($message['title'])) {
            return null;
        }

        if ($message['starts_at'] !== null && $now->lt(Carbon::parse($message['starts_at']))) {
            return null;
        }

        if ($message['ends_at'] !== null && $now->gte(Carbon::parse($message['ends_at']))) {
            return null;
        }

        if ($message['where'] === 'home' && $routeName !== 'home') {
            return null;
        }

        return $message;
    }

    /**
     * Save the message. When anything changed, the version goes up so it shows again to
     * visitors who closed the previous one.
     *
     * @param  array<string, mixed>  $values  any keys of DEFAULTS except version
     */
    public function update(array $values): void
    {
        $current = $this->all();
        $message = array_replace($current, array_intersect_key($values, self::DEFAULTS), ['version' => $current['version']]);

        if ($message !== $current) {
            $message['version']++;
        }

        Setting::put(self::SETTING_KEY, json_encode($message, JSON_THROW_ON_ERROR));
    }
}
