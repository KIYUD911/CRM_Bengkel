# Dokumentasi Teknis Pembuatan Aplikasi CRM Bengkel (CV Masman Sejahtera)

Dokumen ini berisi penjelasan teknis mengenai arsitektur, skema database, langkah instalasi, cara menjalankan aplikasi, serta panduan pengujian untuk pengembang (*developer*).

---

## 🛠️ Stack Teknologi

Aplikasi ini dibangun menggunakan teknologi berikut:
*   **Backend Framework**: Laravel 11.x (PHP 8.2+)
*   **Database**: MySQL / MariaDB
*   **Frontend**: HTML5, Vanilla CSS (kustom tanpa framework CSS tambahan), dan JavaScript (ES6)
*   **Dependency Managers**: Composer (PHP) & NPM (Node.js)
*   **Testing Framework**: PHPUnit (fitur bawaan Laravel)

---

## 🏛️ Arsitektur Kode (*Software Architecture*)

Aplikasi ini menggunakan pola desain **Model-View-Controller (MVC)** yang ditingkatkan dengan pola **Service Layer (Pola Layanan)** untuk memisahkan tanggung jawab kode secara rapi:

1.  **Model**: Mengelola representasi tabel database dan relasinya (di folder `app/Models/`).
2.  **View**: Menggunakan Blade Templating Engine untuk merender halaman HTML di browser (di folder `resources/views/`).
3.  **Controller**: Menerima request dari browser, memvalidasi input, memanggil Service, dan mengembalikan respon (di folder `app/Http/Controllers/`).
4.  **Service Layer**: Kelas pembantu khusus tempat menulis logika bisnis inti aplikasi (di folder `app/Services/`).
    *   `ServiceOrderService`: Mengurus pembuatan, pembaruan, dan penyelesaian Work Order.
    *   `InventoryService`: Mengurus pengurangan/penambahan stok sparepart dan pencatatan mutasi stok.
    *   `PaymentService`: Mengurus pembuatan tagihan invoice, pencatatan pembayaran, dan sisa tagihan.
    *   `AuditTrailService`: Mengurus pencatatan otomatis aktivitas pembuatan/perubahan data.

> [!TIP]
> **Database Transactions**: Semua operasi database yang melibatkan beberapa tabel sekaligus (seperti potong stok dan update total harga WO) dibungkus menggunakan `DB::transaction()`. Jika salah satu query gagal, sistem akan melakukan *rollback* otomatis sehingga database tidak korup.

---

## 🗄️ Skema Database & Relasi

Aplikasi ini memiliki 9 tabel utama dengan relasi sebagai berikut:

### 1. `users`
Menyimpan data pengguna (staf/admin) yang memiliki akses masuk ke sistem.
*   `id` (Primary Key)
*   `name`, `email`, `password`
*   `remember_token`, `timestamps`

### 2. `customers`
Menyimpan profil pelanggan bengkel.
*   `id` (Primary Key)
*   `name` (Varchar)
*   `phone` (Varchar)
*   `address` (Text)
*   `total_visits` (Integer) - Jumlah kedatangan pelanggan.
*   `total_spent` (Decimal) - Total uang yang pernah dibelanjakan pelanggan di bengkel.

### 3. `vehicles`
Menyimpan data kendaraan yang terhubung ke pelanggan.
*   `id` (Primary Key)
*   `customer_id` (Foreign Key -> `customers.id`)
*   `brand`, `model`, `plate_number`, `year`, `vin`

### 4. `service_orders` (Work Orders)
Menyimpan data perintah servis utama.
*   `id` (Primary Key)
*   `wo_number` (Varchar, Unique, e.g., `WO-0001`)
*   `customer_id` (Foreign Key -> `customers.id`)
*   `vehicle_id` (Foreign Key -> `vehicles.id`)
*   `status` (Enum: `pending`, `in_progress`, `completed`)
*   `issue_description`, `solution_description` (Text)
*   `labor_cost`, `parts_cost`, `total_cost`, `amount_paid` (Decimal)
*   `started_at`, `completed_at` (Datetime)

### 5. `inventories`
Menyimpan katalog sparepart di gudang.
*   `id` (Primary Key)
*   `part_code` (Varchar, Unique)
*   `part_name`, `category` (Varchar)
*   `quantity` (Integer) - Stok saat ini.
*   `purchase_price`, `unit_price` (Decimal) - Harga beli dan harga jual.

