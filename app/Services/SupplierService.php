<?php

namespace App\Services;

use App\Models\Bahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SupplierService
{
    public function perbaruiHarga(): array
    {
        $url = rtrim(
            (string) config('services.supplier.url'),
            '/'
        ) . '/harga-bahan';

        $apiKey = config('services.supplier.api_key');

        if (empty($apiKey) || empty(config('services.supplier.url'))) {
            return $this->gunakanHargaTersimpan('Konfigurasi supplier tidak tersedia.');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                ])
                ->connectTimeout(5)
                ->timeout(15)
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

            $tanggal = \Carbon\Carbon::createFromFormat(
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

            DB::transaction(function () use (
                $hasil,
                $tanggal,
                $bahans,
                &$jumlahDiperbarui,
                &$jumlahDilewati,
                &$namaDilewati
            ) {
                foreach ($hasil['data'] as $item) {
                    if (
                        ! isset(
                            $item['nama'],
                            $item['satuan_dasar'],
                            $item['harga_per_satuan']
                        ) ||
                        ! is_numeric($item['harga_per_satuan'])
                    ) {
                        $jumlahDilewati++;
                        continue;
                    }

                    $namaSupplier = $this->normalisasiNama(
                        $item['nama']
                    );

                    $bahan = $bahans->first(
                        fn ($b) =>
                            $this->normalisasiNama($b->nama_bahan)
                                === $namaSupplier
                            && $b->satuan === $item['satuan_dasar']
                    );

                    if (! $bahan) {
                        $jumlahDilewati++;
                        $namaDilewati[] = $item['nama'];
                        continue;
                    }

                    $bahan->update([
                        'harga_per_satuan' => $item['harga_per_satuan'],
                        'harga_diperbarui_pada' => $tanggal,
                    ]);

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
                'harga_tersimpan' => Bahan::all(),
            ];

        } catch (Throwable $e) {
            Log::warning('Integrasi supplier gagal.', [
                'jenis_error' => class_basename($e),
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
            'pesan' => $pesan . ' Menggunakan harga terakhir yang tersimpan.',
            'tanggal' => null,
            'jumlah_diperbarui' => 0,
            'jumlah_dilewati' => 0,
            'nama_dilewati' => [],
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
