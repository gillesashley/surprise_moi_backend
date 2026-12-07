<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SpecialOfferResource;
use App\Models\SpecialOffer;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublicSpecialOfferController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $cacheKey = "special_offers:page:{$page}";

        $payload = Cache::remember($cacheKey, CacheService::TTL_SPECIAL_OFFERS, function () use ($page) {
            $offers = SpecialOffer::query()
                ->current()
                ->with(['product.shop', 'product.images'])
                ->latest()
                ->paginate(15, ['*'], 'page', $page);

            return SpecialOfferResource::collection($offers)->response()->getData(true);
        });

        return response()->json($payload, 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }
}
