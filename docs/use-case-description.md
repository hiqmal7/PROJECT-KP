# Use Case Descriptions — Sistem Aplikasi KAS-SAWARGI

Aplikasi: **KAS-SAWARGI — Toko Bangunan Sawargi Jaya**
Teknologi: Laravel (Blade), MySQL
Aktor: **Kasir**, **Pramuniaga**, **Owner** (sistem khusus internal toko; pelanggan tidak login)
Diagram: lihat `docs/use-case-diagram.puml` (PlantUML) & `docs/use-case-diagram.mmd` (Mermaid).

Daftar use case:

| No | Use Case | Aktor Utama |
|----|----------|-------------|
| UC-01 | Masuk (Login) | Kasir, Pramuniaga, Owner |
| UC-02 | Keluar (Logout) | Kasir, Pramuniaga, Owner |
| UC-03 | Melihat Dashboard | Kasir, Pramuniaga, Owner |
| UC-04 | Membuat Transaksi Penjualan (POS) | Kasir |
| UC-05 | Mengisi Data Pengiriman | Kasir (extend dari UC-04) |
| UC-06 | Melihat Riwayat Transaksi Sendiri | Kasir |
| UC-07 | Melihat Detail Transaksi | Kasir (own), Owner (semua) |
| UC-08 | Mencetak Struk (80mm) | Kasir, Owner |
| UC-09 | Mencatat Barang Masuk | Pramuniaga |
| UC-10 | Melihat Riwayat Barang Masuk | Pramuniaga, Owner |
| UC-11 | Melihat Detail Barang Masuk | Pramuniaga, Owner |
| UC-12 | Memperbarui Status Pengiriman | Pramuniaga |
| UC-13 | Melihat Pengiriman | Pramuniaga, Owner |
| UC-14 | Melihat Riwayat Mutasi Stok | Pramuniaga, Owner |
| UC-15 | Mengelola Data Produk | Owner |
| UC-16 | Mengelola Data Kategori | Owner |
| UC-17 | Mengelola Data Supplier | Owner |
| UC-18 | Melihat Laporan Penjualan | Owner |
| UC-19 | Melihat Laporan Stok | Owner |
| UC-20 | Melihat Laporan Mutasi Stok | Owner |
| UC-21 | Melihat Laporan Pengiriman | Owner |

---

## UC-01 — Masuk (Login)

- **Aktor** : Kasir, Pramuniaga, Owner
- **Deskripsi** : Pengguna sistem (staf toko) mengautentikasi diri sesuai akunnya untuk mengakses fitur sesuai peran.
- **Prekondisi** : Pengguna belum masuk; memiliki akun terdaftar (email & password).
- **Pemicu** : Pengguna membuka halaman login atau mencoba akses halaman terproteksi (sistem mengarahkan ke login).
- **Alur Utama** :
  1. Sistem menampilkan form login (email, password, checkbox "ingat saya").
  2. Pengguna memasukkan email dan password, lalu memilih masuk.
  3. Sistem memeriksa kredensial.
  4. Jika cocok, sistem memulai sesi (dan menyimpan cookie "remember me" bila dipilih).
  5. Sistem mengarahkan pengguna ke halaman Dashboard.
- **Alur Alternatif** :
  - A. Kredensial salah → sistem menampilkan pesan error, form tetap terisi, kembali ke langkah 2.
  - B. Email belum terdaftar → pesan error yang sama.
- **Postkondisi** : Pengguna masuk; menu navigasi menyesuaikan peran (owner/kasir/pramuniaga).

---

## UC-02 — Keluar (Logout)

- **Aktor** : Kasir, Pramuniaga, Owner
- **Deskripsi** : Pengguna mengakhiri sesi dan kembali ke halaman login.
- **Prekondisi** : Pengguna sudah masuk.
- **Pemicu** : Pengguna memilih menu "Keluar" di bilah samping.
- **Alur Utama** :
  1. Pengguna mengklik "Keluar".
  2. Sistem menghapus sesi dan cookie autentikasi.
  3. Sistem mengarahkan ke halaman login.
- **Postkondisi** : Sesi berakhir; tidak ada akses halaman terproteksi.

---

## UC-03 — Melihat Dashboard

