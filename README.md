# Kedai Kopi Senja

## 1. Ringkasan

Kedai Kopi Senja merupakan sistem informasi yang dibuat untuk membantu pengelolaan operasional kafe. Sistem ini memiliki tiga jenis pengguna, yaitu Manajer, Kasir, dan Pelanggan.

Manajer menggunakan aplikasi web untuk mengelola bahan, stok, menu, resep, serta laporan. Kasir menggunakan aplikasi web untuk melayani pesanan dan pembayaran pelanggan. Pelanggan menggunakan aplikasi mobile untuk melihat menu, melakukan pemesanan dengan memilih nomor meja, serta memantau status dan struk pesanan.

Sistem ini dibuat untuk membantu mengurangi kesalahan pencatatan pesanan, mempermudah pemantauan stok bahan, dan mengintegrasikan proses pemesanan dengan penggunaan bahan berdasarkan resep.

## 2. Teknologi

Teknologi yang digunakan dalam pengembangan sistem:

| Bagian | Teknologi | Keterangan |
|---|---|---|
| Backend | Laravel 13 | Mengelola proses bisnis dan server aplikasi |
| Bahasa backend | PHP 8.5 | Bahasa pemrograman backend |
| Panel Manajer | Filament | Membangun panel pengelolaan Manajer |
| Database | MariaDB | Menyimpan data aplikasi |
| Pengelolaan database | phpMyAdmin | Mengelola database melalui antarmuka web |
| Aplikasi mobile | Ionic React | Membangun aplikasi mobile Pelanggan |
| Bahasa mobile | TypeScript/JavaScript | Bahasa pemrograman aplikasi mobile |
| Mobile runtime | Capacitor | Mengemas aplikasi mobile menjadi APK Android |

Laravel digunakan untuk membangun backend dan mengelola proses bisnis. Filament digunakan untuk membangun panel Manajer. MariaDB digunakan untuk menyimpan data aplikasi. Ionic React digunakan untuk membangun aplikasi mobile Pelanggan, sedangkan Capacitor digunakan untuk mengemas aplikasi menjadi APK Android.

## 3. Cara Menjalankan Server

**Sistem operasi:** Fedora Linux

### Persiapan dan konfigurasi

1. Pastikan PHP, Composer, dan MariaDB sudah terpasang.
2. Buka terminal, kemudian masuk ke folder backend:

   ```bash
   cd cafeweb
   ```

3. Pasang dependensi Laravel:

   ```bash
   composer install
   ```

4. Salin file `.env.example` menjadi `.env`:

   ```bash
   cp .env.example .env
   ```

5. Atur konfigurasi database pada file `.env`:

   ```env
   DB_CONNECTION=mysql
   DB_DATABASE=cafe
   DB_USERNAME=root
   DB_PASSWORD=
   ```

6. Atur alamat layanan Supplier dan API key sesuai konfigurasi yang digunakan aplikasi:

   ```env
   LAYANAN_URL=[alamat layanan Supplier]
   LAYANAN_API_KEY=[API key Supplier]
   ```

7. Buat application key:

   ```bash
   php artisan key:generate
   ```

8. Jalankan migrasi dan seeder awal:

   ```bash
   php artisan migrate --seed
   ```

### Menjalankan server

Jalankan server Laravel agar dapat diakses oleh perangkat lain dalam jaringan yang sama:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Setelah server berjalan, buka panel Manajer melalui alamat:

```text
http://127.0.0.1:8000/manajer
```

### Impor data awal melalui CSV

Impor data awal dilakukan melalui panel Manajer menggunakan fitur unggah CSV. File dapat dimasukkan melalui area unggah dengan metode *drag and drop* pada fitur yang tersedia.

Proses impor dilakukan secara berurutan:

1. **Bahan:** buka halaman Bahan, kemudian gunakan fitur Impor CSV Bahan.
2. **Menu:** buka halaman Menu, klik tombol Import Menu, kemudian masukkan file CSV melalui area unggah.
3. **Resep:** buka halaman Resep, kemudian gunakan fitur Impor CSV Resep.

Urutan impor harus dimulai dari Bahan, dilanjutkan Menu, kemudian Resep agar data yang saling berhubungan dapat dikenali oleh sistem.

### Menjalankan data demo

Setelah proses impor data awal selesai, jalankan seeder data demo:

```bash
php artisan db:seed --class=DemoSeeder
```

## 4. Cara Memasang APK

APK aplikasi Pelanggan disimpan di folder:

```text
apk/
```

Langkah pemasangan:

1. Salin file APK dari folder `apk/` ke HP Android.
2. Buka file APK.
3. Izinkan pemasangan aplikasi dari sumber yang digunakan jika diminta.
4. Selesaikan proses instalasi.
5. Buka aplikasi Kedai Kopi Senja.

