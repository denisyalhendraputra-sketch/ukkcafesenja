<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Login pelanggan menggunakan nomor HP
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $pelanggan = \App\Models\User::where('phone', $credentials['phone'])
            ->where('role', 'customer')
            ->first();

        if (!$pelanggan || !Hash::check($credentials['password'], $pelanggan->password)) {
            return response()->json([
                'message' => 'Nomor HP atau password salah.',
            ], 401);
        }

        $token = $pelanggan->createToken('cafeapk')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'must_change_password' => $pelanggan->must_change_password,
            'user' => $pelanggan,
            'token' => $token,
        ]);
    }


    // Mengganti password pelanggan
    public function changePassword(Request $request)
    {
        $pelanggan = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($data['current_password'], $pelanggan->password)) {
            return response()->json([
                'message' => 'Password saat ini tidak sesuai.',
            ], 422);
        }

        $pelanggan->password = Hash::make($data['new_password']);
        $pelanggan->must_change_password = false;
        $pelanggan->save();

        return response()->json([
            'message' => 'Password berhasil diganti.',
            'must_change_password' => false,
        ]);
    }

    // Logout pelanggan
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}
