<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\RecommendationEventService;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommendationFeedbackController extends Controller
{
    public function __invoke(Request $request, RecommendationEventService $events): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|in:recommendation.impressed,recommendation.clicked,product.scrolled',
            'product_id' => 'required|integer|min:1|exists:products,id',
        ]);
        $user = $request->user();

        $events->record(
            $request,
            $data['type'],
            ['product_id' => (int) $data['product_id']],
            $user?->isCustomer() ? (int) $user->id : null,
        );

        return response()->json(['accepted' => true], 202);
    }

    public function rate(
        Request $request,
        Product $product,
        RecommendationEventService $events,
        RecommendationService $recommendations,
    ): JsonResponse {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
        ]);
        abort_unless($request->user()?->isCustomer(), 403);

        $events->record(
            $request,
            'product.rated',
            [
                'product_id' => (int) $product->id,
                'rating' => (int) $data['rating'],
                'product' => $recommendations->productSnapshot($product),
            ],
            (int) $request->user()->id,
        );

        return response()->json(['accepted' => true], 202);
    }
}
