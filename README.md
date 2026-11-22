Kedai Kopi Senja
1. Ringkasan
Kedai Kopi Senja merupakan sistem informasi yang dibuat untuk membantu pengelolaan operasional kafe. Sistem ini memiliki tiga jenis pengguna, yaitu Manajer, Kasir, dan Pelanggan. 
Manajer menggunakan aplikasi web untuk mengelola bahan, stok, menu, resep, serta laporan. Kasir menggunakan aplikasi web untuk melayani pesanan dan pembayaran pelanggan. Pelanggan menggunakan aplikasi mobile untuk melihat menu, melakukan pemesanan dengan memilih nomor meja, serta memantau status dan struk pesanan.
Sistem ini dibuat untuk membantu mengurangi kesalahan pencatatan pesanan, mempermudah pemantauan stok bahan, dan mengintegrasikan proses pemesanan dengan penggunaan bahan berdasarkan resep.
2. Teknologi
Teknologi yang digunakan dalam pengembangan sistem:
Bagian	Teknologi	Keterangan
Backend	Laravel 13	Mengelola proses bisnis dan server
Bahasa backend	PHP 8.5	Bahasa pemrograman backend
Panel Manajer	Filament	Membangun panel pengelolaan
Database	MariaDB	Menyimpan data aplikasi
Pengelolaan database	phpMyAdmin	Mengelola database melalui antarmuka web
Aplikasi mobile	Ionic React	Membangun aplikasi Pelanggan
Bahasa mobile	TypeScript/JavaScript	Bahasa pemrograman aplikasi mobile
Mobile runtime	Capacitor	Mengemas aplikasi menjadi APK Android

Laravel digunakan untuk membangun backend dan pengelolaan proses bisnis. Filament digunakan untuk panel Manajer. MariaDB digunakan untuk menyimpan data aplikasi. Ionic React digunakan untuk membangun aplikasi mobile Pelanggan.
3. Cara menjalankan server
Dibuat untuk: [Windows / Linux ]
    1. Pasang PHP, Composer, dan database. Salin proyek, lalu composer install.
    2. Salin .env.example menjadi .env, lalu isi DB_* dan:
       LAYANAN_URL=[alamat layanan Supplier]
LAYANAN_API_KEY=[API key]
    3. php artisan key:generate
    4. php artisan migrate --seed (membuat tabel dan akun Manajer + Kasir)
    5. Login ke panel Manajer, kemudian lakukan impor data awal melalui fitur impor yang tersedia:
    • Bahan: buka halaman Bahan dan gunakan fitur Impor CSV Bahan.
    • Menu: buka halaman Menus, klik tombol Import Menu, lalu masukkan file CSV melalui area unggah dengan metode drag and drop.
    • Resep: buka halaman Resep dan gunakan fitur Impor CSV Resep.
	Impor dilakukan secara berurutan, yaitu Bahan, Menu, kemudian Resep.
    6. Seeder data demo: php artisan db:seed --class=DemoSeeder
    7. Jalankan server agar HP bisa terhubung: php artisan serve --host=0.0.0.0 --port=8000
4. Cara Memasang APK
APK aplikasi Pelanggan disimpan di folder:
/apk
Langkah pemasangan:
    1. Salin file APK dari folder /apk ke HP Android.
    2. Buka file APK.
    3. Izinkan pemasangan aplikasi dari sumber yang digunakan jika diminta.
    4. Selesaikan proses instalasi.
    5. Buka aplikasi Kedai Kopi Senja.
Alamat server pada aplikasi harus diarahkan ke alamat IP komputer yang menjalankan Laravel dan dapat diakses melalui jaringan yang sama.	
5. Akun uji
Peran	Login no hp	Password
Manajer	081234567890	manager123
Kasir	091234567891	kasir123
Pelanggan (APK)	[no HP — ISI, daftar dulu di APK]	[password — ISI]

6. Letak Berkas
Struktur utama repository:
ukkcafesenja/
├── README.md
├── .gitignore
├── cafeweb/
│   ├── app/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   ├── resources/
│   └── public/
│
├── cafeapk/
│   ├── src/
│   ├── android/
│   └── package.json
│
├── docs/
│   ├── erd/
│   └── uml/
│
└── apk/
    └── [file APK]
Keterangan:
    • Migrasi database berada di cafeweb/database/migrations/.
    • Seeder berada di cafeweb/database/seeders/.
    • Diagram ERD berada di docs/erd/.
    • Diagram UML berada di docs/uml/.
    • APK aplikasi Pelanggan berada di apk/.

7. Keputusan saya
    • Format no HP: hanya angka, 10 sampai 15 digit, tidak boleh sama dengan akun lain.
    • Normalisasi satuan: Satuan kg dikonversi menjadi g dan liter menjadi ml dengan faktor pengali 1.000. Harga per satuan disesuaikan dengan satuan dasar menggunakan pembagian 1.000. Satuan pcs tidak dikonversi.
    • Bahan ganda di bahan.csv: dicek dengan nama yang dirapikan (huruf kecil, tanda baca dan spasi berlebih dibuang); duplikat dilewati.
    • Pencocokan nama bahan salah ketik di resep.csv: kemiripan teks dengan similar_text, diterima bila ≥ 85%; bahan yang tidak cocok dilewati dan dicatat di storage/logs/laravel.log.
    • Batas minimum awal: 0.
    • Menyimpan harga transaksi: harga menu disalin ke detail_pesanan.harga_satuan dan total disimpan di pesanan, sehingga struk lama tidak berubah bila harga menu diubah.
    • Reset password pelanggan: Kasir memberikan password sementara kepada pelanggan. Pada login berikutnya, pelanggan wajib mengganti password sementara tersebut dengan password baru.
    • Supplier mati / API key salah: harga lama dipakai dan notifikasi menampilkan tanggal pembaruan terakhir.
