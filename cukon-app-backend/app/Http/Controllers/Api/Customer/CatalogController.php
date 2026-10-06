<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ServiceResource;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    public function index(): JsonResponse
    {
        $services = Service::where('is_active', true)->get();

        $products = Product::where('is_active', true)
            ->where('stock', '>', 0)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'services' => ServiceResource::collection($services),
                'products' => ProductResource::collection($products),
            ],
            'message' => 'Katalog berhasil dimuat.',
        ]);
    }

    public function products(): JsonResponse
    {
        $products = Product::where('is_active', true)
            ->where('stock', '>', 0)
            ->get();

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
            'message' => 'Daftar produk berhasil dimuat.',
        ]);
    }
}
