<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The home page's editable content: every section's pictures, words and buttons, whether
 * it is shown, and the order of the sections after the hero (which always comes first).
 *
 * Stored as one JSON document in the `settings` table and edited on /admin/home. Saved
 * values are laid over DEFAULTS field by field, so a field added later never breaks an
 * older save, and with nothing saved the page looks exactly as designed.
 *
 * @phpstan-type Section array<string, mixed>&array{key: string, visible: bool}
 */
class HomePage
{
    public const SETTING_KEY = 'home_page';

    /**
     * The section that always opens the page.
     */
    public const FIRST_SECTION = 'hero';

    /**
     * Sections and the fields the admin can edit, in their default order.
     * Field types: text, textarea, link (checked by App\Rules\SafeLink), photo.
     *
     * @var array<string, array{label: string, hint: string, fields: array<string, array{type: string, label: string, max?: int, required?: bool, optional?: bool, hint?: string, link_for?: string}>}>
     */
    public const SECTIONS = [
        'hero' => [
            'label' => 'Hero',
            'hint' => 'The large picture and words at the top of the page.',
            'fields' => [
                'photo' => ['type' => 'photo', 'label' => 'Photo', 'hint' => 'A wide photo works best, at least 1920 pixels across.'],
                'mobile_photo' => ['type' => 'photo', 'label' => 'Phone photo (optional)', 'optional' => true, 'hint' => 'A tall photo for phones. Leave empty to use the main photo.'],
                'alt' => ['type' => 'text', 'label' => 'Photo description', 'max' => 150, 'hint' => 'Read aloud to blind shoppers, e.g. “Hands wearing stacked gold rings”.'],
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80, 'required' => true],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 300],
                'primary_label' => ['type' => 'text', 'label' => 'Button text', 'max' => 40],
                'primary_url' => ['type' => 'link', 'label' => 'Button link', 'max' => 300, 'link_for' => 'primary_label'],
                'secondary_label' => ['type' => 'text', 'label' => 'Second link text', 'max' => 40],
                'secondary_url' => ['type' => 'link', 'label' => 'Second link', 'max' => 300, 'link_for' => 'secondary_label'],
            ],
        ],
        'statement' => [
            'label' => 'Brand statement',
            'hint' => 'A short sentence about the house, centred under the hero.',
            'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                'text' => ['type' => 'textarea', 'label' => 'Statement', 'max' => 300, 'required' => true],
                'link_label' => ['type' => 'text', 'label' => 'Link text', 'max' => 40],
                'link_url' => ['type' => 'link', 'label' => 'Link', 'max' => 300, 'link_for' => 'link_label'],
            ],
        ],
        'collections' => [
            'label' => 'Categories',
            'hint' => 'The category tiles. Their pictures and names are edited under Categories.',
            'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80, 'required' => true],
                'link_label' => ['type' => 'text', 'label' => 'Link text', 'max' => 40],
                'link_url' => ['type' => 'link', 'label' => 'Link', 'max' => 300, 'link_for' => 'link_label'],
            ],
        ],
        'editorial' => [
            'label' => 'Wide picture',
            'hint' => 'A full-width picture between sections.',
            'fields' => [
                'photo' => ['type' => 'photo', 'label' => 'Photo', 'hint' => 'A wide photo works best.'],
                'alt' => ['type' => 'text', 'label' => 'Photo description', 'max' => 150],
            ],
        ],
        'new_arrivals' => [
            'label' => 'New arrivals',
            'hint' => 'The eight newest published pieces.',
            'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80, 'required' => true],
                'intro' => ['type' => 'textarea', 'label' => 'Text', 'max' => 200],
                'link_label' => ['type' => 'text', 'label' => 'Link text', 'max' => 40],
                'link_url' => ['type' => 'link', 'label' => 'Link', 'max' => 300, 'link_for' => 'link_label'],
            ],
        ],
        'gifting' => [
            'label' => 'Gifting',
            'hint' => 'A full-width picture with a card on top.',
            'fields' => [
                'photo' => ['type' => 'photo', 'label' => 'Photo', 'hint' => 'A wide photo; the card covers its left side on computers.'],
                'alt' => ['type' => 'text', 'label' => 'Photo description', 'max' => 150],
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80, 'required' => true],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 300],
                'primary_label' => ['type' => 'text', 'label' => 'Button text', 'max' => 40],
                'primary_url' => ['type' => 'link', 'label' => 'Button link', 'max' => 300, 'link_for' => 'primary_label'],
                'secondary_label' => ['type' => 'text', 'label' => 'Second button text', 'max' => 40],
                'secondary_url' => ['type' => 'link', 'label' => 'Second button link', 'max' => 300, 'link_for' => 'secondary_label'],
            ],
        ],
        'newsletter' => [
            'label' => 'Newsletter',
            'hint' => 'The email sign-up at the bottom of the page.',
            'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80, 'required' => true],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 300],
                'button_label' => ['type' => 'text', 'label' => 'Button text', 'max' => 40, 'required' => true],
            ],
        ],
    ];

    /**
     * The page as designed: what shows until the admin saves something.
     *
     * @var array<string, array<string, ?string>>
     */
    public const DEFAULTS = [
        'hero' => [
            'photo' => '1762505464529-1a37df13674f',
            'mobile_photo' => null,
            'alt' => 'Hands wearing stacked diamond rings against dark fur',
            'eyebrow' => 'The Winter Edit',
            'title' => 'Light, held in gold',
            'text' => 'Diamonds set by hand in solid 18k gold. New pieces made to be layered, gifted and worn every day.',
            'primary_label' => 'Discover the collection',
            'primary_url' => '/collections',
            'secondary_label' => 'Shop new arrivals',
            'secondary_url' => '#new-arrivals',
        ],
        'statement' => [
            'eyebrow' => 'The House',
            'text' => 'Jewelry with a quiet confidence: considered proportions, honest materials and a finish you can feel.',
            'link_label' => 'Our story',
            'link_url' => '#',
        ],
        'collections' => [
            'eyebrow' => 'Shop by category',
            'title' => 'Our collections',
            'link_label' => 'View all collections',
            'link_url' => '/collections',
        ],
        'editorial' => [
            'photo' => '1631982690223-8aa4be0a2497',
            'alt' => 'Three gold rings resting in a cream jewelry box',
        ],
        'new_arrivals' => [
            'eyebrow' => 'Just in',
            'title' => 'New arrivals',
            'intro' => 'Fresh from the atelier: pieces to start a stack or finish a look.',
            'link_label' => 'Shop all new in',
            'link_url' => '/new-arrivals',
        ],
        'gifting' => [
            'photo' => '1585960622850-ed33c41d6418',
            'alt' => 'Woman in a white shirt wearing a fine gold necklace',
            'eyebrow' => 'Gifting',
            'title' => 'Gifts they will keep forever',
            'text' => 'Every order arrives in our signature box with a handwritten note. Not sure? Exchanges are free for 60 days.',
            'primary_label' => 'Shop gifts',
            'primary_url' => '/gifts',
            'secondary_label' => 'Gifts under $1,000',
            'secondary_url' => '/gifts?price=under-1000',
        ],
        'newsletter' => [
            'eyebrow' => 'The Letter',
            'title' => 'First access, quietly delivered',
            'text' => 'New collections, private previews and styling notes. One email a month, never more.',
            'button_label' => 'Subscribe',
        ],
    ];

    /**
     * Every section in page order (hero first), shown or not, with its current values.
     *
     * @return list<Section>
     */
    public function all(): array
    {
        $saved = $this->saved();
        $savedSections = (array) ($saved['sections'] ?? []);

        return collect($this->order((array) ($saved['order'] ?? [])))
            ->map(function (string $key) use ($savedSections): array {
                $stored = (array) ($savedSections[$key] ?? []);
                $values = collect(self::DEFAULTS[$key])
                    ->map(fn (?string $default, string $field): ?string => array_key_exists($field, $stored) ? $this->text($stored[$field]) : $default)
                    ->all();

                return ['key' => $key, 'visible' => (bool) ($stored['visible'] ?? true), ...$values];
            })
            ->all();
    }

    /**
     * The sections to show on the storefront, in order.
     *
     * @return list<Section>
     */
    public function sections(): array
    {
        return array_values(array_filter($this->all(), fn (array $section): bool => $section['visible']));
    }

    /**
     * @param  list<string>  $order  section keys after the hero
     * @param  array<string, array<string, mixed>>  $sections  key → field values plus `visible`
     */
    public function update(array $order, array $sections): void
    {
        $content = collect(self::SECTIONS)
            ->mapWithKeys(fn (array $definition, string $key): array => [$key => [
                'visible' => (bool) ($sections[$key]['visible'] ?? true),
                ...collect($definition['fields'])
                    ->mapWithKeys(fn (array $field, string $name): array => [$name => $this->text($sections[$key][$name] ?? null)])
                    ->all(),
            ]])
            ->all();

        Setting::put(self::SETTING_KEY, json_encode([
            'order' => array_values(array_diff($this->order($order), [self::FIRST_SECTION])),
            'sections' => $content,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Back to the page as designed.
     */
    public function reset(): void
    {
        Setting::query()->where('key', self::SETTING_KEY)->delete();
    }

    /**
     * Every photo the page currently uses (to clean up uploads on reset).
     *
     * @return list<string>
     */
    public function photos(): array
    {
        return collect($this->all())
            ->flatMap(fn (array $section): array => collect(self::SECTIONS[$section['key']]['fields'])
                ->filter(fn (array $field): bool => $field['type'] === 'photo')
                ->keys()
                ->map(fn (string $name): ?string => $section[$name])
                ->all())
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The hero, then the requested keys that exist, then any section missing from the list
     * (one added later, or a tampered form) in its default place.
     *
     * @param  array<mixed>  $requested
     * @return list<string>
     */
    private function order(array $requested): array
    {
        $known = array_keys(self::SECTIONS);
        $requested = array_values(array_intersect(array_unique(array_filter($requested, 'is_string')), $known));

        return array_values(array_unique([self::FIRST_SECTION, ...$requested, ...$known]));
    }

    /**
     * @return array<string, mixed>
     */
    private function saved(): array
    {
        $json = Setting::valueOf(self::SETTING_KEY);

        return $json ? (array) json_decode($json, true) : [];
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }
}
