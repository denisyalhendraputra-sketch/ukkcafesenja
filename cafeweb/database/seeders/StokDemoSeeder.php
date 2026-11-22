<?php

namespace Database\Seeders;

use App\Models\Bahan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StokDemoSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path(
            'data-ukk/Data_Seeder_CSV/seed_stok_demo.csv'
        );

        if (! file_exists($file)) {
            throw new RuntimeException(
                "File stok demo tidak ditemukan: {$file}"
            );
        }

        $handle = fopen($file, 'r');

        if (! $handle) {
            throw new RuntimeException(
                'Tidak dapat membaca file stok demo.'
            );
        }

        try {
            $header = fgetcsv($handle);

            if (! $header) {
                throw new RuntimeException(
                    'File stok demo kosong.'
                );
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $header = array_map('trim', $header);

            foreach (['nama_bahan', 'jumlah', 'satuan'] as $kolom) {
                if (! in_array($kolom, $header, true)) {
                    throw new RuntimeException(
                        "Kolom {$kolom} tidak ditemukan."
                    );
                }
            }

            $data = [];

            while (($baris = fgetcsv($handle)) !== false) {
                if (count($baris) !== count($header)) {
                    throw new RuntimeException(
                        'Jumlah kolom pada baris stok demo tidak sesuai.'
                    );
                }

                $data[] = array_combine($header, $baris);
            }
        } finally {
            fclose($handle);
        }

        DB::transaction(function () use ($data) {
            foreach ($data as $baris) {
                $nama = trim($baris['nama_bahan']);
                $jumlah = trim($baris['jumlah']);
                $satuan = mb_strtolower(trim($baris['satuan']));

                if (
                    $nama === '' ||
                    ! is_numeric($jumlah) ||
                    (float) $jumlah < 0
                ) {
                    throw new RuntimeException(
                        "Data stok demo tidak valid: {$nama}"
                    );
                }

                $pengali = match ($satuan) {
                    'kg', 'liter' => 1000,
                    'g', 'ml', 'pcs' => 1,
                    default => null,
                };

                if ($pengali === null) {
                    throw new RuntimeException(
                        "Satuan tidak dikenal: {$satuan}"
                    );
                }

                $bahan = Bahan::whereRaw(
                    'LOWER(TRIM(nama_bahan)) = ?',
                    [mb_strtolower($nama)]
                )->first();

                if (! $bahan) {
                    throw new RuntimeException(
                        "Bahan tidak ditemukan: {$nama}"
                    );
                }

                $satuanDasar = match ($satuan) {
                    'kg' => 'g',
                    'liter' => 'ml',
                    default => $satuan,
                };

                if ($bahan->satuan !== $satuanDasar) {
                    throw new RuntimeException(
                        "Satuan tidak cocok untuk {$nama}. " .
                        "CSV: {$satuanDasar}, database: {$bahan->satuan}"
                    );
                }

                $stokAkhir = (float) $jumlah * $pengali;

                $bahan->update([
                    'stok' => $stokAkhir,
                ]);

                $this->command?->info(
                    "{$nama}: stok akhir {$stokAkhir} {$bahan->satuan}"
                );
            }
        });

        $this->command?->info(
            'Seeder stok demo berhasil diterapkan.'
        );
    }
}
