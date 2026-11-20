<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\DetailPemakaianBahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Membuat pesanan baru dari aplikasi customer.
     */
    public function store(Request $request): JsonResponse
    {
        $customer = $request->user();

        if (!$customer || $customer->role !== 'customer') {
            return response()->json([
                'message' => 'Hanya pelanggan yang dapat membuat pesanan.',
            ], 403);
        }

        $validated = $request->validate([
            'nomor_meja' => ['present', 'nullable', 'integer', 'between:1,10'],
            'metode_pembayaran' => ['required', 'in:Tunai,QRIS'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => [
                'required',
                'integer',
                'distinct',
                'exists:menu,id',
            ],
            'items.*.jumlah' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $pesanan = DB::transaction(function () use (
            $customer,
            $validated
        ) {
            /*
             * Mengunci baris pelanggan agar dua checkout bersamaan
             * tidak menghasilkan dua pesanan Baru.
             */
            User::whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $pesananAktif = Pesanan::where(
                'pelanggan_id',
                $customer->id
            )
                ->where('status', 'Baru')
                ->exists();

            if ($pesananAktif) {
                throw ValidationException::withMessages([
                    'pesanan' => [
                        'Anda masih memiliki pesanan berstatus Baru. Selesaikan pesanan tersebut terlebih dahulu.',
                    ],
                ]);
            }

            /*
             * Mengunci menu agar status dan harga tidak berubah
             * selama proses checkout.
             */
            $menuIds = collect($validated['items'])
                ->pluck('menu_id')
                ->sort()
                ->values();

            $menus = Menu::whereIn('id', $menuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($menus->count() !== $menuIds->count()) {
                throw ValidationException::withMessages([
                    'items' => ['Ada menu yang tidak ditemukan.'],
                ]);
            }

            $menus->load('resep.bahan');

            $kebutuhanBahan = [];
            $rincianItems = [];
            $subtotal = 0;

            /*
             * Memeriksa menu, resep, menghitung subtotal,
             * HPP, dan kebutuhan bahan seluruh item.
             */
            foreach ($validated['items'] as $item) {
                $menu = $menus->get($item['menu_id']);
                $jumlah = (int) $item['jumlah'];

                if (!$menu->status_aktif) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Menu {$menu->nama_menu} sedang tidak aktif.",
                        ],
                    ]);
                }

                if ($menu->resep->isEmpty()) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Menu {$menu->nama_menu} belum memiliki resep sehingga tidak dapat dipesan.",
                        ],
                    ]);
                }

                $hargaSatuan = (float) $menu->harga_jual;
                $hppSatuan = 0;

                foreach ($menu->resep as $resep) {
                    if (!$resep->bahan) {
                        throw ValidationException::withMessages([
                            'items' => [
                                "Bahan pada resep {$menu->nama_menu} tidak ditemukan.",
                            ],
                        ]);
                    }

                    $bahanId = $resep->bahan_id;
                    $takaran = (float) $resep->takaran;
                    $kebutuhan = $takaran * $jumlah;

                    if (!isset($kebutuhanBahan[$bahanId])) {
                        $kebutuhanBahan[$bahanId] = 0;
                    }

                    $kebutuhanBahan[$bahanId] += $kebutuhan;

                    $hppSatuan +=
                        $takaran *
                        (float) $resep->bahan->harga_per_satuan;
                }

                $subtotalItem = $hargaSatuan * $jumlah;
                $subtotal += $subtotalItem;

                $rincianItems[] = [
                    'menu' => $menu,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $hargaSatuan,
                    'hpp_satuan' => $hppSatuan,
                    'subtotal' => $subtotalItem,
                ];
            }

            /*
             * Mengunci seluruh bahan berdasarkan ID.
             * Penguncian mencegah dua pesanan memakai stok
             * bahan yang sama secara bersamaan.
             */
            $bahanIds = array_keys($kebutuhanBahan);
            sort($bahanIds);

            $bahans = Bahan::whereIn('id', $bahanIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /*
             * Memeriksa stok gabungan seluruh item.
             */
            $bahanKurang = [];

            foreach ($kebutuhanBahan as $bahanId => $kebutuhan) {
                $bahan = $bahans->get($bahanId);

                if (!$bahan) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Ada bahan resep yang tidak ditemukan.',
                        ],
                    ]);
                }

                $stok = (float) $bahan->stok;

                if ($stok < $kebutuhan) {
                    $bahanKurang[] =
                        $bahan->nama_bahan .
                        ' (tersedia: ' . $stok .
                        ', dibutuhkan: ' . $kebutuhan .
                        ' ' . $bahan->satuan . ')';
                }
            }

            if (!empty($bahanKurang)) {
                throw ValidationException::withMessages([
                    'stok' => [
                        'Stok bahan tidak mencukupi: ' .
                        implode('; ', $bahanKurang),
                    ],
                ]);
            }

            /*
             * Perhitungan biaya:
             * Service = 5% dari subtotal.
             * Pajak = 10% dari subtotal + service.
             */
            $biayaLayanan = round($subtotal * 0.05, 2);

            $pajak = round(
                ($subtotal + $biayaLayanan) * 0.10,
                2
            );

            $total = $subtotal + $biayaLayanan + $pajak;

            /*
             * Menyimpan data pesanan.
             * Kode antrean dibuat otomatis oleh model Pesanan.
             */
            $pesanan = Pesanan::create([
                'pelanggan_id' => $customer->id,
                'kasir_id' => null,
                'nomor_meja' => $validated['nomor_meja'],
                'metode_pembayaran' =>
                    $validated['metode_pembayaran'],
                'status_pembayaran' => 'Belum Dibayar',
                'status' => 'Baru',
                'subtotal' => $subtotal,
                'biaya_layanan' => $biayaLayanan,
                'pajak' => $pajak,
                'total' => $total,
            ]);

            /*
             * Menyimpan detail pesanan dan pemakaian bahan.
             */
            foreach ($rincianItems as $rincian) {
                $menu = $rincian['menu'];

                $detail = $pesanan->detailPesanan()->create([
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama_menu,
                    'jumlah' => $rincian['jumlah'],
                    'harga_satuan' => $rincian['harga_satuan'],
                    'hpp_satuan' => $rincian['hpp_satuan'],
                    'subtotal' => $rincian['subtotal'],
                ]);

                foreach ($menu->resep as $resep) {
                    $jumlahTerpakai =
                        (float) $resep->takaran *
                        $rincian['jumlah'];

                    DetailPemakaianBahan::create([
                        'detail_pesanan_id' => $detail->id,
                        'bahan_id' => $resep->bahan_id,
                        'jumlah_terpakai' => $jumlahTerpakai,
                    ]);
                }
            }

            /*
             * Mengurangi stok setelah semua pemeriksaan berhasil.
             */
            foreach ($kebutuhanBahan as $bahanId => $kebutuhan) {
                $bahan = $bahans->get($bahanId);

                $bahan->stok =
                    (float) $bahan->stok - $kebutuhan;

                $bahan->save();
            }

            return $pesanan;
        }, 3);

        $pesanan->load('detailPesanan');

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $pesanan,
        ], 201);
    }

    /**
     * Menampilkan riwayat pesanan milik customer yang login.
     */
    public function index(Request $request): JsonResponse
    {
        $customer = $request->user();

        if (!$customer || $customer->role !== 'customer') {
            return response()->json([
                'message' => 'Hanya pelanggan yang dapat melihat pesanan.',
            ], 403);
        }

        $pesanan = Pesanan::with('detailPesanan')
            ->where('pelanggan_id', $customer->id)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Riwayat pesanan berhasil diambil.',
            'data' => $pesanan,
        ]);
    }
}
