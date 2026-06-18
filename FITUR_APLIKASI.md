# Dokumentasi Fitur Aplikasi CRM Bengkel (CV Masman Sejahtera)

Dokumen ini menjelaskan seluruh modul dan fitur yang tersedia dalam aplikasi **CRM Bengkel CV Masman Sejahtera**. Aplikasi ini dirancang untuk memudahkan pengelolaan pelanggan, kendaraan, proses perbaikan (Work Order), inventaris sparepart, transaksi pembayaran, hingga pelaporan keuangan secara transparan dan aman.

---

## Daftar Modul & Fitur Utama

### 1. 📊 Dashboard Utama
Halaman awal yang memberikan ringkasan performa bengkel secara *real-time* kepada pemilik atau admin.
*   **KPI Ringkas**: Menampilkan jumlah total Pelanggan, Work Order aktif (sedang dikerjakan), sisa Stok Sparepart, dan total Pendapatan Bulan Ini.
*   **Aktivitas Terbaru**: Menampilkan log aktivitas audit terakhir untuk melihat tindakan pengguna secara langsung (*live feed*).

---

### 2. 👥 Manajemen Pelanggan & Kendaraan (*Customer & Vehicle*)
Mengelola data pelanggan beserta kendaraan yang mereka miliki (satu pelanggan dapat memiliki lebih dari satu kendaraan).
*   **Profil Pelanggan (CRUD)**: Menyimpan informasi nama, nomor telepon, dan alamat pelanggan.
*   **Riwayat Kunjungan**: Sistem otomatis mencatat jumlah kedatangan pelanggan setiap kali Work Order diselesaikan (`recordVisit()`).
*   **Data Kendaraan**: Menyimpan detail kendaraan seperti Merk, Model, Nomor Polisi (Plat), Tahun Pembuatan, dan Nomor Rangka (VIN).

---

### 3. 🛠️ Work Order / Perintah Kerja (*Service Orders*)
Jantung dari operasional bengkel, digunakan untuk mencatat dan melacak proses servis kendaraan dari awal masuk hingga selesai.
*   **Penomoran Otomatis**: Membuat nomor Work Order unik secara otomatis dengan format urut, contoh: `WO-0001`, `WO-0002`.
*   **Pelacakan Status Perbaikan**:
    *   `pending`: Servis baru dibuat dan mengantre.
    *   `in_progress`: Mekanik sedang mengerjakan kendaraan (waktu mulai terekam otomatis).
    *   `completed`: Kendaraan selesai diperbaiki (waktu selesai terekam otomatis).
*   **Alokasi Sparepart & Jasa**:
    *   Menambahkan sparepart dari gudang ke dalam Work Order beserta kuantitasnya.
    *   Menetapkan Biaya Jasa Mekanik (*labor cost*) untuk setiap tindakan perbaikan.
    *   Mencatat masa garansi per item sparepart dalam hitungan hari, lengkap dengan kalkulasi otomatis tanggal kedaluwarsa garansi.
*   **Solusi & Keluhan**: Mencatat keluhan awal pelanggan dan solusi/tindakan akhir yang diambil oleh mekanik.

---

### 4. 📦 Manajemen Inventaris Sparepart (*Inventory & Stock*)
Mengontrol ketersediaan barang di gudang untuk menghindari kekurangan stok saat servis berjalan.
*   **Katalog Barang (CRUD)**: Menyimpan kode part, nama sparepart, kategori, jumlah stok, harga beli, dan harga jual resmi.
*   **Restock (Tambah Stok)**: Fitur untuk menambah stok barang masuk saat ada pengiriman dari supplier.
*   **Riwayat Mutasi Stok (*Stock Movements*)**: Sistem otomatis mencatat log masuk (`in`) dan keluar (`out`) setiap barang, lengkap dengan alasan pemakaian (misal: "Digunakan pada WO-0002" atau "Restock barang masuk").
*   **Pengamanan Stok**: Validasi otomatis yang mencegah admin menambahkan sparepart ke Work Order jika stok di gudang tidak mencukupi (*Insufficient Stock Exception*).

---

### 5. 💳 Pembayaran & Invoice (*Payment Tracking*)
Mengelola transaksi keuangan setelah proses servis kendaraan selesai.
*   **Kalkulasi Biaya Otomatis**: Menjumlahkan seluruh harga sparepart yang digunakan beserta jasa mekanik untuk mendapatkan total tagihan.
*   **Pencatatan Pembayaran**: Mendukung pembayaran penuh maupun bertahap (cicilan) dengan metode pembayaran Cash, Transfer Bank, atau Kartu Debit/Kredit.
*   **Download Invoice Resmi (PDF)**: Membuat dokumen invoice cetak digital dalam format PDF yang dapat diunduh atau langsung dibagikan kepada pelanggan.
*   **Riwayat Pembayaran**: Melacak sisa tagihan jika pelanggan belum membayar lunas.

---

### 6. 📈 Laporan & Analitik (*Reports*)
Menyediakan data statistik untuk membantu pemilik bengkel menganalisis perkembangan bisnis.
*   **Laporan Pendapatan**: Grafik dan tabel pendapatan berdasarkan rentang tanggal yang dapat difilter sesuai keinginan.
*   **Ekspor Data**: Mengunduh data laporan pendapatan ke format file CSV/Excel untuk pengolahan data lebih lanjut.
*   **Analisis Sparepart Terlaris**: Menampilkan daftar sparepart yang paling sering digunakan beserta valuasi total nilai aset gudang saat ini.

---

### 7. 🛡️ Keamanan & Jejak Audit (*Audit Trail*)
Fitur keamanan tingkat tinggi untuk memantau integritas data dan mencegah manipulasi sepihak.
*   **Pencatatan Log Otomatis**: Setiap kali data penting (Pelanggan, Kendaraan, Sparepart, Work Order) dibuat (`CREATE`), diubah (`UPDATE`), atau dihapus (`DELETE`), sistem merekam aktivitas tersebut ke tabel `audit_logs`.
*   **Detail Transparansi**: Log mencatat:
    *   Siapa yang melakukan perubahan (User & Nama).
    *   Kapan perubahan terjadi.
    *   Perbandingan data lama dan data baru secara persis (`old_values` vs `new_values`).
    *   Alamat IP (*IP Address*) dan browser (*User Agent*) yang digunakan pelaku.

---

## Skema Alur Penggunaan Aplikasi (Workflow)

```mermaid
graph TD
    A[Pelanggan Datang] --> B[Daftarkan Pelanggan & Kendaraan]
    B --> C[Buat Work Order WO Baru - status: pending]
    C --> D[Mulai Servis - status: in_progress]
    D --> E[Tambahkan Sparepart & Jasa Mekanik]
    E -->|Stok Terpotong Otomatis| F[Selesaikan Servis - status: completed]
    F --> G[Kasir Input Pembayaran]
    G --> H[Unduh Invoice PDF / Serahkan Kendaraan]
```