Alamat server pada aplikasi harus diarahkan ke alamat IP komputer yang menjalankan Laravel, bukan `localhost`. HP dan komputer harus terhubung ke jaringan yang sama agar aplikasi mobile dapat mengakses server.

## 5. Akun Uji

| Peran | Login Nomor HP | Password |
|---|---|---|
| Manajer | 081234567890 | manager123 |
| Kasir | 081234567891 | kasir123 |
| Pelanggan (APK) | [Nomor HP akun pelanggan] | [Password akun pelanggan] |

Akun Pelanggan dibuat melalui fitur pendaftaran pada aplikasi mobile.

## 6. Letak Berkas

Struktur utama repository:

```text
ukkcafesenja/
├── README.md
├── .gitignore
├── cafeweb/
│   ├── app/
│   │   └── Services/
│   │       ├── Import/
│   │       │   ├── ImportBahan.php
│   │       │   ├── ImportMenu.php
│   │       │   └── ImportResep.php
│   │       ├── PesananService.php
│   │       └── SupplierService.php
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   ├── resources/
│   └── public/
├── cafeapk/
│   ├── src/
│   ├── android/
│   └── package.json
├── doct/
│   ├── erd/
│   └── uml/
└── apk/
    └── [file APK]
```

### Keterangan lokasi berkas

- Migrasi database: `cafeweb/database/migrations/`
- Seeder database: `cafeweb/database/seeders/`
- Import CSV Bahan: `cafeweb/app/Services/Import/ImportBahan.php`
- Import CSV Menu: `cafeweb/app/Services/Import/ImportMenu.php`
- Import CSV Resep: `cafeweb/app/Services/Import/ImportResep.php`
- Service pemesanan: `cafeweb/app/Services/PesananService.php`
- Service Supplier: `cafeweb/app/Services/SupplierService.php`
- Diagram ERD: `docs/erd/`
- Diagram UML: `docs/uml/`
- APK aplikasi Pelanggan: `apk/`

Perintah untuk menjalankan seeder data demo:

```bash
php artisan db:seed --class=DemoSeeder
```

## 7. Keputusan Saya

- **Format nomor HP:** hanya menggunakan angka, terdiri dari 10 sampai 15 digit, dan tidak boleh sama dengan akun lain.
- **Normalisasi satuan:** satuan kg dikonversi menjadi g dan liter menjadi ml dengan faktor pengali 1.000. Harga per satuan disesuaikan dengan satuan dasar menggunakan pembagian 1.000. Satuan pcs tidak dikonversi.
- **Bahan ganda pada bahan.csv:** nama bahan dirapikan dengan mengubah huruf menjadi kecil serta menghilangkan tanda baca dan spasi berlebih. Data bahan yang terdeteksi duplikat dilewati.
- **Pencocokan nama bahan yang salah ketik pada resep.csv:** menggunakan fungsi `similar_text`. Nama bahan diterima apabila tingkat kemiripannya mencapai minimal 85%. Bahan yang tidak cocok dilewati dan dicatat pada `storage/logs/laravel.log`.
- **Batas minimum stok awal:** ditetapkan sebesar 0.
- **Penyimpanan harga transaksi:** harga menu disalin ke kolom `detail_pesanan.harga_satuan` dan total transaksi disimpan pada tabel pesanan, sehingga struk lama tidak berubah apabila harga menu diubah.
- **Reset password Pelanggan:** Kasir memberikan password sementara kepada Pelanggan. Pada login berikutnya, Pelanggan wajib mengganti password sementara tersebut dengan password baru.
- **Supplier tidak tersedia atau API key salah:** sistem menggunakan harga lama dan menampilkan tanggal pembaruan harga terakhir.

## 8. Lembar Self-Check

Klaim berikut diisi berdasarkan pengujian yang telah saya lakukan pada aplikasi.

