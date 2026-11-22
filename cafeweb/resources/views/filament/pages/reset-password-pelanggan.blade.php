<x-filament-panels::page>
    <div>
        <link rel="stylesheet" href="{{ asset('css/reset-password-pelanggan.css') }}">

        <div class="reset-pelanggan-container">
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
                                <button
                                    type="button"
                                    wire:click="resetPassword({{ $item->id }})"
                                    class="reset-pelanggan-button"
                                >
                                    Reset Password
                                </button>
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

        @if ($showResetModal)
            <div class="reset-modal-overlay">
                <div class="reset-modal">
                    <div class="reset-modal-icon">
                        <span>✓</span>
                    </div>

                    <h2>Password Berhasil Direset</h2>
                    <p class="reset-modal-description">
                        Password sementara pelanggan berhasil dibuat.
                    </p>

                    <div class="reset-modal-info">
                        <span>Nama Pelanggan</span>
                        <strong>{{ $namaPelangganReset }}</strong>

                        <span>Nomor HP</span>
                        <strong>{{ $nomorPelangganReset }}</strong>

                        <span>Password Sementara</span>
                        <div class="reset-password-field">
                            <strong>{{ $passwordSementara }}</strong>

                            <button
                                type="button"
                                onclick="navigator.clipboard.writeText(@js($passwordSementara))"
                                class="reset-copy-button"
                            >
                                Salin Password
                            </button>
                        </div>
                    </div>

                    <div class="reset-modal-warning">
                        Pelanggan wajib mengganti password saat login berikutnya.
                    </div>

                    <button
                        type="button"
                        wire:click="tutupResetModal"
                        class="reset-modal-close"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>