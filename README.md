# Kedai Seuhah - QR Code Food Ordering System

Kedai Seuhah adalah aplikasi web full-stack siap pakai untuk mempermudah sistem pemesanan makanan dan minuman secara mandiri oleh pelanggan langsung dari meja makan mereka menggunakan scan **QR Code**. 

Sistem ini didesain responsif (*mobile-first*) untuk pelanggan dan menyediakan Dashboard Administrator terintegrasi secara *realtime* untuk koki dapur dan kasir mengelola pesanan.

---

## 🚀 Fitur Utama

### 1. Halaman Pembeli (Customer Storefront)
- **Desain Modern & Responsif**: Tampilan menarik (*dark/light mode*), optimal untuk smartphone maupun komputer.
- **Deteksi Meja Otomatis**: Membaca nomor meja langsung dari parameter URL (misal: `?table=3`).
- **Pencarian & Filter Kategori**: Pencarian menu instan secara langsung dikombinasikan dengan tab kategori (Makanan, Minuman, Snack).
- **Keranjang Belanja (*Shopping Cart*)**: Penyimpanan lokal keranjang belanja (*localStorage*) lengkap dengan fitur kuantitas, catatan khusus tiap menu, dan kalkulasi harga otomatis.
- **Pembayaran Dinamis**: Pilihan metode bayar Cash di Kasir atau QRIS (dengan visualisasi barcode QRIS yang di-upload dari admin).
- **Pelacakan Pesanan Realtime**: Halaman status pesanan yang melakukan pemeriksaan persiapan dapur (*polling* status) secara realtime tanpa perlu me-refresh halaman.

### 2. Panel Admin (Admin Dashboard)
- **Login Autentikasi**: Pembatasan akses aman menggunakan enkripsi password BCrypt.
- **Dashboard Statistik**: Tampilan ringkasan omset harian, omset bulanan, antrean aktif, dan status okupansi meja.
- **Kanban Board Order Masuk**: Antrean realtime pesanan yang masuk ke dapur dibagi ke dalam 4 kolom (*Menunggu, Diproses, Siap Diambil, Selesai*).
- **Notifikasi Suara Baru**: Memainkan suara bel chime manis (*Web Audio API*) secara otomatis ketika ada pesanan baru masuk ke dalam antrean.
- **Aksi Cepat Dapur**: Tombol koki untuk memproses masak pesanan, menandai siap diambil, menyelesaikan pesanan, serta konfirmasi pembayaran kasir.
- **CRUD Manajemen Menu**: Tambah/Edit/Hapus menu makanan lengkap dengan fitur upload foto baru dan pembersihan otomatis foto lama pada server (*storage cleanup*).
- **CRUD Kategori & Meja**: Pengelolaan dinamis kategori menu (slug otomatis) dan nomor meja.
- **Dynamic QR Generator**: Generator barcode QR Code otomatis untuk setiap meja yang terdaftar menggunakan library `qrcode.js` yang bekerja offline. Menyediakan tombol layout cetak (print label) siap tempel di meja makan.
- **Setting QRIS Merchant**: Form upload untuk mengganti gambar barcode QRIS merchant langsung dari dashboard admin.
- **Laporan Penjualan**: Grafik diagram batang visual omset harian & bulanan, serta log riwayat transaksi lengkap dengan pencarian, filter status, dan filter rentang tanggal.

---

## 📂 Struktur Folder Proyek

```
kedai-seuhah/
├── assets/
│   ├── css/
│   │   ├── style.css           # CSS Halaman Pembeli (Light/Dark Mode)
│   │   └── admin.css           # CSS Dashboard Admin (Dark Theme)
│   └── js/
│       ├── main.js             # Logika Keranjang & Checkout Pembeli
│       ├── admin.js            # Logika Kanban Board & QR generator
│       └── qrcode.min.js       # Library offline QR Code Generator
├── uploads/
│   ├── menus/                  # Folder penyimpanan foto menu yang diupload
│   └── qris/                   # Folder penyimpanan foto barcode QRIS merchant
├── includes/
│   ├── db.php                  # Koneksi database MySQL menggunakan PDO
│   ├── functions.php           # Fungsi utilitas, session, & format Rupiah
│   ├── header.php              # Header template Pembeli
│   ├── footer.php              # Footer template Pembeli
│   ├── admin_header.php        # Header template Admin
│   └── admin_footer.php        # Footer template Admin
├── api/
│   ├── get_orders.php          # API data pesanan & statistik untuk admin
│   ├── get_order_status.php    # API pelacakan status pesanan untuk pembeli
│   ├── place_order.php         # API untuk membuat pesanan baru
│   └── update_order_status.php # API pengubah status pesanan oleh admin
├── admin/
│   ├── index.php               # Halaman Login Admin
│   ├── dashboard.php           # Kanban Board & Dashboard utama
│   ├── categories.php          # Panel CRUD Kategori
│   ├── menus.php               # Panel CRUD Menu & Upload Gambar
│   ├── tables.php              # Panel CRUD Meja & Print QR Code
│   ├── qris_settings.php       # Panel Unggah Barcode QRIS Merchant
│   ├── reports.php             # Log transaksi & Grafik Penjualan
│   └── logout.php              # Penghapus Session Admin
├── database.sql                # Skema Database & Data Awal (Seeds)
├── index.php                   # Menu utama & Storefront Pembeli
├── order_status.php            # Halaman Pelacakan Pesanan Pembeli
└── README.md                   # Panduan Dokumentasi Instalasi
```

---

## 🛠️ Panduan Instalasi (Langkah demi Langkah di XAMPP)

