
<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/laporan-theme.css') }}">

    @php
        $data = $this->getData();
    @endphp

    <div style="display: flex; flex-direction: column; gap: 28px;">

        {{-- FILTER PERIODE --}}
        <x-filament::section>
            <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
                <h3 style="font-size: 17px; font-weight: 600;">
                    Periode Laporan
                </h3>
                <p style="font-size: 13px; color: #9ca3af;">
                    Pilih rentang tanggal untuk melihat rekap penjualan.
                </p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px;">
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <label style="font-size: 14px; font-weight: 600;">
                        Tanggal Mulai
                    </label>

                    <input
                        type="date"
                        wire:model.live="tanggalMulai"
                        style="width: 100%; padding: 12px 14px; border: 1px solid #52525b; border-radius: 8px; background: #27272a; color: white;"
                    >

                    <span style="font-size: 12px; color: #9ca3af;">
                        Awal periode laporan
                    </span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <label style="font-size: 14px; font-weight: 600;">
                        Tanggal Akhir
                    </label>

                    <input
                        type="date"
                        wire:model.live="tanggalAkhir"
                        style="width: 100%; padding: 12px 14px; border: 1px solid #52525b; border-radius: 8px; background: #27272a; color: white;"
                    >

                    <span style="font-size: 12px; color: #9ca3af;">
                        Akhir periode laporan
                    </span>
                </div>
            </div>
        </x-filament::section>


        {{-- KARTU RINGKASAN --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px;">

            {{-- TOTAL PORSI --}}
            <div style="border: 1px solid #3f3f46; border-radius: 12px; padding: 24px; background: #18181b;">
                <div style="display: flex; align-items: center; gap: 18px;">
                    <div style="width: 52px; height: 52px; min-width: 52px; display: flex; align-items: center; justify-content: center; border-radius: 10px; background: rgba(59, 130, 246, 0.15);">
                        <x-filament::icon
                            icon="heroicon-o-shopping-bag"
                            style="width: 25px; height: 25px; color: #60a5fa;"
                        />
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 7px;">
                        <span style="font-size: 14px; color: #a1a1aa;">
                            Total Porsi Terjual
                        </span>

                        <strong style="font-size: 30px; line-height: 1.2; font-weight: 700;">
                            {{ number_format($data['totalPorsi'], 0, ',', '.') }}
                        </strong>

                        <span style="font-size: 12px; color: #a1a1aa;">
                            Porsi terjual
                        </span>
                    </div>
                </div>
            </div>


            {{-- TOTAL OMZET --}}
            <div style="border: 1px solid #3f3f46; border-radius: 12px; padding: 24px; background: #18181b;">
                <div style="display: flex; align-items: center; gap: 18px;">
                    <div style="width: 52px; height: 52px; min-width: 52px; display: flex; align-items: center; justify-content: center; border-radius: 10px; background: rgba(34, 197, 94, 0.15);">
                        <x-filament::icon
                            icon="heroicon-o-banknotes"
                            style="width: 25px; height: 25px; color: #4ade80;"
                        />
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 7px;">
                        <span style="font-size: 14px; color: #a1a1aa;">
                            Total Omzet
                        </span>

                        <strong style="font-size: 30px; line-height: 1.2; font-weight: 700;">
                            Rp{{ number_format($data['totalOmzet'], 0, ',', '.') }}
                        </strong>

                        <span style="font-size: 12px; color: #a1a1aa;">
                            Penjualan selesai
                        </span>
                    </div>
                </div>
            </div>

        </div>


        {{-- TABEL PENJUALAN --}}
        <x-filament::section heading="Rincian Penjualan per Menu">
            <div style="margin-bottom: 20px; color: #a1a1aa; font-size: 13px;">
                Rekap jumlah porsi dan omzet setiap menu berdasarkan periode yang dipilih.
            </div>

            <div style="width: 100%; overflow-x: auto; border: 1px solid #52525b; border-radius: 8px;">
                <table style="width: 100%; min-width: 650px; border-collapse: collapse; table-layout: fixed; font-size: 14px;">

                    <thead>
                        <tr style="background: #27272a;">
                            <th style="width: 10%; padding: 17px; text-align: center; border: 1px solid #52525b;">
                                No.
                            </th>

                            <th style="width: 40%; padding: 17px; text-align: left; border: 1px solid #52525b;">
                                Nama Menu
                            </th>

                            <th style="width: 22%; padding: 17px; text-align: center; border: 1px solid #52525b;">
                                Porsi Terjual
                            </th>

                            <th style="width: 28%; padding: 17px; text-align: right; border: 1px solid #52525b;">
                                Total Omzet
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($data['penjualan'] as $index => $item)
                            <tr>
                                <td style="padding: 17px; text-align: center; border: 1px solid #52525b;">
                                    {{ $index + 1 }}
                                </td>

                                <td style="padding: 17px; text-align: left; border: 1px solid #52525b;">
                                    {{ ucfirst($item->nama_menu) }}
                                </td>

                                <td style="padding: 17px; text-align: center; border: 1px solid #52525b;">
                                    {{ number_format($item->total_porsi, 0, ',', '.') }}
                                </td>

                                <td style="padding: 17px; text-align: right; border: 1px solid #52525b;">
                                    Rp{{ number_format($item->total_omzet, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 28px; text-align: center; border: 1px solid #52525b; color: #a1a1aa;">
                                    Tidak ada penjualan pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($data['penjualan']->isNotEmpty())
                        <tfoot>
                            <tr style="background: #27272a; font-weight: 700;">
                                <td colspan="2" style="padding: 17px; text-align: left; border: 1px solid #52525b;">
                                    Total Penjualan
                                </td>

                                <td style="padding: 17px; text-align: center; border: 1px solid #52525b;">
                                    {{ number_format($data['totalPorsi'], 0, ',', '.') }}
                                </td>

                                <td style="padding: 17px; text-align: right; border: 1px solid #52525b;">
                                    Rp{{ number_format($data['totalOmzet'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif

                </table>
            </div>
        </x-filament::section>

    </div>
</x-filament-panels::page>