- **Aktor** : Kasir, Pramuniaga, Owner
- **Deskripsi** : Pengguna melihat ringkasan informasi sesuai perannya.
- **Prekondisi** : Pengguna sudah masuk.
- **Pemicu** : Pengguna masuk atau memilih menu "Dashboard".
- **Alur Utama** :
  1. Sistem menampilkan sapaan dan teks ringkasan per peran.
  2. **Owner** : kartu KPI (produk aktif, transaksi hari ini, pendapatan hari ini, total pendapatan), grafik penjualan 7 hari terakhir, transaksi terbaru, mutasi stok terbaru, dan daftar stok menipis.
  3. **Kasir** : kartu KPI diri sendiri (transaksi & pendapatan hari ini), tabel transaksi terbaru miliknya, tombol "Buat Transaksi Baru".
  4. **Pramuniaga** : daftar stok menipis dan mutasi stok terbaru.
- **Postkondisi** : Data ringkasan ditampilkan sesuai peran pengguna.

---

## UC-04 — Membuat Transaksi Penjualan (POS)

- **Aktor** : Kasir
- **Deskripsi** : Kasir mencatat penjualan produk lewat antarmuka kasir (POS) dua panel: katalog produk dan keranjang.
- **Prekondisi** : Kasir sudah masuk; tersedia produk aktif.
- **Pemicu** : Kasir memilih menu "Kasir / Transaksi Baru".
- **Alur Utama** :
  1. Sistem menampilkan katalog produk aktif (dengan stok, kategori, harga) dan keranjang kosong.
  2. Kasir mencari produk atau memfilter berdasarkan kategori.
  3. Kasir mengklik kartu produk untuk menambahkannya ke keranjang (qty awal 1); jumlah dapat dikurangi/ditambah atau item dihapus. [include sistem: stok diperiksa]
  4. Sistem menghitung total belanja secara dinamis.
  5. Kasir memilih jenis transaksi: "Diambil di toko" atau "Dikirim". Jika **Dikirim**, masuk **UC-05 Mengisi Data Pengiriman** (extend).
  6. Kasir mengklik "Proses Pembayaran".
  7. Sistem memvalidasi: minimal satu item, produk valid & aktif, stok mencukupi.
  8. Sistem membuat transaksi (nomor invoice `INV-{tgl}-{urutan}`) beserta detail, **mengurangi stok tiap produk**, dan **mencatat mutasi keluar** (atomic / single transaction).
  9. Jika jenis "Dikirim", sistem membuat data pengiriman berstatus `pending`.
  10. Sistem mengarahkan ke halaman struk dan menampilkan notifikasi sukses.
- **Alur Alternatif** :
  - A. Tidak ada item / produk nonaktif / stok tidak cukup → sistem gagalkan transaksi, tampilkan pesan error, dan kembalikan isian sebelumnya.
- **Postkondisi** : Transaksi & detail tersimpan; stok berkurang; mutasi keluar tercatat; struk ditampilkan.

---

## UC-05 — Mengisi Data Pengiriman *(extend dari UC-04)*

- **Aktor** : Kasir
- **Deskripsi** : Saat transaksi berjenis "Dikirim", kasir melengkapi data penerima.
- **Prekondisi** : Kasir sedang di formulir transaksi dan memilih "Dikirim".
- **Pemicu** : Kasir memilih opsi "Dikirim" (UC-04 langkah 5).
- **Alur Utama** :
  1. Sistem menampilkan kolom "Nama Penerima" dan "Alamat Pengiriman".
  2. Kasir mengisi nama penerima dan alamat lengkap.
  3. Transaksi dilanjutkan pada UC-04.
- **Alur Alternatif** :
  - A. Nama penerima / alamat kosong → sistem menolak simpan dengan pesan validasi.
- **Postkondisi** : Data pengiriman tersimpan sebagai bagian transaksi (status `pending`).

---

## UC-06 — Melihat Riwayat Transaksi Sendiri

- **Aktor** : Kasir
- **Deskripsi** : Kasir melihat daftar transaksi yang dibuatnya sendiri.
- **Prekondisi** : Kasir sudah masuk.
- **Pemicu** : Kasir memilih menu "Riwayat Transaksi".
- **Alur Utama** :
  1. Sistem menampilkan tabel transaksi milik kasir tersebut (invoice, waktu, jenis, total) secara terurut terbaru, dengan paginasi.
  2. Kasir dapat membuka detail salah satu transaksi (UC-07) atau melihat baris kosong bila belum ada transaksi.
