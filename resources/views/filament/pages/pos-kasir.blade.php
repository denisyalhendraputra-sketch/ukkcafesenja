
<x-filament-panels::page>
    <style>
        .pos-form-group {
            margin-top: 16px;
        }

        .pos-form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .pos-form-group select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #52525b;
            border-radius: 8px;
            background: #27272a;
            color: #f4f4f5;
            outline: none;
        }

        .pos-checkout {
            width: 100%;
            padding: 13px;
            border-radius: 8px;
            background: #d4a574;
            color: #18181b;
            margin-top: 20px;
            font-weight: 700;
            cursor: pointer;
        }

        .pos-checkout:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .pos-checkout:hover {
            opacity: .85;
        }

        .pos-checkout:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .pos-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 360px;
            gap: 24px;
            align-items: start;
        }

        .pos-menu-area, .pos-order-panel {
            min-width: 0;
        }

        .pos-menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 18px;
            margin-top: 20px;
        }

        .pos-menu-card {
            overflow: hidden;
            border: 1px solid #3f3f46;
            border-radius: 12px;
            background: #18181b;
            color: inherit;
            text-align: left;
            cursor: pointer;
            transition: border-color .2s, transform .2s;
            width: 100%;
        }

        .pos-menu-card:hover {
            border-color: #a1a1aa;
            transform: translateY(-2px);
        }

        .pos-menu-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            display: block;
            background: #27272a;
        }

        .pos-menu-placeholder {
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #27272a;
            color: #a1a1aa;
            font-size: 13px;
        }

        .pos-menu-info {
            padding: 14px;
        }

        .pos-menu-name {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .pos-menu-price {
            font-size: 14px;
            font-weight: 700;
            color: #d4a574;
        }

        .pos-menu-hint {
            margin-top: 10px;
            font-size: 12px;
            color: #a1a1aa;
        }

        .pos-order-panel {
            border: 1px solid #3f3f46;
            border-radius: 12px;
            padding: 20px;
            background: #18181b;
            position: sticky;
            top: 20px;
        }

        .pos-order-item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 0;
            border-bottom: 1px solid #3f3f46;
        }

        .pos-quantity {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 10px;
        }

        .pos-quantity button {
            width: 28px;
            height: 28px;
            border: 1px solid #52525b;
            border-radius: 6px;
            font-weight: bold;
        }

        .pos-remove {
            color: #f87171;
            font-size: 12px;
            margin-top: 7px;
        }

        .pos-summary {
            border-top: 1px solid #3f3f46;
            margin-top: 18px;
            padding-top: 16px;
        }

        .pos-summary-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 13px;
            font-size: 14px;
        }

        .pos-total {
            border-top: 1px solid #3f3f46;
            padding-top: 15px;
            margin-top: 15px;
            font-size: 18px;
            font-weight: 700;
        }

        .pos-empty {
            background: #27272a;
            border-radius: 8px;
            padding: 30px 15px;
            text-align: center;
            color: #a1a1aa;
            font-size: 13px;
        }

        .pos-checkout {
            width: 100%;
            padding: 13px;
            border-radius: 8px;
            background: #52525b;
            color: #d4d4d8;
            margin-top: 20px;
            font-weight: 600;
            cursor: not-allowed;
        }

        @media (max-width: 1000px) {
            .pos-layout {
                grid-template-columns: 1fr;
            }

            .pos-order-panel {
                position: static;
            }
        }

        @media (max-width: 500px) {
            .pos-menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .pos-menu-image,
            .pos-menu-placeholder {
                height: 120px;
            }
        }

        .pos-receipt {
            max-width: 420px;
            margin: 30px auto 0;
            padding: 24px;
            background: #18181b;
            color: #f4f4f5;
            border: 1px solid #52525b;
            border-radius: 12px;
        }

        .pos-receipt-header {
            text-align: center;
            padding-bottom: 18px;
            border-bottom: 1px dashed #71717a;
        }

        .pos-receipt-header h2 {
            font-size: 20px;
            font-weight: 700;
        }

        .pos-receipt-info {
            padding: 15px 0;
            border-bottom: 1px dashed #71717a;
            font-size: 13px;
        }

        .pos-receipt-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 9px;
        }

        .pos-receipt-items {
            padding: 15px 0;
            border-bottom: 1px dashed #71717a;
            font-size: 13px;
        }

        .pos-receipt-total {
            padding-top: 15px;
            font-weight: 700;
            font-size: 16px;
        }

        /* ORDER LIST */
        .pos-order-list {
            margin-bottom: 28px;
        }

        .pos-order-list-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }

        .pos-order-list-header h2 {
            font-size: 19px;
            font-weight: 700;
        }

        .pos-order-list-count {
            color: #a1a1aa;
            font-size: 12px;
        }

        .pos-order-list-scroll {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding-bottom: 10px;
        }

        .pos-order-card {
            flex: 0 0 220px;
            padding: 14px;
            border: 1px solid #3f3f46;
            border-radius: 12px;
            background: #18181b;
        }

        .pos-order-card-header {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: center;
        }

        .pos-order-card-code {
            font-size: 13px;
            font-weight: 700;
        }

        .pos-order-card-time {
            font-size: 11px;
            color: #a1a1aa;
        }

        .pos-order-card-info {
            margin-top: 12px;
            font-size: 12px;
            color: #a1a1aa;
        }

        .pos-order-card-items {
            margin-top: 7px;
            font-size: 12px;
            color: #d4d4d8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pos-order-status {
            display: inline-block;
            margin-top: 10px;
            padding: 4px 9px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 600;
        }

        .pos-status-baru {
            background: #431407;
            color: #fdba74;
        }

        .pos-status-diproses {
            background: #14532d;
            color: #86efac;
        }

        .pos-order-list-empty {
            padding: 20px;
            border: 1px dashed #52525b;
            border-radius: 10px;
            color: #a1a1aa;
            font-size: 13px;
            text-align: center;
        }

    </style>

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
                        class="pos-order-card"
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
                <input
                    type="text"
                    wire:model.live.debounce.300ms="searchMenu"
                    placeholder="Cari nama menu..."
                    style="width:100%; max-width:350px; padding:11px 12px; margin-top:15px; border:1px solid #52525b; border-radius:8px; background:#27272a; color:white;"
                >
            </div>

            @if ($menus->isEmpty())
                <div class="pos-empty" style="margin-top: 20px;">
                    Belum ada menu aktif yang memiliki resep.
                </div>
            @else
                <div class="pos-menu-grid">
                    @foreach ($menus as $menu)
                        <button
                            type="button"
                            wire:click="tambahMenu({{ $menu->id }})"
                            class="pos-menu-card"
                        >
                            @if ($menu->gambar)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::url($menu->gambar) }}"
                                    alt="{{ $menu->nama_menu }}"
                                    class="pos-menu-image"
                                >
                            @else
                                <div class="pos-menu-placeholder">
                                    Tidak ada gambar
                                </div>
                            @endif

                            <div class="pos-menu-info">
                                <div class="pos-menu-name">
                                    {{ $menu->nama_menu }}
                                </div>

                                <div class="pos-menu-price">
                                    Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}
                                </div>

                                <div class="pos-menu-hint">
                                    + Tambahkan ke pesanan
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif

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

                    <div class="pos-receipt-row">
                        <span>Status</span>
                        <strong>{{ $selectedOrder->status }}</strong>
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
                @disabled($orderItems->isEmpty())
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
