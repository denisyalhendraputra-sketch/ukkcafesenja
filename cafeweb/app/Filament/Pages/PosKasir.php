<?php

namespace App\Filament\Pages;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\PesananService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\WithPagination;
use App\Models\Resep;

class PosKasir extends Page
{
    use WithPagination;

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

    public function updatedSearchMenu(): void
    {
        $this->resetPage('menuPage');
    }

    /**
 * Menghitung kekurangan stok berdasarkan seluruh menu
 * yang sedang berada di keranjang.
 */
    private function getStockShortages(): array
    {
        if (empty($this->items)) {
            return [];
        }

        $menuIds = array_keys($this->items);

        $resepList = Resep::query()
            ->whereIn('menu_id', $menuIds)
            ->with('bahan')
            ->get();

        $kebutuhanBahan = [];
        $menuMenggunakanBahan = [];

        foreach ($this->items as $menuId => $jumlahMenu) {
            foreach ($resepList->where('menu_id', $menuId) as $resep) {
                $bahan = $resep->bahan;

                if (! $bahan) {
                    continue;
                }

                $jumlahDibutuhkan = (float) $resep->takaran
                    * (int) $jumlahMenu;

                $bahanId = $bahan->id;

                $kebutuhanBahan[$bahanId] =
                    ($kebutuhanBahan[$bahanId] ?? 0) + $jumlahDibutuhkan;

                $menuMenggunakanBahan[$bahanId][$menuId] = true;
            }
        }

        $bahans = Bahan::query()
            ->whereIn('id', array_keys($kebutuhanBahan))
            ->get()
            ->keyBy('id');

        $kekuranganStok = [];

        foreach ($kebutuhanBahan as $bahanId => $jumlahDibutuhkan) {
            $bahan = $bahans->get($bahanId);

            if (! $bahan) {
                continue;
            }

            $stokTersedia = (float) $bahan->stok;

            if ($stokTersedia < $jumlahDibutuhkan) {
                $pesan = $bahan->nama_bahan
                    . ': butuh '
                    . number_format($jumlahDibutuhkan, 3, ',', '.')
                    . ' ' . $bahan->satuan
                    . ', tersedia '
                    . number_format($stokTersedia, 3, ',', '.')
                    . ' ' . $bahan->satuan;

                foreach (array_keys($menuMenggunakanBahan[$bahanId] ?? []) as $menuId) {
                    $kekuranganStok[$menuId][] = $pesan;
                }
            }
        }

        return $kekuranganStok;
    }

