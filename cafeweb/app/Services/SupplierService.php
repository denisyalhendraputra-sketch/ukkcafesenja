<?php

namespace App\Services;

use App\Models\Bahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Throwable;

class SupplierService
{
    public function perbaruiHarga(): array
    {
        $baseUrl = config('services.supplier.url');
        $apiKey = config('services.supplier.api_key');

        if (empty($baseUrl) || empty($apiKey)) {
            return $this->gunakanHargaTersimpan(
                'Konfigurasi supplier tidak tersedia.'
            );
        }

        $url = rtrim($baseUrl, '/') . '/harga-bahan';

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                ])
                ->connectTimeout(15)
                ->timeout(30)
                ->get($url);

            if (! $response->successful()) {
                return $this->gunakanHargaTersimpan(
                    'Layanan supplier tidak tersedia.'
                );
            }

            $hasil = $response->json();

            if (
                ! is_array($hasil) ||
                empty($hasil['diperbarui']) ||
                ! isset($hasil['data']) ||
                ! is_array($hasil['data'])
            ) {
                return $this->gunakanHargaTersimpan(
                    'Respons supplier tidak valid.'
                );
            }

            $tanggal = Carbon::createFromFormat(
                '!Y-m-d',
                $hasil['diperbarui']
            );

            if (! $tanggal) {
                return $this->gunakanHargaTersimpan(
                    'Tanggal pembaruan supplier tidak valid.'
                );
            }

            $bahans = Bahan::all();

            $jumlahDiperbarui = 0;
            $jumlahDilewati = 0;
            $namaDilewati = [];
            $perubahanHarga = [];

            DB::transaction(function () use (
                $hasil,
                $tanggal,
                $bahans,
                &$jumlahDiperbarui,
                &$jumlahDilewati,
                &$namaDilewati,
                &$perubahanHarga
            ) {
                foreach ($hasil['data'] as $item) {
                    if (
                        ! isset(
                            $item['kode'],
                            $item['nama'],
                            $item['satuan_dasar'],
                            $item['harga_per_satuan']
                        ) ||
                        ! is_numeric($item['harga_per_satuan'])
                    ) {
                        $jumlahDilewati++;
                        continue;
                    }

                    // 1. Cari berdasarkan kode Supplier yang sudah tersimpan.
                    $bahan = $bahans->first(
                        fn ($b) =>
                            $b->kode_supplier === $item['kode']
                    );

                    // 2. Jika belum ditemukan, coba pencocokan otomatis.
                    if (! $bahan) {
                        $namaSupplier = $this->normalisasiNama($item['nama']);

                        $bahan = $bahans->first(
                            fn ($b) =>
                                empty($b->kode_supplier)
                                && $this->normalisasiNama($b->nama_bahan) === $namaSupplier
                                && $b->satuan === $item['satuan_dasar']
                        );

                        // 3. Simpan kode Supplier jika cocok.
                        if ($bahan) {
                            $bahan->update([
                                'kode_supplier' => $item['kode'],
                            ]);
                        }
                    }

                    // 4. Jika tetap tidak ditemukan, lewati.
                    if (! $bahan) {
                        $jumlahDilewati++;
                        $namaDilewati[] = $item['nama'];
                        continue;
                    }

                    // Pastikan harga menggunakan satuan dasar yang sama.
                    if ($bahan->satuan !== $item['satuan_dasar']) {
                        $jumlahDilewati++;
                        $namaDilewati[] = $item['nama']
                            . ' (satuan tidak cocok)';
                        continue;
                    }

                    $hargaLama = (float) $bahan->harga_per_satuan;
                    $hargaBaru = (float) $item['harga_per_satuan'];

                    $bahan->update([
                        'harga_per_satuan' => $hargaBaru,
                        'harga_diperbarui_pada' => $tanggal,
                    ]);

                    if ($hargaLama !== $hargaBaru) {
                        $perubahanHarga[] = [
                            'nama_bahan' => $bahan->nama_bahan,
                            'kode_supplier' => $item['kode'],
                            'harga_lama' => $hargaLama,
                            'harga_baru' => $hargaBaru,
                        ];
                    }

                    $jumlahDiperbarui++;
                }
            });

            return [
                'berhasil' => true,
                'fallback' => false,
                'pesan' => 'Harga supplier berhasil diperiksa.',
                'tanggal' => $tanggal->toDateString(),
                'jumlah_diperbarui' => $jumlahDiperbarui,
                'jumlah_dilewati' => $jumlahDilewati,
                'nama_dilewati' => $namaDilewati,
                'perubahan_harga' => $perubahanHarga,
                'harga_tersimpan' => Bahan::all(),
            ];

        } catch (Throwable $e) {
            Log::warning('Integrasi supplier gagal.', [
                'jenis_error' => class_basename($e),
                'pesan_error' => $e->getMessage(),
            ]);

            return $this->gunakanHargaTersimpan(
                'Supplier tidak dapat dihubungi.'
            );
        }
    }

    private function gunakanHargaTersimpan(string $pesan): array
    {
        return [
            'berhasil' => false,
            'fallback' => true,
            'pesan' => $pesan
                . ' Menggunakan harga terakhir yang tersimpan.',
            'tanggal' => null,
            'jumlah_diperbarui' => 0,
            'jumlah_dilewati' => 0,
            'nama_dilewati' => [],
            'perubahan_harga' => [],
            'harga_tersimpan' => Bahan::all(),
        ];
    }

    private function normalisasiNama(string $nama): string
    {
        return mb_strtolower(
            preg_replace('/\s+/', ' ', trim($nama))
        );
    }
}
