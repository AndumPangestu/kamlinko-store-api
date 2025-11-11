<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductTagResource;
use App\Models\ProductTag;
use Illuminate\Http\Request;

class ProductTagController extends Controller
{
    public function index()
    {

        $productTags = ProductTag::all();
        if ($productTags->isEmpty()) {
            return $this->sendError(404, null, "Product Tag not found");
        }

        return $this->sendSuccess(200,  ProductTagResource::collection($productTags), "Product Tag retrieved successfully");
    }
}
