<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressCityRequest;
use App\Http\Requests\AddressSubdistrictRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class AddressController extends Controller
{
    public function getProvinces()
    {
        $provinces = Cache::get('provinces');

        if (!$provinces) {
            $response = Http::withHeaders([
                'key' => env('RAJAONGKIR_API_KEY'),
            ])->get('https://rajaongkir.komerce.id/api/v1/destination/province');

            if (!$response->successful()) {
                return $this->sendError(599, null, "Internal server error");
            }

            $provinces = $response->json()['data'];
            Cache::put('provinces', $provinces, now()->addDay());
        }


        return $provinces;
    }

    public function getCities(AddressCityRequest $request)
    {
        $provinceName = strtolower($request->province_name);

        $cities = Cache::get($provinceName);

        if (!$cities) {

            $response = Http::withHeaders([
                'key' => env('RAJAONGKIR_API_KEY'),
            ])->get("https://rajaongkir.komerce.id/api/v1/destination/city/{$request->province_id}");

            if (!$response->successful()) {
                return $this->sendError(599, null, "Internal server error");
            }

            $cities = $response->json()['data'];
            Cache::put($provinceName, $cities, now()->addDay());
        }

        return $cities;
    }


    public function getSubdistricts(AddressSubdistrictRequest $request)
    {

        $cityName = strtolower($request->city_name);

        $subdistricts = Cache::get($cityName);

        if (!$subdistricts) {

            $response = Http::withHeaders([
                'key' => env('RAJAONGKIR_API_KEY'),
            ])->get("https://rajaongkir.komerce.id/api/v1/destination/district/{$request->city_id}");

            if (!$response->successful()) {
                return $this->sendError(599, null, "Internal server error");
            }

            $subdistricts = $response->json()['data'];
            Cache::put($cityName, $subdistricts, now()->addDay());
        }

        return $subdistricts;
    }
}
