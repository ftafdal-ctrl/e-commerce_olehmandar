# Product Requirements Document (PRD)

## olehMandar - E-Commerce Oleh-Oleh Khas Mandar

- Versi: 1.0
- Tanggal: 23 November 2026
- Status: Draft Implementasi
- Pemilik Produk: Tim olehMandar
- Platform: Web
- Teknologi: Laravel, Blade, Tailwind CSS, MySQL/PostgreSQL

---

## 1. Ringkasan Produk

olehMandar adalah aplikasi e-commerce untuk memperkenalkan dan menjual oleh-oleh khas Mandar, seperti Baje, Golla Kambu, dan Kasippi. Produk dapat dijelajahi, dimasukkan ke keranjang, dibeli, dibayar secara manual melalui QRIS, dan dipantau status pengirimannya.

Aplikasi memiliki dua tipe pengguna:

1. **Pengunjung/Pembeli** untuk melihat katalog, berbelanja, dan melacak pesanan.
2. **Administrator** untuk mengelola kategori, produk, pesanan, pembayaran, dan pengiriman.

## 2. Masalah yang Diselesaikan

- Pelanggan kesulitan menemukan oleh-oleh khas Mandar dalam satu katalog digital.
- Penjual membutuhkan pencatatan pesanan, stok, pembayaran, dan status pengiriman yang terpusat.
- Pembeli membutuhkan cara untuk melihat riwayat dan status pesanan.
- Pembeli membutuhkan pilihan ukuran atau berat serta harga yang sesuai.
- Admin membutuhkan konfirmasi pembayaran manual yang terstruktur.

## 3. Tujuan Bisnis

- Memudahkan pelanggan membeli oleh-oleh khas Mandar secara daring.
- Menyediakan informasi produk dan stok yang selalu dapat diperbarui.
- Mempercepat proses verifikasi pembayaran dan pemrosesan pesanan.
- Mengurangi pencatatan pesanan secara manual.
- Menyediakan dasar sistem untuk pengembangan kanal penjualan ke depannya.

## 4. Sasaran dan KPI

| Sasaran | Metrik | Target Awal |
|---|---|---|
| Katalog mudah digunakan | Jumlah produk aktif yang dapat dilihat | 100% produk aktif tersedia di katalog |
| Checkout berjalan lancar | Tingkat pesanan berhasil dibuat | Minimal 95% |
| Pembayaran terverifikasi | Waktu konfirmasi setelah bukti dikirim | Maksimal 1×24 jam |
| Pengelolaan stok akurat | Penyesuaian stok saat checkout | Tepat setiap kali pesanan dibuat |
| Pengalaman mobile baik | Halaman utama responsif | Dapat digunakan pada viewport mobile |

## 5. Pengguna dan Persona

### 5.1 Pembeli

- Sudah mengenal atau ingin mencoba oleh-oleh khas Mandar.
- Membutuhkan pencarian, filter kategori, pilihan berat, dan detail produk.
- Membutuhkan bukti pembelian serta informasi status pesanan.

### 5.2 Administrator

- Mengelola katalog dan stok harian.
- Memverifikasi bukti pembayaran QRIS.
- Memperbarui status pesanan dan informasi pengiriman.
- Memantau pendapatan dan jumlah pesanan.

## 6. Lingkup Produk

### 6.1 Dalam Lingkup

- Autentikasi pembeli dan administrator.
- Manajemen peran user/admin.
- Katalog kategori dan produk.
- Keranjang untuk tamu dan pengguna login.
- Pilihan berat 500 gram atau 1 kilogram.
- Checkout dan pembuatan nomor pesanan.
- Pembayaran QRIS manual dengan unggah bukti.
- Verifikasi atau penolakan pembayaran oleh admin.
- Riwayat dan detail pesanan pembeli.
- Pembaruan status pesanan dan pengiriman.
- Dashboard statistik admin.
- Penyimpanan gambar produk, kategori, dan bukti pembayaran.

