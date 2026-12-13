<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CheckoutCart
{
    public const FEE_CENTAVOS = 1000;

    public static function signature(array $items): string
    {
        $lines = [];
        foreach ($items as $item) {
            $key = ($item['productId'] ?? $item['item_code'] ?? $item['id'] ?? '').'|'.($item['size'] ?? '');
            $lines[$key] = ($lines[$key] ?? 0) + (int) ($item['quantity'] ?? 0);
        }
        ksort($lines);

        return hash('sha256', json_encode($lines));
    }

    public function quote(array $items, bool $lockStock = false): array
    {
        Validator::make(['items' => $items], [
            'items' => 'required|array|min:1|max:100',
            'items.*' => 'required|array',
            'items.*.size' => 'required|string|max:30',
            'items.*.quantity' => 'required|integer|min:1|max:100',
        ])->validate();

        $normalized = [];
        $products = [];
        $totals = [];
        $sizes = [];
        $subtotal = 0;
        foreach ($items as $index => $item) {
            $code = $item['productId'] ?? $item['item_code'] ?? $item['id'] ?? null;
            $query = Product::where('is_active', true)->where(function ($query) use ($code) {
                $query->where('item_code', $code);
                if (is_numeric($code)) {
                    $query->orWhere('id', $code);
                }
            });
            $product = $lockStock ? $query->lockForUpdate()->first() : $query->first();
            if (!$product) {
                throw ValidationException::withMessages(["items.$index" => 'An item is no longer available. Please refresh your cart.']);
            }
            $qty = (int) $item['quantity'];
            $size = $item['size'];
            $totals[$product->id] = ($totals[$product->id] ?? 0) + $qty;
            $sizes[$product->id][$size] = ($sizes[$product->id][$size] ?? 0) + $qty;
            if ($totals[$product->id] > $product->current_stock || (is_array($product->sizes) && $sizes[$product->id][$size] > ($product->sizes[$size] ?? 0))) {
                throw ValidationException::withMessages(["items.$index" => "Not enough stock for {$product->name} ($size). Please update your cart."]);
            }
            $unitPrice = Product::priceForSize((float) $product->price, $size);
            $subtotal += (int) round($unitPrice * 100) * $qty;
            $normalized[] = ['productId' => $product->item_code, 'name' => $product->name, 'size' => $size, 'quantity' => $qty, 'price' => $unitPrice, 'image' => $product->image_path];
            $products[$product->id] = $product;
        }

        return ['items' => $normalized, 'amount_centavos' => $subtotal + self::FEE_CENTAVOS, 'products' => $products, 'quantities' => $totals, 'sizes' => $sizes];
    }
}
