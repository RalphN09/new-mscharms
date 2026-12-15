<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Products shown per page of search results.
     */
    public const PER_PAGE = 24;

    /**
     * Longest search phrase accepted; anything after it is ignored.
     */
    public const MAX_QUERY_LENGTH = 100;

    /**
     * Sort options keyed by their `?sort=` value. "relevance" only applies while searching for words.
     */
    public const SORTS = [
        'relevance' => 'Best match',
        'newest' => 'Newest',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
    ];

    /**
     * Search published products by keyword, narrowed by category, price, availability and sale filters.
     *
     * Unknown filter values are dropped instead of rejected, so an edited or outdated link still shows results.
     */
    public function __invoke(Request $request): View
    {
        /** @var array<string, array{label: string, min: ?int, max: ?int}> $priceRanges */
        $priceRanges = config('storefront.price_ranges');
        $categories = Category::query()->orderBy('position')->get();
        $filters = $this->filters($request, $categories, $priceRanges);

        $categoryCounts = $this->filteredQuery($filters, $priceRanges)
            ->toBase()
            ->selectRaw('category_id, count(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');

        $products = $this->filteredQuery($filters, $priceRanges)
            ->when($filters['category'] !== [], fn (Builder $query) => $query->whereIn(
                'category_id',
                $categories->whereIn('slug', $filters['category'])->modelKeys(),
            ));

        $this->applySort($products, $filters);

        return view('search', [
            'filters' => $filters,
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'priceRanges' => $priceRanges,
            'sorts' => $filters['q'] === '' ? array_diff_key(self::SORTS, ['relevance' => true]) : self::SORTS,
            'activeFilters' => $this->activeFilters($filters, $categories, $priceRanges),
            'clearFiltersUrl' => $this->url([...$filters, 'category' => [], 'price' => null, 'in_stock' => false, 'on_sale' => false]),
            'products' => $products->paginate(self::PER_PAGE)->withQueryString(),
        ]);
    }

    /**
     * Read the query string, keeping only values the page understands.
     *
     * @param  Collection<int, Category>  $categories
     * @param  array<string, array{label: string, min: ?int, max: ?int}>  $priceRanges
     * @return array{q: string, category: list<string>, price: ?string, in_stock: bool, on_sale: bool, sort: string}
     */
    private function filters(Request $request, Collection $categories, array $priceRanges): array
    {
        $query = $request->query('q');
        $price = $request->query('price');
        $sort = $request->query('sort');

        $searchTerms = Str::of(is_string($query) ? $query : '')->squish()->substr(0, self::MAX_QUERY_LENGTH)->trim()->value();
        $defaultSort = $searchTerms === '' ? 'newest' : 'relevance';

        return [
            'q' => $searchTerms,
            'category' => collect((array) $request->query('category'))
                ->filter(fn (mixed $slug): bool => is_string($slug))
                ->intersect($categories->pluck('slug'))
                ->unique()
                ->values()
                ->all(),
            'price' => is_string($price) && array_key_exists($price, $priceRanges) ? $price : null,
            'in_stock' => $request->boolean('in_stock'),
            'on_sale' => $request->boolean('on_sale'),
            'sort' => is_string($sort) && array_key_exists($sort, self::SORTS) && ($sort !== 'relevance' || $searchTerms !== '')
                ? $sort
                : $defaultSort,
        ];
    }

    /**
     * Published products matching every filter except category, which the counts and results apply separately.
     *
     * @param  array{q: string, category: list<string>, price: ?string, in_stock: bool, on_sale: bool, sort: string}  $filters
     * @param  array<string, array{label: string, min: ?int, max: ?int}>  $priceRanges
     * @return Builder<Product>
     */
    private function filteredQuery(array $filters, array $priceRanges): Builder
    {
        $range = $priceRanges[$filters['price']] ?? ['min' => null, 'max' => null];

        return Product::query()
            ->published()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->search($filters['q']))
            ->when($range['min'], fn (Builder $query, int $min) => $query->where('price', '>=', $min))
            ->when($range['max'], fn (Builder $query, int $max) => $query->where('price', '<', $max))
            ->when($filters['in_stock'], fn (Builder $query) => $query->where('stock_quantity', '>', 0))
            ->when($filters['on_sale'], fn (Builder $query) => $query->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price'));
    }

    /**
     * Order results. "Best match" puts products with a name word starting the whole phrase first, newest after that.
     *
     * @param  Builder<Product>  $query
     * @param  array{q: string, category: list<string>, price: ?string, in_stock: bool, on_sale: bool, sort: string}  $filters
     */
    private function applySort(Builder $query, array $filters): void
    {
        $phrase = str_replace(['%', '_', '\\'], ' ', $filters['q']);

        match ($filters['sort']) {
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            'relevance' => $query->orderByRaw(
                'case when name like ? or name like ? then 0 else 1 end',
                ["{$phrase}%", "% {$phrase}%"],
            ),
            default => null,
        };

        $query->latest('published_at')->latest('id');
    }

    /**
     * One removable chip per applied filter, each linking to the same search without it.
     *
     * @param  array{q: string, category: list<string>, price: ?string, in_stock: bool, on_sale: bool, sort: string}  $filters
     * @param  Collection<int, Category>  $categories
     * @param  array<string, array{label: string, min: ?int, max: ?int}>  $priceRanges
     * @return list<array{label: string, url: string}>
     */
    private function activeFilters(array $filters, Collection $categories, array $priceRanges): array
    {
        $chips = $categories
            ->whereIn('slug', $filters['category'])
            ->map(fn (Category $category): array => [
                'label' => $category->name,
                'url' => $this->url([...$filters, 'category' => array_values(array_diff($filters['category'], [$category->slug]))]),
            ])
            ->values()
            ->all();

        if ($filters['price'] !== null) {
            $chips[] = ['label' => $priceRanges[$filters['price']]['label'], 'url' => $this->url([...$filters, 'price' => null])];
        }

        if ($filters['in_stock']) {
            $chips[] = ['label' => 'In stock', 'url' => $this->url([...$filters, 'in_stock' => false])];
        }

        if ($filters['on_sale']) {
            $chips[] = ['label' => 'On sale', 'url' => $this->url([...$filters, 'on_sale' => false])];
        }

        return $chips;
    }

    /**
     * The search URL for a set of filters, leaving out empty and default values.
     *
     * @param  array{q: string, category: list<string>, price: ?string, in_stock: bool, on_sale: bool, sort: string}  $filters
     */
    private function url(array $filters): string
    {
        $defaultSort = $filters['q'] === '' ? 'newest' : 'relevance';

        return route('search', array_filter([
            'q' => $filters['q'],
            'category' => $filters['category'],
            'price' => $filters['price'],
            'in_stock' => $filters['in_stock'] ? 1 : null,
            'on_sale' => $filters['on_sale'] ? 1 : null,
            'sort' => $filters['sort'] === $defaultSort ? null : $filters['sort'],
        ]));
    }
}
