<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ShippingService;
use App\Http\Requests\ShippingRequest;

class ShippingController extends Controller
{

    protected $shippingService;

    public function __construct(ShippingService $shippingService)
    {
        $this->shippingService = $shippingService;
    }

    public function calculateShippingCost(ShippingRequest $request)
    {
        $costs = $this->shippingService->getListShippingCost($request);
        return $this->SendSuccess(200, $costs, "Shipping cost calculated successfully");
    }
}
