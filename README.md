# SISTEM POINT OF SALES (POS / KASIR TOKO)

Aplikasi kasir toko berbasis web. Tampilan dan logika ada di file HTML dan JavaScript,
sedangkan PHP hanya berfungsi sebagai API yang mengambil dan menyimpan data di MySQL.

## Cara Instalasi (XAMPP)
1. Ekstrak `pos-toko.zip`, lalu pindahkan folder `pos-toko` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, pilih **Import**, lalu pilih `database/pos_toko.sql` dan klik **Go**.
4. Jika user/password MySQL berbeda, sesuaikan `config/database.php`.
5. Buka `http://localhost/pos-toko/index.html`.

Login awal: **admin** / **admin123**. Segera ubah lewat menu Pengaturan Akun.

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