- **Postkondisi** : Daftar transaksi pribadi ditampilkan.

---

## UC-07 — Melihat Detail Transaksi

- **Aktor** : Kasir (hanya transaksinya sendiri), Owner (semua transaksi)
- **Deskripsi** : Pengguna melihat rincian transaksi: item, subtotal, total, struk, dan info pengiriman bila ada.
- **Prekondisi** : Pengguna berhak atas transaksi tersebut (kasir pemilik atau owner).
- **Pemicu** : Pengguna membuka detail dari riwayat transaksi / dashboard.
- **Alur Utama** :
  1. Sistem menampilkan kartu info (no. invoice, waktu, kasir, metode/jenis).
  2. Sistem menampilkan rincian item dan total.
  3. Sistem menampilkan struk (`KAS-SAWARGI`).
  4. Bila transaksi berjenis kirim, ditampilkan kartu info pengiriman (penerima, alamat, driver, status).
- **Alur Alternatif** :
  - A. Kasir membuka transaksi milik kasir lain → sistem menolak (403).
- **Postkondisi** : Detail transaksi ditampilkan.

---

## UC-08 — Mencetak Struk (80mm)

- **Aktor** : Kasir, Owner
- **Deskripsi** : Pengguna mencetak struk transaksi yang sudah selesai melalui dialog cetak sistem.
- **Prekondisi** : Halaman detail transaksi sedang terbuka.
- **Pemicu** : Pengguna mengklik tombol "Cetak Struk".
- **Alur Utama** :
  1. Pengguna mengklik "Cetak Struk".
  2. Sistem mempersiapkan tampilan cetak hanya untuk area struk (format thermal 80mm) dan memanggil dialog cetak.
- **Postkondisi** : Struk tercetak / disimpan sebagai PDF.

---

## UC-09 — Mencatat Barang Masuk

- **Aktor** : Pramuniaga
- **Deskripsi** : Pramuniaga mencatat penerimaan barang dari supplier, menambah stok, dan mencatat mutasi masuk.
- **Prekondisi** : Pramuniaga sudah masuk; tersedia supplier dan produk aktif.
- **Pemicu** : Pramuniaga memilih menu "Input Barang Masuk".
- **Alur Utama** :
  1. Sistem menampilkan form: pilih supplier + bagian daftar item.
  2. Pramuniaga memilih supplier.
  3. Pramuniaga memilih produk, mengisi jumlah dan harga beli, lalu klik "Tambah".
  4. Langkah 3 diulang untuk produk lain (sistem menghitung total).
  5. Pramuniaga mengklik "Simpan Barang Masuk".
  6. Sistem memvalidasi: supplier wajib dan minimal satu item.
  7. Sistem membuat dokumen barang masuk (invoice `SI-{tgl}-{urutan}`) + detail, **menambah stok tiap produk**, **mencatat mutasi masuk**, dan menghitung total item (atomic).
  8. Sistem mengarahkan ke halaman detail barang masuk dengan notifikasi sukses.
- **Alur Alternatif** :
  - A. Tanpa item atau supplier tidak dipilih → sistem menolak dengan pesan validasi.
- **Postkondisi** : Stok bertambah; mutasi masuk tercatat; dokumen `SI-...` tersimpan.

---

## UC-10 — Melihat Riwayat Barang Masuk

- **Aktor** : Pramuniaga, Owner
- **Deskripsi** : Pengguna melihat daftar seluruh dokumen barang masuk.
- **Prekondisi** : Pengguna masuk dengan peran pramuniaga atau owner.
- **Pemicu** : Memilih menu "Riwayat Barang Masuk".
- **Alur Utama** :
  1. Sistem menampilkan tabel dokumen (invoice, waktu, supplier, total item, petugas) dengan paginasi.
  2. Pengguna dapat membuka detail dokumen (UC-11).
- **Postkondisi** : Daftar dokumen ditampilkan.

---

## UC-11 — Melihat Detail Barang Masuk

- **Aktor** : Pramuniaga, Owner
- **Deskripsi** : Pengguna melihat rincian item, harga, dan total suatu dokumen barang masuk.
- **Prekondisi** : Pengguna berperan pramuniaga atau owner.
- **Pemicu** : Membuka salah satu dokumen dari riwayat barang masuk.
- **Alur Utama** :
  1. Sistem menampilkan info dokumen (no. invoice, supplier, waktu, petugas).
  2. Sistem menampilkan tabel item (produk, jumlah, harga beli, subtotal) dan total.
