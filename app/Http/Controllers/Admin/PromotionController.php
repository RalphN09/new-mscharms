<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeletePromotion;
use App\Actions\Admin\SavePromotion;
use App\Actions\Admin\SetPromotionActive;
use App\Enums\DiscountType;
use App\Enums\PromotionDisplay;
use App\Enums\PromotionScope;
use App\Enums\PromotionTrigger;
use App\Http\Requests\Admin\PromotionActivityRequest;
use App\Http\Requests\Admin\PromotionRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Admin promotions: promo codes, automatic discounts and the welcome offer. How a discount
 * is worked out lives in PromotionCalculator; this only creates and edits the rules.
 */
class PromotionController extends AdminController
{
    public function index(): View
    {
        return view('admin.promotions.index', [
            'promotions' => Promotion::query()
                ->withCount(['redemptions', 'userCodes', 'products', 'categories'])
                ->latest()
                ->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Promotion([
            'trigger' => PromotionTrigger::Code,
            'discount_type' => DiscountType::Percentage,
            'scope' => PromotionScope::Order,
            'display' => PromotionDisplay::Checkout,
            'is_active' => true,
        ]));
    }

    public function store(PromotionRequest $request, SavePromotion $savePromotion): RedirectResponse
    {
        $promotion = $savePromotion->handle(null, $request->promotionAttributes(), $request->productIds(), $request->categoryIds());

        return to_route('admin.promotions.index')->with('status', "“{$promotion->name}” was added.");
    }

    public function edit(Promotion $promotion): View
    {
        return $this->form($promotion->load(['products:id', 'categories:id'])->loadCount(['redemptions', 'userCodes']));
    }

    public function update(PromotionRequest $request, Promotion $promotion, SavePromotion $savePromotion): RedirectResponse
    {
        $savePromotion->handle($promotion, $request->promotionAttributes(), $request->productIds(), $request->categoryIds());

        return to_route('admin.promotions.index')->with('status', "“{$promotion->name}” was saved.");
    }

    /**
     * One-click Pause / Resume from the list.
     */
    public function updateActivity(PromotionActivityRequest $request, Promotion $promotion, SetPromotionActive $setPromotionActive): RedirectResponse
    {
        $setPromotionActive->handle($promotion, $request->boolean('is_active'));

        return to_route('admin.promotions.index')->with('status', $promotion->is_active
            ? "“{$promotion->name}” is switched on."
            : "“{$promotion->name}” is paused.");
    }

    public function destroy(Promotion $promotion, DeletePromotion $deletePromotion): RedirectResponse
    {
        $deletePromotion->handle($promotion);

        return to_route('admin.promotions.index')->with('status', "“{$promotion->name}” was deleted.");
    }

    private function form(Promotion $promotion): View
    {
        return view('admin.promotions.form', [
            'promotion' => $promotion,
            'categories' => Category::query()->orderBy('position')->get(['id', 'name', 'image']),
            'products' => Product::query()->with('category:id,name')->orderBy('name')->get(['id', 'name', 'sku', 'category_id', 'published_at', 'images']),
        ]);
    }
}
