<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\RecommendationEventService;
use App\Services\RecommendationService;
use App\Services\WishlistService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected WishlistService $wishlistService;
    protected CategoryService $categoryService;
    protected RecommendationService $recommendationService;
    protected RecommendationEventService $eventService;

    public function __construct(
        WishlistService $wishlistService,
        CategoryService $categoryService,
        RecommendationService $recommendationService,
        RecommendationEventService $eventService,
    ) {
        $this->wishlistService = $wishlistService;
        $this->categoryService = $categoryService;
        $this->recommendationService = $recommendationService;
        $this->eventService = $eventService;
    }

    public function index(Request $request)
    {
        $query = $this->wishlistService->withWishlistStatus(
            Product::where('status', 'active'),
            $request->user()
        );

        $categories = $this->categoryService->getActiveCategories();
        if ($request->filled('category')) {
            $category = $categories->firstWhere('slug', $request->category);
            abort_unless($category, 404);
            $categoryIds = $this->categoryService
                ->getActiveChildrenByParentSlug($category->slug, $categories)
                ->pluck('id');
            $categoryIds->push($category->id);
            $query->whereIn('category_id', $categoryIds);
        }

        if ($request->has('price')) {
            $range = explode('-', $request->price);
            if (count($range) == 2) {
                $query->whereBetween('base_price', [$range[0], $range[1]]);
            } elseif (str_ends_with($request->price, '+')) {
                $min = (int) rtrim($request->price, '+');
                $query->where('base_price', '>=', $min);
            }
        }

        $sizes = $request->filled('sizes') ? explode(',', $request->sizes) : [];
        $studTypes = $request->filled('stud_types') ? explode(',', $request->stud_types) : [];
        if ($sizes || $studTypes) {
            $query->where(function ($q) use ($sizes, $studTypes) {
                $q->where(function ($q) use ($sizes, $studTypes) {
                    $q->where('product_type', 'SHOE')
                        ->whereHas('shoesVariants', function ($q) use ($sizes, $studTypes) {
                            $q->where('status', 'active')->where('quantity', '>', 0);
                            if ($sizes) {
                                $q->whereIn('size', $sizes);
                            }
                            if ($studTypes) {
                                $q->whereIn('stud_type', $studTypes);
                            }
                        });
                });
                if ($sizes && !$studTypes) {
                    $q->orWhere(function ($q) use ($sizes) {
                        $q->where('product_type', 'CLOTH')
                            ->whereHas('clothesVariants', function ($q) use ($sizes) {
                                $q->whereIn('size', $sizes)
                                    ->where('status', 'active')->where('quantity', '>', 0);
                            });
                    });
                }
            });
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $sort = $request->input('sort', 'newest');
        switch ($sort) {
            case 'price_asc': $query->orderBy('base_price', 'asc'); break;
            case 'price_desc': $query->orderBy('base_price', 'desc'); break;
            default: $query->orderBy('created_at', 'desc');
        }

        $products = $query
            ->orderBy('id', 'desc')
            ->with(['category', 'shoe.images', 'cloth.images', 'shoesVariants', 'clothesVariants'])
            ->paginate(12)->withQueryString();
        if (filled($request->input('search'))) {
            $this->eventService->record(
                $request,
                'search.performed',
                [
                    'query' => mb_substr((string) $request->input('search'), 0, 200),
                    'category' => $request->input('category'),
                    'price' => $request->input('price'),
                    'result_count' => $products->total(),
                ],
                $request->user()?->isCustomer() ? (int) $request->user()->id : null,
            );
        }
        $selectedCategory = $request->category;
        $categorySidebar = $this->categoryService->getCategorySidebarData(
            $categories,
            $selectedCategory,
            $request->only(['sizes', 'stud_types'])
        );

        return view('customer.products.index', compact('products', 'categories', 'selectedCategory', 'categorySidebar'));
    }

    public function show(Request $request, $slug)
    {
        $user = auth()->user();
        $product = $this->wishlistService->withWishlistStatus(
            Product::where('slug', $slug)->where('status', 'active'),
            $user
        )
            ->with([
                'category',
                'shoe.images' => fn ($query) => $query
                    ->orderByDesc('is_primary')
                    ->orderBy('display_order')
                    ->orderBy('id'),
                'cloth.images' => fn ($query) => $query
                    ->orderByDesc('is_primary')
                    ->orderBy('display_order')
                    ->orderBy('id'),
                'shoesVariants',
                'clothesVariants',
            ])
            ->firstOrFail();

        $relatedProducts = $this->wishlistService->withWishlistStatus(
            Product::where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->where(function ($query) {
                        $query->where('product_type', 'SHOE')
                            ->whereHas('shoesVariants', function ($query) {
                                $query->where('status', 'active')->where('quantity', '>', 0);
                            });
                    })->orWhere(function ($query) {
                        $query->where('product_type', 'CLOTH')
                            ->whereHas('clothesVariants', function ($query) {
                                $query->where('status', 'active')->where('quantity', '>', 0);
                            });
                    });
                }),
            $user
        )
            ->with([
                'category',
                'shoe.images' => fn ($query) => $query
                    ->orderByDesc('is_primary')
                    ->orderBy('display_order')
                    ->orderBy('id'),
                'cloth.images' => fn ($query) => $query
                    ->orderByDesc('is_primary')
                    ->orderBy('display_order')
                    ->orderBy('id'),
                'shoesVariants',
                'clothesVariants',
            ])
            ->limit(4)
            ->get();

        $userId = $user?->isCustomer() ? (int) $user->id : null;
        $recommendationItems = $this->recommendationService->trackAndRecommend(
            $request,
            $product,
            $userId,
            'product.viewed',
        );
        $recommendationProducts = $this->recommendationService->productsFor(
            $recommendationItems,
        );
        $recommendationReasons = collect($recommendationItems)
            ->keyBy('product_id')
            ->map(fn (array $item) => (string) ($item['reason'] ?? ''));

        $images = $product->product_type === 'SHOE'
            ? ($product->shoe?->images ?? collect())
            : ($product->cloth?->images ?? collect());
        $imagesByColor = $images->groupBy('color');
        $defaultImage = $images->firstWhere('is_primary', true) ?? $images->first();
        $defaultColor = $defaultImage?->color;
        $sizes = $product->variants->pluck('size')->unique();

        if ($product->product_type === 'SHOE') {
            $sizes = $sizes->sortBy(fn ($size) => (float) $size)->values();
        } else {
            $sizeOrder = array_flip(['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL']);
            $sizes = $sizes
                ->sortBy(fn ($size) => [
                    $sizeOrder[strtoupper($size)] ?? count($sizeOrder),
                    strtoupper($size),
                ])
                ->values();
        }

        return view('customer.products.show', compact(
            'product',
            'relatedProducts',
            'recommendationProducts',
            'recommendationReasons',
            'imagesByColor',
            'defaultImage',
            'defaultColor',
            'sizes'
        ));
    }
}