- **Postkondisi** : Detail dokumen ditampilkan.

---

## UC-12 — Memperbarui Status Pengiriman

- **Aktor** : Pramuniaga
- **Deskripsi** : Pramuniaga memajukan status pengiriman mengikuti alur wajib: `pending → diproses → dikirim → selesai`.
- **Prekondisi** : Pramuniaga sudah masuk; ada pengiriman yang belum selesai.
- **Pemicu** : Pramuniaga membuka detail pengiriman (UC-13).
- **Alur Utama** :
  1. Sistem menampilkan timeline status dan form transisi status berikutnya.
  2. Saat menuju `diproses`/`dikirim`, pramuniaga wajib mengisi nama driver.
  3. Pramuniaga mengklik tombol aksi (mis. "Proses Pengiriman", "Tandai Dikirim", "Tandai Selesai").
  4. Sistem memeriksa transisi status; harus urut (`pending`→`diproses`, `diproses`→`dikirim`, `dikirim`→`selesai`).
  5. Sistem memperbarui status (dan nama driver bila diisi) lalu menampilkan notifikasi sukses.
- **Alur Alternatif** :
  - A. Transisi ilegal (mis. lompat `pending`→`selesai`) → sistem menolak dengan pesan error.
  - B. Driver tidak diisi saat menuju `diproses`/`dikirim` → validasi gagal.
- **Postkondisi** : Status pengiriman diperbarui.
- **Catatan** : Hanya pramuniaga yang dapat mengubah status (owner hanya memantau).

---

## UC-13 — Melihat Pengiriman

- **Aktor** : Pramuniaga, Owner
- **Deskripsi** : Pengguna melihat daftar dan detail pengiriman.
- **Prekondisi** : Pengguna berperan pramuniaga atau owner.
- **Pemicu** : Memilih menu "Pengiriman".
- **Alur Utama** :
  1. Sistem menampilkan daftar pengiriman (invoice, penerima, alamat, driver, status, kasir) dengan badge status.
  2. Pengguna membuka detail: timeline alur, info grid, tabel item, dan (khusus pramuniaga) form perbarui status (UC-12).
- **Postkondisi** : Data pengiriman ditampilkan.

---

## UC-14 — Melihat Riwayat Mutasi Stok

- **Aktor** : Pramuniaga, Owner
- **Deskripsi** : Pengguna memantau seluruh kegiatan masuk/keluar stok.
- **Prekondisi** : Pengguna berperan pramuniaga atau owner.
- **Pemicu** : Memilih menu "Mutasi Stok".
- **Alur Utama** :
  1. Sistem menampilkan tabel mutasi (produk, petugas, tipe, qty, stok sebelum/sesudah, waktu).
  2. Pengguna dapat memfilter berdasarkan produk, tipe (masuk/keluar), dan rentang tanggal, lalu klik Filter.
- **Postkondisi** : Data mutasi (sesuai filter) ditampilkan.

---

## UC-15 — Mengelola Data Produk

- **Aktor** : Owner
- **Deskripsi** : Owner mengelola produk/material: tambah, ubah, cari, aktif/nonaktif.
- **Prekondisi** : Owner sudah masuk; kategori tersedia untuk dropdown.
- **Pemicu** : Memilih menu "Master Data → Produk / Material".
- **Alur Utama** :
  1. Sistem menampilkan daftar produk (nama, kategori, stok, batas aman, harga, satuan, status) + kotak pencarian.
  2. Owner menambah produk: isi kategori, nama, harga jual, satuan, batas stok aman → Simpan.
  3. Owner mengubah produk lewat halaman edit → Simpan Perubahan.
  4. Owner menonaktifkan produk dengan konfirmasi; produk nonaktif tersembunyi dari katalog kasir (dapat diaktifkan kembali).
- **Alur Alternatif** :
  - A. Nama produk duplikat atau kolom wajib kosong → sistem menolak dengan pesan validasi.
  - B. Saat menonaktifkan/aktifkan, owner mengonfirmasi melalui dialog konfirmasi.
- **Postkondisi** : Data produk tersimpan/berubah sesuai aksi.
- **Catatan** : Indikator "stok menipis" muncul saat stok ≤ batas aman.

---

