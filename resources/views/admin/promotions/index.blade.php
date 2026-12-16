@php
    use App\Enums\PromotionScope;
    use App\Enums\PromotionStatus;
    use App\Enums\PromotionTrigger;
    use App\Support\Money;

    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Promotion> $promotions */
    $badge = fn (PromotionStatus $status): string => match ($status) {
        PromotionStatus::Active => 'badge bg-success',
        PromotionStatus::Scheduled => 'badge bg-accent',
        PromotionStatus::Paused => 'badge badge-soft',
        PromotionStatus::Expired, PromotionStatus::UsedUp => 'badge bg-line text-muted',
    };
@endphp

<x-layouts.admin title="Promotions">
    <x-admin.page-header title="Promotions" intro="Promo codes shoppers type in their bag, discounts that apply on their own, and the welcome offer for new accounts. A bag gets one discount: whichever saves the shopper more.">
        <a href="{{ route('admin.promotions.create') }}" class="btn btn-primary">
            <x-icon name="plus" />
            Add a promotion
        </a>
    </x-admin.page-header>

    @if ($promotions->isEmpty())
        <div class="flex flex-col items-center gap-4 border border-line bg-canvas px-6 py-14 text-center">
            <x-icon name="gift" class="size-8 text-accent" />
            <h2 class="font-display text-h3 font-medium">No promotions yet</h2>
            <p class="max-w-md text-sm text-muted">Add a promo code such as SUMMER15, or a discount that applies on its own, like $50 off orders over $500.</p>
        </div>
    @else
        <div class="border border-line bg-canvas">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Promotion</th>
                        <th scope="col">Discount</th>
                        <th scope="col">Dates</th>
                        <th scope="col">Used</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($promotions as $promotion)
                        @php
                            $status = $promotion->status();
                        @endphp
                        <tr>
                            <td data-primary>
                                <a href="{{ route('admin.promotions.edit', $promotion) }}" class="flex flex-col font-medium hover:text-accent">
                                    {{ $promotion->name }}
                                    <span class="text-xs font-normal text-muted">
                                        {{ $promotion->trigger->label() }}@if ($promotion->code)
                                            · <span class="font-semibold tracking-nav text-ink">{{ $promotion->code }}{{ $promotion->trigger === PromotionTrigger::Welcome ? '-…' : '' }}</span>
                                        @endif
                                    </span>
                                </a>
                            </td>
                            <td data-label="Discount">
                                <span class="flex flex-col md:items-start">
                                    <span class="font-medium">{{ $promotion->discountLabel() }}</span>
                                    <span class="text-xs text-muted">
                                        @switch($promotion->scope)
                                            @case(PromotionScope::Products)
                                                On {{ $promotion->products_count }} {{ Str::plural('product', $promotion->products_count) }}
                                                @break
                                            @case(PromotionScope::Categories)
                                                On {{ $promotion->categories_count }} {{ Str::plural('category', $promotion->categories_count) }}
                                                @break
                                            @default
                                                Whole order
                                        @endswitch
                                        @if ($promotion->minimum_subtotal)
                                            · over {{ Money::format($promotion->minimum_subtotal) }}
                                        @endif
                                    </span>
                                </span>
                            </td>
                            <td data-label="Dates" class="whitespace-nowrap text-xs">
                                @if ($promotion->starts_at || $promotion->ends_at)
                                    {{ $promotion->starts_at?->format('M j, Y') ?? 'Now' }} – {{ $promotion->ends_at?->format('M j, Y') ?? 'no end' }}
                                @else
                                    <span class="text-muted">No end date</span>
                                @endif
                            </td>
                            <td data-label="Used" class="tabular-nums">
                                {{ $promotion->redemptions_count }}{{ $promotion->usage_limit ? ' / '.$promotion->usage_limit : '' }}
                                @if ($promotion->trigger === PromotionTrigger::Welcome)
                                    <span class="block text-xs text-muted">{{ $promotion->user_codes_count }} {{ Str::plural('code', $promotion->user_codes_count) }} issued</span>
                                @endif
                            </td>
                            <td data-label="Status"><span class="{{ $badge($status) }}">{{ $status->label() }}</span></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.promotions.edit', $promotion) }}" class="btn btn-outline btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.promotions.activity.update', $promotion) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $promotion->is_active ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-outline btn-sm">{{ $promotion->is_active ? 'Pause' : 'Switch on' }}</button>
                                    </form>
                                    @if ($promotion->redemptions_count === 0)
                                        <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" data-confirm="Delete the promotion “{{ $promotion->name }}”?{{ $promotion->user_codes_count ? ' The '.$promotion->user_codes_count.' personal codes it issued will stop working.' : '' }} This cannot be undone.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm text-sale">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-muted">“Used” counts placed orders. A promotion that has been used can be paused but not deleted, so your records stay complete.</p>
    @endif
</x-layouts.admin>
