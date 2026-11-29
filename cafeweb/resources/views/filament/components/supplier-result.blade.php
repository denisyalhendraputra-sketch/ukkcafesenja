
<link rel="stylesheet" href="{{ asset('css/supplier-result.css') }}">

<div class="supplier-result">
    @if ($hasil['fallback'])
        <div class="supplier-alert supplier-alert-warning">
            <h3>Supplier Tidak Tersedia</h3>
            <p>{{ $hasil['pesan'] }}</p>
            <p>Sistem tetap menggunakan harga terakhir yang tersimpan.</p>
        </div>
    @else
        <div class="supplier-alert supplier-alert-success">
            <h3>Pembaruan Harga Berhasil</h3>
            <p>Tanggal data Supplier: {{ $hasil['tanggal'] }}</p>
        </div>

        <div class="supplier-summary">
            <div class="supplier-summary-card">
                <strong>{{ $hasil['jumlah_diperbarui'] }}</strong>
                <span>Bahan diperbarui</span>
            </div>

            <div class="supplier-summary-card">
                <strong>{{ $hasil['jumlah_dilewati'] }}</strong>
                <span>Bahan dilewati</span>
            </div>
        </div>

        <h3 class="supplier-section-title">Rincian Perubahan Harga</h3>

        @if (count($hasil['perubahan_harga']) > 0)
            <div class="supplier-table-wrapper">
                <table class="supplier-table">
                    <thead>
                        <tr>
                            <th>Bahan</th>
                            <th>Harga Lama</th>
                            <th>Harga Baru</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['perubahan_harga'] as $perubahan)
                            <tr>
                                <td>
                                    {{ $perubahan['nama_bahan'] }}
                                    <small>{{ $perubahan['kode_supplier'] }}</small>
                                </td>
                                <td>
                                    Rp{{ number_format($perubahan['harga_lama'], 2, ',', '.') }}
                                </td>
                                <td class="supplier-new-price">
                                    Rp{{ number_format($perubahan['harga_baru'], 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="supplier-empty">
                Tidak ada perubahan harga. Harga bahan yang cocok sudah sesuai dengan data Supplier.
            </p>
        @endif

        @if (count($hasil['nama_dilewati']) > 0)
            <h3 class="supplier-section-title">Bahan yang Dilewati</h3>

            <ul class="supplier-skipped-list">
                @foreach ($hasil['nama_dilewati'] as $nama)
                    <li>{{ $nama }}</li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
