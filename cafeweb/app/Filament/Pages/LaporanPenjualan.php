<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class LaporanPenjualan extends Page
{
    protected string $view = 'filament.pages.laporan-penjualan';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Penjualan per Menu';

    protected static ?string $title = 'Laporan Penjualan per Menu';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    public ?string $tanggalMulai = null;

    public ?string $tanggalAkhir = null;

    public function mount(): void
    {
        $this->tanggalMulai = now()->startOfMonth()->toDateString();
        $this->tanggalAkhir = now()->toDateString();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'manager';
    }

    public function getData(): array
    {
        $penjualan = DB::table('detail_pesanan')
            ->join('pesanan', 'pesanan.id', '=', 'detail_pesanan.pesanan_id')
            ->select(
                'detail_pesanan.menu_id',
                'detail_pesanan.nama_menu',
                DB::raw('SUM(detail_pesanan.jumlah) as total_porsi'),
                DB::raw('SUM(detail_pesanan.subtotal) as total_omzet')
            )
            ->where('pesanan.status', 'Selesai')
            ->whereDate('pesanan.created_at', '>=', $this->tanggalMulai)
            ->whereDate('pesanan.created_at', '<=', $this->tanggalAkhir)
            ->groupBy(
                'detail_pesanan.menu_id',
                'detail_pesanan.nama_menu'
            )
            ->orderBy('detail_pesanan.nama_menu')
            ->get();

        return [
            'penjualan' => $penjualan,
            'totalPorsi' => $penjualan->sum('total_porsi'),
            'totalOmzet' => $penjualan->sum('total_omzet'),
        ];
    }
}
