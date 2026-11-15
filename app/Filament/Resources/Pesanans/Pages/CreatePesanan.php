<?php

namespace App\Filament\Resources\Pesanans\Pages;

use App\Filament\Resources\Pesanans\PesananResource;
use App\Models\Bahan;
use App\Models\DetailPemakaianBahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePesanan extends CreateRecord
{
    protected static string $resource = PesananResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];

            if (count($items) === 0) {
                throw ValidationException::withMessages([
                    'data.items' => 'Tambahkan minimal satu menu.',
                ]);
            }

            $menuIds = collect($items)
                ->pluck('menu_id')
                ->unique()
                ->values();

            // Kunci data menu agar tidak berubah selama transaksi.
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

            // Hitung kebutuhan bahan dan HPP seluruh menu.
            foreach ($items as $item) {
                $menu = $menus->get($item['menu_id']);
                $jumlah = (int) $item['jumlah'];

                if (
                    ! $menu ||
                    ! $menu->status_aktif ||
                    $jumlah < 1
                ) {
                    throw ValidationException::withMessages([
                        'data.items' => 'Menu tidak valid atau sudah tidak aktif.',
                    ]);
                }

                $resepMenu = $resepList->get($menu->id, collect());

                if ($resepMenu->isEmpty()) {
                    throw ValidationException::withMessages([
                        'data.items' => "Menu {$menu->nama_menu} belum memiliki resep.",
                    ]);
                }

                $hppSatuan = 0;
                $pemakaian = [];

                foreach ($resepMenu as $resep) {
                    $bahan = $resep->bahan;

                    if (! $bahan) {
                        throw ValidationException::withMessages([
                            'data.items' => "Bahan resep menu {$menu->nama_menu} tidak ditemukan.",
                        ]);
                    }

                    $takaran = (float) $resep->takaran;
                    $jumlahPakai = $takaran * $jumlah;
                    $hargaBahan = (float) $bahan->harga_per_satuan;

                    $hppSatuan += $takaran * $hargaBahan;

                    $kebutuhanBahan[$bahan->id] =
                        ($kebutuhanBahan[$bahan->id] ?? 0) + $jumlahPakai;

                    $pemakaian[] = [
                        'bahan_id' => $bahan->id,
                        'jumlah_terpakai' => $jumlahPakai,
                    ];
                }

                $hargaSatuan = (float) $menu->harga_jual;
                $subtotalItem = $hargaSatuan * $jumlah;

                $detailData[] = [
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama_menu,
                    'jumlah' => $jumlah,
                    'harga_satuan' => round($hargaSatuan, 2),
                    'hpp_satuan' => round($hppSatuan, 2),
                    'subtotal' => round($subtotalItem, 2),
                    'pemakaian' => $pemakaian,
                ];
            }

            // Kunci seluruh bahan agar stok tidak berubah bersamaan
            // oleh transaksi pesanan lainnya.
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
                    'data.items' => 'Data bahan resep tidak ditemukan.',
                ]);
                }

                $stokTersedia = (float) $bahan->stok;

                if ($stokTersedia < $jumlahDibutuhkan) {
                    $kekurangan[] =
                        $bahan->nama_bahan .
                        ' (butuh ' . number_format($jumlahDibutuhkan, 3, ',', '.') .
                        ' ' . $bahan->satuan .
                        ', tersedia ' . number_format($stokTersedia, 3, ',', '.') .
                        ' ' . $bahan->satuan . ')';
                }
            }

            if (! empty($kekurangan)) {
                throw ValidationException::withMessages([
                    'data.items' => 'Stok bahan tidak mencukupi: ' .
                        implode('; ', $kekurangan),
                ]);
            }

            // Hitung total transaksi.
            $subtotal = collect($detailData)->sum('subtotal');
            $biayaLayanan = round($subtotal * 0.05, 2);
            $pajak = round(($subtotal + $biayaLayanan) * 0.10, 2);
            $total = round($subtotal + $biayaLayanan + $pajak, 2);

            // Simpan pesanan.
            $pesanan = Pesanan::create([
                'pelanggan_id' => null,
                'kasir_id' => auth()->id(),
                'nomor_meja' => $data['nomor_meja'],
                'metode_pembayaran' => $data['metode_pembayaran'],
                'status' => 'Baru',
                'subtotal' => round($subtotal, 2),
                'biaya_layanan' => $biayaLayanan,
                'pajak' => $pajak,
                'total' => $total,
            ]);

            // Simpan detail pesanan dan riwayat pemakaian bahan.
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

            // Kurangi stok setelah seluruh kebutuhan dinyatakan cukup.
            foreach ($kebutuhanBahan as $bahanId => $jumlahDibutuhkan) {
                $bahans->get($bahanId)->decrement(
                    'stok',
                    $jumlahDibutuhkan
                );
            }

            return $pesanan;
        });
    }
}
