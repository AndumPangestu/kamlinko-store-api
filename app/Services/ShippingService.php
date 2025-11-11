<?php

namespace App\Services;

use App\Http\Requests\ShippingRequest;
use App\Models\UserAddress;
use App\Traits\ResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

class ShippingService
{
    use ResponseTrait;

    protected $branchStores = [
        "sinar abadi home centre" => [
            "province" => "jawa barat",
            "city" => "kota bogor",
            "subdistrict" => "Bogor Selatan - Kota",
            'latitude' => -6.616407107922632,
            'longitude' => 106.8048527952075
        ],
        "sinar abadi sindang barang" => [
            "province" => "jawa barat",
            "city" => "kota bogor",
            "subdistrict" => "Bogor Barat - Kota",
            'latitude' => -6.580276307825235,
            'longitude' => 106.76687117116437
        ]

    ];

    public function getPlaceId($provinceName, $cityName, $subdistrictName = null)
    {
        // Cek data di Redis
        $provinceName = strtolower($provinceName);
        $cityName = strtolower($cityName);
        $subdistrictName = strtolower($subdistrictName);

        $subdistricts = Cache::get($cityName);

        if (!$subdistricts) {

            $provinces = $this->getProvincesFromCacheOrAPI();

            if (!$provinces) {
                return $this->SendError(500, null, "Internal server error");
            }

            $provinceId = $this->getId($provinces, $provinceName);

            if (!$provinceId) {
                return $this->SendError(404, null, "Province not found");
            }

            $cities = $this->getCitiesFromAPI($provinceName, $provinceId);

            if (!$cities) {
                return $this->SendError(500, null, "Internal server error");
            }


            $cityParse = $this->parseCityTypeAndName($cityName);

            if (!$cityParse) {
                throw new Exception("Invalid city name", 404);
            }


            $cityId = $this->getId($cities, $cityParse['name']);

            if (!$cityId) {
                return $this->SendError(404, null, "City not found");
            }


            $subdistricts = $this->getSubdistrictsFromAPI($cityName, $cityId);

            if (!$subdistricts) {
                return $this->SendError(500, null, "Internal server error");
            }
        }


        $subdistrictId = $this->getId($subdistricts, $subdistrictName);

        if (!$subdistrictId) {
            return $this->SendError(404, null, "Subdistrict not found");
        }

        return $subdistrictId;
    }



    private function getProvincesFromCacheOrAPI()
    {
        $provinces = Cache::get('provinces');

        if (!$provinces) {
            $response = Http::withHeaders([
                'key' => env('RAJAONGKIR_API_KEY'),
            ])->get('https://rajaongkir.komerce.id/api/v1/destination/province');

            if (!$response->successful()) {
                return null;
            }

            $provinces = $response->json()['data'];
            Cache::put('provinces', $provinces, now()->addDay());
        }


        return $provinces;
    }


    private function getCitiesFromAPI($provinceName, $provinceId)
    {

        $cities = Cache::get($provinceName);

        if (!$cities) {

            $response = Http::withHeaders([
                'key' => env('RAJAONGKIR_API_KEY'),
            ])->get("https://rajaongkir.komerce.id/api/v1/destination/city/{$provinceId}");

            if (!$response->successful()) {
                return null;
            }

            $cities = $response->json()['data'];
            Cache::put($provinceName, $cities, now()->addDay());
        }

        return $cities;
    }


    private function getSubdistrictsFromAPI($cityName, $cityId)
    {

        $subdistricts = Cache::get($cityName);

        if (!$subdistricts) {

            $response = Http::withHeaders([
                'key' => env('RAJAONGKIR_API_KEY'),
            ])->get("https://rajaongkir.komerce.id/api/v1/destination/district/{$cityId}");



            if (!$response->successful()) {
                return null;
            }

            $subdistricts = $response->json()['data'];
            Cache::put($cityName, $subdistricts, now()->addDay());
        }

        return $subdistricts;
    }




    private function getId($data, $name)
    {
        return collect($data)->first(function ($item) use ($name) {
            return strtolower($item['name']) === strtolower($name);
        })['id'] ?? null;
    }



    public function calculateShippingCost(Request $request)
    {

        $originId = $this->getPlaceId($request->province_origin, $request->city_origin, $request->subdistrict_origin);
        $destinationId = $this->getPlaceId($request->province_destination, $request->city_destination, $request->subdistrict_destination);



        $couriers = "";
        for ($i = 0; $i < count($request->courier); $i++) {
            $couriers .= $request->courier[$i];

            if ($i < count($request->courier) - 1) {
                $couriers .= ":";
            }
        }



        $response = Http::withHeaders([
            'key' => env('RAJAONGKIR_API_KEY'),
        ])->asForm()
            ->post('https://rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost', [
                'origin' => $originId,
                'destination' => $destinationId,
                'weight' => $request->weight,
                'courier' => $couriers,
            ]);



        if (!$response->successful()) {
            return $this->SendError(500, null, "Internal server error");
        }


        $data = $response->json()['data'];


        $distance = $this->calculateDistance($request->latitude_origin, $request->longitude_origin, $request->latitude_destination, $request->longitude_destination);


        $resultTransformed = [
            [
                'name' => "Shop Courier",
                'delivery_method' => "shop courier",
                'delivery_service' => "shop courier",
                'cost' => 10000 * $distance,
                'estimation' => null
            ],
            [
                'name' => "Pick Up",
                'delivery_method' => "pick up",
                'delivery_service' => "pick up",
                'cost' => 0,
                'estimation' => null
            ],
        ];



        $transformedFromResults = collect($data)->map(function ($item) {
            return [
                'name' => "{$item['name']} - {$item['service']}",
                'delivery_method' => $item['code'],
                'delivery_service' => $item['service'],
                'cost' => $item['cost'],
                'estimation' => $item['etd'],
            ];
        })->toArray();


        $resultTransformed = array_merge($resultTransformed, $transformedFromResults);


        return $resultTransformed;
    }

