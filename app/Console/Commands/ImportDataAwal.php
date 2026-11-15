<?php

namespace App\Console\Commands;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[\Illuminate\Console\Attributes\Signature('app:import-data-awal')]
#[\Illuminate\Console\Attributes\Description('Import data awal bahan, menu, dan resep dari CSV')]
class ImportDataAwal extends Command
{
    public function handle(): int
    {
        $folder = database_path('data-awal');

        $fileBahan = $folder . '/bahan.csv';
        $fileMenu = $folder . '/menu.csv';
        $fileResep = $folder . '/resep.csv';

        foreach ([$fileBahan, $fileMenu, $fileResep] as $file) {
            if (! file_exists($file)) {
                $this->error("File tidak ditemukan: {$file}");

                return self::FAILURE;
            }
        }

        try {
            DB::transaction(function () use (
                $fileBahan,
                $fileMenu,
                $fileResep
            ) {
                $this->importBahan($fileBahan);
                $this->importMenu($fileMenu);
                $this->importResep($fileResep);
            });

            $this->info('Import data awal selesai.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Import gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
    }

    private function bacaCsv(string $file): array
    {
        $handle = fopen($file, 'r');

        if (! $handle) {
            throw new RuntimeException("Tidak dapat membaca {$file}");
        }

        $header = fgetcsv($handle);

        if (! $header) {
            fclose($handle);

            throw new RuntimeException("CSV kosong: {$file}");
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

        $hasil = [];

        while (($baris = fgetcsv($handle)) !== false) {
            if (count($baris) !== count($header)) {
                continue;
            }

            $hasil[] = array_combine($header, $baris);
        }

        fclose($handle);

        return $hasil;
    }

    private function normalisasiNama(string $nama): string
    {
        return mb_strtolower(
            preg_replace('/\s+/', ' ', trim($nama))
        );
    }

    private function importBahan(string $file): void
    {
        $jumlah = 0;

        foreach ($this->bacaCsv($file) as $baris) {
            $nama = trim($baris['nama_bahan'] ?? '');
            $satuan = mb_strtolower(trim($baris['satuan'] ?? ''));

            if ($nama === '') {
                continue;
            }

            $pengali = match ($satuan) {
                'kg', 'liter' => 1000,
                'g', 'ml', 'pcs' => 1,
                default => null,
            };

            if ($pengali === null) {
                $this->warn("Satuan tidak dikenal: {$nama} ({$satuan})");
                continue;
            }

            $namaNormal = $this->normalisasiNama($nama);

            $sudahAda = Bahan::all()->contains(
                fn ($bahan) =>
                    $this->normalisasiNama($bahan->nama_bahan) === $namaNormal
            );

            if ($sudahAda) {
                $this->warn("Bahan sudah ada, dilewati: {$nama}");
                continue;
            }

            Bahan::create([
                'nama_bahan' => $nama,
                'satuan' => match ($satuan) {
                    'kg' => 'g',
                    'liter' => 'ml',
                    default => $satuan,
                },
                'stok' => (float) $baris['stok'] * $pengali,
                'batas_minimum' => 0,
                'harga_per_satuan' =>
                    (float) $baris['harga_per_satuan'] / $pengali,
            ]);

            $jumlah++;
        }

        $this->info("Bahan berhasil diimpor: {$jumlah}");
    }

    private function importMenu(string $file): void
    {
        $jumlah = 0;

        foreach ($this->bacaCsv($file) as $baris) {
            $nama = trim($baris['nama_menu'] ?? '');

            if ($nama === '') {
                continue;
            }

            $sudahAda = Menu::whereRaw(
                'LOWER(TRIM(nama_menu)) = ?',
                [mb_strtolower($nama)]
            )->exists();

            if ($sudahAda) {
                $this->warn("Menu sudah ada, dilewati: {$nama}");
                continue;
            }

            Menu::create([
                'nama_menu' => $nama,
                'deskripsi' => trim($baris['deskripsi'] ?? ''),
                'harga_jual' => (float) $baris['harga_jual'],
                'status_aktif' => (bool) ($baris['status_aktif'] ?? 1),
            ]);

            $jumlah++;
        }

        $this->info("Menu berhasil diimpor: {$jumlah}");
    }

    private function importResep(string $file): void
    {
        $jumlah = 0;
        $dilewati = 0;

        $bahans = Bahan::all();
        $menus = Menu::all();

        foreach ($this->bacaCsv($file) as $baris) {
            $namaMenu = trim($baris['nama_menu'] ?? '');
            $namaBahan = trim($baris['nama_bahan'] ?? '');
            $takaran = (float) ($baris['takaran'] ?? 0);

            $menu = $menus->first(
                fn ($item) =>
                    $this->normalisasiNama($item->nama_menu) ===
                    $this->normalisasiNama($namaMenu)
            );

            if (! $menu || $namaBahan === '' || $takaran <= 0) {
                $dilewati++;
                continue;
            }

            $bahan = $bahans->first(
                fn ($item) =>
                    $this->normalisasiNama($item->nama_bahan) ===
                    $this->normalisasiNama($namaBahan)
            );

            if (! $bahan) {
                $bahan = $this->cocokkanTypo($namaBahan, $bahans);
            }

            if (! $bahan) {
                $this->warn("Bahan tidak dikenal atau ambigu: {$namaBahan}");
                $dilewati++;
                continue;
            }

            $sudahAda = Resep::where('menu_id', $menu->id)
                ->where('bahan_id', $bahan->id)
                ->exists();

            if ($sudahAda) {
                $dilewati++;
                continue;
            }

            Resep::create([
                'menu_id' => $menu->id,
                'bahan_id' => $bahan->id,
                'takaran' => $takaran,
            ]);

            $jumlah++;
        }

        $this->info("Resep berhasil diimpor: {$jumlah}");
        $this->warn("Baris resep dilewati: {$dilewati}");
    }

    private function cocokkanTypo(string $nama, $bahans): ?Bahan
    {
        $target = $this->normalisasiNama($nama);

        $kandidat = [];

        foreach ($bahans as $bahan) {
            $namaBahan = $this->normalisasiNama($bahan->nama_bahan);

            $jarak = levenshtein($target, $namaBahan);

            if ($jarak <= 2) {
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

        $this->line(
            "Nama '{$nama}' dicocokkan dengan '" .
            $kandidat[0]['bahan']->nama_bahan . "'"
        );

        return $kandidat[0]['bahan'];
    }
}