    protected function getViewData(): array
    {
        $totalOrderAktif = Pesanan::query()
            ->whereIn('status', ['Baru', 'Diproses'])
            ->count();

        $orderList = Pesanan::query()
            ->with('detailPesanan')
            ->whereIn('status', ['Baru', 'Diproses'])
            ->latest()
            ->get();

        $menus = Menu::query()
            ->where('status_aktif', true)
            ->whereHas('resep')
            ->when(filled($this->searchMenu), fn ($query) => $query->where(
                'nama_menu', 'like', '%' . trim($this->searchMenu) . '%'
            ))
            ->orderBy('nama_menu')
            ->paginate(8, ['*'], 'menuPage');

        $kekuranganStok = $this->getStockShortages();

        $orderItems = Menu::query()
            ->whereIn('id', array_keys($this->items))
            ->get()
            ->map(fn ($menu) => [
                'id' => $menu->id,
                'nama_menu' => $menu->nama_menu,
                'harga_jual' => (float) $menu->harga_jual,
                'jumlah' => $this->items[$menu->id],
                'subtotal' => (float) $menu->harga_jual * $this->items[$menu->id],
                'kekurangan_stok' => $kekuranganStok[$menu->id] ?? [],
            ]);

        $stokTidakCukup = $orderItems->contains(
            fn ($item) => ! empty($item['kekurangan_stok'])
        );

        $selectedOrder = $this->selectedOrderId
            ? Pesanan::with('detailPesanan')->find($this->selectedOrderId)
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
            'totalOrderAktif' => $totalOrderAktif,
            'stokTidakCukup' => $stokTidakCukup,
        ];
    }

    public function tambahMenu(int $menuId): void
    {
        $menu = Menu::query()
            ->where('status_aktif', true)
            ->whereHas('resep')
            ->findOrFail($menuId);

        if (! $menu->stok_tersedia) {
            Notification::make()
                ->title('Menu sedang habis')
                ->body('Stok bahan tidak mencukupi untuk membuat satu porsi menu ini.')
                ->warning()
                ->send();

            return;
        }

        $this->items[$menu->id] = ($this->items[$menu->id] ?? 0) + 1;
    }

    public function kurangiMenu(int $menuId): void
    {
        if (! isset($this->items[$menuId])) return;
        $this->items[$menuId]--;
        if ($this->items[$menuId] <= 0) unset($this->items[$menuId]);
    }

    public function hapusMenu(int $menuId): void { unset($this->items[$menuId]); }
    public function kosongkanPesanan(): void { $this->items = []; }

    public function lihatStruk(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);
        $pesanan = Pesanan::query()->whereIn('status', ['Baru', 'Diproses', 'Selesai'])->findOrFail($pesananId);
        $this->selectedOrderId = $pesanan->id;
    }

    public function tutupStruk(): void { $this->selectedOrderId = null; }

    public function konfirmasiPembayaran(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        DB::transaction(function () use ($pesananId) {
            $pesanan = Pesanan::query()
                ->lockForUpdate()
                ->findOrFail($pesananId);

            if (
                $pesanan->status !== 'Baru' ||
                $pesanan->status_pembayaran !== 'Belum Dibayar'
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran pesanan ini tidak dapat dikonfirmasi.',
                ]);
            }

            $pesanan->update([
                'status_pembayaran' => 'Sudah Dibayar',
                'status' => 'Diproses',
            ]);
        });

        Notification::make()
            ->title('Pembayaran berhasil dikonfirmasi')
            ->success()
            ->send();
    }

    public function selesaikanPesanan(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);
        DB::transaction(function () use ($pesananId) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesananId);
            if ($pesanan->status !== 'Diproses') {
                throw ValidationException::withMessages(['status' => 'Pesanan belum dalam proses.']);
            }
            $pesanan->update(['status' => 'Selesai']);
        });
        Notification::make()->title('Pesanan berhasil diselesaikan')->success()->send();
    }

    public function batalkanPesanan(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);
        DB::transaction(function () use ($pesananId) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesananId);
            if ($pesanan->status !== 'Baru') {
                throw ValidationException::withMessages(['status' => 'Hanya pesanan Baru yang dapat dibatalkan.']);
            }
            $detailPesanan = $pesanan->detailPesanan()->with('pemakaianBahan')->get();
            $pemakaian = $detailPesanan->flatMap(fn ($detail) => $detail->pemakaianBahan)
                ->groupBy('bahan_id')->map(fn ($items) => $items->sum('jumlah_terpakai'));
            $bahans = Bahan::query()->whereIn('id', $pemakaian->keys())->orderBy('id')
                ->lockForUpdate()->get()->keyBy('id');
            foreach ($pemakaian as $bahanId => $jumlah) {
                $bahan = $bahans->get($bahanId);
                if (! $bahan) throw ValidationException::withMessages(['status' => 'Data bahan tidak ditemukan.']);
                $bahan->increment('stok', $jumlah);
            }
            $pesanan->update(['status' => 'Dibatalkan']);
        });
        $this->selectedOrderId = null;
        Notification::make()->title('Pesanan berhasil dibatalkan')->success()->send();
    }

    public function buatPesanan(): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);
        if (empty($this->items)) {
            Notification::make()->title('Pesanan masih kosong')->warning()->send();
            return;
        }
        $items = collect($this->items)->map(fn ($jumlah, $menuId) => [
            'menu_id' => (int) $menuId, 'jumlah' => (int) $jumlah,
        ])->values()->all();

        try {
            $pesanan = app(PesananService::class)->buatPesanan(
                items: $items,
                nomorMeja: $this->nomorMeja,
                metodePembayaran: $this->metodePembayaran,
            );
        } catch (ValidationException $exception) {
            Notification::make()->title('Pesanan tidak dapat dibuat')
                ->body(collect($exception->errors())->flatten()->implode("\n"))
                ->danger()->persistent()->send();
            return;
        }

        $this->selectedOrderId = $pesanan->id;
        $this->items = [];
        $this->nomorMeja = 0;
        $this->metodePembayaran = 'Tunai';
        $this->resetPage('orderPage');
        Notification::make()->title('Pesanan berhasil dibuat')
            ->body('Kode antrean: ' . $pesanan->kode_antrean)->success()->persistent()->send();
    }
}
