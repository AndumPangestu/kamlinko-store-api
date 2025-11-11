<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\UserAddress;
use App\Events\EmailChanged;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\UserResource;
use App\Http\Requests\UserUpdateRequest;
use App\Http\Requests\AddressUpdateRequest;
use App\Services\ShippingService;

class UserController extends Controller
{



    public function retrieve(Request $request, ShippingService $shippingService)
    {

        try {

            $user = $request->user();


            if ($user->address) {
                $user->address->provinceId = $shippingService->getProvinceId($user->address->province);
                $user->address->cityId = $shippingService->getCityId($user->address->provinceId, $user->address->province, $user->address->city);
                $user->address->subdistrictId = $shippingService->getSubdistrictId($user->address->cityId, $user->address->city, $user->address->subdistrict);
            }

            return $this->sendSuccess(200, new UserResource($user), "Current user retrieved successfully");
        } catch (\Exception $e) {
            return $this->sendError(500, $e->getMessage(), "Internal server error");
        }
    }

    public function update(UserUpdateRequest $request, ShippingService $shippingService)
    {


        try {

            DB::beginTransaction();


            $user = $request->user();

            $user->fill($request->validated());

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
                $user->sendEmailVerificationNotification();
            }

            $request->user()->save();


            if ($request->filled('address') && $request->filled('province') && $request->filled('subdistrict') && $request->filled('city') && $request->filled('zip')) {



                $userAddress = UserAddress::where(['user_id' => $user->id, 'is_default' => true])->first();
                if ($userAddress === null) {
                    $transactionExists = false;
                } else {
                    $transactionExists = Transaction::where([
                        'user_id' => $user->id,
                        'user_address_id' => $userAddress->id,
                    ])->exists();
                }

                $data = [
                    'user_id' => $user->id,
                    'receiver_name' => $user->name,
                    'address' => $request->address,
                    'province' => $request->province,
                    'subdistrict' => $request->subdistrict,
                    'city' => $request->city,
                    'zip' => $request->zip,
                    'latitude' => $request->latitude,
                    'longitude' => $request->longitude,
                ];

                if ($transactionExists) {

                    $addressExists = UserAddress::where($data)->first();

                    if ($addressExists) {
                        $userAddress->update([
                            'is_default' => false
                        ]);

                        $addressExists->update([
                            'is_default' => true
                        ]);
                    } else {
                        $userAddress->update([
                            'is_default' => false
                        ]);
                        $user->address()->create(array_merge(['is_default' => true], $data));
                    }
                } else {
                    $data['is_default'] = true;

                    if ($userAddress) {
                        $user->address()->update($data);
                    } else {
                        $user->address()->create($data);
                    }
                }



                $user->address->provinceId = $shippingService->getProvinceId($request->province);
                $user->address->cityId = $shippingService->getCityId($user->address->provinceId, $request->province, $request->city);
                $user->address->subdistrictId = $shippingService->getSubdistrictId($user->address->cityId, $request->city, $request->subdistrict);
            }

            DB::commit();

            return  $this->sendSuccess(200, new UserResource($user), "Current user updated successfully");
        } catch (\Exception $e) {
            DB::rollback();

            if ($e->getCode() && $e->getCode() !== 500) {
                return $this->sendError($e->getCode(), null, $e->getMessage());
            } else {
                return $this->sendError(500, $e->getMessage(), "Internal server error");
            }
        }
    }


    public function addressUpdate(AddressUpdateRequest $request)
    {
        $user = $request->user();

        $userAddress = UserAddress::where(['user_id' => $user->id, 'is_default' => true])->first();
        if ($userAddress === null) {
            $transactionExists = false;
        } else {
            $transactionExists = Transaction::where([
                'user_id' => $user->id,
                'user_address_id' => $userAddress->id,
            ])->exists();
        }

        $data = [
            'user_id' => $user->id,
            'receiver_name' => $user->name,
            'address' => $request->address,
            'province' => $request->province,
            'subdistrict' => $request->subdistrict,
            'city' => $request->city,
            'zip' => $request->zip,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ];

        if ($transactionExists) {

            $addressExists = UserAddress::where($data)->first();

            if ($addressExists) {
                $userAddress->update([
                    'is_default' => false
                ]);

                $addressExists->update([
                    'is_default' => true
                ]);
            } else {
                $userAddress->update([
                    'is_default' => false
                ]);
                $user->address()->create(array_merge(['is_default' => true], $data));
            }
        } else {
            $data['is_default'] = true;

            if ($userAddress) {
                $user->address()->update($data);
            } else {
                $user->address()->create($data);
            }
        }


        return $this->sendSuccess(200, null, "Address updated successfully");
    }
}
