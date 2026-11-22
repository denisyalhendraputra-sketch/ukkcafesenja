
<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/pos-kasir.css') }}">



    {{-- ORDER LIST PESANAN AKTIF --}}
    <div class="pos-order-list">

        <div class="pos-order-list-header">
            <h2>Order List</h2>
            <span class="pos-order-list-count">
                ({{ $totalOrderAktif }} Pesanan Aktif)
            </span>
        </div>

        @if ($orderList->isEmpty())

            <div class="pos-order-list-empty">
                Belum ada pesanan yang perlu diproses.
            </div>

        @else

            <div class="pos-order-list-scroll">

                @foreach ($orderList as $pesanan)

                    <div
                        class="pos-order-card {{ $selectedOrderId === $pesanan->id ? 'selected' : '' }}"
                        wire:click="lihatStruk({{ $pesanan->id }})"
                        style="cursor: pointer;"
                    >

                        <div class="pos-order-card-header">
                            <span class="pos-order-card-code">
                                {{ $pesanan->kode_antrean }}
                            </span>

                            <span class="pos-order-card-time">
                                {{ $pesanan->created_at->format('H:i') }}
                            </span>
                        </div>

                        <div class="pos-order-card-info">
                            {{ $pesanan->detailPesanan->sum('jumlah') }} Item
                            &nbsp;•&nbsp;
                            {{ $pesanan->nomor_meja == 0
                                ? 'Dibawa Pulang'
                                : 'Meja ' . $pesanan->nomor_meja }}
                        </div>

                        <div class="pos-order-card-items">
                            @foreach ($pesanan->detailPesanan as $detail)
                                {{ $detail->jumlah }}x {{ $detail->nama_menu }}@if (!$loop->last), @endif
                            @endforeach
                        </div>

                        <span class="pos-order-status {{ $pesanan->status === 'Baru' ? 'pos-status-baru' : 'pos-status-diproses' }}">
                            {{ $pesanan->status }}
                        </span>

                    </div>

                @endforeach

            </div>

        @endif

    </div>

    <div class="pos-layout">

        {{-- AREA DAFTAR MENU --}}
        <section class="pos-menu-area">

            <div>
                <h2 style="font-size: 21px; font-weight: 700;">
                    Pilih Menu
                </h2>
                <p style="font-size: 13px; color: #a1a1aa; margin-top: 5px;">
                    Pilih menu untuk menambahkan ke pesanan.
                </p>
            </div>

            <input type="text" wire:model.live.debounce.300ms="searchMenu" class="pos-search" placeholder="Cari nama menu...">

            @if ($menus->isEmpty())
                <div class="pos-empty" style="margin-top: 20px;">
                    Belum ada menu aktif yang memiliki resep.
                </div>
            @else
                <div class="pos-menu-grid">
                @foreach ($menus as $menu)
                    @php
                        $stokTersedia = $menu->stok_tersedia;
                    @endphp

                    <button
                        type="button"
                        wire:click="tambahMenu({{ $menu->id }})"
                        @disabled(! $stokTersedia)
                        class="pos-menu-card {{ ! $stokTersedia ? 'pos-menu-card-habis' : '' }}"
                    >
                        @if ($menu->gambar)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::url($menu->gambar) }}"
                                alt="{{ $menu->nama_menu }}"
                                class="pos-menu-image"
                            >
                        @else
                            <div class="pos-menu-placeholder">Tidak ada gambar</div>
                        @endif

                        <div class="pos-menu-info">
                            <div class="pos-menu-name">{{ $menu->nama_menu }}</div>

                            <div class="pos-menu-price">
                                Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}
                            </div>

                            <div class="pos-menu-status {{ $stokTersedia ? 'tersedia' : 'habis' }}">
                                {{ $stokTersedia ? 'Tersedia' : 'Habis' }}
                            </div>

                            <div class="pos-menu-hint">
                                {{ $stokTersedia ? '+ Tambahkan ke pesanan' : 'Stok bahan tidak mencukupi' }}
                            </div>
                        </div>
                    </button>
                @endforeach
                </div>
            @endif
            <div class="pos-pagination pos-menu-pagination">
                {{ $menus->links() }}
            </div>

        </section>

        {{-- PANEL PESANAN --}}
        <aside class="pos-order-panel">

                @if ($selectedOrder)

        {{-- PANEL STRUK --}}
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                <h2 style="font-size:19px; font-weight:700;">Detail Pesanan</h2>

                <button
                    type="button"
                    wire:click="tutupStruk"
                    style="color:#d4a574; font-size:13px; font-weight:600;"
                >
                    Tutup
                </button>
            </div>

            <div class="pos-receipt" style="margin-top:20px; padding:16px;">
                <div class="pos-receipt-header">
                    <h2>KEDAI KOPI SENJA</h2>
                    <p style="font-size:12px; margin-top:5px;">Bukti Pesanan</p>
                    <p style="font-size:12px; margin-top:5px;">
                        {{ $selectedOrder->created_at->format('d/m/Y H:i') }}
                    </p>
                </div>

                <div class="pos-receipt-info">
                    <div class="pos-receipt-row">
                        <span>Kode Antrean</span>
                        <strong>{{ $selectedOrder->kode_antrean }}</strong>
                    </div>

                    <div class="pos-receipt-row">
                        <span>Meja</span>
                        <strong>
                            {{ $selectedOrder->nomor_meja == 0
                                ? 'Dibawa Pulang'
                                : 'Meja ' . $selectedOrder->nomor_meja }}
                        </strong>
                    </div>

                    <div class="pos-receipt-row">
                        <span>Pembayaran</span>
                        <strong>{{ $selectedOrder->metode_pembayaran }}</strong>
                    </div>

                    <div>
                        <span>Status Pesanan</span>
                        <strong>{{ $selectedOrder->status }}</strong>
                    </div>

                    <div>
                        <span>Status Pembayaran</span>
                        <strong>{{ $selectedOrder->status_pembayaran }}</strong>
                    </div>
                </div>

                <div class="pos-receipt-items">
                    @foreach ($selectedOrder->detailPesanan as $detail)
                        <div style="margin-bottom:14px;">
                            <strong>{{ $detail->nama_menu }}</strong>

                            <div class="pos-receipt-row" style="margin-top:5px;">
                                <span>
                                    {{ $detail->jumlah }} x
                                    Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                                </span>
                                <span>
                                    Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="padding-top:15px;">
                    <div class="pos-receipt-row">
                        <span>Subtotal</span>
                        <span>Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</span>
                    </div>

                    <div class="pos-receipt-row">
                        <span>Service 5%</span>
                        <span>Rp {{ number_format($selectedOrder->biaya_layanan, 0, ',', '.') }}</span>
                    </div>

                    <div class="pos-receipt-row">
                        <span>Pajak 10%</span>
                        <span>Rp {{ number_format($selectedOrder->pajak, 0, ',', '.') }}</span>
                    </div>

                    <div class="pos-receipt-row pos-receipt-total">
                        <span>TOTAL</span>
                        <span>Rp {{ number_format($selectedOrder->total, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div style="text-align:center; margin-top:20px; font-size:12px;">
                    Terima kasih telah berkunjung!
                </div>
            </div>

            <div class="pos-action-buttons">
                @if ($selectedOrder->status === 'Baru')
                    <x-filament::button
                        wire:click="konfirmasiPembayaran({{ $selectedOrder->id }})"
                        color="success"
                        icon="heroicon-o-check-circle"
                        wire:confirm="Konfirmasi bahwa pembayaran pesanan ini sudah diterima?"
                    >
                        Konfirmasi Pembayaran
                    </x-filament::button>

                    <x-filament::button
                        wire:click="batalkanPesanan({{ $selectedOrder->id }})"
                        color="danger"
                        icon="heroicon-o-x-circle"
                        wire:confirm="Batalkan pesanan ini? Stok bahan akan dikembalikan."
                    >
                        Batalkan Pesanan
                    </x-filament::button>
                @elseif ($selectedOrder->status === 'Diproses')
                    <x-filament::button wire:click="selesaikanPesanan({{ $selectedOrder->id }})" color="success" icon="heroicon-o-check-circle" wire:confirm="Tandai pesanan ini sudah selesai?">Selesaikan Pesanan</x-filament::button>
                @endif
            </div>
        </div>

    @else

            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <div>
                    <h2 style="font-size: 19px; font-weight: 700;">
                        Pesanan
                    </h2>
                    <p style="font-size: 12px; color: #a1a1aa; margin-top: 4px;">
                        Daftar menu yang dipilih
                    </p>
                </div>

                @if (count($items) > 0)
                    <button
                        type="button"
                        wire:click="kosongkanPesanan"
                        style="font-size: 12px; color: #f87171;"
                    >
                        Kosongkan
                    </button>
                @endif
            </div>

            @if ($orderItems->isEmpty())
                <div class="pos-empty" style="margin-top: 20px;">
                    Belum ada menu dipilih.
                </div>
            @else
                <div style="margin-top: 15px;">
                    @foreach ($orderItems as $item)
                        <div class="pos-order-item">
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: 14px; font-weight: 600;">
                                    {{ $item['nama_menu'] }}
                                </div>

                                <div style="font-size: 12px; color: #a1a1aa; margin-top: 5px;">
                                    Rp {{ number_format($item['harga_jual'], 0, ',', '.') }}
                                </div>

                                <div class="pos-quantity">
                                    <button
                                        type="button"
                                        wire:click="kurangiMenu({{ $item['id'] }})"
                                    >−</button>

                                    <span style="font-size: 13px;">
                                        {{ $item['jumlah'] }}
                                    </span>

                                    <button
                                        type="button"
                                        wire:click="tambahMenu({{ $item['id'] }})"
                                    >+</button>
                                </div>

                                @if (!empty($item['kekurangan_stok']))
                                <div class="pos-stock-warning">
                                    <strong>Stok tidak mencukupi!</strong>

                                    @foreach ($item['kekurangan_stok'] as $pesan)
                                        <div>{{ $pesan }}</div>
                                    @endforeach
                                </div>
                            @endif
                            </div>

                            <div style="text-align: right; flex-shrink: 0;">
                                <div style="font-size: 13px; font-weight: 600;">
                                    Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                </div>

                                <button
                                    type="button"
                                    wire:click="hapusMenu({{ $item['id'] }})"
                                    class="pos-remove"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- PILIHAN PESANAN --}}
            <div class="pos-form-group">
                <label for="nomorMeja">Nomor Meja</label>

                <select id="nomorMeja" wire:model="nomorMeja">
                    <option value="0">None - Dibawa Pulang</option>

                    @foreach (range(1, 10) as $nomor)
                        <option value="{{ $nomor }}">
                            Meja {{ $nomor }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pos-form-group">
                <label for="metodePembayaran">Metode Pembayaran</label>

                <select id="metodePembayaran" wire:model="metodePembayaran">
                    <option value="Tunai">Tunai</option>
                    <option value="QRIS">QRIS</option>
                </select>
            </div>

            
            {{-- RINGKASAN --}}
            <div class="pos-summary">

                <div class="pos-summary-row">
                    <span style="color: #a1a1aa;">Subtotal</span>
                    <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>

                <div class="pos-summary-row">
                    <span style="color: #a1a1aa;">Service 5%</span>
                    <span>Rp {{ number_format($biayaLayanan, 0, ',', '.') }}</span>
                </div>

                <div class="pos-summary-row">
                    <span style="color: #a1a1aa;">Pajak 10%</span>
                    <span>Rp {{ number_format($pajak, 0, ',', '.') }}</span>
                </div>

                <div class="pos-summary-row pos-total">
                    <span>Total</span>
                    <span>Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>

            </div>

            {{-- TOMBOL CHECKOUT --}}
            <button
                type="button"
                wire:click="buatPesanan"
                wire:loading.attr="disabled"
                wire:target="buatPesanan"
                class="pos-checkout"
                @disabled($orderItems->isEmpty() || $stokTidakCukup)
            >
                <span wire:loading.remove wire:target="buatPesanan">
                    Buat Pesanan
                </span>

                <span wire:loading wire:target="buatPesanan">
                    Memproses Pesanan...
                </span>
            </button>

            @endif

        </aside>
    </div>


</x-filament-panels::page>