### 6. `service_order_items`
Menyimpan detail sparepart yang dipasang pada kendaraan selama servis.
*   `id` (Primary Key)
*   `service_order_id` (Foreign Key -> `service_orders.id` ON DELETE CASCADE)
*   `inventory_id` (Foreign Key -> `inventories.id` ON DELETE RESTRICT)
*   `quantity_used` (Integer)
*   `unit_price_at_time`, `labor_cost`, `subtotal` (Decimal)
*   `warranty_period_days` (Integer) - Masa garansi.
*   `warranty_expiry_date` (Date) - Tanggal garansi kedaluwarsa.

### 7. `payments`
Menyimpan riwayat transaksi pembayaran invoice.
*   `id` (Primary Key)
*   `service_order_id` (Foreign Key -> `service_orders.id`)
*   `amount` (Decimal) - Jumlah pembayaran.
*   `payment_method` (Enum: `cash`, `bank_transfer`, `card`)
*   `payment_date` (Datetime)
*   `received_by` (Foreign Key -> `users.id`)

### 8. `stock_movements`
Menyimpan log audit keluar masuknya sparepart di gudang.
*   `id` (Primary Key)
*   `inventory_id` (Foreign Key -> `inventories.id`)
*   `type` (Enum: `in` / `out`)
*   `quantity` (Integer)
*   `service_order_id` (Foreign Key, Nullable -> `service_orders.id`)
*   `user_id` (Foreign Key -> `users.id`)
*   `notes` (Text)

### 9. `audit_logs`
Menyimpan riwayat manipulasi data untuk kebutuhan keamanan.
*   `id` (Primary Key)
*   `user_id` (Foreign Key, Nullable)
*   `user_name` (Varchar)
*   `table_name`, `record_id`, `action` (CREATE/UPDATE/DELETE/RESTORE)
*   `old_values`, `new_values`, `changed_fields` (Text JSON)
*   `ip_address`, `user_agent` (Varchar)

---

## ⚙️ Langkah Instalasi & Setup Lokal

Ikuti langkah-langkah berikut untuk menjalankan proyek di komputer lokal Anda:

### 1. Prasyarat (*Prerequisites*)
*   PHP >= 8.2 terinstal.
*   Composer terinstal.
*   Node.js (dan NPM) terinstal.
*   Database Server (MySQL / MariaDB) berjalan.

### 2. Persiapan Awal
1.  Buka terminal/command prompt di direktori proyek.
2.  Salin file konfigurasi lingkungan:
    ```bash
    cp .env.example .env
    ```
3.  Buka file `.env` dan sesuaikan nama database, username, dan password MySQL Anda:
    ```env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=cv_masman_sejahtera
    DB_USERNAME=root
    DB_PASSWORD=
    ```
4.  Instal dependensi PHP:
    ```bash
    composer install
    ```
5.  Instal dependensi Node.js & bangun aset frontend:
    ```bash
    npm install
    npm run build
    ```
6.  Generate kunci aplikasi:
    ```bash
    php artisan key:generate
    ```

### 3. Migrasi Database & Seeding Data Dummy
Jalankan perintah berikut untuk membuat semua tabel dan mengisinya dengan data dummy (pelanggan, kendaraan, inventaris, dan akun admin default):
```bash
php artisan migrate:fresh --seed
```

> [!IMPORTANT]
> **Kredensial Admin Default**:
> Setelah proses seeding selesai, Anda dapat login ke sistem dengan:
> *   **Email**: `admin@masman.com`
> *   **Password**: `password123`

---

## 🚀 Cara Menjalankan Aplikasi & Akses Multi-Device

### 1. Menjalankan Server Lokal Laravel
Jalankan server lokal yang mendengarkan ke semua adapter jaringan agar bisa diakses device lain:
```bash
php artisan serve --host=0.0.0.0 --port=8080
```
*   **Akses Lokal**: Buka `http://localhost:8080` di PC host.
*   **Akses Wi-Fi Lokal**: Buka `http://<IP-PC-Host>:8080` di device lain yang berada satu Wi-Fi.

### 2. Menjalankan SSH Tunneling (Akses Publik Internet)
Jika ingin mengakses aplikasi dari luar jaringan Wi-Fi (paket data seluler):
1.  Buka terminal baru di folder proyek.
2.  Jalankan helper script untuk mengaktifkan SSH Tunnel:
    ```bash
    node start-ssh-tunnel.cjs
    ```
3.  URL publik yang dihasilkan akan tercantum di baris output (atau tersimpan di berkas `ssh_tunnel_url.txt`).

---

## 🧪 Panduan Menjalankan Pengujian Otomatis

Untuk memastikan tidak ada fitur yang rusak selama pengembangan atau perubahan kode:
```bash
php artisan test
```
*Perintah ini akan menjalankan tes integrasi pada modul-modul penting seperti pembuatan pelanggan, siklus hidup Work Order, validasi stok gudang, dan sistem pembayaran.*
