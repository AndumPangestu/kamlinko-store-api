<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Http\Resources\BannerResource;

class BannerController extends Controller
{
    public function index()
    {

        $banners = Banner::get();

        if ($banners->isEmpty()) {
            return $this->sendSuccess(200, null, "Banners not found");
        }


        return $this->sendSuccess(200,  BannerResource::collection($banners), "Banners retrieved successfully");
    }
}
