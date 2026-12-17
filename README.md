# SISTEM POINT OF SALES (POS / KASIR TOKO)

Aplikasi kasir toko berbasis web. Tampilan dan logika ada di file HTML dan JavaScript,
sedangkan PHP hanya berfungsi sebagai API yang mengambil dan menyimpan data di MySQL.

Gambaran Penggunaan Sistem Kasir
Berikut gambaran alur penggunaan sistem kasir:
1. Login ke sistem
   Pengguna masuk menggunakan akun yang sudah tersedia. Untuk pertama kali, akun yang dapat digunakan adalah username kasiradmin dan password kasir123.
2. Melihat dashboard
   Setelah berhasil login, pengguna akan diarahkan ke halaman dashboard untuk melihat informasi dan ringkasan data toko.
3. Mengelola data toko
   Pengguna dapat menambahkan, mengubah, menghapus, dan mencari data produk, kategori, pelanggan, serta supplier melalui menu yang tersedia.
4. Mengelola stok barang
   Menu stok digunakan untuk melihat jumlah persediaan dan mencatat barang yang masuk. Stok juga akan berkurang secara otomatis ketika transaksi berhasil disimpan.
5. Melakukan transaksi penjualan
   Pada halaman kasir, pengguna dapat melakukan transaksi berdasarkan produk yang dijual. Sistem akan menyimpan transaksi ke database setelah proses pembayaran diselesaikan.
6. Mencetak struk pembayaran
   Setelah transaksi berhasil, pengguna dapat membuka halaman struk untuk melihat dan mencetak bukti pembayaran.
7. Melihat riwayat dan laporan
   Pengguna dapat memeriksa transaksi yang sudah dilakukan melalui menu riwayat transaksi dan melihat hasil penjualan melalui menu laporan.m
Login awal: **kasiradmin** / **kasir123**. Segera ubah lewat menu Pengaturan Akun.

## Struktur Folder
```
pos-toko/
├── index.html            Halaman login
├── dashboard.html        Dashboard
├── kasir.html            Kasir / transaksi
├── struk.html            Struk pembayaran (bisa dicetak)
├── produk.html           Data produk
├── kategori.html         Kategori produk
├── pelanggan.html        Data pelanggan
├── supplier.html         Data supplier
├── stok.html             Stok barang & stok masuk
├── riwayat.html          Riwayat transaksi
├── laporan.html          Laporan penjualan
├── pengaturan.html       Pengaturan akun
├── assets/
│   ├── css/style.css     Tampilan (navy, biru, putih)
│   └── js/
│       ├── common.js     Pemanggil API, sesi, layout, utilitas
│       └── crud.js       Modul tambah/edit/hapus/cari data master
├── api/                  Endpoint PHP (mengembalikan JSON)
│   ├── _bootstrap.php    Sesi, respons JSON, pengamanan login & CSRF
│   ├── auth.php          Login, logout, profil, password
│   ├── master.php        CRUD produk, kategori, pelanggan, supplier
│   ├── checkout.php      Simpan transaksi kasir
│   ├── transaksi.php     Riwayat & detail transaksi
│   ├── stok.php          Stok barang & stok masuk
│   ├── dashboard.php     Data dashboard
│   └── laporan.php       Data laporan penjualan
├── config/database.php   Koneksi database
└── database/pos_toko.sql Struktur tabel & data contoh
```

## Catatan Teknis
- Harga dan stok dihitung ulang di server saat transaksi disimpan.
- Transaksi memakai database transaction dan `SELECT ... FOR UPDATE`, sehingga stok tidak minus.
- Stok berkurang otomatis setelah transaksi berhasil.
- Setiap permintaan yang mengubah data dilindungi token CSRF. Password disimpan dalam bentuk hash bcrypt.
- Tampilan memakai Bootstrap 5, Bootstrap Icons, dan Chart.js dari CDN, sehingga komputer perlu terhubung internet.
