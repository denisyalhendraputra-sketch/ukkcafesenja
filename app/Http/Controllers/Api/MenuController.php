<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $menus = Menu::with('kategori')
            ->where('status_aktif', true)
            ->orderBy('nama_menu')
            ->get();

        $data = $menus->map(function ($menu) {
            return [
                'id' => $menu->id,
                'kode_menu' => $menu->kode_menu,
                'nama_menu' => $menu->nama_menu,
                'deskripsi' => $menu->deskripsi,
                'harga_jual' => (float) $menu->harga_jual,
                'kategori_menu_id' => $menu->kategori_menu_id,
                'kategori_nama' => $menu->kategori?->nama_kategori,
                'stok_tersedia' => $menu->stok_tersedia,
            ];
        });

        return response()->json([
            'message' => 'Data menu berhasil diambil.',
            'data' => $data,
        ]);
    }
}
