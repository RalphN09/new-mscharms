<?php

namespace App\Http\Requests\Admin;

use App\Rules\SafeLink;
use App\Support\ImageUploader;
use App\Support\SiteMessage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The "Pop-up & banner" page:
 *   bar[enabled|text|link_label|link_url]       the strip above the header
 *   popup[enabled|title|message|button_label|button_url|frequency|where|starts_at|ends_at]
 *   popup_image, remove_popup_image             the pop-up's optional picture
 */
class SiteMessageRequest extends FormRequest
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
        return [
            'bar.enabled' => ['boolean'],
            'bar.text' => ['required_if:bar.enabled,true', 'nullable', 'string', 'max:160'],
            'bar.link_label' => ['nullable', 'string', 'max:40'],
            'bar.link_url' => ['required_with:bar.link_label', 'nullable', 'string', 'max:300', new SafeLink],

            'popup.enabled' => ['boolean'],
            'popup.title' => ['required_if:popup.enabled,true', 'nullable', 'string', 'max:100'],
            'popup.message' => ['nullable', 'string', 'max:1000'],
            'popup.button_label' => ['nullable', 'string', 'max:40'],
            'popup.button_url' => ['required_with:popup.button_label', 'nullable', 'string', 'max:300', new SafeLink],
            'popup.frequency' => ['required', Rule::in(array_keys(SiteMessage::FREQUENCIES))],
            'popup.where' => ['required', Rule::in(array_keys(SiteMessage::PLACES))],
            'popup.starts_at' => ['nullable', 'date'],
            'popup.ends_at' => ['nullable', 'date', 'after:popup.starts_at'],
            'popup_image' => ['nullable', ...ImageUploader::rules()],
            'remove_popup_image' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bar.text.required_if' => 'Write the banner text, or switch the banner off.',
            'bar.link_url.required_with' => 'Add where the banner link goes, or remove its text.',
            'popup.title.required_if' => 'Give the pop-up a title, or switch it off.',
            'popup.button_url.required_with' => 'Add where the button goes, or remove its text.',
            'popup.starts_at.date' => 'Enter a valid start date.',
            'popup.ends_at.date' => 'Enter a valid end date.',
            'popup.ends_at.after' => 'The end must be after the start.',
            'popup_image.image' => 'The picture must be a picture file.',
            'popup_image.mimes' => 'The picture must be a JPG, PNG or WebP file.',
            'popup_image.max' => 'The picture can be at most 10 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'bar' => [...(array) $this->input('bar', []), 'enabled' => $this->boolean('bar.enabled')],
            'popup' => [...(array) $this->input('popup', []), 'enabled' => $this->boolean('popup.enabled')],
            'remove_popup_image' => $this->boolean('remove_popup_image'),
        ]);
    }

    /**
     * @return array{enabled: bool, text: ?string, link_label: ?string, link_url: ?string}
     */
    public function bar(): array
    {
        $bar = $this->validated('bar');

        return [
            'enabled' => (bool) $bar['enabled'],
            'text' => $bar['text'] ?? null,
            'link_label' => $bar['link_label'] ?? null,
            'link_url' => $bar['link_url'] ?? null,
        ];
    }

    /**
     * The pop-up without its picture; dates as "Y-m-d H:i:s" in the app's time zone.
     *
     * @return array<string, mixed>
     */
    public function popup(): array
    {
        $popup = $this->validated('popup');
        $date = fn (?string $value): ?string => $value ? Carbon::parse($value)->format('Y-m-d H:i:s') : null;

        return [
            'enabled' => (bool) $popup['enabled'],
            'title' => $popup['title'] ?? null,
            'message' => $popup['message'] ?? null,
            'button_label' => $popup['button_label'] ?? null,
            'button_url' => $popup['button_url'] ?? null,
            'frequency' => $popup['frequency'],
            'where' => $popup['where'],
            'starts_at' => $date($popup['starts_at'] ?? null),
            'ends_at' => $date($popup['ends_at'] ?? null),
        ];
    }
}