### 6.2 Di Luar Lingkup Fase Ini

- Payment gateway otomatis.
- Pembuatan invoice atau faktur pajak.
- Integrasi kurir dan cek ongkir otomatis.
- Notifikasi email, WhatsApp, atau push.
- Ulasan dan rating produk.
- Wishlist.
- Kupon dan promo.
- Multi-vendor.
- Pengembalian barang dan refund otomatis.
- API publik untuk aplikasi pihak ketiga.

## 7. Alur Pengguna Utama

### 7.1 Melihat dan Memilih Produk

1. Pengunjung membuka beranda.
2. Pengunjung melihat kategori dan produk aktif.
3. Pengunjung dapat memfilter berdasarkan kategori.
4. Pengunjung membuka detail produk.
5. Pengunjung memilih berat dan menambah produk ke keranjang.

### 7.2 Melakukan Pembelian

1. Pengunjung menambah produk ke keranjang.
2. Pengunjung mengubah jumlah atau menghapus item.
3. Pengunjung menekan checkout.
4. Jika belum login, pengguna diarahkan ke halaman login atau register.
5. Pengguna mengisi alamat dan informasi penerima.
6. Sistem membuat pesanan, mengurangi stok, dan mengosongkan keranjang.
7. Sistem menampilkan nomor pesanan dan instruksi pembayaran QRIS.

### 7.3 Mengirim Bukti Pembayaran

1. Pengguna membuka detail pesanan.
2. Pengguna mengunggah bukti pembayaran dalam format gambar.
3. Sistem menyimpan pembayaran dengan status `pending`.
4. Admin melihat bukti pembayaran.
5. Admin mengonfirmasi atau menolak pembayaran.

### 7.4 Memproses dan Mengirim Pesanan

1. Admin mengonfirmasi pembayaran.
2. Status pesanan menjadi `processing`.
3. Admin menambahkan status pengiriman beserta kurir dan nomor resi.
4. Status pesanan menjadi `shipped`.
5. Setelah pesanan diterima, admin memperbarui status menjadi `delivered`.

## 8. Persyaratan Fungsional

### 8.1 Autentikasi dan Otorisasi

| ID | Persyaratan | Penerima Manfaat |
|---|---|---|
| FR-AUTH-01 | Sistem menyediakan registrasi dengan nama, email, kata sandi, telepon, dan alamat opsional. | Pembeli |
| FR-AUTH-02 | Email harus unik dan kata sandi harus disimpan dalam bentuk terenkripsi. | Pembeli |
| FR-AUTH-03 | Sistem menyediakan login dan logout. | Semua pengguna |
| FR-AUTH-04 | Rute admin hanya dapat diakses pengguna dengan role `admin`. | Admin |
| FR-AUTH-05 | Checkout dan riwayat pesanan hanya dapat diakses pengguna yang login. | Pembeli |

### 8.2 Katalog dan Produk

| ID | Persyaratan | Penerima Manfaat |
|---|---|---|
| FR-CAT-01 | Beranda menampilkan kategori dan produk aktif. | Pembeli |
| FR-CAT-02 | Produk dapat difilter berdasarkan kategori. | Pembeli |
| FR-CAT-03 | Halaman detail menampilkan nama, gambar, deskripsi, harga, berat, dan stok. | Pembeli |
| FR-CAT-04 | Produk habis ditandai tidak tersedia atau tidak dapat dibeli. | Pembeli |
| FR-CAT-05 | Admin dapat membuat, mengubah, mengaktifkan, dan menghapus kategori. | Admin |
| FR-CAT-06 | Admin dapat mengelola nama, gambar, harga 500g, harga 1kg, stok, dan status aktif produk. | Admin |

### 8.3 Keranjang

