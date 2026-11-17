<?php

namespace App\Services\Import;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use RuntimeException;

class ImportResep
{
    public function import(string $file): void
    {
        $jumlah = 0;
        $dilewati = 0;

        $menus = Menu::all()->keyBy('kode_menu');
        $bahans = Bahan::all();

        $barisCsv = $this->bacaCsv($file, [
            'kode_menu',
            'nama_bahan',
            'takaran',
            'satuan',
        ]);

        foreach ($barisCsv as $baris) {
            $kodeMenu = trim($baris['kode_menu']);
            $namaBahan = trim($baris['nama_bahan']);
            $takaran = trim($baris['takaran']);
            $satuan = mb_strtolower(trim($baris['satuan']));
            $nomor = $baris['_nomor_baris'];

            if (
                $kodeMenu === '' ||
                $namaBahan === '' ||
                ! is_numeric($takaran) ||
                (float) $takaran <= 0 ||
                ! in_array($satuan, ['g', 'ml', 'pcs'], true)
            ) {
                $this->warn("Data resep tidak valid pada baris {$nomor}");
                $dilewati++;
                continue;
            }

            $menu = $menus->get($kodeMenu);

            if (! $menu) {
                $this->warn("Kode menu tidak ditemukan: {$kodeMenu}");
                $dilewati++;
                continue;
            }

            $bahan = $bahans->first(
                fn ($item) =>
                    $this->normalisasiNama($item->nama_bahan) ===
                    $this->normalisasiNama($namaBahan)
            );

            if (! $bahan) {
                $bahan = $this->cocokkanTypo(
                    $namaBahan,
                    $satuan,
                    $bahans
                );
            }

            if (! $bahan) {
                $this->warn(
                    "Bahan tidak dikenal atau ambigu pada resep: {$namaBahan}"
                );
                $dilewati++;
                continue;
            }

            if ($bahan->satuan !== $satuan) {
                $this->warn(
                    "Satuan resep tidak cocok: {$namaBahan}. " .
                    "CSV: {$satuan}, database: {$bahan->satuan}"
                );
                $dilewati++;
                continue;
            }

            $sudahAda = Resep::where('menu_id', $menu->id)
                ->where('bahan_id', $bahan->id)
                ->exists();

            if ($sudahAda) {
                $this->warn(
                    "Resep duplikat dilewati: {$menu->nama_menu} - {$bahan->nama_bahan}"
                );
                $dilewati++;
                continue;
            }

            Resep::create([
                'menu_id' => $menu->id,
                'bahan_id' => $bahan->id,
                'takaran' => (float) $takaran,
            ]);

            $jumlah++;
        }

        $this->info("Resep berhasil diimpor: {$jumlah}");
        $this->warn("Resep dilewati: {$dilewati}");
    }

    private function cocokkanTypo(
        string $nama,
        string $satuan,
        $bahans
    ): ?Bahan {
        $target = $this->normalisasiNama($nama);
        $kandidat = [];

        foreach ($bahans as $bahan) {
            if ($bahan->satuan !== $satuan) {
                continue;
            }

            $namaBahan = $this->normalisasiNama($bahan->nama_bahan);
            $jarak = levenshtein($target, $namaBahan);

            $batasJarak = mb_strlen($target) >= 12 ? 1 : 0;

            if ($jarak <= $batasJarak) {
                $kandidat[] = [
                    'bahan' => $bahan,
                    'jarak' => $jarak,
                ];
            }
        }

        if (empty($kandidat)) {
            return null;
        }

        usort(
            $kandidat,
            fn ($a, $b) => $a['jarak'] <=> $b['jarak']
        );

        if (
            isset($kandidat[1]) &&
            $kandidat[0]['jarak'] === $kandidat[1]['jarak']
        ) {
            return null;
        }

        $hasil = $kandidat[0]['bahan'];

        $this->info(
            "Nama '{$nama}' dicocokkan dengan '{$hasil->nama_bahan}'"
        );

        return $hasil;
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
