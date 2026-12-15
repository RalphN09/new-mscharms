<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Favourites kept in the session (no wishlist tables yet).
 *
 * The session holds only product IDs, newest first. Products are always
 * re-read from the catalog, so a favourite that is unpublished or deleted
 * simply disappears from the list.
 */
class FavouritesController extends Controller
{
    /**
     * Session key holding the favourite product IDs.
     */
    public const SESSION_KEY = 'favourites';

    /**
     * Most pieces one visitor can keep; the oldest favourites drop off first.
     */
    public const MAX_FAVOURITES = 100;

    public function index(Request $request): View
    {
        $ids = $this->ids($request);

        $products = Product::query()
            ->published()
            ->whereKey($ids)
            ->get()
            ->sortBy(fn (Product $product): int|false => array_search($product->getKey(), $ids, true))
            ->values();

        $request->session()->put(self::SESSION_KEY, $products->modelKeys());

        return view('favourites.index', ['products' => $products]);
    }

    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless($product->isPublished(), 404);

        $ids = array_slice(
            [$product->getKey(), ...array_diff($this->ids($request), [$product->getKey()])],
            0,
            self::MAX_FAVOURITES,
        );

        return $this->respond($request, $ids, isFavourite: true, status: "{$product->name} was added to your favourites.");
    }

    public function destroy(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $ids = array_values(array_diff($this->ids($request), [$product->getKey()]));

        return $this->respond($request, $ids, isFavourite: false, status: "{$product->name} was removed from your favourites.");
    }

    /**
     * Save the list, then answer the heart button's fetch with JSON, or redirect back without JavaScript.
     *
     * @param  list<int>  $ids
     */
    private function respond(Request $request, array $ids, bool $isFavourite, string $status): JsonResponse|RedirectResponse
    {
        $request->session()->put(self::SESSION_KEY, $ids);

        if ($request->expectsJson()) {
            return response()->json(['favourite' => $isFavourite, 'count' => count($ids)]);
        }

        return back()->with('status', $status);
    }

    /**
     * The favourite product IDs in the session, ignoring anything that is not a positive integer.
     *
     * @return list<int>
     */
    private function ids(Request $request): array
    {
        $ids = $request->session()->get(self::SESSION_KEY, []);

        return array_values(array_filter(
            is_array($ids) ? $ids : [],
            fn (mixed $id): bool => is_int($id) && $id > 0,
        ));
    }
}