Ikuti petunjuk di bawah ini untuk menjalankan aplikasi pada server lokal XAMPP Anda:

### Langkah 1: Penyiapan Folder Proyek
1. Pastikan Anda telah memasang **XAMPP** pada komputer Anda.
2. Salin seluruh isi folder proyek `kedai-seuhah` ini ke dalam direktori:
   `C:\xampp\htdocs\kedai-seuhah`

### Langkah 2: Mengaktifkan Server Lokal
1. Buka aplikasi **XAMPP Control Panel**.
2. Klik tombol **Start** pada modul **Apache** dan **MySQL**. Pastikan keduanya berjalan dengan indikator warna hijau.

### Langkah 3: Impor Database SQL
1. Buka browser Anda (Google Chrome, Firefox, dll) dan akses halaman **phpMyAdmin**:
   `http://localhost/phpmyadmin/`
2. Buat database baru dengan mengklik menu **New** di kolom kiri, beri nama database: `kedai_seuhah`, lalu klik **Create**.
3. Pilih database `kedai_seuhah` yang baru saja dibuat, klik tab **Import** pada menu navigasi atas.
4. Klik tombol **Choose File** (Pilih Berkas) dan cari file skema database di:
   `C:\xampp\htdocs\kedai-seuhah\database.sql`
5. Gulir ke bawah lalu klik tombol **Import** atau **Go**. Tunggu beberapa saat hingga semua tabel berhasil diimpor.

### Langkah 4: Pengujian Jalankan Aplikasi
1. **Akses Menu Pembeli**:
   Buka browser dan ketik alamat URL berikut:
   `http://localhost/kedai-seuhah/`
2. **Akses Menu Pembeli Meja Khusus (QR Scan Simulation)**:
   Simulasikan pemindaian QR Code meja 3 dengan mengakses:
   `http://localhost/kedai-seuhah/index.php?table=3`
3. **Akses Dashboard Admin**:
   Buka halaman login admin di URL berikut:
   `http://localhost/kedai-seuhah/admin/`

---

## 🔑 Kredensial Login Default Admin

Silakan gunakan data akun di bawah ini untuk login sebagai Administrator:
- **Username**: `admin`
- **Password**: `password123`

*(Catatan: Anda dapat mengubah password atau menambah user di dalam tabel `users` database melalui phpMyAdmin)*

---

## 🧪 Skenario Pengujian Fitur Aplikasi

Cobalah alur kerja berikut untuk memverifikasi fungsionalitas penuh aplikasi:

1. **Simulasi Scan QR Meja**:
   - Buka `http://localhost/kedai-seuhah/index.php?table=4`.
   - Di bagian atas akan terlihat notifikasi hijau: *"Pemesanan aktif untuk Meja 4"*.
   
2. **Memilih Menu & Keranjang**:
   - Cari menu menggunakan search bar (ketik "Geprek") atau klik tab kategori "Minuman".
   - Klik tombol **Tambah ke Keranjang** pada beberapa menu.
   - Klik ikon Keranjang di pojok kanan atas untuk membuka *drawer*.
   - Ubah kuantitas item, masukkan catatan (misal: *"Tingkat pedas sedang"*), dan lihat kalkulasi total harga bertambah otomatis.
   
3. **Melakukan Checkout**:
   - Klik tombol **Lanjutkan Pemesanan** di keranjang.
   - Isi Nama Lengkap Anda (nomor meja otomatis terkunci di nomor 4).
   - Pilih pembayaran:
     - Jika memilih **Cash**, klik konfirmasi.
     - Jika memilih **QRIS**, layar mockup barcode QRIS akan muncul dengan nominal total bayar Anda. Klik *"Sudah Bayar, Kirim Pesanan"*.
   - Browser akan memproses dan mengarahkan Anda ke halaman status pesanan (`order_status.php`) dengan nomor pesanan otomatis (misal: `KS-20260615-0001`) berstatus **Menunggu**.
   
4. **Memproses Pesanan di Dashboard Admin (Realtime)**:
   - Buka tab baru, masuk ke `http://localhost/kedai-seuhah/admin/` dan login (`admin` / `password123`).
   - Pada halaman Dashboard, Anda akan mendengar suara chime peringatan jika pesanan baru terdeteksi. Pesanan Meja 4 akan terdaftar di kolom **Menunggu**.
   - Pada kolom *Menunggu*, klik tombol **Cook** (Mulai Masak). Pesanan akan berpindah ke kolom **Diproses** secara dinamis di admin, dan status di HP pembeli otomatis berubah menjadi **Diproses**.
   - Setelah makanan matang, di kolom *Diproses* klik tombol **Siap Diambil**. Status pesanan berpindah ke kolom **Siap Diambil**, HP pembeli memainkan animasi dan memicu pesan bahwa hidangan siap diambil.
   - Setelah pelanggan mengambil makanan, di kolom *Siap Diambil* klik tombol **Selesaikan**. Pesanan berpindah ke kolom **Selesai**, status meja kembali kosong secara otomatis, dan status pembayaran pesanan berubah menjadi **Success**.
   
5. **Manajemen CRUD & Cetak QR Code**:
   - Masuk ke menu **Kategori Menu** dan buat kategori baru.
   - Masuk ke menu **Nomor Meja** dan klik **Cetak Semua QR Code Meja**. Cetak label tersebut ke printer Anda.
   - Masuk ke menu **Menu Makanan** dan tambahkan menu baru dengan mengunggah gambar dari komputer Anda. Menu baru akan langsung tampil di menu pembeli.
