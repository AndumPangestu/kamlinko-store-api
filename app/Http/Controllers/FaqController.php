<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\Request;
use App\Http\Resources\FaqResource;

class FaqController extends Controller
{
    public function index()
    {
        $faqs = Faq::orderBy('created_at', 'asc')->get();

        if ($faqs->isEmpty()) {
            return $this->sendSuccess(200, null, "Faq not found");
        }

        return $this->sendSuccess(200, FaqResource::collection($faqs), "Faq retrieved successfully");
    }
}
