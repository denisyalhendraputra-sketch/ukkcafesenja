<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Registrasi pelanggan
    public function register(Request $request)
    {
        $data = $request->validate([
            'phone' => [
                'required',
                'string',
                'min:10',
                'regex:/^[0-9]+$/',
                'unique:users,phone',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ], [
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.min' => 'Nomor HP minimal 10 digit.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka.',
            'phone.unique' => 'Nomor HP sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);

        $pelanggan = new User();
        $pelanggan->name = $data['phone'];
        $pelanggan->phone = $data['phone'];
        $pelanggan->password = Hash::make($data['password']);
        $pelanggan->role = 'customer';
        $pelanggan->must_change_password = false;
        $pelanggan->save();

        return response()->json([
            'message' => 'Pendaftaran berhasil. Silakan login.',
            'user' => [
                'id' => $pelanggan->id,
                'phone' => $pelanggan->phone,
                'role' => $pelanggan->role,
            ],
        ], 201);
    }

    // Login pelanggan menggunakan nomor HP
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $pelanggan = User::where('phone', $credentials['phone'])
            ->where('role', 'customer')
            ->first();

        if (
            !$pelanggan ||
            !Hash::check($credentials['password'], $pelanggan->password)
        ) {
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

    // Mengganti password sementara menjadi password baru
    public function changePassword(Request $request)
    {
        $pelanggan = $request->user();

        $data = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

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
