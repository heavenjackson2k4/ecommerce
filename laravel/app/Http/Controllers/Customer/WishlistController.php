<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\WishlistService;
use App\Services\RecommendationEventService;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class WishlistController extends Controller
{
    public function __construct(
        protected WishlistService $wishlistService,
        protected RecommendationEventService $eventService,
        protected RecommendationService $recommendationService,
    ) {
    }

    public function index(Request $request): View
    {
        $wishlists = $this->wishlistService->getWishlist($request->user());

        return view('customer.wishlist.index', compact('wishlists'));
    }

    public function count(Request $request): JsonResponse
    {
        return response()->json([
            'wishlist_count' => $this->wishlistService->count($request->user()),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $created = DB::transaction(function () use ($request, $product) {
            $created = $this->wishlistService->add($request->user(), $product);
            if ($created) {
                $this->eventService->record(
                    $request,
                    'wishlist.added',
                    [
                        'product_id' => (int) $product->id,
                        'product' => $this->recommendationService->productSnapshot($product),
                    ],
                    (int) $request->user()->id,
                );
            }

            return $created;
        });

        return redirect()->back()->with(
            'success',
            $created
                ? 'Đã thêm sản phẩm vào danh sách yêu thích.'
                : 'Sản phẩm đã có trong danh sách yêu thích.'
        );
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $removed = DB::transaction(function () use ($request, $product) {
            $removed = $this->wishlistService->remove($request->user(), $product);
            if ($removed) {
                $this->eventService->record(
                    $request,
                    'wishlist.removed',
                    [
                        'product_id' => (int) $product->id,
                        'product' => $this->recommendationService->productSnapshot($product),
                    ],
                    (int) $request->user()->id,
                );
            }

            return $removed;
        });

        return redirect()->back()->with(
            'success',
            $removed
                ? 'Đã xóa sản phẩm khỏi danh sách yêu thích.'
                : 'Sản phẩm không còn trong danh sách yêu thích.'
        );
    }
}
