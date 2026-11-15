<?php

namespace App\Filament\Pages;

use Illuminate\Validation\ValidationException;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\PesananService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class PosKasir extends Page
{

    protected string $view = 'filament.pages.pos-kasir';

    protected static string|\UnitEnum|null $navigationGroup = 'Kasir';

    protected static ?string $navigationLabel = 'POS Kasir';

    protected static ?string $title = 'Point of Sale';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    public string $searchMenu = '';

    public array $items = [];

    public int $nomorMeja = 0;

    public string $metodePembayaran = 'Tunai';

    public ?int $selectedOrderId = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'cashier';
    }

    protected function getViewData(): array
    {
        $orderList = Pesanan::query()
        ->with('detailPesanan')
        ->whereIn('status', ['Baru', 'Diproses'])
        ->latest()
        ->take(8)
        ->get();

        $menus = Menu::query()
        ->where('status_aktif', true)
        ->whereHas('resep')
        ->when(
            filled($this->searchMenu),
            fn ($query) => $query->where(
                'nama_menu',
                'like',
                '%' . $this->searchMenu . '%'
            )
        )
    ->orderBy('nama_menu')
    ->get();
        $orderItems = Menu::query()
            ->whereIn('id', array_keys($this->items))
            ->get()
            ->map(function ($menu) {
                return [
                    'id' => $menu->id,
                    'nama_menu' => $menu->nama_menu,
                    'harga_jual' => (float) $menu->harga_jual,
                    'jumlah' => $this->items[$menu->id],
                    'subtotal' => (float) $menu->harga_jual * $this->items[$menu->id],
                ];
            });

        $selectedOrder = $this->selectedOrderId
            ? Pesanan::with('detailPesanan')
                ->find($this->selectedOrderId)
            : null;

        $subtotal = $orderItems->sum('subtotal');
        $biayaLayanan = round($subtotal * 0.05, 2);
        $pajak = round(($subtotal + $biayaLayanan) * 0.10, 2);

        return [
            'menus' => $menus,
            'orderItems' => $orderItems,
            'subtotal' => $subtotal,
            'biayaLayanan' => $biayaLayanan,
            'pajak' => $pajak,
            'total' => round($subtotal + $biayaLayanan + $pajak, 2),
            'selectedOrder' => $selectedOrder,
            'orderList' => $orderList,
            'totalOrderAktif' => $orderList->count(),
        ];
    }

    public function tambahMenu(int $menuId): void
    {
        $menu = Menu::query()
            ->where('status_aktif', true)
            ->whereHas('resep')
            ->findOrFail($menuId);

        $this->items[$menu->id] = ($this->items[$menu->id] ?? 0) + 1;
    }

    public function kurangiMenu(int $menuId): void
    {
        if (! isset($this->items[$menuId])) {
            return;
        }

        $this->items[$menuId]--;

        if ($this->items[$menuId] <= 0) {
            unset($this->items[$menuId]);
        }
    }

    public function hapusMenu(int $menuId): void
    {
        unset($this->items[$menuId]);
    }

    public function kosongkanPesanan(): void
    {
        $this->items = [];
    }

    public function lihatStruk(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        $pesanan = Pesanan::query()
            ->whereIn('status', ['Baru', 'Diproses'])
            ->findOrFail($pesananId);

        $this->selectedOrderId = $pesanan->id;
    }

    public function tutupStruk(): void
    {
        $this->selectedOrderId = null;
    }

    
    public function buatPesanan(): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        if (empty($this->items)) {
            Notification::make()
                ->title('Pesanan masih kosong')
                ->warning()
                ->send();

            return;
        }

        $items = collect($this->items)
            ->map(fn ($jumlah, $menuId) => [
                'menu_id' => (int) $menuId,
                'jumlah' => (int) $jumlah,
            ])
            ->values()
            ->all();

        try {
            $pesanan = app(PesananService::class)->buatPesanan(
                items: $items,
                nomorMeja: $this->nomorMeja,
                metodePembayaran: $this->metodePembayaran,
            );
        } catch (ValidationException $exception) {
            $pesanError = collect($exception->errors())
                ->flatten()
                ->implode("\n");

            Notification::make()
                ->title('Pesanan tidak dapat dibuat')
                ->body($pesanError)
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $this->selectedOrderId = $pesanan->id;

        $this->items = [];
        $this->nomorMeja = 0;
        $this->metodePembayaran = 'Tunai';

        Notification::make()
            ->title('Pesanan berhasil dibuat')
            ->body('Kode antrean: ' . $pesanan->kode_antrean)
            ->success()
            ->persistent()
            ->send();
    }

}