
<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/laporan-theme.css') }}">

    @php
        $data = $this->getData();
    @endphp

    <div style="display: flex; flex-direction: column; gap: 28px;">

        {{-- Ringkasan --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">

            <div style="padding: 24px; border: 1px solid #52525b; border-radius: 12px; background: #18181b;">
                <div style="font-size: 14px; color: #a1a1aa; margin-bottom: 12px;">
                    Total Menu
                </div>
                <div style="font-size: 30px; font-weight: 700;">
                    {{ $data['totalMenu'] }}
                </div>
                <div style="font-size: 13px; color: #a1a1aa; margin-top: 8px;">
                    Seluruh menu yang terdaftar
                </div>
            </div>

            <div style="padding: 24px; border: 1px solid #52525b; border-radius: 12px; background: #18181b;">
                <div style="font-size: 14px; color: #a1a1aa; margin-bottom: 12px;">
                    Menu dengan Resep Valid
                </div>
                <div style="font-size: 30px; font-weight: 700; color: #4ade80;">
                    {{ $data['menuValid'] }}
                </div>
                <div style="font-size: 13px; color: #a1a1aa; margin-top: 8px;">
                    Menu yang dapat dihitung HPP dan marginnya
                </div>
            </div>

        </div>

        {{-- Tabel Laporan --}}
        <div style="border: 1px solid #52525b; border-radius: 12px; overflow: hidden;">

            <div style="padding: 22px 24px; border-bottom: 1px solid #52525b;">
                <h2 style="font-size: 18px; font-weight: 700; margin: 0;">
                    Rincian Margin Keuntungan per Menu
                </h2>
                <p style="font-size: 13px; color: #a1a1aa; margin: 8px 0 0;">
                    Margin dihitung dari harga jual dikurangi Harga Pokok Produksi (HPP) seluruh bahan dalam resep.
                </p>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; min-width: 750px; border-collapse: collapse; table-layout: fixed;">

                    <thead>
                        <tr style="background: #27272a;">
                            <th style="width: 7%; padding: 17px; border: 1px solid #52525b; text-align: center;">No.</th>
                            <th style="width: 29%; padding: 17px; border: 1px solid #52525b; text-align: left;">Nama Menu</th>
                            <th style="width: 21%; padding: 17px; border: 1px solid #52525b; text-align: right;">Harga Jual</th>
                            <th style="width: 21%; padding: 17px; border: 1px solid #52525b; text-align: right;">HPP</th>
                            <th style="width: 22%; padding: 17px; border: 1px solid #52525b; text-align: right;">Margin Keuntungan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($data['menu'] as $index => $item)
                            <tr>
                                <td style="padding: 17px; border: 1px solid #52525b; text-align: center;">
                                    {{ $index + 1 }}
                                </td>

                                <td style="padding: 17px; border: 1px solid #52525b;">
                                    <div style="font-weight: 600;">
                                        {{ $item->nama_menu }}
                                    </div>
                                    @if (is_null($item->hpp))
                                        <div style="font-size: 12px; color: #f87171; margin-top: 5px;">
                                            Resep belum tersedia atau belum valid
                                        </div>
                                    @endif
                                </td>

                                <td style="padding: 17px; border: 1px solid #52525b; text-align: right; white-space: nowrap;">
                                    Rp {{ number_format((float) $item->harga_jual, 0, ',', '.') }}
                                </td>

                                <td style="padding: 17px; border: 1px solid #52525b; text-align: right; white-space: nowrap;">
                                    @if (!is_null($item->hpp))
                                        Rp {{ number_format($item->hpp, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>

                                <td style="padding: 17px; border: 1px solid #52525b; text-align: right; white-space: nowrap; font-weight: 700;">
                                    @if (!is_null($item->margin))
                                        <span style="color: {{ $item->margin >= 0 ? '#4ade80' : '#f87171' }};">
                                            Rp {{ number_format($item->margin, 0, ',', '.') }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 28px; border: 1px solid #52525b; text-align: center; color: #a1a1aa;">
                                    Belum ada data menu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

            <div style="padding: 16px 24px; border-top: 1px solid #52525b; font-size: 13px; color: #a1a1aa;">
                Keterangan: HPP dihitung berdasarkan jumlah takaran bahan dikalikan harga per satuan bahan.
                Margin keuntungan merupakan selisih antara harga jual dan HPP.
            </div>

        </div>
    </div>
</x-filament-panels::page>