| ID | Persyaratan | Penerima Manfaat |
|---|---|---|
| FR-CART-01 | Pengunjung dapat menambah produk dan memilih berat. | Pembeli |
| FR-CART-02 | Sistem mendukung keranjang tamu berbasis session. | Pembeli |
| FR-CART-03 | Keranjang pengguna login disimpan pada database. | Pembeli |
| FR-CART-04 | Pengguna dapat mengubah quantity dan menghapus item. | Pembeli |
| FR-CART-05 | Sistem menghitung subtotal berdasarkan harga berat dan quantity. | Pembeli |
| FR-CART-06 | Keranjang session digabung ke keranjang database saat login. | Pembeli |

### 8.4 Checkout dan Pesanan

| ID | Persyaratan | Penerima Manfaat |
|---|---|---|
| FR-ORD-01 | Checkout memerlukan nama, telepon, alamat, kota, provinsi, dan dapat menggunakan catatan serta kode pos. | Pembeli |
| FR-ORD-02 | Sistem menolak checkout jika keranjang kosong. | Pembeli |
| FR-ORD-03 | Sistem menghasilkan nomor pesanan unik. | Pembeli/Admin |
| FR-ORD-04 | Sistem menyimpan item pesanan beserta harga saat pembelian. | Admin |
| FR-ORD-05 | Sistem mengurangi stok produk saat checkout berhasil. | Admin |
| FR-ORD-06 | Pembeli dapat melihat daftar pesanan miliknya. | Pembeli |
| FR-ORD-07 | Pembeli dapat melihat detail pesanan dan riwayat status. | Pembeli |
| FR-ORD-08 | Pembeli dapat menghapus pesanan berstatus `delivered`. | Pembeli |

### 8.5 Pembayaran

| ID | Persyaratan | Penerima Manfaat |
|---|---|---|
| FR-PAY-01 | Sistem menampilkan kode QRIS sebagai instruksi pembayaran. | Pembeli |
| FR-PAY-02 | Pembeli dapat mengunggah bukti pembayaran satu kali untuk setiap pesanan. | Pembeli |
| FR-PAY-03 | Bukti pembayaran terbatas pada JPG, JPEG, PNG, atau WebP dengan ukuran maksimal 2 MB. | Sistem |
| FR-PAY-04 | Pembayaran disimpan dengan status awal `pending`. | Admin |
| FR-PAY-05 | Admin dapat mengonfirmasi atau menolak pembayaran. | Admin |
| FR-PAY-06 | Konfirmasi pembayaran mengubah status pesanan menjadi `processing`. | Sistem |
| FR-PAY-07 | Penolakan pembayaran dapat menyertakan alasan penolakan. | Admin |

### 8.6 Pengiriman

| ID | Persyaratan | Penerima Manfaat |
|---|---|---|
| FR-SHIP-01 | Admin dapat menambah status pengiriman beserta deskripsi. | Admin |
| FR-SHIP-02 | Admin dapat mencatat kurir dan nomor resi. | Admin |
| FR-SHIP-03 | Status pengiriman `delivered` mengubah status pesanan menjadi `delivered`. | Sistem |
| FR-SHIP-04 | Status pengiriman selain `delivered` mengubah status pesanan menjadi `shipped`. | Sistem |
| FR-SHIP-05 | Pembeli dapat melihat riwayat status pengiriman pada detail pesanan. | Pembeli |

### 8.7 Dashboard Admin

| ID | Persyaratan | Penerima Manfaat |
|---|---|---|
| FR-DASH-01 | Dashboard menampilkan total pesanan. | Admin |
| FR-DASH-02 | Dashboard menampilkan pesanan berstatus pending. | Admin |
| FR-DASH-03 | Dashboard menampilkan pendapatan dari pembayaran terkonfirmasi. | Admin |
| FR-DASH-04 | Dashboard menampilkan jumlah produk aktif. | Admin |
| FR-DASH-05 | Dashboard menampilkan jumlah pengguna pembeli. | Admin |
| FR-DASH-06 | Dashboard menampilkan jumlah produk stok rendah. | Admin |

## 9. Status Sistem

### 9.1 Status Pesanan

