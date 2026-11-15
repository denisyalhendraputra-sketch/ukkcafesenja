<?php

namespace App\Filament\Pages;

use App\Models\Bahan;
use App\Models\Pesanan;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananAktif extends Page
{
    protected string $view = 'filament.pages.pesanan-aktif';

    protected static string|\UnitEnum|null $navigationGroup = 'Kasir';

    protected static ?string $navigationLabel = 'Pesanan';

    protected static ?string $title = 'Pesanan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    public ?int $selectedOrderId = null;

    public string $activeTab = 'Semua';

    public string $search = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'cashier';
    }

    protected function getViewData(): array
    {
        $semuaPesanan = Pesanan::query()
            ->where('status', '!=', 'Dibatalkan');

        $jumlahSemua = (clone $semuaPesanan)->count();
        $jumlahBaru = (clone $semuaPesanan)->where('status', 'Baru')->count();
        $jumlahDiproses = (clone $semuaPesanan)->where('status', 'Diproses')->count();
        $jumlahSelesai = (clone $semuaPesanan)->where('status', 'Selesai')->count();

        $query = Pesanan::query()
            ->with('detailPesanan')
            ->where('status', '!=', 'Dibatalkan');

        if ($this->activeTab === 'Baru') {
            $query->where('status', 'Baru');
        } elseif ($this->activeTab === 'Progress') {
            $query->where('status', 'Diproses');
        } elseif ($this->activeTab === 'Selesai') {
            $query->where('status', 'Selesai');
        }

        if (filled($this->search)) {
            $query->where('kode_antrean', 'like', '%' . trim($this->search) . '%');
        }

        $pesanan = $query
            ->latest()
            ->get();

        $pesananDipilih = $this->selectedOrderId
            ? Pesanan::with('detailPesanan')
                ->where('status', '!=', 'Dibatalkan')
                ->find($this->selectedOrderId)
            : null;

        return [
            'pesanan' => $pesanan,
            'pesananDipilih' => $pesananDipilih,
            'jumlahSemua' => $jumlahSemua,
            'jumlahBaru' => $jumlahBaru,
            'jumlahDiproses' => $jumlahDiproses,
            'jumlahSelesai' => $jumlahSelesai,
        ];
    }

    public function pilihTab(string $tab): void
    {
        if (! in_array($tab, ['Semua', 'Baru', 'Progress', 'Selesai'], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->selectedOrderId = null;
    }

    public function lihatPesanan(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        $pesanan = Pesanan::query()
            ->where('status', '!=', 'Dibatalkan')
            ->findOrFail($pesananId);

        $this->selectedOrderId = $pesanan->id;
    }

    public function tutupDetail(): void
    {
        $this->selectedOrderId = null;
    }

    public function prosesPesanan(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        DB::transaction(function () use ($pesananId) {
            $pesanan = Pesanan::query()
                ->lockForUpdate()
                ->findOrFail($pesananId);

            if ($pesanan->status !== 'Baru') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan tidak dapat diproses.',
                ]);
            }

            $pesanan->update([
                'status' => 'Diproses',
            ]);
        });

        Notification::make()
            ->title('Pesanan berhasil diproses')
            ->success()
            ->send();
    }

    public function selesaikanPesanan(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        DB::transaction(function () use ($pesananId) {
            $pesanan = Pesanan::query()
                ->lockForUpdate()
                ->findOrFail($pesananId);

            if ($pesanan->status !== 'Diproses') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan belum dalam proses.',
                ]);
            }

            $pesanan->update([
                'status' => 'Selesai',
            ]);
        });

        $this->selectedOrderId = null;

        Notification::make()
            ->title('Pesanan berhasil diselesaikan')
            ->success()
            ->send();
    }

    public function batalkanPesanan(int $pesananId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        DB::transaction(function () use ($pesananId) {
            $pesanan = Pesanan::query()
                ->lockForUpdate()
                ->findOrFail($pesananId);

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

        $this->selectedOrderId = null;

        Notification::make()
            ->title('Pesanan berhasil dibatalkan')
            ->success()
            ->send();
    }
}
