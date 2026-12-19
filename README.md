# ServisLog (GarasiKu)

**ServisLog (GarasiKu)** adalah aplikasi web full-stack berbasis Docker untuk manajemen dan pencatatan riwayat servis, perawatan berkala, pengingat jadwal servis (berdasarkan tanggal maupun odometer), serta pelacakan biaya kendaraan pribadi (mobil dan motor).

---

## Fitur Utama

1. **Dashboard Garasi & Statistik**
   - Ringkasan jumlah kendaraan, total servis, akumulasi pengeluaran (Rp), dan pengingat aktif/terlewat.
   - Grafik pengeluaran bulanan (6 bulan terakhir) dan distribusi biaya per kendaraan menggunakan Chart.js.
   - Widget **Pengingat Servis Terdekat** dengan tombol aksi cepat.
2. **Manajemen Kendaraan (CRUD)**
   - Tambah, lihat, edit, dan hapus kendaraan (Nama/Model, Jenis Mobil/Motor, Nomor Polisi, Tahun, Odometer Terakhir, Warna, Ikon, dan Catatan).
3. **Pencatatan Riwayat Servis (CRUD & Filter)**
   - Catat tanggal servis, odometer, kategori (*Ganti Oli*, *Servis Rutin*, *Rem*, *Kelistrikan*, *Ban*, *Tune-up*, *Lainnya*), bengkel, deskripsi pekerjaan, biaya, dan status (*Selesai* / *Sedang Dikerjakan*).
   - Filter berdasarkan kendaraan, kategori, dan status, serta sinkronisasi otomatis odometer terakhir kendaraan.
4. **Pengingat Jadwal Servis (Service Reminders)**
   - Penjadwalan berbasis tanggal dan/atau target odometer.
   - Penanda status visual: **Terlewat / Overdue** (Merah), **Hari Ini** (Oranye), dan **Akan Datang** (Biru).
   - Aksi cepat **Selesai & Catat Servis** untuk mengonversi pengingat langsung menjadi entri riwayat servis.
5. **Laporan & Ringkasan Biaya**
   - Akumulasi total biaya per kendaraan beserta proporsi persentase.
   - Filter rentang tanggal, kendaraan, pencarian kata kunci, dan fitur cetak laporan.

---

## Prasyarat

- **Docker** & **Docker Desktop** (sudah termasuk Docker Compose v2)
- Port `8082` tersedia di mesin lokal (dapat diubah melalui file `.env`)

---

## Langkah Menjalankan Aplikasi

1. **Clone atau masuk ke direktori proyek**
   ```bash
   cd ServisLog
   ```

2. **Siapkan file environment (`.env`)**
   File `.env` sudah tersedia untuk langsung digunakan, atau salin dari template:
   ```bash
   cp .env.example .env
   ```

3. **Build dan jalankan container dengan Docker Compose**
   ```bash
   docker compose up --build -d
   ```
   Docker akan:
   - Membangun container web (`garasiku-web`) berbasis **PHP 8.2 + Apache**
   - Menjalankan container database (`garasiku-db`) berbasis **MySQL 8.0** dengan volume persisten `db_data`
   - Menjalankan inisialisasi otomatis `database/init.sql` (membuat 3 tabel beserta 4 kendaraan, 8 riwayat servis, dan 5 pengingat dummy)
   - Menunggu `healthcheck` database sehat (`service_healthy`) sebelum aplikasi web terhubung

4. **Akses Aplikasi di Browser**
   Buka URL berikut:
   ```
   http://localhost:8082
   ```

5. **Menghentikan Container**
   ```bash
   docker compose down
   ```
   *(Gunakan `docker compose down -v` jika ingin menghapus volume database dan mengulang seed data dari awal).*

---

## Struktur Folder Proyek

```text
ServisLog/
├── Dockerfile                  # Konfigurasi image PHP 8.2 + Apache + PDO MySQL
├── docker-compose.yml          # Orkestrasi multi-container (web & db), network, healthcheck
├── .env                        # Variabel lingkungan aktif (port & kredensial DB)
├── .env.example                # Template variabel lingkungan
├── index.php                   # Entry point & router halaman utama
├── config/
│   └── database.php            # Koneksi database PDO menggunakan environment variables
├── includes/
│   ├── helpers.php             # Fungsi sanitasi XSS, format Rupiah/KM/tanggal, flash message
│   ├── header.php              # Layout sidebar responsif, topbar, dan notifikasi alert
│   └── footer.php              # Modal konfirmasi hapus, modal konversi reminder, dan script JS
├── actions/
│   ├── vehicle_action.php      # Handler CRUD kendaraan (PDO Prepared Statements)
│   ├── service_action.php      # Handler CRUD riwayat servis & sinkronisasi odometer
│   └── reminder_action.php     # Handler CRUD pengingat & konversi Selesai -> Riwayat Servis
├── pages/
│   ├── dashboard.php           # Halaman ringkasan statistik, grafik Chart.js, reminder terdekat
│   ├── vehicles.php            # Halaman garasi & manajemen kendaraan
│   ├── services.php            # Halaman riwayat servis & filter
│   ├── reminders.php           # Halaman pengingat jadwal servis
│   └── reports.php             # Halaman laporan & ringkasan biaya
├── assets/
│   ├── css/style.css           # Tema otomotif modern (Dark Navy, Slate, Amber, Racing Red)
│   └── js/app.js               # Interaksi modal hapus, modal konversi reminder, auto-dismiss alert
└── database/
    └── init.sql                # Skema SQL (vehicles, services, reminders) + data dummy realistis
```

