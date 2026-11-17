<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\WithPagination;

class ResetPasswordPelanggan extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.reset-password-pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = 'Kasir';
    protected static ?string $navigationLabel = 'Reset Password Pelanggan';
    protected static ?string $title = 'Reset Password Pelanggan';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    public string $search = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'cashier';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        $pelanggan = User::query()
            ->where('role', 'customer')
            ->when(filled($this->search), function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . trim($this->search) . '%')
                        ->orWhere('phone', 'like', '%' . trim($this->search) . '%');
                });
            })
            ->orderBy('name')
            ->paginate(10);

        return [
            'pelanggan' => $pelanggan,
        ];
    }

    public function resetPassword(int $pelangganId): void
    {
        abort_unless(auth()->user()?->role === 'cashier', 403);

        $pelanggan = User::query()
            ->where('role', 'customer')
            ->findOrFail($pelangganId);

        $passwordSementara = Str::random(12);

        $pelanggan->password = Hash::make($passwordSementara);
        $pelanggan->must_change_password = true;
        $pelanggan->save();

        // Cabut seluruh token login pelanggan sebelumnya
        $pelanggan->tokens()->delete();

        Notification::make()
            ->title('Password berhasil direset')
            ->body(
                "Pelanggan: {$pelanggan->name}\n" .
                "Nomor HP: {$pelanggan->phone}\n" .
                "Password sementara: {$passwordSementara}\n\n" .
                "Pelanggan wajib mengganti password saat login berikutnya."
            )
            ->success()
            ->persistent()
            ->send();
    }
}
