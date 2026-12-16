@php
    use App\Support\SiteMessage;
    use Illuminate\Support\Carbon;

    /**
     * @var array{enabled: bool, text: ?string, link_label: ?string, link_url: ?string} $bar
     * @var array<string, mixed> $popup  SiteMessage::all()
     */

    $choice = 'flex cursor-pointer items-start gap-3 border border-line p-4 text-sm transition-colors hover:border-line-strong has-checked:border-primary has-checked:bg-surface';
    $checkbox = 'mt-0.5 size-5 shrink-0 accent-primary';
    $linkHint = 'A page of the shop such as /collections, or a full address starting with https://.';
    $dateValue = fn (?string $value): ?string => $value ? Carbon::parse($value)->format('Y-m-d\TH:i') : null;
    $frequency = old('popup.frequency', $popup['frequency']);
    $where = old('popup.where', $popup['where']);
@endphp

<x-layouts.admin title="Pop-up & banner">
    <x-admin.page-header title="Pop-up & banner" intro="The thin strip above the shop’s menu, and a message that pops up when visitors open the shop." />

    @if ($errors->any())
        <p class="flex items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
            <x-icon name="warning" class="size-5 shrink-0" />
            Nothing was saved yet. Some fields need fixing; they are marked in red below.
        </p>
    @endif

    <form method="POST" action="{{ route('admin.site-message.update') }}" enctype="multipart/form-data" class="flex flex-col gap-6" novalidate>
        @csrf
        @method('PUT')

        <section class="flex flex-col gap-5 border border-line bg-canvas p-5 md:p-6" aria-labelledby="bar-title">
            <div class="flex flex-col gap-1">
                <h2 id="bar-title" class="eyebrow">Banner above the menu</h2>
                <p class="text-sm text-muted">One short line on every page, e.g. a delivery promise or a holiday notice.</p>
            </div>

            <div class="bg-ink px-4 py-2.5 text-center text-xs tracking-nav text-white" aria-hidden="true">
                <span data-preview-of="bar[text]" data-preview-empty="Your banner text">{{ $bar['text'] }}</span>
                <span class="ml-2 underline underline-offset-4" data-preview-of="bar[link_label]">{{ $bar['link_label'] }}</span>
            </div>

            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <input type="hidden" name="bar[enabled]" value="0">
                <input type="checkbox" name="bar[enabled]" value="1" class="{{ $checkbox }}" @checked(old('bar.enabled', $bar['enabled']))>
                <span>
                    <span class="font-medium">Show the banner</span>
                    <span class="block text-xs text-muted">Untick to hide the strip completely.</span>
                </span>
            </label>

            <x-storefront.text-field id="bar-text" name="bar[text]" label="Text" :value="old('bar.text', $bar['text'])" maxlength="160" />

            <div class="grid gap-5 md:grid-cols-2">
                <x-storefront.text-field id="bar-link-label" name="bar[link_label]" label="Link text (optional)" :value="old('bar.link_label', $bar['link_label'])" maxlength="40" placeholder="e.g. Shop now" />
                <x-storefront.text-field id="bar-link-url" name="bar[link_url]" label="Link (optional)" :value="old('bar.link_url', $bar['link_url'])" maxlength="300" placeholder="/collections" :hint="$linkHint" />
            </div>
        </section>

        <section class="flex flex-col gap-5 border border-line bg-canvas p-5 md:p-6" aria-labelledby="popup-title">
            <div class="flex flex-col gap-1">
                <h2 id="popup-title" class="eyebrow">Pop-up message</h2>
                <p class="text-sm text-muted">A message that opens shortly after the page loads: news, a holiday schedule, a new collection. While it shows, promotion pop-ups wait for another page; a new account’s welcome code always comes first.</p>
            </div>

            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <input type="hidden" name="popup[enabled]" value="0">
                <input type="checkbox" name="popup[enabled]" value="1" class="{{ $checkbox }}" @checked(old('popup.enabled', $popup['enabled']))>
                <span>
                    <span class="font-medium">Show the pop-up</span>
                    <span class="block text-xs text-muted">Untick to stop showing it. Your text is kept for next time.</span>
                </span>
            </label>

            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="flex flex-col gap-5">
                    <x-storefront.text-field id="popup-title-field" name="popup[title]" label="Title" :value="old('popup.title', $popup['title'])" maxlength="100" placeholder="e.g. Closed for the holidays" />

                    <x-admin.textarea id="popup-message" name="popup[message]" label="Message (optional)" :value="old('popup.message', $popup['message'])" rows="4" maxlength="1000" hint="Line breaks are kept." />

                    <div class="grid gap-5 md:grid-cols-2">
                        <x-storefront.text-field id="popup-button-label" name="popup[button_label]" label="Button text (optional)" :value="old('popup.button_label', $popup['button_label'])" maxlength="40" placeholder="e.g. Discover it" />
                        <x-storefront.text-field id="popup-button-url" name="popup[button_url]" label="Button link (optional)" :value="old('popup.button_url', $popup['button_url'])" maxlength="300" placeholder="/collections" :hint="$linkHint" />
                    </div>

                    <div class="flex flex-col gap-3" data-single-photo>
                        <span class="field-label mb-0">Picture (optional)</span>
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                            <div class="aspect-[4/3] w-48 shrink-0 overflow-hidden bg-surface" data-single-photo-preview>
                                @if ($popup['image'])
                                    <x-storefront.image :photo="$popup['image']" alt="Current picture" :widths="[480]" sizes="192px" class="size-full" />
                                @else
                                    <div class="grid size-full place-items-center text-muted"><x-icon name="image" class="size-8" /></div>
                                @endif
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="popup-image" class="btn btn-outline cursor-pointer self-start">
                                    <x-icon name="upload" class="size-5" />
                                    {{ $popup['image'] ? 'Replace picture' : 'Choose a picture' }}
                                </label>
                                <input id="popup-image" name="popup_image" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-single-photo-input @error('popup_image') aria-invalid="true" @enderror>
                                <p class="text-xs text-muted">Shown above the title. A landscape picture works best. JPG, PNG or WebP, up to 10 MB.</p>
                                @if ($popup['image'])
                                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                                        <input type="checkbox" name="remove_popup_image" value="1" class="size-4 accent-primary">
                                        Remove the picture
                                    </label>
                                @endif
                                @error('popup_image')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <span class="field-label mb-0">Preview</span>
                    <div class="flex flex-col items-center gap-3 border border-line bg-canvas px-5 pt-8 pb-6 text-center shadow-card" aria-hidden="true">
                        <p class="font-display text-2xl font-medium text-balance" data-preview-of="popup[title]" data-preview-empty="Your title">{{ $popup['title'] }}</p>
                        <p class="text-xs whitespace-pre-line text-muted" data-preview-of="popup[message]">{{ $popup['message'] }}</p>
                        <span class="btn btn-primary btn-sm w-full" data-preview-of="popup[button_label]">{{ $popup['button_label'] }}</span>
                        <span class="text-xs text-muted underline">Close</span>
                    </div>
                </div>
            </div>

            <fieldset class="flex flex-col gap-3">
                <legend class="field-label">How often</legend>
                <div class="grid gap-3 md:grid-cols-3">
                    @foreach (SiteMessage::FREQUENCIES as $value => $option)
                        <label class="{{ $choice }}">
                            <input type="radio" name="popup[frequency]" value="{{ $value }}" class="{{ $checkbox }}" @checked($frequency === $value)>
                            <span>
                                <span class="font-medium">{{ $option['label'] }}</span>
                                <span class="mt-0.5 block text-xs text-muted">{{ $option['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('popup.frequency')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset class="flex flex-col gap-3">
                <legend class="field-label">Where</legend>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach (SiteMessage::PLACES as $value => $label)
                        <label class="{{ $choice }}">
                            <input type="radio" name="popup[where]" value="{{ $value }}" class="{{ $checkbox }}" @checked($where === $value)>
                            <span class="font-medium">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('popup.where')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="grid gap-5 md:grid-cols-2">
                <x-storefront.text-field id="popup-starts-at" name="popup[starts_at]" type="datetime-local" label="Show from (optional)" :value="old('popup.starts_at', $dateValue($popup['starts_at']))" hint="Leave empty to start right away." />
                <x-storefront.text-field id="popup-ends-at" name="popup[ends_at]" type="datetime-local" label="Show until (optional)" :value="old('popup.ends_at', $dateValue($popup['ends_at']))" hint="Leave empty to keep it until you switch it off." />
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="btn btn-primary">Save banner &amp; pop-up</button>
            <p class="text-xs text-muted">Changing the pop-up shows it again to visitors who already closed it.</p>
        </div>
    </form>
</x-layouts.admin>
