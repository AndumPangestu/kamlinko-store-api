<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductFilterRequest;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ProductDetailResource;
use App\Models\SearchHistory;

class ProductController extends Controller
{


    public function index(ProductFilterRequest $request)
    {

        $query = Product::select(
            'products.id as id',
            'product_types.id as type_id',
            'products.name as name',
            'products.slug as slug',
            'product_types.discount_percentage as discount_percentage',
            'product_types.discount_fixed as discount_fixed',
            'product_types.price as price',
            DB::raw('CASE
                        WHEN discount_percentage > 0 AND discount_fixed > 0 THEN
                            price - LEAST(price * discount_percentage / 100, discount_fixed)
                        WHEN discount_percentage > 0 THEN
                            price - price * discount_percentage / 100
                        ELSE
                            price - discount_fixed
                    END as fix_price'),
            DB::raw('( SELECT SUM(product_types.total_sales) FROM product_types where product_types.product_id = products.id) as total_sales'),
            DB::raw('( SELECT SUM(product_types.stock) FROM product_types where product_types.product_id = products.id) as stock'),
        )->join('product_types', function ($join) {
            $join->on('products.id', '=', 'product_types.product_id')
                ->whereRaw('product_types.id = (
                SELECT pt.id
                FROM product_types pt
                WHERE pt.product_id = products.id
                ORDER BY pt.price ASC
                LIMIT 1
            )');
        })->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->leftJoin('product_tags', 'products.tag_id', '=', 'product_tags.id');




        // Filter berdasarkan pencarian
        if ($request->has('search')) {
            $query->where(function ($query) use ($request) {
                $query->where('products.name', 'like', '%' . $request->search . '%')
                    ->orwhere('product_types.name', 'like', '%' . $request->search . '%')
                    ->orwhere('product_categories.name', 'like', '%' . $request->search . '%')
                    ->orwhere('product_tags.name', 'like', '%' . $request->search . '%');
            });

            $searchHistory = SearchHistory::where('keyword', strtolower($request->search))->first();

            if (!$searchHistory) {
                SearchHistory::create([
                    'keyword' => strtolower($request->search),
                ]);
            } else {
                $searchHistory->increment('count');
            }
        }

        // Filter berdasarkan parameter query
        if ($request->has('category_id') && $request->category_id) {

            $categories = DB::select("
            WITH RECURSIVE category_hierarchy AS (
                SELECT id, parent_id FROM product_categories WHERE id = :category_id
                UNION ALL
                SELECT c.id, c.parent_id FROM product_categories c
                INNER JOIN category_hierarchy ch ON c.parent_id = ch.id
            )
            SELECT id FROM category_hierarchy;
        ", ['category_id' => $request->category_id]);

            $categoryIds = array_map(fn($category) => $category->id, $categories);
            $query->whereIn('category_id', $categoryIds)->get();
        }


        if ($request->has('brand_id') && $request->brand_id) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->has('tag_id') && $request->tag_id) {
            $query->where('tag_id', $request->tag_id);
        }

        if ($request->has('min_price') && $request->min_price) {
            $query->having('fix_price', '>=', $request->min_price);
        }
        if ($request->has('max_price') && $request->max_price) {
            $query->having('fix_price', '<=', $request->max_price);
        }

        if ($request->has('highlighted') && $request->highlighted) {
            $query->where('products.put_on_highlight', true);
        }

        if ($request->has('best_seller') && $request->best_seller) {
            $query->orderBy('total_sales', 'desc');
        }

        if ($request->has('sort') && $request->sort) {

            $split = explode('_', $request->sort);
            $query = $query->orderBy($split[0], $split[1]);
        }

        $pagination = null;

        if ($request->has('paginate') && $request->paginate) {

            $perPage = $request->input('per_page', 12);
            $products = $query->paginate($perPage);

            $pagination = [
                'total' => $products->total(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ];
        } else {

            if ($request->has('limit') && $request->limit) {
                $products = $query->limit($request->limit)->get();
            } else {
                $products = $query->get();
            }
        }


        if ($products->isEmpty()) {
            $this->sendSuccess(200, null, "Product not found");
        }



        return $this->sendSuccess(200, ProductResource::collection($products), "All products retrieved successfully", $pagination);
    }



    public function retrieve($product)
    {
        $product = Product::where('id', $product)->orWhere('slug', $product)->with('category', 'brand', 'tag', 'types')->first();

        if (!$product) {
            return $this->sendError(404, null, "Product not found");
        }

        $product->increment('views');

        return $this->sendSuccess(200, new ProductDetailResource($product), "Product details retrieved successfully");
    }
}