| No. | Butir Penerimaan | Klaim | Langkah Uji Singkat |
|---|---|---|---|
| 1 | Kelola bahan, menu (dapat dinonaktifkan), dan resep dengan banyak bahan | Ya | Login sebagai Manajer, tambah bahan dan menu, buat resep dengan dua bahan, kemudian nonaktifkan menu. |
| 2 | Stok masuk, batas minimum, dan daftar bahan menipis | Ya | Catat stok masuk, ubah batas minimum, lalu periksa menu Laporan → Bahan Menipis. |
| 3 | Pesanan banyak item, stok berkurang, serta menu tanpa resep atau nonaktif tidak dapat dipesan | Ya | Buat pesanan berisi dua menu, periksa pengurangan stok, lalu coba pesan menu tanpa resep dan menu nonaktif. |
| 4 | Pesanan ditolak jika bahan kurang, termasuk perhitungan kebutuhan gabungan | Ya | Atur stok Susu UHT menjadi 300 ml, pesan dua menu yang membutuhkan total susu lebih dari 300 ml, lalu pastikan pesanan ditolak. |
| 5 | Menu otomatis berstatus Habis jika bahan tidak cukup untuk satu porsi | Ya | Kurangi stok bahan hingga tidak cukup untuk satu porsi, lalu periksa status menu pada web dan APK. |
| 6 | Status pesanan berjenjang, pembatalan hanya saat Baru oleh Kasir, dan stok dikembalikan | Ya | Proses pesanan hingga Selesai, kemudian uji pembatalan saat status Baru dan periksa pengembalian stok. |
| 7 | Struk menampilkan subtotal, service 5%, pajak 10%, dan total; struk lama tetap | Ya | Periksa perhitungan struk, ubah harga menu, kemudian buka kembali struk lama. |
| 8 | HPP dan margin setiap menu | Ya | Login sebagai Manajer, kemudian periksa informasi HPP dan Margin pada menu. |
| 9 | Laporan dan pembatasan hak akses | Ya | Login sebagai Manajer dan Kasir, buka halaman laporan serta resep, kemudian periksa hak akses masing-masing peran. |
| 10 | Impor CSV: normalisasi satuan, pencocokan salah ketik, bahan tidak dikenal, dan batas minimum 0 | Ya | Impor ketiga file CSV, kemudian periksa hasil impor, satuan, bahan yang tidak dikenal, dan batas minimum stok. |
| 11 | Integrasi Supplier dan mekanisme fallback | Ya | Uji pembaruan harga bahan melalui API Supplier, kemudian uji penggunaan harga lama ketika layanan gagal. |
| 12 | Fitur akun Pelanggan lengkap pada APK | Ya | Uji pendaftaran, login, ganti password, reset password oleh Kasir, dan logout. |
| 13 | Pelanggan memesan dengan nomor meja dan hanya memiliki satu pesanan berstatus Baru | Ya | Lakukan pemesanan melalui APK dengan memilih nomor meja, kemudian coba membuat pesanan Baru lainnya. |
| 14 | Pelanggan memantau status dan struk milik sendiri | Ya | Periksa status dan struk pesanan Pelanggan, kemudian pastikan Pelanggan tidak dapat melihat pesanan milik akun lain. |

**Fitur opsional yang dikerjakan:** Tidak ada. Fitur opsional O1–O5 belum dikerjakan.

## 9. Belum Selesai / Keterbatasan

- **Fitur opsional O1–O5:** belum dikerjakan.
- **Tampilan aplikasi:** beberapa bagian tampilan belum sepenuhnya mengikuti rancangan Figma dan masih menggunakan penyesuaian sesuai kebutuhan implementasi.

## 10. Referensi dan Bantuan

Selama proses pengerjaan, saya menggunakan ChatGPT sebagai asisten untuk membantu memahami kode, menyelesaikan kendala, dan mempelajari penggunaan teknologi. Saya juga menggunakan dokumentasi resmi sebagai referensi.

| Alat / Sumber | Digunakan untuk Bagian | Yang Saya Ubah atau Putuskan Sendiri |
|---|---|---|
| ChatGPT | Membantu memahami Laravel, Filament, pembuatan model, migrasi, resource, halaman laporan, dan penggantian password. | Menyesuaikan kode dengan kebutuhan UKK, menggunakan penamaan variabel bahasa Indonesia, dan menentukan alur sistem. |
| ChatGPT | Membantu membuat dan memahami fitur impor CSV bahan, menu, dan resep. | Menentukan aturan normalisasi satuan, pencocokan nama bahan yang salah ketik, serta penggunaan fitur impor melalui tombol dan drag and drop. |
| ChatGPT | Membantu memahami logika pemesanan, perhitungan stok bahan, dan proses transaksi. | Menyesuaikan aturan pesanan, penggunaan bahan berdasarkan resep, serta proses pengurangan dan pengembalian stok. |
| ChatGPT | Membantu pembuatan aplikasi mobile menggunakan Ionic React dan Capacitor. | Menyesuaikan tampilan, nama class, tema, dan alur aplikasi berdasarkan rancangan yang dibuat. |
| ChatGPT | Membantu debugging error Laravel, npm, dan proses build APK. | Menjalankan perintah, memeriksa hasil, dan menguji perbaikan secara langsung. |
| ChatGPT | Membantu memahami kode program dan mempersiapkan penjelasan untuk wawancara UKK. | Mempelajari kembali kode dan menentukan implementasi yang digunakan dalam proyek. |
| Dokumentasi Laravel, Filament, Ionic, dan Capacitor | Menjadi referensi sintaks, konfigurasi, dan cara penggunaan framework. | Memilih dan menerapkan bagian dokumentasi yang sesuai dengan kebutuhan proyek. |
| Figma | Membuat rancangan tampilan aplikasi Kedai Kopi Senja. | Mengedit dan menyesuaikan desain dengan kebutuhan implementasi aplikasi. |

Kode yang dibuat dengan bantuan AI tetap saya pelajari, sesuaikan, dan uji agar dapat memahami fungsi serta alur kerja sistem yang dikembangkan.
