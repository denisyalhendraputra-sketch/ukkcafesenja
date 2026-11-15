<link rel="stylesheet" href="{{ asset('css/reset-password-pelanggan.css') }}">
<x-filament-panels::page>
    <div class="reset-pelanggan-container">

        <div class="reset-pelanggan-header">
            <h2>Cari Akun Pelanggan</h2>
            <p>Cari pelanggan menggunakan nama atau nomor telepon.</p>
        </div>

        <div class="reset-pelanggan-toolbar">
            <input
                type="text"
                wire:model.live.debounce.400ms="search"
                placeholder="Cari nama atau nomor telepon..."
                class="reset-pelanggan-search"
            >

            <span class="reset-pelanggan-count">
                Total: {{ $pelanggan->total() }} pelanggan
            </span>
        </div>

        <div class="reset-pelanggan-table-wrapper">
            <table class="reset-pelanggan-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Pelanggan</th>
                        <th>Nomor Telepon</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($pelanggan as $item)
                        <tr>
                            <td>{{ $pelanggan->firstItem() + $loop->index }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->phone }}</td>
                            <td class="text-center">
                                <x-filament::button
                                    color="warning"
                                    size="sm"
                                    icon="heroicon-o-key"
                                    wire:click="resetPassword({{ $item->id }})"
                                    wire:confirm="Reset password pelanggan ini?"
                                >
                                    Reset Password
                                </x-filament::button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="reset-pelanggan-empty">
                                Pelanggan tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($pelanggan->hasPages())
                <div class="reset-pelanggan-pagination">
                    {{ $pelanggan->links() }}
                </div>
            @endif
        </div>

    </div>
</x-filament-panels::page>
