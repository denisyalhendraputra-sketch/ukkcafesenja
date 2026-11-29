<?php

namespace App\Filament\Resources\Pesanans\Pages;

use App\Filament\Resources\Pesanans\PesananResource;
use App\Services\PesananService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePesanan extends CreateRecord
{
    protected static string $resource = PesananResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        $items = collect($data['items'] ?? [])
            ->map(fn (array $item) => [
                'menu_id' => (int) $item['menu_id'],
                'jumlah' => (int) $item['jumlah'],
            ])
            ->values()
            ->all();

        return app(PesananService::class)->buatPesanan(
            items: $items,
            nomorMeja: (int) $data['nomor_meja'],
            metodePembayaran: $data['metode_pembayaran'],
        );
    }
}
