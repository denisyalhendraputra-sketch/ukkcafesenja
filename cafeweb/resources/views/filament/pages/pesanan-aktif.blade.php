
<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/pesanan-aktif.css') }}">

    <div class="pesanan-layout">
        <div class="pesanan-main">
    {{-- FILTER STATUS --}}
    <div class="pesanan-tabs">
        <button
            type="button"
            wire:click="pilihTab('Semua')"
            class="pesanan-tab {{ $activeTab === 'Semua' ? 'active' : '' }}"
        >
            Semua ({{ $jumlahSemua }})
        </button>

        <button
            type="button"
            wire:click="pilihTab('Baru')"
            class="pesanan-tab {{ $activeTab === 'Baru' ? 'active' : '' }}"
        >
            Baru ({{ $jumlahBaru }})
        </button>

        <button
            type="button"
            wire:click="pilihTab('Progress')"
            class="pesanan-tab {{ $activeTab === 'Progress' ? 'active' : '' }}"
        >
            Progress ({{ $jumlahDiproses }})
        </button>

        <button
            type="button"
            wire:click="pilihTab('Selesai')"
            class="pesanan-tab {{ $activeTab === 'Selesai' ? 'active' : '' }}"
        >
            Selesai ({{ $jumlahSelesai }})
        </button>
    </div>

    {{-- PENCARIAN KODE ANTREAN --}}
    <input
        type="text"
        wire:model.live.debounce.300ms="search"
        class="pesanan-search"
        placeholder="Cari kode antrean..."
    >

    {{-- DAFTAR PESANAN --}}
    <div class="pesanan-grid">
        @forelse ($pesanan as $item)
            <div
                wire:click="lihatPesanan({{ $item->id }})"
                class="pesanan-card {{ $selectedOrderId === $item->id ? 'selected' : '' }}"
            >
                <div class="pesanan-card-header">
                    <div>
                        <div class="pesanan-code">
                            {{ $item->kode_antrean }}
                        </div>

                        <div class="pesanan-time">
                            {{ $item->created_at->format('d/m/Y H:i') }}
                        </div>
                    </div>

                    <span class="pesanan-status
                        {{ $item->status === 'Baru'
                            ? 'pesanan-baru'
                            : ($item->status === 'Diproses'
                                ? 'pesanan-progress'
                                : 'pesanan-selesai') }}">
                        {{ $item->status === 'Diproses' ? 'Progress' : $item->status }}
                    </span>
                </div>

                <div class="pesanan-card-info">
                    <span>
                        {{ $item->detailPesanan->sum('jumlah') }} item
                    </span>

                    <span>
                        {{ $item->nomor_meja == 0
                            ? 'Takeaway'
                            : 'Meja ' . $item->nomor_meja }}
                    </span>
                </div>

                <div class="pesanan-card-info">
                    <span>
                        Pembayaran: {{ $item->metode_pembayaran }}
                    </span>

                    <span>
                        {{ $item->status_pembayaran }}
                    </span>
                </div>

                <div class="pesanan-card-items">
                    @foreach ($item->detailPesanan->take(3) as $detail)
                        <div class="pesanan-menu-item">
                            <span class="pesanan-menu-name">
                                {{ $detail->nama_menu }}
                            </span>

                            <span class="pesanan-menu-qty">
                                x{{ $detail->jumlah }}
                            </span>
                        </div>
                    @endforeach

                    @if ($item->detailPesanan->count() > 3)
                        <div class="pesanan-time">
                            + {{ $item->detailPesanan->count() - 3 }} menu lainnya
                        </div>
                    @endif
                </div>

                <div class="pesanan-card-footer">
                    <span class="pesanan-total-label">Total Pesanan</span>

                    <span class="pesanan-total-value">
                        Rp {{ number_format($item->total, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        @empty
            <div class="pesanan-empty">

                <div style="font-weight: 700; color: #e4e4e7;">
                    Pesanan tidak ditemukan
                </div>

                <div style="font-size: 13px; margin-top: 6px;">
                    Belum ada pesanan pada kategori atau pencarian ini.
                </div>
            </div>
        @endforelse
    </div>

    <div class="pesanan-pagination">{{ $pesanan->links() }}</div>

        </div>

        <aside class="pesanan-sidebar">
    {{-- DETAIL PESANAN --}}
    @if ($pesananDipilih)
        <div class="pesanan-detail">
            <div class="pesanan-detail-header">
                <div>
                    <div class="pesanan-detail-title">
                        Detail {{ $pesananDipilih->kode_antrean }}
                    </div>

                    <div class="pesanan-time">
                        {{ $pesananDipilih->created_at->format('d/m/Y H:i') }}
                    </div>
                </div>

                <span class="pesanan-status
                    {{ $pesananDipilih->status === 'Baru'
                        ? 'pesanan-baru'
                        : ($pesananDipilih->status === 'Diproses'
                            ? 'pesanan-progress'
                            : 'pesanan-selesai') }}">
                    {{ $pesananDipilih->status === 'Diproses'
                        ? 'Progress'
                        : $pesananDipilih->status }}
                </span>
            </div>

            <div class="pesanan-detail-info">
                <div>
                    <div class="pesanan-info-label">Nomor Meja</div>
                    <div class="pesanan-info-value">
                        {{ $pesananDipilih->nomor_meja == 0
                            ? 'Takeaway'
                            : 'Meja ' . $pesananDipilih->nomor_meja }}
                    </div>
                </div>

                <div>
                    <div class="pesanan-info-label">Metode Pembayaran</div>
                    <div class="pesanan-info-value">
                        {{ $pesananDipilih->metode_pembayaran }}
                    </div>
                </div>

                <div>
                    <div class="pesanan-info-label">Status Pembayaran</div>
                    <div class="pesanan-info-value">
                        {{ $pesananDipilih->status_pembayaran }}
                    </div>
                </div>

                <div>
                    <div class="pesanan-info-label">Pelanggan</div>
                    <div class="pesanan-info-value">
                        {{ $pesananDipilih->pelanggan?->name ?? 'Pesanan Kasir' }}
                    </div>
                </div>
            </div>

            <div style="font-weight: 700; margin-bottom: 10px;">
                Rincian Menu
            </div>

            @foreach ($pesananDipilih->detailPesanan as $detail)
                <div class="pesanan-detail-row">
                    <div>
                        <div style="font-weight: 600;">
                            {{ $detail->nama_menu }}
                        </div>

                        <div class="pesanan-time">
                            {{ $detail->jumlah }} ×
                            Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                        </div>
                    </div>

                    <strong>
                        Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                    </strong>
                </div>
            @endforeach

            <div style="margin-top: 18px;">
                <div class="pesanan-detail-row">
                    <span>Subtotal</span>
                    <span>Rp {{ number_format($pesananDipilih->subtotal, 0, ',', '.') }}</span>
                </div>

                <div class="pesanan-detail-row">
                    <span>Biaya layanan 5%</span>
                    <span>Rp {{ number_format($pesananDipilih->biaya_layanan, 0, ',', '.') }}</span>
                </div>

                <div class="pesanan-detail-row">
                    <span>Pajak 10%</span>
                    <span>Rp {{ number_format($pesananDipilih->pajak, 0, ',', '.') }}</span>
                </div>

                <div class="pesanan-detail-total">
                    <span>Total</span>
                    <span>
                        Rp {{ number_format($pesananDipilih->total, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="pesanan-detail-actions">
                @if ($pesananDipilih->status === 'Baru')
                <x-filament::button
                    wire:click="konfirmasiPembayaran({{ $pesananDipilih->id }})"
                    color="success"
                    icon="heroicon-o-check-circle"
                    wire:confirm="Konfirmasi bahwa pembayaran pesanan ini sudah diterima?"
                >
                    Konfirmasi Pembayaran
                </x-filament::button>

                    <x-filament::button
                        wire:click="batalkanPesanan({{ $pesananDipilih->id }})"
                        color="danger"
                        icon="heroicon-o-x-circle"
                        wire:confirm="Batalkan pesanan ini? Stok bahan akan dikembalikan."
                    >
                        Batalkan Pesanan
                    </x-filament::button>

                @elseif ($pesananDipilih->status === 'Diproses')
                    <x-filament::button
                        wire:click="selesaikanPesanan({{ $pesananDipilih->id }})"
                        color="success"
                        icon="heroicon-o-check-circle"
                        wire:confirm="Tandai pesanan ini sudah selesai?"
                    >
                        Selesaikan Pesanan
                    </x-filament::button>
                @endif

                <x-filament::button
                    wire:click="tutupDetail"
                    color="gray"
                    outlined
                >
                    Tutup Detail
                </x-filament::button>
            </div>
        </div>
    @endif
            @if (! $pesananDipilih)
                <div class="pesanan-sidebar-empty">
                    <div style="font-weight: 700; color: #e4e4e7;">Pilih Pesanan</div>
                    <div style="font-size: 13px; margin-top: 6px;">Klik salah satu kartu pesanan untuk melihat rincian di sini.</div>
                </div>
            @endif
        </aside>
    </div>

</x-filament-panels::page>
