<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductCategory;
use App\Http\Resources\ProductCategoryResource;
use App\Http\Resources\ProductCategoryHighlightedResource;

class ProductCategoryController extends Controller
{

    public function index()
    {
        $categories = ProductCategory::whereNull('parent_id')->with('children')->get();

        if ($categories->isEmpty()) {
            $this->sendSuccess(200, null, "Categories not found");
        }

        return $this->sendSuccess(200,  ProductCategoryResource::collection($categories), "Categories retrieved successfully");
    }

    public function retrieveHighlighted()
    {
        $categories = ProductCategory::where('put_on_highlight', true)->get();

        if ($categories->isEmpty()) {
            $this->sendSuccess(200, null, "Categories not found");
        }

        return $this->sendSuccess(200,  ProductCategoryHighlightedResource::collection($categories), "Categories retrieved successfully");
    }
}
