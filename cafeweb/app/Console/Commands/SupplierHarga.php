<?php

namespace App\Console\Commands;

use App\Services\SupplierService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:supplier-harga')]
#[Description('Memperbarui harga bahan dari layanan Supplier')]
class SupplierHarga extends Command
{
    public function handle(SupplierService $supplier): int
    {
        $this->info('Memulai pemeriksaan harga Supplier...');
        $this->newLine();

        $hasil = $supplier->perbaruiHarga();

        if ($hasil['fallback']) {
            $this->warn('Supplier tidak tersedia.');
            $this->warn($hasil['pesan']);
            $this->newLine();

            $this->info('Menggunakan harga terakhir dari database:');

            $this->table(
                ['Nama Bahan', 'Satuan', 'Harga Terakhir', 'Tanggal Pembaruan'],
                $hasil['harga_tersimpan']->map(fn ($bahan) => [
                    $bahan->nama_bahan,
                    $bahan->satuan,
                    'Rp ' . number_format((float) $bahan->harga_per_satuan, 2, ',', '.'),
                    $bahan->harga_diperbarui_pada?\Illuminate\Support\Carbon::parse($bahan->harga_diperbarui_pada)->format('d-m-Y'): 'Belum diperbarui',
                ])->toArray()
            );

            return self::SUCCESS;
        }

        $this->info($hasil['pesan']);
        $this->newLine();

        $this->table(
            ['Keterangan', 'Jumlah'],
            [
                ['Tanggal data Supplier', $hasil['tanggal']],
                ['Bahan berhasil diperbarui', $hasil['jumlah_diperbarui']],
                ['Bahan dilewati', $hasil['jumlah_dilewati']],
            ]
        );

        if (! empty($hasil['nama_dilewati'])) {
            $this->newLine();
            $this->warn('Bahan yang tidak ditemukan atau tidak cocok:');

            foreach ($hasil['nama_dilewati'] as $nama) {
                $this->line('- ' . $nama);
            }
        }

        $this->newLine();
        $this->info('Pemeriksaan harga Supplier selesai.');

        return self::SUCCESS;
    }
}
