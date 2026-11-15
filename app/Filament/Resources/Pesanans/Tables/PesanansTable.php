<?php

namespace App\Filament\Resources\Pesanans\Tables;

use App\Models\Bahan;
use App\Models\Pesanan;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesanansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_antrean')
                    ->label('Kode Antrean')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('pelanggan.name')
                    ->label('Pelanggan')
                    ->placeholder('Pesanan Kasir')
                    ->searchable(),

                TextColumn::make('kasir.name')
                    ->label('Kasir')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('nomor_meja')
                    ->label('Meja')
                    ->sortable(),

                TextColumn::make('metode_pembayaran')
                    ->label('Pembayaran'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Baru' => 'warning',
                        'Diproses' => 'info',
                        'Selesai' => 'success',
                        'Dibatalkan' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('subtotal')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('biaya_layanan')
                    ->label('Layanan 5%')
                    ->money('IDR'),

                TextColumn::make('pajak')
                    ->label('Pajak 10%')
                    ->money('IDR'),

                TextColumn::make('total')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Waktu Pesanan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
