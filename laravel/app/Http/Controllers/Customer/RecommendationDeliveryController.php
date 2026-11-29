<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommendationDeliveryController extends Controller
{
    public function __invoke(
        Request $request,
        RecommendationService $recommendations,
    ): JsonResponse {
        $data = $request->validate([
            'product_id' => 'nullable|integer|min:1|exists:products,id',
        ]);
        $user = $request->user();
        $items = $recommendations->recommendationsFor(
            $user?->isCustomer() ? (int) $user->id : null,
            $request->attributes->get('anonymous_id'),
            isset($data['product_id']) ? (int) $data['product_id'] : null,
        );
        $clientItems = $recommendations->clientItems($items);
        if ($clientItems === []) {
            $clientItems = $recommendations->fallbackItems(
                isset($data['product_id']) ? (int) $data['product_id'] : null,
            );
        }

        return response()->json([
            'items' => $clientItems,
        ]);
    }
}