## UC-16 — Mengelola Data Kategori

- **Aktor** : Owner
- **Deskripsi** : Owner mengelola kategori produk (CRUD).
- **Prekondisi** : Owner sudah masuk.
- **Pemicu** : Memilih menu "Master Data → Kategori".
- **Alur Utama** :
  1. Sistem menampilkan daftar kategori + jumlah produk per kategori.
  2. Owner menambah/ mengubah kategori (nama, deskripsi).
  3. Owner menghapus kategori yang tidak memiliki produk, dengan konfirmasi.
- **Alur Alternatif** :
  - A. Kategori masih punya produk → sistem menolak penghapusan.
  - B. Nama kategori duplikat → validasi ditolak.
- **Postkondisi** : Data kategori konsisten terhadap data produk.

---

## UC-17 — Mengelola Data Supplier

- **Aktor** : Owner
- **Deskripsi** : Owner mengelola data pemasok (CRUD).
- **Prekondisi** : Owner sudah masuk.
- **Pemicu** : Memilih menu "Master Data → Supplier".
- **Alur Utama** :
  1. Sistem menampilkan daftar supplier (nama, telepon, alamat, jumlah barang masuk).
  2. Owner menambah/mengubah supplier (nama, telepon, alamat).
  3. Owner menghapus supplier yang belum pernah digunakan, dengan konfirmasi.
- **Alur Alternatif** :
  - A. Supplier sudah memiliki riwayat barang masuk → sistem menolak penghapusan.
- **Postkondisi** : Data supplier konsisten terhadap dokumen barang masuk.

---

## UC-18 — Melihat Laporan Penjualan

- **Aktor** : Owner
- **Deskripsi** : Owner melihat rekap penjualan pada rentang tanggal dan mencetaknya.
- **Prekondisi** : Owner sudah masuk.
- **Pemicu** : Memilih menu "Laporan → Laporan Penjualan".
- **Alur Utama** :
  1. Owner menentukan rentang tanggal (dari–sampai) lalu klik Filter (default periode tersedia).
  2. Sistem menampilkan ringkasan: total transaksi & total pendapatan, plus tabel penjualan per hari.
  3. Owner mengklik "Cetak PDF" untuk mencetak laporan berkop toko.
- **Postkondisi** : Laporan (sesuai rentang) ditampilkan / tercetak.

---

## UC-19 — Melihat Laporan Stok

- **Aktor** : Owner
- **Deskripsi** : Owner melihat status stok seluruh produk per tanggal.
- **Prekondisi** : Owner sudah masuk.
- **Pemicu** : Memilih menu "Laporan → Laporan Stok".
- **Alur Utama** :
  1. Sistem menampilkan panel peringatan jumlah produk stok menipis.
  2. Sistem menampilkan tabel stok seluruh produk (stok, batas aman, satuan, harga, status: aman/menipis/nonaktif).
  3. Owner mengklik "Cetak PDF".
- **Postkondisi** : Laporan stok ditampilkan / tercetak.

---

## UC-20 — Melihat Laporan Mutasi Stok

- **Aktor** : Owner
- **Deskripsi** : Owner melihat laporan seluruh mutasi dengan filter.
- **Prekondisi** : Owner sudah masuk.
- **Pemicu** : Memilih menu "Laporan → Laporan Mutasi".
- **Alur Utama** :
  1. Owner mengatur filter: produk, tipe (masuk/keluar), rentang tanggal → Filter.
  2. Sistem menampilkan tabel mutasi (produk, petugas, tipe, qty, stok sebelum/sesudah, waktu).
  3. Owner mengklik "Cetak PDF".
- **Postkondisi** : Laporan mutasi (sesuai filter) ditampilkan / tercetak.

---

## UC-21 — Melihat Laporan Pengiriman

- **Aktor** : Owner
- **Deskripsi** : Owner melihat rekap pengiriman berdasarkan status.
- **Prekondisi** : Owner sudah masuk.
- **Pemicu** : Memilih menu "Laporan → Laporan Pengiriman".
- **Alur Utama** :
  1. Owner memilih/ mengosongkan filter status → Filter.
  2. Sistem menampilkan tabel pengiriman (invoice, penerima, alamat, driver, status, kasir).
  3. Owner mengklik "Cetak PDF".
- **Postkondisi** : Laporan pengiriman (sesuai filter) ditampilkan / tercetak.