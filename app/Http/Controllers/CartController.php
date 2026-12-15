<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Shopping bag kept in the session (no cart tables yet).
 *
 * The session holds only product IDs, sizes and quantities. Prices, stock and
 * availability are always re-read from the catalog, so a line can never show
 * a stale price or exceed what is in stock.
 */
class CartController extends Controller
{
    /**
     * Session key holding the bag lines.
     */
    public const SESSION_KEY = 'cart';

    /**
     * Most units of one line a customer can order at once.
     */
    public const MAX_QUANTITY = 10;

    public function show(Request $request): View
    {
        $lines = $this->lines($request);

        return view('cart.show', [
            'lines' => $lines,
            'subtotal' => $lines->sum(fn (array $line): int => $line['product']->price * $line['quantity']),
            'itemCount' => $lines->sum('quantity'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ]);

        $product = Product::query()->published()->find($validated['product_id']);

        if (! $product || ! $product->stock_status->isPurchasable()) {
            return back()->withErrors(['product_id' => 'Sorry, this piece is no longer available.']);
        }

        ['size' => $size] = $request->validate([
            'size' => $product->sizes
                ? ['required', 'string', Rule::in($product->sizes)]
                : ['prohibited'],
        ], ['size.required' => 'Please select your size.']) + ['size' => null];

        $key = $this->lineKey($product, $size);
        $cart = $request->session()->get(self::SESSION_KEY, []);
        $quantity = ($cart[$key]['quantity'] ?? 0) + ($validated['quantity'] ?? 1);

        $cart[$key] = [
            'product_id' => $product->getKey(),
            'size' => $size,
            'quantity' => min($quantity, $this->maxQuantityFor($product)),
        ];

        $request->session()->put(self::SESSION_KEY, $cart);

        return to_route('cart.show')->with('status', "{$product->name} was added to your bag.");
    }

    public function update(Request $request, string $line): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ]);

        $cart = $request->session()->get(self::SESSION_KEY, []);

        abort_unless(isset($cart[$line]), 404);

        $cart[$line]['quantity'] = $validated['quantity'];
        $request->session()->put(self::SESSION_KEY, $cart);

        return to_route('cart.show')->with('status', 'Your bag was updated.');
    }

    public function destroy(Request $request, string $line): RedirectResponse
    {
        $cart = $request->session()->get(self::SESSION_KEY, []);

        abort_unless(isset($cart[$line]), 404);

        unset($cart[$line]);
        $request->session()->put(self::SESSION_KEY, $cart);

        return to_route('cart.show')->with('status', 'The piece was removed from your bag.');
    }

    /**
     * Resolve the session lines against the catalog. Lines whose product is gone,
     * unpublished or sold out are dropped, and quantities are capped to stock.
     *
     * @return Collection<string, array{key: string, product: Product, size: ?string, quantity: int, maxQuantity: int}>
     */
    private function lines(Request $request): Collection
    {
        $cart = $request->session()->get(self::SESSION_KEY, []);

        $products = Product::query()
            ->published()
            ->whereKey(array_column($cart, 'product_id'))
            ->get()
            ->keyBy('id');

        $lines = collect($cart)
            ->map(function (array $line, string $key) use ($products): ?array {
                $product = $products->get($line['product_id']);

                if (! $product || ! $product->stock_status->isPurchasable()) {
                    return null;
                }

                $maxQuantity = $this->maxQuantityFor($product);

                return [
                    'key' => $key,
                    'product' => $product,
                    'size' => $line['size'],
                    'quantity' => min($line['quantity'], $maxQuantity),
                    'maxQuantity' => $maxQuantity,
                ];
            })
            ->filter();

        if ($lines->count() !== count($cart)) {
            $request->session()->now('notice', 'Some pieces are no longer available and were removed from your bag.');
        }

        $request->session()->put(self::SESSION_KEY, $lines
            ->map(fn (array $line): array => [
                'product_id' => $line['product']->getKey(),
                'size' => $line['size'],
                'quantity' => $line['quantity'],
            ])
            ->all());

        return $lines;
    }

    private function lineKey(Product $product, ?string $size): string
    {
        return substr(hash('sha256', $product->getKey().'|'.$size), 0, 12);
    }

    private function maxQuantityFor(Product $product): int
    {
        return min($product->stock_quantity, self::MAX_QUANTITY);
    }
}
