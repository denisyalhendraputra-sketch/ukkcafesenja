<?php

namespace Database\Seeders;

use App\Models\KategoriMenu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriMenuSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path(
            'data-ukk/Data_Seeder_CSV/master_kategori_menu.csv'
        );

        if (! file_exists($file)) {
            throw new \RuntimeException(
                "File kategori tidak ditemukan: {$file}"
            );
        }

        $handle = fopen($file, 'r');

        if (! $handle) {
            throw new \RuntimeException(
                "Tidak dapat membaca file kategori."
            );
        }

        $header = fgetcsv($handle);

        if (! $header) {
            fclose($handle);
            throw new \RuntimeException('CSV kategori kosong.');
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

        DB::transaction(function () use ($handle, $header) {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) !== count($header)) {
                    continue;
                }

                $data = array_combine($header, $row);

                $kode = trim($data['kode_kategori'] ?? '');
                $nama = trim($data['nama_kategori'] ?? '');

                if ($kode === '' || $nama === '') {
                    continue;
                }

                KategoriMenu::updateOrCreate(
                    ['kode_kategori' => $kode],
                    ['nama_kategori' => $nama]
                );
            }
        });

        fclose($handle);
    }
}
