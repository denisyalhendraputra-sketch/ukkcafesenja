<?php

namespace App\Services\Import;

use App\Models\KategoriMenu;
use App\Models\Menu;
use RuntimeException;

class ImportMenu
{
    public function import(string $file): void
    {
        $jumlah = 0;
        $dilewati = 0;

        $kategori = KategoriMenu::all()->keyBy(
            fn ($item) => $this->normalisasiNama($item->nama_kategori)
        );

        $barisCsv = $this->bacaCsv($file, [
            'kode',
            'nama_menu',
            'kategori',
            'harga_jual',
        ]);

        foreach ($barisCsv as $baris) {
            $kode = trim($baris['kode']);
            $nama = trim($baris['nama_menu']);
            $namaKategori = trim($baris['kategori']);
            $harga = trim($baris['harga_jual']);
            $nomor = $baris['_nomor_baris'];

            if (
                $kode === '' ||
                $nama === '' ||
                ! is_numeric($harga) ||
                (float) $harga <= 0
            ) {
                $this->warn("Data menu tidak valid pada baris {$nomor}");
                $dilewati++;
                continue;
            }

            $kategoriMenu = $kategori->get(
                $this->normalisasiNama($namaKategori)
            );

            if (! $kategoriMenu) {
                $this->warn("Kategori menu tidak ditemukan: {$namaKategori}");
                $dilewati++;
                continue;
            }

            $sudahAda = Menu::where('kode_menu', $kode)->exists()
                || Menu::whereRaw(
                    'LOWER(TRIM(nama_menu)) = ?',
                    [$this->normalisasiNama($nama)]
                )->exists();

            if ($sudahAda) {
                $this->warn("Menu duplikat dilewati: {$nama}");
                $dilewati++;
                continue;
            }

            Menu::create([
                'kode_menu' => $kode,
                'nama_menu' => $nama,
                'kategori_menu_id' => $kategoriMenu->id,
                'deskripsi' => null,
                'harga_jual' => (float) $harga,
                'status_aktif' => true,
            ]);

            $jumlah++;
        }

        $this->info("Menu berhasil diimpor: {$jumlah}");
        $this->warn("Menu dilewati: {$dilewati}");
    }

    private function bacaCsv(string $file, array $kolomWajib): array
    {
        $handle = fopen($file, 'r');

        if (! $handle) {
            throw new RuntimeException("Tidak dapat membaca {$file}");
        }

        try {
            $header = fgetcsv($handle);

            if (! $header) {
                throw new RuntimeException("CSV kosong: {$file}");
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $header = array_map('trim', $header);

            foreach ($kolomWajib as $kolom) {
                if (! in_array($kolom, $header, true)) {
                    throw new RuntimeException(
                        "Kolom '{$kolom}' tidak ditemukan pada {$file}"
                    );
                }
            }

            $hasil = [];
            $nomorBaris = 1;

            while (($baris = fgetcsv($handle)) !== false) {
                $nomorBaris++;

                if (
                    count($baris) !== count($header) ||
                    count(array_filter($baris, fn ($v) => $v !== null)) === 0
                ) {
                    $this->warn("Baris CSV tidak valid: {$file}, baris {$nomorBaris}");
                    continue;
                }

                $data = array_combine($header, $baris);
                $data['_nomor_baris'] = $nomorBaris;

                $hasil[] = $data;
            }

            return $hasil;
        } finally {
            fclose($handle);
        }
    }

    private function normalisasiNama(string $nama): string
    {
        return mb_strtolower(
            preg_replace('/\s+/', ' ', trim($nama))
        );
    }

    private function warn(string $pesan): void
    {
        echo $pesan . PHP_EOL;
    }

    private function info(string $pesan): void
    {
        echo $pesan . PHP_EOL;
    }
}