- `pending`: pesanan dibuat dan menunggu pembayaran.
- `confirmed`: pembayaran dikonfirmasi.
- `processing`: pesanan sedang diproses.
- `shipped`: pesanan dikirim.
- `delivered`: pesanan telah diterima.
- `cancelled`: pesanan dibatalkan.

### 9.2 Status Pembayaran

- `pending`: bukti pembayaran menunggu verifikasi.
- `confirmed`: pembayaran diterima.
- `rejected`: bukti ditolak beserta alasan.

### 9.3 Pilihan Pengiriman

Status riwayat pengiriman mengikuti data yang dikelola admin, misalnya diproses, dikemas, dikirim, dalam perjalanan, dan diterima.

## 10. Struktur Data

Entitas utama:

- `users`
- `categories`
- `products`
- `carts`
- `cart_items`
- `orders`
- `order_items`
- `payments`
- `shipping_statuses`

Relasi utama:

- User memiliki banyak orders.
- User memiliki satu keranjang aktif.
- Category memiliki banyak products.
- Cart memiliki banyak cart_items.
- Product memiliki banyak cart_items dan order_items.
- Order memiliki banyak order_items.
- Order memiliki satu payment.
- Order memiliki banyak shipping_statuses.
- Admin/user pembuat diperhubungkan ke shipping_statuses melalui `updated_by`.

ERD tersedia pada [erd-relasi-tabel.png](erd-relasi-tabel.png) dan [erd-relasi-tabel.svg](erd-relasi-tabel.svg).

## 11. Persyaratan Nonfungsional

| Kategori | Persyaratan |
|---|---|
| Keamanan | Semua kata sandi harus di-hash, rute admin dibatasi, dan unggahan harus divalidasi. |
| Integritas | Pembuatan pesanan dan pengurangan stok harus menggunakan transaksi database. |
| Performa | Halaman katalog dan riwayat pesanan harus memberikan respons dalam batas wajar untuk data skala sedang. |
| Ketersediaan | Aplikasi harus dapat dijalankan melalui Laragon atau Docker pada lingkungan lokal atau hosting. |
| Responsif | Tampilan harus mendukung desktop, tablet, dan perangkat mobile. |
| Usabilitas | Pesan validasi dan notifikasi proses harus mudah dipahami. |
| Pemeliharaan | Mengikuti pola Laravel, MVC, migration, model relasional, dan Blade template. |
| Penyimpanan | Gambar disimpan pada storage publik yang terpisah berdasarkan jenis aset. |
| Kompatibilitas | Mendukung PHP 8.2+, Laravel 11+, dan browser modern. |

## 12. API dan Route Utama

Sistem fase ini berorientasi web monolith dan belum menyediakan API aplikasi utama.

### Rute Publik

- `GET /`
- `GET /products`
- `GET /products/{slug}`
- `GET /cart`
- `POST /cart`
- `PATCH /cart/{id}`
- `DELETE /cart/{id}`

### Rute Autentikasi

- `GET /login`
- `POST /login`
- `GET /register`
- `POST /register`
- `POST /logout`

### Rute Pembeli

- `GET /checkout`
- `POST /checkout`
- `GET /checkout/success/{orderNumber}`
- `GET /orders`
- `GET /orders/{orderNumber}`
- `DELETE /orders/{orderNumber}`
- `POST /orders/{orderNumber}/payment`

### Rute Admin

- `GET /admin`
- CRUD `/admin/categories`
- CRUD `/admin/products`
- `GET /admin/orders`
- `GET /admin/orders/{orderNumber}`
- `PATCH /admin/orders/{orderNumber}/status`
- `POST /admin/payments/{payment}/confirm`
- `POST /admin/payments/{payment}/reject`
- `POST /admin/orders/{orderNumber}/shipping`

## 13. Aturan Bisnis

