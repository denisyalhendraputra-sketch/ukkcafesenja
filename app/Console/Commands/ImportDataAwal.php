<?php

namespace App\Console\Commands;

use App\Services\Import\ImportBahan;
use App\Services\Import\ImportMenu;
use App\Services\Import\ImportResep;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[\Illuminate\Console\Attributes\Signature('app:import-data-awal')]
#[\Illuminate\Console\Attributes\Description('Import data resmi UKK bahan, menu, dan resep dari CSV')]
class ImportDataAwal extends Command
{
    public function handle(
        ImportBahan $importBahan,
        ImportMenu $importMenu,
        ImportResep $importResep
    ): int {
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
                $importBahan,
                $importMenu,
                $importResep,
                $fileBahan,
                $fileMenu,
                $fileResep
            ) {
                $this->info('Memulai import bahan...');
                $importBahan->import($fileBahan);

                $this->info('Memulai import menu...');
                $importMenu->import($fileMenu);

                $this->info('Memulai import resep...');
                $importResep->import($fileResep);
            });

            $this->newLine();
            $this->info('Import data resmi UKK selesai.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Import gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
