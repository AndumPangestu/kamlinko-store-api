<?php

namespace App\Http\Controllers;


use App\Models\Cart;
use App\Models\ProductType;
use App\Http\Requests\CartRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\CartResource;

class CartController extends Controller
{
    public function retrieve()
    {
        $userId = auth()->id();


        $carts = Cart::with('productType')
            ->where('user_id', $userId)
            ->get();


        if ($carts->isEmpty()) {
            return $this->sendSuccess(200, null, "Cart is empty");
        }


        $cartItems = $carts->map(function ($cart) {

            $stock = $cart->productType->stock;
            $quantity = $cart->quantity;

            if ($stock < $quantity) {
                $cart->quantity = $stock;
                $cart->save();
                $quantity = $stock;
            }

            $quantityText = $quantity > 1 ? " (x{$quantity})" : '';

            return [
                'product' => "{$cart->productType->product->name} - {$cart->productType->name}{$quantityText}",
                'subtotal' => $cart->productType->fix_price * $quantity,
            ];
        });

        $total = $cartItems->sum('subtotal');


        $summary = [
            'cartItems' => $cartItems,
            'subtotal' => $total,
            'total' => $total,
        ];


        $data = [
            'summary' => $summary,
            'carts' => CartResource::collection($carts),
        ];

        return $this->sendSuccess(200, $data, "Carts retrieved successfully");
    }


    function calculateDiscount($valuePercentage, $valueFixed, $baseAmount)
    {
        if ($valuePercentage > 0) {
            return min(($baseAmount * $valuePercentage) / 100, $valueFixed > 0 ? $valueFixed : $baseAmount);
        }
        return $valueFixed > $baseAmount ? $baseAmount : $valueFixed;
    }


    public function create(CartRequest $request)
    {
        $userId = auth()->id();


        $productStock = ProductType::where('id', $request->product_type_id)->value('stock');

        $existingCartQuantity = Cart::where('user_id', $userId)
            ->where('product_type_id', $request->product_type_id)
            ->value('quantity') ?? 0;


        $newCartQuantity = $existingCartQuantity + $request->quantity;

        if ($productStock < $newCartQuantity) {
            return $this->sendError(400, null, "Product stock is not enough");
        }

        try {
            DB::transaction(function () use ($userId, $request, $newCartQuantity, &$cart) {
                $cart = Cart::updateOrCreate(
                    [
                        'user_id' => $userId,
                        'product_type_id' => $request->product_type_id,
                    ],
                    [
                        'quantity' => $newCartQuantity,
                    ]
                );
            });

            return $this->sendSuccess(200, new CartResource($cart), "Cart created successfully");
        } catch (\Exception $e) {
            return $this->sendError(500, null, "Internal server error");
        }
    }



    public function update(CartRequest $request, $id)
    {
        $userId = auth()->id();

        $cart = Cart::where('id', $id)->where('user_id', $userId)->first();

        if (!$cart) {
            return $this->sendError(404, null, "Cart not found");
        }

        $productStock = ProductType::where('id', $request->product_type_id)->value('stock');

        if ($productStock < $request->quantity) {
            return $this->sendError(400, null, "Product stock is not enough");
        }


        try {
            DB::transaction(function () use ($cart, $request) {
                $cart->update([
                    'product_type_id' => $request->product_type_id,
                    'quantity' => $request->quantity,
                ]);
            });
            return $this->sendSuccess(200, null, "Cart updated successfully");
        } catch (\Exception $e) {
            return $this->sendError(500, null, "Internal server error");
        }
    }


    public function delete($id)
    {
        $userId = auth()->id();

        $cart = Cart::where('id', $id)->where('user_id', $userId)->first();

        if (!$cart) {

            return $this->sendError(404, null, "Cart not found");
        }

        try {
            $cart->delete();
            return $this->sendSuccess(200, null, "Cart deleted successfully");
        } catch (\Exception $e) {
            return $this->sendError(500, null, "Internal server error");
        }
    }
}
