<?php

namespace App\Services\Import;

use App\Models\Bahan;
use RuntimeException;

class ImportBahan
{
    public function import(string $file): void
    {
        $jumlah = 0;
        $dilewati = 0;

        $barisCsv = $this->bacaCsv($file, [
            'kode',
            'nama_bahan',
            'stok_awal',
            'satuan',
            'harga_per_satuan',
        ]);

        foreach ($barisCsv as $baris) {
            $kode = trim($baris['kode']);
            $nama = trim($baris['nama_bahan']);
            $satuan = mb_strtolower(trim($baris['satuan']));
            $stok = trim($baris['stok_awal']);
            $harga = trim($baris['harga_per_satuan']);
            $nomor = $baris['_nomor_baris'];

            if (
                $kode === '' ||
                $nama === '' ||
                ! is_numeric($stok) ||
                ! is_numeric($harga) ||
                (float) $stok < 0 ||
                (float) $harga < 0
            ) {
                $this->warn("Data bahan tidak valid pada baris {$nomor}");
                $dilewati++;
                continue;
            }

            $pengali = match ($satuan) {
                'kg', 'liter' => 1000,
                'g', 'ml', 'pcs' => 1,
                default => null,
            };

            if ($pengali === null) {
                $this->warn("Satuan bahan tidak dikenal: {$nama} ({$satuan})");
                $dilewati++;
                continue;
            }

            $sudahAda = Bahan::where('kode_supplier', $kode)->exists()
                || Bahan::whereRaw(
                    'LOWER(TRIM(nama_bahan)) = ?',
                    [$this->normalisasiNama($nama)]
                )->exists();

            if ($sudahAda) {
                $this->warn("Bahan duplikat dilewati: {$nama}");
                $dilewati++;
                continue;
            }

            Bahan::create([
                'kode_supplier' => $kode,
                'nama_bahan' => $nama,
                'satuan' => match ($satuan) {
                    'kg' => 'g',
                    'liter' => 'ml',
                    default => $satuan,
                },
                'stok' => (float) $stok * $pengali,
                'batas_minimum' => 0,
                'harga_per_satuan' => round(
                    (float) $harga / $pengali,
                    2
                ),
            ]);

            $jumlah++;
        }

        $this->info("Bahan berhasil diimpor: {$jumlah}");
        $this->warn("Bahan dilewati: {$dilewati}");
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
