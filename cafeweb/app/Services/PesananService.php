<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPemakaianBahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananService
{
    public function buatPesanan(
        array $items,
        int $nomorMeja,
        string $metodePembayaran,
        ?int $pelangganId = null
    ): Pesanan {
        return DB::transaction(function () use (
            $items,
            $nomorMeja,
            $metodePembayaran,
            $pelangganId
        ) {
            if (empty($items)) {
                throw ValidationException::withMessages([
                    'items' => 'Tambahkan minimal satu menu.',
                ]);
            }

            if ($nomorMeja < 0 || $nomorMeja > 10) {
                throw ValidationException::withMessages([
                    'nomor_meja' => 'Nomor meja tidak valid.',
                ]);
            }
            if (! in_array($metodePembayaran, ['Tunai', 'QRIS'], true)) {
                throw ValidationException::withMessages([
                    'metode_pembayaran' => 'Metode pembayaran tidak valid.',
                ]);
            }

            $menuIds = collect($items)
                ->pluck('menu_id')
                ->unique()
                ->values();

            $menus = Menu::query()
                ->whereIn('id', $menuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $resepList = Resep::query()
                ->whereIn('menu_id', $menuIds)
                ->with('bahan')
                ->get()
                ->groupBy('menu_id');

            $kebutuhanBahan = [];
            $detailData = [];

            foreach ($items as $item) {
                $menu = $menus->get($item['menu_id'] ?? null);
                $jumlah = (int) ($item['jumlah'] ?? 0);

                if (! $menu || ! $menu->status_aktif || $jumlah < 1) {
                    throw ValidationException::withMessages([
                        'items' => 'Menu tidak valid atau sudah tidak aktif.',
                    ]);
                }

                $resepMenu = $resepList->get($menu->id, collect());

                if ($resepMenu->isEmpty()) {
                    throw ValidationException::withMessages([
                        'items' => "Menu {$menu->nama_menu} belum memiliki resep.",
                    ]);
                }

                $hppSatuan = 0;
                $pemakaian = [];

                foreach ($resepMenu as $resep) {
                    $bahan = $resep->bahan;

                    if (! $bahan) {
                        throw ValidationException::withMessages([
                            'items' => "Bahan resep menu {$menu->nama_menu} tidak ditemukan.",
                        ]);
                    }

                    $takaran = (float) $resep->takaran;
                    $jumlahPakai = $takaran * $jumlah;

                    $hppSatuan += $takaran * (float) $bahan->harga_per_satuan;

                    $kebutuhanBahan[$bahan->id] =
                        ($kebutuhanBahan[$bahan->id] ?? 0) + $jumlahPakai;

                    $pemakaian[] = [
                        'bahan_id' => $bahan->id,
                        'jumlah_terpakai' => $jumlahPakai,
                    ];
                }

                $hargaSatuan = (float) $menu->harga_jual;

                $detailData[] = [
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama_menu,
                    'jumlah' => $jumlah,
                    'harga_satuan' => round($hargaSatuan, 2),
                    'hpp_satuan' => round($hppSatuan, 2),
                    'subtotal' => round($hargaSatuan * $jumlah, 2),
                    'pemakaian' => $pemakaian,
                ];
            }

            $bahans = Bahan::query()
                ->whereIn('id', array_keys($kebutuhanBahan))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $kekurangan = [];

            foreach ($kebutuhanBahan as $bahanId => $jumlahDibutuhkan) {
                $bahan = $bahans->get($bahanId);

                if (! $bahan) {
                    throw ValidationException::withMessages([
                        'items' => 'Data bahan resep tidak ditemukan.',
                    ]);
                }

                $stokTersedia = (float) $bahan->stok;

                if ($stokTersedia < $jumlahDibutuhkan) {
                    $kekurangan[] = $bahan->nama_bahan
                        . ' (butuh '
                        . number_format($jumlahDibutuhkan, 3, ',', '.')
                        . ' ' . $bahan->satuan
                        . ', tersedia '
                        . number_format($stokTersedia, 3, ',', '.')
                        . ' ' . $bahan->satuan . ')';
                }
            }

            if (! empty($kekurangan)) {
                throw ValidationException::withMessages([
                    'items' => 'Stok bahan tidak mencukupi: '
                        . implode('; ', $kekurangan),
                ]);
            }

            $subtotal = collect($detailData)->sum('subtotal');
            $biayaLayanan = round($subtotal * 0.05, 2);
            $pajak = round(($subtotal + $biayaLayanan) * 0.10, 2);
            $total = round($subtotal + $biayaLayanan + $pajak, 2);

            $pesanan = Pesanan::create([
                'pelanggan_id' => $pelangganId,
                'kasir_id' => auth()->id(),
                'nomor_meja' => $nomorMeja,
                'metode_pembayaran' => $metodePembayaran,
                'status_pembayaran' => 'Belum Dibayar',
                'status' => 'Baru',
                'subtotal' => round($subtotal, 2),
                'biaya_layanan' => $biayaLayanan,
                'pajak' => $pajak,
                'total' => $total,
            ]);

            foreach ($detailData as $detail) {
                $detailPesanan = DetailPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'menu_id' => $detail['menu_id'],
                    'nama_menu' => $detail['nama_menu'],
                    'jumlah' => $detail['jumlah'],
                    'harga_satuan' => $detail['harga_satuan'],
                    'hpp_satuan' => $detail['hpp_satuan'],
                    'subtotal' => $detail['subtotal'],
                ]);

                foreach ($detail['pemakaian'] as $pemakaian) {
                    DetailPemakaianBahan::create([
                        'detail_pesanan_id' => $detailPesanan->id,
                        'bahan_id' => $pemakaian['bahan_id'],
                        'jumlah_terpakai' => $pemakaian['jumlah_terpakai'],
                    ]);
                }
            }

            foreach ($kebutuhanBahan as $bahanId => $jumlahDibutuhkan) {
                $bahans->get($bahanId)->decrement('stok', $jumlahDibutuhkan);
            }

            return $pesanan;
        });
    }
}
