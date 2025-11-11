<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\WishlistRequest;
use App\Http\Resources\WishlistResource;
use App\Http\Requests\WishlistFilterRequest;

class WishlistController extends Controller
{
    public function index(WishlistFilterRequest $request)
    {


        $query = Wishlist::where('user_id', $request->user()->id)->with('productType');

        $pagination = null;
        if ($request->has('paginate') && $request->paginate) {

            $perPage = $request->input('per_page', 5);
            $wishlists = $query->paginate($perPage);

            $pagination = [
                'total' => $wishlists->total(),
                'current_page' => $wishlists->currentPage(),
                'last_page' => $wishlists->lastPage(),
                'per_page' => $wishlists->perPage(),
                'from' => $wishlists->firstItem(),
                'to' => $wishlists->lastItem(),
            ];
        } else {

            if ($request->has('limit') && $request->limit) {
                $wishlists = $query->limit($request->limit)->get();
            } else {
                $wishlists = $query->get();
            }
        }

        return $this->sendSuccess(200, WishlistResource::collection($wishlists), "Carts retrieved successfully", $pagination);
    }


    public function create(WishlistRequest $request)
    {

        try {

            DB::transaction(function () use ($request, &$wishlist) {
                $wishlist = Wishlist::updateOrCreate(
                    [
                        'user_id' => $request->user()->id,
                        'product_type_id' => $request->product_type_id,
                    ]
                );
            });

            return $this->sendSuccess(200, new WishlistResource($wishlist), "Product added to wishlist successfully");
        } catch (\Exception $e) {
            return $this->sendError(500, null, "Internal server error");
        }
    }

    public function delete($id)
    {
        $userId = auth()->id();

        $wishlist = Wishlist::where('id', $id)->where('user_id', $userId)->first();

        if (!$wishlist) {
            return $this->sendError(404, null, "Cart not found");
        }

        try {
            $wishlist->delete();
            return $this->sendSuccess(200, null, "wishlist deleted successfully");
        } catch (\Exception $e) {
            return $this->sendError(500, null, "Internal server error");
        }
    }
}
