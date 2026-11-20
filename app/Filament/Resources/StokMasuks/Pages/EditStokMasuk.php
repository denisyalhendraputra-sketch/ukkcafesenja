<?php

namespace App\Filament\Resources\StokMasuks\Pages;

use App\Filament\Resources\StokMasuks\StokMasukResource;
use App\Models\Bahan;
use App\Models\StokMasuk;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditStokMasuk extends EditRecord
{
    protected static string $resource = StokMasukResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $idBahanLama = (int) $record->bahan_id;
            $idBahanBaru = (int) $data['bahan_id'];

            $bahans = Bahan::query()
                ->whereIn('id', array_unique([
                    $idBahanLama,
                    $idBahanBaru,
                ]))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $bahanLama = $bahans->get($idBahanLama);
            $bahanBaru = $bahans->get($idBahanBaru);

            if (! $bahanLama || ! $bahanBaru) {
                throw ValidationException::withMessages([
                    'data.bahan_id' => 'Bahan tidak ditemukan.',
                ]);
            }

            $stokLama = (float) $bahanLama->stok;
            $jumlahLama = (float) $record->jumlah;
            $jumlahBaru = (float) $data['jumlah'];

            if ($idBahanLama === $idBahanBaru) {
                // Koreksi stok untuk bahan yang sama.
                $stokBaru = $stokLama - $jumlahLama + $jumlahBaru;

                if ($stokBaru < 0) {
                    throw ValidationException::withMessages([
                        'data.jumlah' =>
                            'Stok tidak mencukupi untuk mengoreksi transaksi ini.',
                    ]);
                }

                $bahanLama->update([
                    'stok' => $stokBaru,
                ]);
            } else {
                // Kembalikan stok transaksi ke bahan lama.
                $stokLamaSetelahKoreksi = $stokLama - $jumlahLama;

                if ($stokLamaSetelahKoreksi < 0) {
                    throw ValidationException::withMessages([
                        'data.bahan_id' =>
                            'Stok bahan lama tidak mencukupi untuk mengoreksi transaksi ini.',
                    ]);
                }

                // Tambahkan jumlah ke bahan baru.
                $stokBaruSetelahKoreksi =
                    (float) $bahanBaru->stok + $jumlahBaru;

                $bahanLama->update([
                    'stok' => $stokLamaSetelahKoreksi,
                ]);

                $bahanBaru->update([
                    'stok' => $stokBaruSetelahKoreksi,
                ]);
            }

            // Simpan perubahan transaksi.
            $record->update($data);

            // Perbarui harga berdasarkan transaksi terakhir.
            $this->perbaruiHargaBahan($bahanLama);

            if ($idBahanLama !== $idBahanBaru) {
                $this->perbaruiHargaBahan($bahanBaru);
            }

            return $record->refresh();
        });
    }

    protected function perbaruiHargaBahan(Bahan $bahan): void
    {
        $stokTerakhir = $bahan->stokMasuk()
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if (! $stokTerakhir) {
            return;
        }

        $bahan->update([
            'harga_per_satuan' => $stokTerakhir->harga_per_satuan,
            'harga_diperbarui_pada' =>
                $stokTerakhir->updated_at,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Hapus')
                ->requiresConfirmation()
                ->modalHeading('Hapus Stok Masuk')
                ->modalDescription(
                    'Stok bahan akan dikurangi kembali sesuai jumlah transaksi ini.'
                )
                ->action(function (Model $record) {
                    DB::transaction(function () use ($record) {
                        $bahan = Bahan::query()
                            ->lockForUpdate()
                            ->findOrFail($record->bahan_id);

                        $stokSetelahHapus =
                            (float) $bahan->stok -
                            (float) $record->jumlah;

                        if ($stokSetelahHapus < 0) {
                            throw ValidationException::withMessages([
                                'record' =>
                                    'Transaksi tidak dapat dihapus karena sebagian stok sudah digunakan.',
                            ]);
                        }

                        $bahan->update([
                            'stok' => $stokSetelahHapus,
                        ]);

                        $record->delete();

                        $this->perbaruiHargaBahan($bahan);
                    });

                    return redirect()->to(
                        StokMasukResource::getUrl('index')
                    );
                }),
        ];
    }
}
