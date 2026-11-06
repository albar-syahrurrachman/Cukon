<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class ProductsController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::withCount('orderProducts')
            ->withSum('orderProducts as total_sold', 'qty')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
            'message' => 'Daftar produk berhasil dimuat.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'photo_url' => ['nullable', 'string', 'max:2048'],
            'is_active' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $product = Product::create([
            'name' => $request->name,
            'price' => $request->price,
            'stock' => $request->stock,
            'photo_url' => $request->photo_url,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product),
            'message' => 'Produk berhasil ditambahkan.',
        ], Response::HTTP_CREATED);
    }

    public function show(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product),
            'message' => 'Detail produk.',
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'photo_url' => ['nullable', 'string', 'max:2048'],
            'is_active' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $product->update($request->only([
            'name', 'price', 'stock', 'photo_url', 'is_active',
        ]));

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product->fresh()),
            'message' => 'Produk berhasil diperbarui.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        if ($product->orderProducts()->exists()) {
            $product->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'data' => null,
                'message' => 'Produk dinonaktifkan karena sudah memiliki riwayat transaksi.',
            ]);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Produk berhasil dihapus.',
        ]);
    }
}