1. Email pengguna harus unik.
2. Pengguna dengan role `admin` memiliki akses panel admin.
3. Produk aktif saja ditampilkan pada katalog publik.
4. Hanya jumlah stok yang tersedia yang seharusnya dapat dibeli.
5. Checkout mengurangi stok pada saat pesanan berhasil dibuat.
6. Harga produk pada item pesanan disimpan sebagai snapshot.
7. Bukti pembayaran hanya dapat dikirim sekali untuk satu pesanan.
8. Konfirmasi pembayaran membuat pesanan berpindah ke `processing`.
9. Penolakan pembayaran menyimpan alasan pada record pembayaran.
10. Pembeli hanya dapat menghapus pesanan berstatus `delivered`.
11. Riwayat pesanan dibatasi pada pesanan milik pengguna yang login.
12. Nomor pesanan unik dan mengikuti format `MDR-YYYYMMDD-0001`.

## 14. Kriteria Penerimaan

### Katalog

- Pengguna dapat membuka halaman beranda dan katalog.
- Produk aktif tampil dan dapat difilter berdasarkan kategori.
- Produk nonaktif tidak tampil pada katalog publik.
- Halaman detail menampilkan pilihan berat dan harga yang sesuai.

### Keranjang

- Produk dapat ditambahkan dari halaman detail.
- Jumlah item dapat diubah dan dihapus.
- Subtotal dan total dihitung otomatis.
- Keranjang tamu tetap tersedia sebelum login.

### Checkout

- Pengguna tamu diarahkan untuk login.
- Pesanan hanya dapat dibuat jika keranjang tidak kosong.
- Nomor pesanan unik berhasil dibuat.
- Stok berkurang setelah checkout.
- Keranjang kosong setelah checkout.

### Pembayaran

- Bukti dengan format dan ukuran valid dapat diunggah.
- Bukti invalid ditolak dengan pesan validasi.
- Pembayaran kedua untuk pesanan yang sama ditolak.
- Admin dapat konfirmasi atau reject.

### Pengiriman

- Admin dapat menambah status pengiriman.
- Kurir dan nomor resi tersimpan.
- Detail pesanan pembeli menampilkan riwayat pengiriman terbaru.

### Admin

- Dashboard menampilkan statistik yang benar.
- CRUD kategori dan produk berfungsi.
- Non-admin tidak dapat membuka rute admin.

## 15. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Pesanan ganda saat checkout | Stok berkurang dua kali atau pesanan ganda | Gunakan transaksi database dan validasi keranjang |
| Bukti QRIS palsu atau tidak terbaca | Kerugian penjual | Verifikasi manual dan alasan penolakan |
| Stok berubah saat checkout | Overselling | Validasi stok dalam transaksi |
| Gambar tidak tersedia atau rusak | Tampilan katalog kurang baik | Gunakan placeholder dan validasi gambar |
| Data pesanan diakses oleh pengguna lain | Kebocoran data | Batasi query berdasarkan user_id |
| Upload berukuran besar | Beban penyimpanan/server | Batasi format dan ukuran file |
| Status pesanan tidak konsisten | Pelacakan bermasalah | Terapkan alur status terpusat |

## 16. Rencana Rilis

### Tahap 1 - MVP

- Setup Laravel dan database.
- Autentikasi pembeli/admin.
- Katalog, kategori, dan keranjang.
- Checkout dan pesanan.
- Pembayaran QRIS manual.
- Admin produk, pesanan, dan pembayaran.
- Dashboard dasar.

### Tahap 2 - Peningkatan Operasional

- Pencarian produk.
- Filter dan pengurutan lanjutan.
- Riwayat status pembayaran.
- Laporan penjualan.
- Notifikasi email.
- Integrasi ongkos kirim dan ekspedisi.

### Tahap 3 - Otomatisasi

- Payment gateway.
- Sinkronisasi kurir dan resi.
- Ulasan produk.
- Kupon dan promo.
- Pelacakan real-time.

## 17. Lampiran

- ERD: `erd-relasi-tabel.png`
- ERD editable: `erd-relasi-tabel.svg`
- Rute aplikasi: `routes/web.php`
- Migrations: `database/migrations/`
- Konfigurasi setup: `SETUP.md`
