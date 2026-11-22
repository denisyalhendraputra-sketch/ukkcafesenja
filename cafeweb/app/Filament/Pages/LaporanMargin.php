<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class LaporanMargin extends Page
{
    protected string $view = 'filament.pages.laporan-margin';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Margin Keuntungan';

    protected static ?string $title = 'Laporan Margin Keuntungan per Menu';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'manager';
    }

    public function getData(): array
    {
        $menu = DB::table('menu as m')
            ->leftJoin('resep as r', 'r.menu_id', '=', 'm.id')
            ->leftJoin('bahan as b', 'b.id', '=', 'r.bahan_id')
            ->select(
                'm.id',
                'm.nama_menu',
                'm.harga_jual',
                DB::raw('COUNT(r.id) as jumlah_resep'),
                DB::raw('COUNT(b.id) as jumlah_bahan'),
                DB::raw('SUM(r.takaran * b.harga_per_satuan) as hpp')
            )
            ->groupBy('m.id', 'm.nama_menu', 'm.harga_jual')
            ->orderBy('m.nama_menu')
            ->get()
            ->map(function ($item) {
                $resepValid =
                    $item->jumlah_resep > 0 &&
                    $item->jumlah_resep === $item->jumlah_bahan;

                $item->hpp = $resepValid ? (float) $item->hpp : null;

                $item->margin = $resepValid
                    ? (float) $item->harga_jual - $item->hpp
                    : null;

                return $item;
            });

        return [
            'menu' => $menu,
            'totalMenu' => $menu->count(),
            'menuValid' => $menu->whereNotNull('hpp')->count(),
        ];
    }
}
