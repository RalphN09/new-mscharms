<?php

namespace App\Http\Requests\Admin;

use App\Rules\SafeLink;
use App\Support\HomePage;
use App\Support\ImageUploader;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The home page editor, built from HomePage::SECTIONS:
 *   order[]                          section keys after the hero, in page order
 *   sections[<key>][visible]         shown or not
 *   sections[<key>][<field>]         words and links
 *   photos[<key>][<field>]           a new picture (optional)
 *   remove_photos[<key>][<field>]    drop an optional picture, such as the phone photo
 */
class HomePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $movable = array_values(array_diff(array_keys(HomePage::SECTIONS), [HomePage::FIRST_SECTION]));

        $rules = [
            'order' => ['required', 'array', 'size:'.count($movable)],
            'order.*' => ['required', 'string', 'distinct', Rule::in($movable)],
        ];

        foreach (HomePage::SECTIONS as $key => $section) {
            $rules["sections.{$key}.visible"] = ['boolean'];

            foreach ($section['fields'] as $name => $field) {
                $rules = [...$rules, ...$this->fieldRules($key, $name, $field)];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $unreadableOrder = 'The section order could not be read. Reload the page and try again.';
        $messages = ['order' => $unreadableOrder, 'order.*' => $unreadableOrder];

        foreach (HomePage::SECTIONS as $key => $section) {
            foreach ($section['fields'] as $name => $field) {
                $where = "{$section['label']}: ".lcfirst($field['label']);
                $messages["sections.{$key}.{$name}.required"] = "{$where} is needed.";
                $messages["sections.{$key}.{$name}.max"] = "{$where} can be at most :max characters.";
                $messages["sections.{$key}.{$name}.required_with"] = "{$where} is needed for the button text you typed.";
                $messages["photos.{$key}.{$name}.image"] = "{$where} must be a picture file.";
                $messages["photos.{$key}.{$name}.mimes"] = "{$where} must be a JPG, PNG or WebP picture.";
                $messages["photos.{$key}.{$name}.max"] = "{$where} can be at most 10 MB.";
            }
        }

        return $messages;
    }

    /**
     * @param  array{type: string, label: string, max?: int, required?: bool, optional?: bool, link_for?: string}  $field
     * @return array<string, array<mixed>>
     */
    private function fieldRules(string $key, string $name, array $field): array
    {
        if ($field['type'] === 'photo') {
            return [
                "photos.{$key}.{$name}" => ['nullable', ...ImageUploader::rules()],
                "remove_photos.{$key}.{$name}" => ['boolean'],
            ];
        }

        $presence = match (true) {
            $field['required'] ?? false => ['required'],
            isset($field['link_for']) => ["required_with:sections.{$key}.{$field['link_for']}", 'nullable'],
            default => ['nullable'],
        };

        return ["sections.{$key}.{$name}" => [
            ...$presence,
            'string',
            'max:'.($field['max'] ?? 255),
            ...($field['type'] === 'link' ? [new SafeLink] : []),
        ]];
    }

    protected function prepareForValidation(): void
    {
        $sections = (array) $this->input('sections', []);

        foreach (array_keys(HomePage::SECTIONS) as $key) {
            $sections[$key] = (array) ($sections[$key] ?? []);
            $sections[$key]['visible'] = filter_var($sections[$key]['visible'] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        $this->merge(['sections' => $sections]);
    }

    /**
     * @return list<string>
     */
    public function order(): array
    {
        return array_values($this->validated('order'));
    }

    /**
     * Words, links and visibility per section (photos are handled separately).
     *
     * @return array<string, array<string, mixed>>
     */
    public function content(): array
    {
        return (array) $this->validated('sections');
    }

    /**
     * New pictures, keyed by section then field.
     *
     * @return array<string, array<string, UploadedFile>>
     */
    public function newPhotos(): array
    {
        return collect(HomePage::SECTIONS)
            ->map(fn (array $section, string $key): array => collect($section['fields'])
                ->filter(fn (array $field): bool => $field['type'] === 'photo')
                ->map(fn (array $field, string $name): ?UploadedFile => $this->file("photos.{$key}.{$name}"))
                ->filter()
                ->all())
            ->filter()
            ->all();
    }

    /**
     * Optional pictures to drop, as "<section>.<field>".
     *
     * @return list<string>
     */
    public function removedPhotos(): array
    {
        return collect(HomePage::SECTIONS)
            ->flatMap(fn (array $section, string $key): array => collect($section['fields'])
                ->filter(fn (array $field, string $name): bool => ($field['optional'] ?? false) && $this->boolean("remove_photos.{$key}.{$name}"))
                ->keys()
                ->map(fn (string $name): string => "{$key}.{$name}")
                ->all())
            ->values()
            ->all();
    }
}