    function calculateDistance($originLat, $originLng, $destinationLat, $destinationLng)
    {
        $url = "http://router.project-osrm.org/route/v1/driving/{$originLng},{$originLat};{$destinationLng},{$destinationLat}";

        // Kirim permintaan
        $response = Http::get($url, [
            'overview' => 'false', // Jangan sertakan data rute detail
            'geometries' => 'geojson',
        ]);

        $data = $response->json();

        if (isset($data['routes'][0]['distance'])) {
            // Jarak dalam meter
            $distanceInMeters = $data['routes'][0]['distance'];
            // Konversi ke kilometer
            return $distanceInMeters / 1000;
        }


        return $this->SendError(500, null, "Internal server error");
    }

    public function getListShippingCost($data)
    {
        $storeAddress = $this->branchStores[strtolower($data['branch_store'])];

        $userAddress = UserAddress::where('user_id', auth()->user()->id)
            ->where('is_default', true)
            ->first();

        if (!$userAddress) {
            return $this->SendError(404, null, "User default address not found");
        }

        $request = new Request([
            'province_origin' => $storeAddress['province'],
            'city_origin' => $storeAddress['city'],
            'subdistrict_origin' => $storeAddress['subdistrict'],
            'latitude_origin' => $storeAddress['latitude'],
            'longitude_origin' => $storeAddress['longitude'],
            'province_destination' => $userAddress->province,
            'city_destination' => $userAddress->city,
            'subdistrict_destination' => $userAddress->subdistrict,
            'latitude_destination' => $userAddress->latitude,
            'longitude_destination' => $userAddress->longitude,
            'weight' => $data['weight'],
            'courier' => ['jne', 'tiki'],
        ]);

        $costs = $this->calculateShippingCost($request);

        if (!$costs || empty($costs)) {
            return $this->SendError(404, null, "Shipping cost service not found");
        }

        $result = [
            'distance' => ceil($this->calculateDistance(
                $request->latitude_origin,
                $request->longitude_origin,
                $request->latitude_destination,
                $request->longitude_destination
            )),
            'shippings' => $costs,
        ];

        return $result;
    }


    public function getShippingCost($shippingData)
    {

        $costs = $this->getListShippingCost([
            'branch_store' => $shippingData['branch_store'],
            'weight' =>  $shippingData['weight']
        ]);

        $method = strtolower($shippingData['delivery_method']);
        $service = strtolower($shippingData['delivery_service']);


        $result = collect($costs['shippings'])->first(function ($item) use ($method, $service) {
            return strtolower($item['delivery_method']) === strtolower($method)
                && strtolower($item['delivery_service']) === strtolower($service);
        });

        $cost = $result['cost'];

        if (!$cost && $result['delivery_method'] !== 'pick up') {
            return $this->SendError(404, null, "Shipping cost not found");
        }

        return $cost;
    }



    public function getProvinceId($provinceName)
    {
        $provinceName = strtolower($provinceName);

        $provinces = $this->getProvincesFromCacheOrAPI();

        if (!$provinces) {
            return $this->SendError(500, null, "Internal server error");
        }

        $provinceId = $this->getId($provinces, $provinceName);

        if (!$provinceId) {
            throw new Exception("Province not found", 404);
        }


        return $provinceId;
    }

    public function getCityId($provinceId, $provinceName, $cityName)
    {
        $provinceName = strtolower($provinceName);
        $cityName = strtolower($cityName);

        $cities = $this->getCitiesFromAPI($provinceName, $provinceId);

        if (!$cities) {
            return $this->SendError(500, null, "Internal server error");
        }

        $cityParse = $this->parseCityTypeAndName($cityName);

        if (!$cityParse) {
            throw new Exception("Invalid city name", 404);
        }

        $cityId = $this->getId($cities, $cityParse['name']);


        if (!$cityId) {
            throw new Exception("City not found", 404);
        }

        return $cityId;
    }

    public function getSubdistrictId($cityId, $cityName, $subdistrictName)
    {
        $cityName = strtolower($cityName);
        $subdistrictName = strtolower($subdistrictName);

        $subdistricts = $this->getSubdistrictsFromAPI($cityName, $cityId);

        if (!$subdistricts) {
            return $this->SendError(500, null, "Internal server error");
        }

        $subdistrictId = $this->getId($subdistricts, $subdistrictName);

        if (!$subdistrictId) {
            throw new Exception("Subdistrict not found", 404);
        }

        return $subdistrictId;
    }


    function parseCityTypeAndName(string $city)
    {
        if (preg_match('/^(Kabupaten|Kota)\s(.+)$/i', $city, $matches)) {
            return [
                'type' => strtolower($matches[1]), // 'kabupaten' atau 'kota'
                'name' => $matches[2],           // Nama kota
            ];
        }

        // Jika string tidak cocok dengan format
        return null;
    }
}
