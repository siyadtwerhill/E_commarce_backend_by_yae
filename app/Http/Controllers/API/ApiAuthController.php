<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ApiAuthController extends Controller
{
    /**
     * REGISTER USER
     */
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            // Temporarily disable email verification until app is complete.
            'email_verified_at' => now(),
            'email_verification_code' => null,
            'code_expires_at' => null,
            'role' => User::ROLE_CUSTOMER,
        ]);

        return response()->json([
            'message' => 'Registration successful.',
            'user' => $user,
            'requires_verification' => false,
        ]);
    }

    /**
     * LOGIN USER
     */
    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * VERIFY OTP CODE
     */
    public function verifyCode(Request $request)
    {
        return response()->json([
            'message' => 'Email verification is temporarily disabled.',
            'requires_verification' => false,
        ], 410);
    }

    /**
     * RESEND OTP CODE
     */
    public function resendCode(Request $request)
    {
        return response()->json([
            'message' => 'Email verification is temporarily disabled.',
            'requires_verification' => false,
        ], 410);
    }
}
