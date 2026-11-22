<?php

namespace App\Services\Import;

use App\Models\KategoriMenu;
use App\Models\Menu;
use RuntimeException;
use Throwable;

class ImportMenu
{
    public function import(string $file): array
    {
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;
        $detail = [];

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
            $nomor = $baris['_nomor_baris'];

            if ($baris['_baris_tidak_valid'] ?? false) {
                $gagal++;
                $detail[] = "Baris {$nomor}: format baris CSV tidak valid.";
                continue;
            }

            try {
                $kode = trim($baris['kode']);
                $nama = trim($baris['nama_menu']);
                $namaKategori = trim($baris['kategori']);
                $harga = trim($baris['harga_jual']);

                if (
                    $kode === '' ||
                    $nama === '' ||
                    ! is_numeric($harga) ||
                    (float) $harga <= 0
                ) {
                    $gagal++;
                    $detail[] = "Baris {$nomor}: data menu tidak valid.";
                    continue;
                }

                $kategoriMenu = $kategori->get(
                    $this->normalisasiNama($namaKategori)
                );

                if (! $kategoriMenu) {
                    $dilewati++;
                    $detail[] = "Baris {$nomor}: kategori '{$namaKategori}' tidak ditemukan.";
                    continue;
                }

                $sudahAda = Menu::where('kode_menu', $kode)->exists()
                    || Menu::whereRaw(
                        'LOWER(TRIM(nama_menu)) = ?',
                        [$this->normalisasiNama($nama)]
                    )->exists();

                if ($sudahAda) {
                    $dilewati++;
                    $detail[] = "Baris {$nomor}: menu duplikat ({$nama}) dilewati.";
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

                $berhasil++;
            } catch (Throwable $e) {
                $gagal++;
                $detail[] = "Baris {$nomor}: {$e->getMessage()}";
            }
        }

        return [
            'berhasil' => $berhasil,
            'dilewati' => $dilewati,
            'gagal' => $gagal,
            'detail' => $detail,
        ];
    }

    private function bacaCsv(string $file, array $kolomWajib): array
    {
        $handle = fopen($file, 'r');

        if (! $handle) {
            throw new RuntimeException("Tidak dapat membaca file CSV.");
        }

        try {
            $header = fgetcsv($handle);

            if (! $header) {
                throw new RuntimeException("File CSV kosong.");
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $header = array_map('trim', $header);

            foreach ($kolomWajib as $kolom) {
                if (! in_array($kolom, $header, true)) {
                    throw new RuntimeException(
                        "Kolom '{$kolom}' tidak ditemukan pada file CSV."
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
                    $hasil[] = [
                        '_nomor_baris' => $nomorBaris,
                        '_baris_tidak_valid' => true,
                    ];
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
}
