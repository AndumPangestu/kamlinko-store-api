<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandFilterRequest;
use App\Models\Brand;
use Illuminate\Http\Request;
use App\Http\Resources\BrandResource;

class BrandController extends Controller
{
    public function index(BrandFilterRequest $request)
    {
        $query = Brand::query("*");


        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $pagination = null;

        if ($request->has('paginate') && $request->paginate) {

            $perPage = $request->input('per_page', 12);
            $brands = $query->paginate($perPage);

            $pagination = [
                'total' => $brands->total(),
                'current_page' => $brands->currentPage(),
                'last_page' => $brands->lastPage(),
                'per_page' => $brands->perPage(),
                'from' => $brands->firstItem(),
                'to' => $brands->lastItem(),
            ];
        } else {
            $brands = $query->get();
        }



        if ($brands->isEmpty()) {
            return $this->sendSuccess(200, null, "Brand not found");
        }

        return $this->sendSuccess(200,  BrandResource::collection($brands), "Brands retrieved successfully", $pagination);
    }
}