---

## Struktur Database (`servislog_db`)

1. **`vehicles`**: Menyimpan data kendaraan (`id`, `name`, `type`, `plate_number`, `year`, `last_odometer`, `color`, `icon_style`, `notes`).
2. **`services`**: Menyimpan riwayat servis (`id`, `vehicle_id` FK -> `vehicles.id`, `service_date`, `odometer`, `category`, `workshop`, `description`, `cost`, `status`).
3. **`reminders`**: Menyimpan jadwal pengingat servis (`id`, `vehicle_id` FK -> `vehicles.id`, `title`, `category`, `due_date`, `due_odometer`, `estimated_cost`, `notes`, `is_completed`, `completed_at`).

---

## Panduan Upload ke GitHub & Docker Hub (Kebutuhan Pengumpulan UAS)

### 1. Upload Source Code ke GitHub
Pastikan file `.env` tidak ikut terunggah jika berisi kredensial sensitif (atau sertakan `.env.example`):
```bash
git init
git add .
git commit -m "Initial commit: ServisLog (GarasiKu) Dockerized Web App"
git branch -M main
git remote add origin https://github.com/<username-github>/servislog-garasiku.git
git push -u origin main
```
*URL Repository GitHub*: `https://github.com/<username-github>/servislog-garasiku`

### 2. Build, Tag, dan Push Image ke Docker Hub
```bash
# 1. Login ke Docker Hub
docker login

# 2. Build image aplikasi web
docker build -t <username-dockerhub>/servislog-garasiku:1.0 .

# 3. Tambahkan tag latest
docker tag <username-dockerhub>/servislog-garasiku:1.0 <username-dockerhub>/servislog-garasiku:latest

# 4. Push image ke Docker Hub
docker push <username-dockerhub>/servislog-garasiku:1.0
docker push <username-dockerhub>/servislog-garasiku:latest
```
*URL Repository Docker Hub*: `https://hub.docker.com/r/<username-dockerhub>/servislog-garasiku`

---

## Rancangan Outline Video Presentasi YouTube

1. **Pembukaan (00:00 - 00:45)**
   - Perkenalan diri, mata kuliah, dan pengenalan proyek **ServisLog (GarasiKu)**.
   - Latar belakang masalah: pencatatan servis kendaraan pribadi yang sering terlupa atau tidak terdokumentasi rapi.
2. **Penjelasan Arsitektur & Docker Compose (00:45 - 02:30)**
   - Penjelasan `Dockerfile` (PHP 8.2 + Apache + PDO MySQL).
   - Penjelasan `docker-compose.yml`: multi-container (`web` dan `db`), network `garasiku-network`, named volume `db_data`, `healthcheck`, dan inisialisasi otomatis `database/init.sql`.
   - Menjalankan `docker compose up --build -d` secara langsung di terminal.
3. **Demo Fitur Aplikasi (02:30 - 06:30)**
   - **Dashboard**: Menunjukkan kartu statistik, grafik pengeluaran bulanan & per kendaraan, serta widget pengingat terdekat.
   - **Kendaraan Saya**: Demo tambah/edit data kendaraan.
   - **Riwayat Servis**: Demo catat servis baru dan filter riwayat berdasarkan kendaraan/kategori.
   - **Pengingat Servis**: Menunjukkan status *Overdue*, *Hari Ini*, *Akan Datang*, dan demo tombol **Selesai & Catat Servis**.
   - **Laporan Biaya**: Demo filter rentang tanggal, pencarian kata kunci, dan cetak laporan.
4. **Keamanan & Best Practices (06:30 - 07:15)**
   - Penggunaan PDO Prepared Statements (anti SQL Injection) dan sanitasi XSS (`htmlspecialchars`).
5. **Penutup (07:15 - 08:00)**
   - Kesimpulan, ringkasan tautan GitHub & Docker Hub, dan salam penutup.
