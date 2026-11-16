<?php

namespace App\Console\Commands;

use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[\Illuminate\Console\Attributes\Signature('app:import-data-awal')]
#[\Illuminate\Console\Attributes\Description('Import data resmi UKK bahan, menu, dan resep dari CSV')]
class ImportDataAwal extends Command
{
    private int $barisTidakValid = 0;

    public function handle(): int
    {
        $folder = database_path('data-ukk/Data_Awal');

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

            $this->newLine();
            $this->info('Import data resmi UKK selesai.');
            $this->info("Total baris tidak valid: {$this->barisTidakValid}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Import gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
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
                    $this->barisTidakValid++;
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

    private function importBahan(string $file): void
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
                $this->barisTidakValid++;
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
                $this->barisTidakValid++;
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

    private function importMenu(string $file): void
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
                $this->barisTidakValid++;
                continue;
            }

            $kategoriMenu = $kategori->get(
                $this->normalisasiNama($namaKategori)
            );

            if (! $kategoriMenu) {
                $this->warn("Kategori menu tidak ditemukan: {$namaKategori}");
                $dilewati++;
                $this->barisTidakValid++;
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

    private function importResep(string $file): void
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
                $this->barisTidakValid++;
                continue;
            }

            $menu = $menus->get($kodeMenu);

            if (! $menu) {
                $this->warn("Kode menu tidak ditemukan: {$kodeMenu}");
                $dilewati++;
                $this->barisTidakValid++;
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
                $this->barisTidakValid++;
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

        $this->line(
            "Nama '{$nama}' dicocokkan dengan '{$hasil->nama_bahan}'"
        );

        return $hasil;
    }
}
