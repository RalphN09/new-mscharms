@php
    use App\Support\Money;

    /** @var \App\Models\Order $order */
@endphp
<x-mail::message>
# Thank you, {{ Str::before($order->customer_name, ' ') }}

Your order **{{ $order->reference }}** is placed. We'll call or WhatsApp you on {{ $order->displayPhone() }} to confirm it before delivery.

<x-mail::table>
| Piece | Qty | Total |
|:------|:---:|------:|
@foreach ($order->items as $item)
| {{ $item->product_name }}@if ($item->size) (US {{ $item->size }})@endif @if ($item->gift_wrap)· gift wrapped@endif | {{ $item->quantity }} | {{ Money::format($item->line_total) }} |
@endforeach
| Subtotal | | {{ Money::format($order->subtotal) }} |
@if ($order->discount > 0)
| Discount{{ $order->promo_code ? ' ('.$order->promo_code.')' : '' }} | | −{{ Money::format($order->discount) }} |
@endif
@if ($order->items->contains('gift_wrap', true))
| Gift wrapping | | {{ $order->gift_wrap_fee === 0 ? 'Free' : Money::format($order->gift_wrap_fee) }} |
@endif
| Delivery | | {{ $order->delivery_fee === 0 ? 'Free' : Money::format($order->delivery_fee) }} |
| **To pay in cash on delivery** | | **{{ Money::format($order->total) }}** |
</x-mail::table>

**Delivering to**<br>
{{ $order->customer_name }}<br>
@foreach ($order->addressLines() as $line)
{{ $line }}<br>
@endforeach

Please have the exact amount ready in US dollars.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