8. Lembar self-check
Klaim diisi berdasarkan pengujian saya sendiri di aplikasi.
No	Butir penerimaan	Klaim	Langkah uji singkat
1	Kelola bahan, menu (bisa nonaktif), resep multi bahan	Ya	Manajer: tambah bahan, menu, resep dengan 2 bahan; nonaktifkan menuLogin sebagai Manajer, tambah bahan dan menu, buat resep dengan dua bahan, lalu nonaktifkan menu.
2	Stok masuk; batas minimum; daftar bahan menipis	Ya	Catat stok masuk, ubah batas minimum, cek Laporan → Bahan Menipis
3	Pesanan multi item; stok berkurang; menu tanpa resep/nonaktif tidak bisa dipesan	Ya	Buat pesanan berisi dua menu, periksa pengurangan stok, lalu coba pesan menu tanpa resep dan menu nonaktif.
4	Pesanan ditolak bila bahan kurang, kebutuhan gabungan	Ya	Atur stok Susu UHT menjadi 300 ml, pesan dua menu yang membutuhkan total susu lebih dari 300 ml, lalu pastikan pesanan ditolak.

5	Menu otomatis Habis bila bahan tidak cukup 1 porsi	Ya	Kurangi stok bahan hingga tidak cukup untuk satu porsi, lalu periksa status menu pada web dan APK.
6	Status berjenjang; batal hanya saat Baru, hanya Kasir, stok kembali	Ya	Proses → Selesai; batalkan saat Baru, cek stok kembali
7	Struk: subtotal, service 5%, pajak 10%, total; struk lama tetap	Ya	Ubah harga menu, buka struk lama
8	HPP dan margin per menu	Ya	Manajer: lihat kolom HPP dan Margin
9	Laporan dan hak akses	Ya	Login sebagai Manajer dan Kasir, buka halaman laporan serta resep, lalu pastikan hak akses masing-masing sesuai peran.
10	Impor CSV: satuan, salah ketik, bahan tak dikenal, minimum 0	Ya	Impor tiga CSV, cek jumlah dan satuan
11	Integrasi Supplier + fallback	Ya	Memastikan sistem dapat memperbarui harga bahan melalui API Supplier dan tetap menggunakan harga lama jika layanan gagal.
12	Akun pelanggan lengkap di APK	Ya	Daftar, login, ganti password, reset oleh Kasir, logout
13	Pelanggan memesan dengan nomor meja; satu pesanan Baru	Ya	Pesan dua kali berturut-turutMemastikan Pelanggan bisa memilih nomor meja dan memesan melalui APK, serta hanya memiliki satu pesanan berstatus Baru dalam satu waktu.
14	Pelanggan memantau status dan struk sendiri	Ya	Memastikan Pelanggan hanya dapat melihat status dan struk milik pesanan sendiri.

Fitur opsional yang dikerjakan: tidak ada (O1–O5 belum dikerjakan).
9. Belum selesai / keterbatasan
    • Fitur opsional O1–O5: tidak dikerjakan.
    • Tampilan aplikasi: Beberapa bagian tampilan belum sepenuhnya mengikuti rancangan Figma dan masih menggunakan penyesuaian sesuai kebutuhan implementasi.
      
10. Referensi dan Bantuan
Saya memakai chatgpt sebagai asisten selama pengerjaan, dan memakai dokumentasi resmi sebagai referensi.
Alat / Sumber	Dipakai untuk bagian	Yang saya ubah atau putuskan sendiri
ChatGPT	Membantu memahami Laravel, Filament, pembuatan model, migrasi, resource, halaman laporan, dan penggantian password.	Menyesuaikan kode dengan kebutuhan UKK, menggunakan penamaan variabel bahasa Indonesia, dan menentukan alur sistem.
ChatGPT	Membantu membuat dan memahami fitur impor CSV bahan, menu, dan resep.	Menentukan aturan normalisasi satuan, pencocokan nama bahan yang salah ketik, serta penggunaan fitur impor melalui tombol dan drag and drop.
ChatGPT	Membantu memahami logika pemesanan, perhitungan stok bahan, dan proses transaksi.	Menyesuaikan aturan pesanan, penggunaan bahan berdasarkan resep, serta proses pengurangan dan pengembalian stok.
ChatGPT	Membantu pembuatan aplikasi mobile menggunakan Ionic React dan Capacitor.	Menyesuaikan tampilan, nama class, tema, dan alur aplikasi berdasarkan rancangan yang dibuat.
ChatGPT	Membantu debugging error Laravel, npm, dan proses build APK.	Menjalankan perintah, memeriksa hasil, dan menguji perbaikan secara langsung.
ChatGPT	Membantu memahami kode program dan mempersiapkan penjelasan untuk wawancara UKK.	Mempelajari kembali kode dan menentukan implementasi yang digunakan dalam proyek.
Dokumentasi Laravel, Filament, Ionic, dan Capacitor	Referensi sintaks, konfigurasi, dan cara penggunaan framework.	Memilih dan menerapkan bagian dokumentasi yang sesuai dengan kebutuhan proyek.
Figma	Membuat rancangan tampilan aplikasi Kedai Kopi Senja.	Mengedit dan menyesuaikan desain dengan kebutuhan implementasi aplikasi.

Bagian dari kode yang dibantu AI dan masih saya pelajari: [ISI jujur, mis. penguncian stok saat pesanan bersamaan, cara kerja Livewire di halaman Laporan].
