<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Enums\Governorate;
use App\Http\Requests\CheckoutRequest;
use App\Mail\OrderPlaced;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Rules\LebaneseMobile;
use App\Support\Bag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Cash-on-delivery checkout inside Lebanon, open to guests. Signed-in customers find
 * their details filled in from their last order.
 */
class CheckoutController extends Controller
{
    /**
     * Session key listing the references of orders placed in this session, so a guest
     * can see their confirmation page (and nobody else's).
     */
    public const PLACED_SESSION_KEY = 'checkout_placed_orders';

    public function show(Request $request, Bag $bag): View|RedirectResponse
    {
        $lines = $bag->lines();

        if ($lines->isEmpty()) {
            return to_route('cart.show');
        }

        $subtotal = Bag::subtotal($lines);
        $discount = $bag->discount($lines, $request->user());
        $user = $request->user();
        $lastOrder = $user?->orders()->latest('placed_at')->first();

        return view('checkout.show', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'giftWrapFee' => $bag->giftWrapFee($lines),
            'zones' => DeliveryZone::query()->active()->get()->keyBy(fn (DeliveryZone $zone): string => $zone->governorate->value),
            'governorates' => Governorate::cases(),
            'defaults' => $this->defaults($user?->name, $user?->email, $lastOrder),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $order = $placeOrder->handle($request->orderDetails(), $request->user());

        $request->session()->push(self::PLACED_SESSION_KEY, $order->reference);

        if ($order->email !== null) {
            Mail::to($order->email)->queue(new OrderPlaced($order));
        }

        return to_route('checkout.confirmation', $order);
    }

    public function confirmation(Request $request, Order $order): View
    {
        $placedHere = in_array($order->reference, $request->session()->get(self::PLACED_SESSION_KEY, []), true);
        $isOwner = $order->user_id !== null && $order->user_id === $request->user()?->getKey();

        abort_unless($placedHere || $isOwner, 404);

        return view('checkout.confirmation', [
            'order' => $order->load('items'),
            'estimate' => DeliveryZone::query()->where('governorate', $order->governorate)->value('estimate'),
        ]);
    }

    /**
     * Form values before the shopper types anything: their account name and email, and
     * the phone and address of their last order.
     *
     * @return array<string, ?string>
     */
    private function defaults(?string $name, ?string $email, ?Order $lastOrder): array
    {
        $listed = $lastOrder?->district !== null;

        return [
            'customer_name' => $lastOrder->customer_name ?? $name,
            'phone' => $lastOrder ? LebaneseMobile::format($lastOrder->phone) : null,
            'email' => $lastOrder->email ?? $email,
            'governorate' => $lastOrder?->governorate?->value,
            'city' => $lastOrder ? ($listed ? $lastOrder->city : CheckoutRequest::OTHER_CITY) : null,
            'city_other' => $lastOrder && ! $listed ? $lastOrder->city : null,
            'street' => $lastOrder?->street,
            'building' => $lastOrder?->building,
            'floor' => $lastOrder?->floor,
            'apartment' => $lastOrder?->apartment,
            'landmark' => $lastOrder?->landmark,
        ];
    }
}
