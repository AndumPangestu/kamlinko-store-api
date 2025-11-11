<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Events\UserRegistered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\UserLoginRequest;
use App\Http\Requests\UserRegisterRequest;
use Illuminate\Http\Request;


class AuthController extends Controller
{
    public function register(UserRegisterRequest $request)
    {
        $data = $request->validated();

        try {

            DB::beginTransaction();

            $user = new User($data);
            $user->password = Hash::make($data['password']);
            $user->role = "customer";
            $user->save();

            $token = $user->createToken('API Token')->plainTextToken;

            $user->sendEmailVerificationNotification();

            $user = new UserResource($user);
            $user = $user->toArray($request);
            $user['token'] = $token;

            DB::commit();

            return $this->sendSuccess(201, $user, "User registered successfully. Please check your email for verification.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            return $this->SendError(500, $e->getMessage(), "Internal server error");
        }
    }

    public function login(UserLoginRequest $request)
    {

        $data = $request->validated();

        if (!Auth::attempt($request->only('email', 'password'))) {

            return $this->sendError(401, ["Invalid email or password"], "Unauthorized");
        }

        $user = Auth::user();
        $token = $user->createToken('API Token')->plainTextToken;

        $user = new UserResource($user);
        $user = $user->toArray($request);
        $user['token'] = $token;

        return $this->sendSuccess(200, $user, "User logged in successfully.");
    }


    public function logout(Request $request)
    {
        // Hapus token autentikasi yang sedang aktif
        $request->user()->currentAccessToken()->delete();

        return $this->sendSuccess(200, null, "User logged out successfully.");
    }
}
