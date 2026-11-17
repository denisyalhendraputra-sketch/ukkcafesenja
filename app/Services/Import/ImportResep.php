<?php

namespace App\Services\Import;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use RuntimeException;
use Throwable;

class ImportResep
{
    public function import(string $file): array
    {
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;
        $detail = [];

        $menus = Menu::all()->keyBy('kode_menu');
        $bahans = Bahan::all();

        $barisCsv = $this->bacaCsv($file, [
            'kode_menu',
            'nama_bahan',
            'takaran',
            'satuan',
        ]);

        foreach ($barisCsv as $baris) {
            $nomor = $baris['_nomor_baris'];

            if ($baris['_baris_tidak_valid'] ?? false) {
                $gagal++;
                $detail[] = "Baris {$nomor}: format CSV tidak valid.";
                continue;
            }

            try {
                $kodeMenu = trim($baris['kode_menu']);
                $namaBahan = trim($baris['nama_bahan']);
                $takaran = trim($baris['takaran']);
                $satuan = mb_strtolower(trim($baris['satuan']));

                if (
                    $kodeMenu === '' ||
                    $namaBahan === '' ||
                    ! is_numeric($takaran) ||
                    (float) $takaran <= 0 ||
                    ! in_array($satuan, ['g', 'ml', 'pcs'], true)
                ) {
                    $gagal++;
                    $detail[] = "Baris {$nomor}: data resep tidak valid.";
                    continue;
                }

                $menu = $menus->get($kodeMenu);

                if (! $menu) {
                    $dilewati++;
                    $detail[] = "Baris {$nomor}: kode menu '{$kodeMenu}' tidak ditemukan.";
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
                    $dilewati++;
                    $detail[] = "Baris {$nomor}: bahan '{$namaBahan}' tidak dikenal atau ambigu.";
                    continue;
                }

                if ($bahan->satuan !== $satuan) {
                    $dilewati++;
                    $detail[] = "Baris {$nomor}: satuan '{$namaBahan}' tidak cocok.";
                    continue;
                }

                $sudahAda = Resep::where('menu_id', $menu->id)
                    ->where('bahan_id', $bahan->id)
                    ->exists();

                if ($sudahAda) {
                    $dilewati++;
                    $detail[] = "Baris {$nomor}: resep {$menu->nama_menu} - {$bahan->nama_bahan} sudah ada.";
                    continue;
                }

                Resep::create([
                    'menu_id' => $menu->id,
                    'bahan_id' => $bahan->id,
                    'takaran' => (float) $takaran,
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

        return $kandidat[0]['bahan'];
    }

    private function bacaCsv(string $file, array $kolomWajib): array
    {
        $handle = fopen($file, 'r');

        if (! $handle) {
            throw new RuntimeException('Tidak dapat membaca file CSV.');
        }

        try {
            $header = fgetcsv($handle);

            if (! $header) {
                throw new RuntimeException('File CSV kosong.');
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
