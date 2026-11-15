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
            ->recordActions([
                Action::make('proses')
                    ->label('Proses')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (Pesanan $record) =>
                        $record->status === 'Baru'
                    )
                    
                    ->action(function (Pesanan $record) {
                        abort_unless(auth()->user()?->role === 'cashier', 403);
                        DB::transaction(function () use ($record) {
                            $pesanan = Pesanan::query()
                                ->lockForUpdate()
                                ->findOrFail($record->id);

                            if ($pesanan->status !== 'Baru') {
                                throw ValidationException::withMessages([
                                    'status' => 'Pesanan tidak dapat diproses.',
                                ]);
                            }

                            $pesanan->update([
                                'status' => 'Diproses',
                            ]);
                        });
                    }),

                Action::make('selesaikan')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Pesanan $record) =>
                        $record->status === 'Diproses'
                    )
                    ->action(function (Pesanan $record) {
                        abort_unless(auth()->user()?->role === 'cashier', 403);
                        DB::transaction(function () use ($record) {
                            $pesanan = Pesanan::query()
                                ->lockForUpdate()
                                ->findOrFail($record->id);

                            if ($pesanan->status !== 'Diproses') {
                                throw ValidationException::withMessages([
                                    'status' => 'Pesanan belum dalam proses.',
                                ]);
                            }

                            $pesanan->update([
                                'status' => 'Selesai',
                            ]);
                        });
                    }),

                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Pesanan')
                    ->modalDescription(
                        'Pesanan akan dibatalkan dan stok bahan dikembalikan.'
                    )
                    ->visible(fn (Pesanan $record) =>
                        $record->status === 'Baru'
                    )
                    ->action(function (Pesanan $record) {
                        abort_unless(auth()->user()?->role === 'cashier', 403);
                        DB::transaction(function () use ($record) {
                            $pesanan = Pesanan::query()
                                ->lockForUpdate()
                                ->findOrFail($record->id);

                            if ($pesanan->status !== 'Baru') {
                                throw ValidationException::withMessages([
                                    'status' => 'Hanya pesanan Baru yang dapat dibatalkan.',
                                ]);
                            }

                            $detailPesanan = $pesanan
                                ->detailPesanan()
                                ->with('pemakaianBahan')
                                ->get();

                            $pemakaian = $detailPesanan
                                ->flatMap(fn ($detail) => $detail->pemakaianBahan)
                                ->groupBy('bahan_id')
                                ->map(fn ($items) => $items->sum('jumlah_terpakai'));

                            $bahans = Bahan::query()
                                ->whereIn('id', $pemakaian->keys())
                                ->orderBy('id')
                                ->lockForUpdate()
                                ->get()
                                ->keyBy('id');

                            foreach ($pemakaian as $bahanId => $jumlah) {
                                $bahan = $bahans->get($bahanId);

                                if (! $bahan) {
                                    throw ValidationException::withMessages([
                                        'status' => 'Data bahan tidak ditemukan.',
                                    ]);
                                }

                                $bahan->increment('stok', $jumlah);
                            }

                            $pesanan->update([
                                'status' => 'Dibatalkan',
                            ]);
                        });
                    }),
            ])
            ->toolbarActions([]);
    }
}
