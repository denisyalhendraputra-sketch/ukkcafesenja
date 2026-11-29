<?php

namespace App\Services\Import;

use App\Models\Bahan;
use RuntimeException;
use Throwable;

class ImportBahan
{
    public function import(string $file): array
    {
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;
        $detail = [];

        $barisCsv = $this->bacaCsv($file, [
            'kode',
            'nama_bahan',
            'stok_awal',
            'satuan',
            'harga_per_satuan',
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
                $nama = trim($baris['nama_bahan']);
                $satuan = mb_strtolower(trim($baris['satuan']));
                $stok = trim($baris['stok_awal']);
                $harga = trim($baris['harga_per_satuan']);

                if (
                    $kode === '' ||
                    $nama === '' ||
                    ! is_numeric($stok) ||
                    ! is_numeric($harga) ||
                    (float) $stok < 0 ||
                    (float) $harga < 0
                ) {
                    $gagal++;
                    $detail[] = "Baris {$nomor}: data bahan tidak valid.";
                    continue;
                }

                $pengali = match ($satuan) {
                    'kg', 'liter' => 1000,
                    'g', 'ml', 'pcs' => 1,
                    default => null,
                };

                if ($pengali === null) {
                    $gagal++;
                    $detail[] = "Baris {$nomor}: satuan '{$satuan}' tidak dikenal.";
                    continue;
                }

                $namaNormal = mb_strtolower(
                    preg_replace('/\s+/', ' ', trim($nama))
                );

                $sudahAda = Bahan::where('kode_supplier', $kode)->exists()
                    || Bahan::whereRaw(
                        'LOWER(TRIM(nama_bahan)) = ?',
                        [$namaNormal]
                    )->exists();

                if ($sudahAda) {
                    $dilewati++;
                    $detail[] = "Baris {$nomor}: bahan duplikat ({$nama}) dilewati.";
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
}
