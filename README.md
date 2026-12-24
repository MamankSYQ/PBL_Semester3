# WASHUP

**WASHUP (Web Administrasi Sistem Hasil Usaha Pelayanan)** adalah aplikasi berbasis web untuk membantu kegiatan administrasi dan operasional layanan pencucian kendaraan. Aplikasi ini mencakup pengelolaan layanan, antrean, transaksi, absensi karyawan, jadwal shift, pengeluaran, serta laporan.

Aplikasi dibuat menggunakan PHP dan JavaScript dengan PostgreSQL sebagai database. File seperti foto absensi dan bukti nota dapat disimpan di Neon Object Storage.

## Fitur aplikasi

WASHUP memiliki empat jenis akun. Setiap akun diarahkan ke halaman sesuai perannya setelah login.

| Role | Fitur utama |
|---|---|
| **Admin** | Mengelola akun pengguna, data layanan dan tarif, shift, serta verifikasi absensi. |
| **Kasir** | Mengelola antrean, membuat transaksi, memproses pembayaran, mencatat pengeluaran, dan melihat riwayat transaksi serta rekap absensi. |
| **Petugas** | Melihat dashboard petugas, melakukan absensi masuk dan keluar, serta melihat rekap absensi. |
| **Owner** | Memvalidasi absensi yang sudah diverifikasi Admin, memantau penggajian harian, mengatur jadwal shift, melihat laporan transaksi, karyawan, dan keuangan, statistik layanan, serta mengunduh laporan dalam format PDF. |

Selain fitur berdasarkan role, aplikasi juga menyediakan pencarian data pelanggan, pengelolaan status antrean, dan penyimpanan file pendukung seperti foto absensi serta bukti nota.

### Ekspor laporan PDF

Owner dapat menekan tombol **Unduh PDF** pada halaman Laporan Transaksi, Laporan Karyawan, dan Laporan Keuangan. Ekspor menggunakan dialog cetak browser; pilih **Save as PDF / Simpan sebagai PDF** untuk menyimpan laporan. Data yang dicetak mengikuti periode dan filter yang sedang diterapkan pada halaman.

## Teknologi yang digunakan

- **PHP 8.3** untuk sisi server.
- **HTML, CSS, dan JavaScript** untuk tampilan dan interaksi halaman.
- **PostgreSQL** sebagai database, dengan koneksi melalui PDO.
- **Neon** untuk layanan PostgreSQL dan Object Storage.
- **Composer** untuk mengelola library PHP, termasuk AWS SDK for PHP dan PHPMailer.
- **Apache** sebagai web server.
- **Docker** untuk menyiapkan aplikasi pada lingkungan deployment.

## Struktur database (PDM)

Database WASHUP menggunakan PostgreSQL dan terdiri dari **15 tabel**: 14 tabel dari skema utama (`sql/washup.sql`) dan satu tabel tambahan `penggajian_harian` dari migrasi (`sql/migrasi-penggajian.sql`). Diagram PDM di bawah juga mencerminkan kolom email pelanggan dan penanda email transaksi dari `sql/migrasi-email-pelanggan.sql`. Diagram ditulis menggunakan Mermaid agar relasi tabel dapat dibaca langsung di README tanpa file gambar terpisah.

```mermaid
erDiagram
    PELANGGAN ||..o{ KENDARAAN : memiliki
    ANTREAN o|..o{ KENDARAAN : terkait

    KENDARAAN ||..o{ TRANSAKSI : digunakan
    ANTREAN ||..o{ TRANSAKSI : menghasilkan
    KARYAWAN ||..o{ TRANSAKSI : mencatat

    TRANSAKSI ||..o{ DETAIL_TRANSAKSI : memiliki
    LAYANAN ||..o{ DETAIL_TRANSAKSI : dipilih

    ANTREAN ||--o{ ANTREAN_KARYAWAN : menugaskan
    KARYAWAN ||--o{ ANTREAN_KARYAWAN : menerima_tugas

    KARYAWAN ||..o{ JADWAL_SHIFT : dijadwalkan
    SHIFT o|..o{ JADWAL_SHIFT : digunakan

    KARYAWAN ||..o{ JADWAL_SHIFT_TERBIT : memiliki_jadwal_terbit
    SHIFT o|..o{ JADWAL_SHIFT_TERBIT : menjadi_shift_terbit

    KARYAWAN ||..o{ ABSENSI : melakukan
    SHIFT o|..o{ ABSENSI : menjadi_referensi

    ABSENSI ||..o| PENGGAJIAN_HARIAN : menjadi_dasar
    KARYAWAN ||..o{ PENGGAJIAN_HARIAN : menerima_gaji
    KARYAWAN o|..o{ PENGGAJIAN_HARIAN : mencatat_pembayaran

    KARYAWAN ||..o{ PENGELUARAN : mencatat

    KARYAWAN {
        int id_karyawan PK
        varchar(100) nama_karyawan
        varchar(20) no_telepon
        varchar(255) alamat
        varchar(20) role
        varchar(100) status_karyawan
        int gaji_harian
        varchar(100) username UK
        varchar(255) password
        varchar(20) status_akun
        boolean is_system_account
        timestamp deleted_at
    }

    PELANGGAN {
        int id_pelanggan PK
        varchar(100) nama_pelanggan
        varchar(20) no_telepon
        varchar(255) email
        timestamp deleted_at
    }

    ANTREAN {
        int id_antrean PK
        date tanggal_antrean UK
        int nomor_antrean UK
        time waktu_masuk
        varchar(20) status_antrean
        time waktu_mulai
        time waktu_selesai
        timestamp waktu_perubahan_terakhir
        timestamp deleted_at
    }

    KENDARAAN {
        int id_kendaraan PK
        int id_pelanggan FK
        int id_antrean FK "nullable"
        varchar(20) nomor_plat
        varchar(100) jenis_kendaraan
        varchar(100) merk_kendaraan
        varchar(100) tipe_kendaraan
        timestamp deleted_at
    }

    LAYANAN {
        int id_layanan PK
        varchar(100) nama_layanan
        varchar(100) jenis_kendaraan
        int harga
        varchar(255) deskripsi
        varchar(20) status_layanan
        timestamp deleted_at
    }

    TRANSAKSI {
        int id_transaksi PK
        varchar(30) no_transaksi UK
        int id_kendaraan FK
        int id_antrean FK
        int id_karyawan FK
        date tanggal_transaksi
        time waktu_transaksi
        int total_harga
        int diskon
        varchar(10) metode_pembayaran
        varchar(20) status_pembayaran
        int uang_diterima
        int kembalian
        timestamp email_selesai_at
        timestamp waktu_pembayaran
        timestamp deleted_at
    }

    DETAIL_TRANSAKSI {
        int id_detail_transaksi PK
        int id_transaksi FK
        int id_layanan FK
        int jumlah
        int harga_satuan
        int subtotal
        timestamp deleted_at
    }

    ANTREAN_KARYAWAN {
        int id_antrean PK, FK
        int id_karyawan PK, FK
    }

    SHIFT {
        int id_shift PK
        varchar(100) nama_shift
        time jam_mulai
        time jam_selesai
        varchar(20) status_shift
        timestamp deleted_at
    }

    JADWAL_SHIFT {
        int id_jadwal PK
        int id_karyawan FK, UK
        date tanggal UK
        int id_shift FK "nullable"
        timestamp deleted_at
    }

    JADWAL_SHIFT_TERBIT {
        int id_jadwal PK
        int id_karyawan FK, UK
        date tanggal UK
        int id_shift FK "nullable"
        timestamp deleted_at
    }

    JADWAL_TERBIT_MINGGU {
        date minggu_mulai PK
        timestamp waktu_terbit
    }

    ABSENSI {
        int id_absensi PK
        int id_karyawan FK, UK
        int id_shift FK "nullable"
        date tanggal_absensi UK
        time jam_masuk
        time jam_keluar
        varchar(100) status_absensi
        varchar(255) keterangan
        varchar(255) foto_masuk
        varchar(255) foto_keluar
        timestamp verifikasi_masuk
        timestamp verifikasi_keluar
        timestamp deleted_at
    }

    PENGGAJIAN_HARIAN {
        bigint id_penggajian PK
        int id_absensi FK, UK
        int id_karyawan FK, UK
        int dibayar_oleh FK "nullable"
        date tanggal_kerja UK
        int gaji_pokok
        int insentif_lembur
        int potongan
        int total_gaji
        varchar(30) status_pembayaran
        varchar(30) metode_pembayaran "nullable"
        timestamp waktu_dibayar "nullable"
        text catatan "nullable"
        timestamp created_at
        timestamp updated_at
    }

    PENGELUARAN {
        int id_pengeluaran PK
        int id_karyawan FK
        date tanggal_pengeluaran
        varchar(255) keterangan
        int jumlah
        int harga_satuan
        int nominal_pengeluaran
        varchar(255) bukti_nota
        timestamp deleted_at
    }
```

### Keterangan diagram

- **PK (Primary Key)** adalah kolom identitas utama pada tabel.
- **FK (Foreign Key)** adalah kolom yang merujuk ke primary key pada tabel lain.
- **UK (Unique Key)** menandai kolom yang menjadi bagian dari aturan unik. Pada unique index gabungan, tanda UK ditampilkan pada setiap kolom pembentuk pasangan; kombinasi nilainya yang harus unik, bukan masing-masing kolom secara terpisah. Beberapa unique index juga bersifat *partial*, yaitu hanya berlaku untuk data yang belum dihapus (`deleted_at IS NULL`).
- Keterangan **nullable** berarti kolom foreign key boleh bernilai `NULL`. Contohnya, kendaraan dapat belum terhubung ke antrean dan jadwal atau absensi dapat belum memiliki shift.
- Simbol `||` berarti tepat satu data. Simbol `o{` berarti nol atau banyak data. Simbol `o|` berarti nol atau satu data.
- Garis putus-putus menunjukkan relasi non-identifying, yaitu foreign key tidak menjadi bagian dari primary key tabel anak. Garis solid pada relasi `antrean_karyawan` menunjukkan foreign key juga menjadi bagian dari primary key gabungan.

### Ringkasan hubungan antartabel

| Relasi | Keterangan |
|---|---|
| `pelanggan` → `kendaraan` | Satu pelanggan dapat memiliki beberapa kendaraan. Setiap kendaraan terhubung ke satu pelanggan. |
| `antrean` → `kendaraan` | Satu antrean dapat dikaitkan dengan beberapa kendaraan. Kolom `kendaraan.id_antrean` bersifat opsional. |
| `kendaraan`, `antrean`, dan `karyawan` → `transaksi` | Setiap transaksi mencatat kendaraan, antrean, dan karyawan (kasir) yang membuat transaksi. |
| `transaksi` → `detail_transaksi` | Satu transaksi dapat memiliki beberapa rincian layanan. |
| `layanan` → `detail_transaksi` | Satu layanan dapat muncul pada banyak rincian transaksi. Tabel `detail_transaksi` menjadi penghubung transaksi dan layanan. |
| `antrean` dan `karyawan` → `antrean_karyawan` | Tabel penghubung untuk penugasan beberapa karyawan pada antrean dan sebaliknya. Primary key-nya merupakan gabungan `id_antrean` dan `id_karyawan`. |
| `karyawan` dan `shift` → `jadwal_shift` | Menyimpan jadwal kerja karyawan. `id_shift` boleh kosong untuk menandai hari libur. |
| `karyawan` dan `shift` → `jadwal_shift_terbit` | Menyimpan salinan jadwal yang telah diterbitkan untuk ditampilkan kepada Owner. |
| `karyawan` dan `shift` → `absensi` | Menyimpan catatan absensi karyawan beserta shift yang terkait, bila ada. |
| `absensi` → `penggajian_harian` | Satu absensi dapat memiliki nol atau satu catatan penggajian; setiap catatan penggajian wajib merujuk ke satu absensi. |
| `karyawan` → `penggajian_harian` melalui `id_karyawan` | Menunjukkan karyawan penerima gaji; satu karyawan dapat memiliki banyak catatan penggajian harian. |
| `karyawan` → `penggajian_harian` melalui `dibayar_oleh` | Menunjukkan karyawan yang mencatat pembayaran. Kolom ini boleh kosong sampai pembayaran dicatat. |
| `karyawan` → `pengeluaran` | Mencatat karyawan yang memasukkan data pengeluaran. |

Tabel `jadwal_terbit_minggu` ditampilkan tanpa garis relasi karena pada `sql/washup.sql` tabel tersebut hanya memiliki primary key `minggu_mulai` dan belum memiliki foreign key ke tabel lain. Diagram mengikuti constraint yang benar-benar didefinisikan pada file SQL, bukan menambahkan relasi berdasarkan perkiraan.

Aturan unik tambahan pada skema diterapkan sebagai berikut:

- `karyawan.username` untuk mencegah username duplikat pada akun yang belum dihapus.
- `antrean(tanggal_antrean, nomor_antrean)` untuk mencegah nomor antrean ganda pada tanggal yang sama.
- `transaksi.no_transaksi` untuk mencegah nomor transaksi aktif menjadi duplikat.
- `jadwal_shift(id_karyawan, tanggal)` dan `jadwal_shift_terbit(id_karyawan, tanggal)` agar satu karyawan hanya memiliki satu data jadwal per tanggal pada masing-masing tabel.
- `absensi(id_karyawan, tanggal_absensi)` agar satu karyawan hanya memiliki satu data absensi per hari.
- `penggajian_harian.id_absensi` agar satu absensi hanya memiliki satu catatan penggajian.
- `penggajian_harian(id_karyawan, tanggal_kerja)` agar satu karyawan hanya memiliki satu catatan penggajian pada tanggal kerja yang sama.

Unique index pada username, antrean, transaksi, jadwal shift, jadwal shift terbit, dan absensi menggunakan kondisi `WHERE deleted_at IS NULL`. Dua aturan unik pada `penggajian_harian` merupakan constraint `UNIQUE` biasa, tanpa kondisi soft delete. Tabel `antrean_karyawan` menggunakan primary key gabungan, sedangkan `jadwal_terbit_minggu` menggunakan `minggu_mulai` sebagai primary key.

Tabel `penggajian_harian` juga memiliki index untuk `tanggal_kerja`, `id_karyawan`, dan `status_pembayaran` agar pencarian laporan berdasarkan periode, karyawan, atau status pembayaran dapat dilakukan lebih efisien.

## Struktur folder

Berikut bagian utama dari source code WASHUP.

```text
PBL_Semester3/
├── api/
│   ├── payroll.php              # Endpoint rekap dan proses penggajian
│   ├── antrean.php              # Endpoint pengelolaan antrean
│   ├── transaksi.php            # Endpoint transaksi
│   ├── file.php                 # Endpoint file
│   └── sync.php                 # Sinkronisasi data aplikasi
├── assets/                      # Logo dan favicon aplikasi
├── config/
│   └── config.php               # Konfigurasi dasar dan pembacaan environment variable
├── css/                         # File stylesheet, termasuk tampilan payroll dan ekspor PDF Owner
├── includes/
│   ├── auth.php                 # Sesi login, role, dan pemeriksaan hak akses
│   ├── db.php                   # Koneksi PostgreSQL dan pemuatan konfigurasi
│   ├── files.php                # Upload file dan pembuatan URL file
│   ├── hydrate.php              # Mengambil data awal untuk ditampilkan pada halaman
│   ├── mailer.php               # Pengiriman email menggunakan PHPMailer
│   ├── payroll.php              # Perhitungan dan pengelolaan penggajian harian
│   └── security.php             # Header dan pengaturan keamanan aplikasi
├── js/                          # JavaScript aplikasi, termasuk penggajian dan ekspor PDF Owner
├── pages/
│   ├── admin/                   # Halaman Admin
│   ├── kasir/                   # Halaman Kasir
│   ├── petugas/                 # Halaman Petugas
│   └── owner/                   # Halaman Owner
├── sql/
│   ├── demo/                    # Data contoh
│   ├── migrasi-email-pelanggan.sql # Migrasi kolom email pelanggan dan penanda email transaksi
│   ├── migrasi-penggajian.sql   # Migrasi tabel penggajian harian
│   ├── seed.php                 # Membuat akun awal melalui terminal
│   └── washup.sql               # Struktur 14 tabel utama untuk instalasi baru
├── uploads/                     # Penyimpanan file saat menggunakan driver lokal
├── index.php                    # Halaman utama
├── import-demo.php              # Memuat data demo
├── 404.php                      # Halaman ketika halaman tidak ditemukan
├── login.php                    # Halaman login
├── logout.php                   # Proses logout
├── role.php                     # Pengalihan halaman berdasarkan role
├── .htaccess                    # Aturan akses dan rewrite Apache
├── robots.txt                   # Aturan crawling mesin pencari
├── sitemap.xml                  # Peta halaman situs
├── composer.json                # Daftar dependensi PHP
├── composer.lock                # Versi dependensi yang digunakan
├── Dockerfile                   # Konfigurasi image Docker
├── .dockerignore                # File yang dikecualikan dari build Docker
├── .gitignore                   # File lokal dan credential yang tidak di-commit
└── README.md
```

File `config/config.local.php` perlu dibuat sendiri untuk konfigurasi lokal. File tersebut tidak disimpan di repository karena dapat berisi informasi koneksi dan credential.

## Menjalankan di komputer lokal

Pengembangan lokal dapat dilakukan menggunakan Laragon atau lingkungan PHP lain yang menyediakan Apache.

### 1. Siapkan kebutuhan aplikasi

Pastikan perangkat sudah memiliki:

- PHP 8.3.
- Apache dengan modul `rewrite` dan `headers` aktif.
- Ekstensi PHP `pdo_pgsql`, `fileinfo`, dan `openssl`.
- Composer.
- Akses ke database PostgreSQL.

Jika menggunakan Laragon, letakkan folder project di dalam direktori `www`.

### 2. Pasang dependensi

Buka terminal pada folder utama project, yaitu folder yang berisi `composer.json`, lalu jalankan:

```bash
composer install
```

Composer akan memasang library yang dibutuhkan aplikasi ke folder `vendor/`. Folder ini tidak perlu diunggah ke repository karena dependensi dapat dipasang kembali dari `composer.lock`.

### 3. Atur koneksi database

Buat file baru bernama `config/config.local.php`. Isi file tersebut dengan konfigurasi database yang digunakan.

```php
<?php

return [
    'db_host' => 'HOST_DATABASE',
    'db_port' => '5432',
    'db_name' => 'NAMA_DATABASE',
    'db_user' => 'USERNAME_DATABASE',
    'db_pass' => 'PASSWORD_DATABASE',
    'db_sslmode' => 'require',
    'timezone' => 'Asia/Jakarta',
];
```

Ganti seluruh nilai contoh dengan informasi database milik project. Untuk database lokal, sesuaikan `db_host`, `db_name`, `db_user`, dan `db_pass` dengan konfigurasi PostgreSQL setempat. Untuk Neon, gunakan detail koneksi yang diberikan oleh Neon.

Aplikasi membaca konfigurasi utama dari `config/config.php`, kemudian menggabungkannya dengan `config/config.local.php` apabila file lokal tersedia. Jadi, pengaturan lokal tidak perlu ditulis langsung ke file utama.

### 4. Siapkan database

Untuk database PostgreSQL yang masih kosong:

1. Buat database atau branch baru.
2. Buka SQL Editor pada database tersebut.
3. Jalankan isi file `sql/washup.sql` untuk membuat 14 tabel utama.
4. Jalankan `sql/migrasi-email-pelanggan.sql` untuk memastikan constraint email pelanggan dan kolom penanda email transaksi tersedia. Migrasi ini menggunakan `IF NOT EXISTS` dan pemeriksaan constraint agar aman dijalankan ulang.
5. Jalankan `sql/migrasi-penggajian.sql` untuk membuat tabel `penggajian_harian` beserta constraint dan index-nya.
6. Pastikan konfigurasi aplikasi mengarah ke database yang sama.

Setelah ketiga file SQL tersebut diterapkan, skema database WASHUP memiliki 15 tabel.

**Catatan:** jangan menjalankan ulang seluruh `sql/washup.sql` pada database yang sudah digunakan dan berisi data. Untuk database yang sudah berjalan, periksa struktur aktual terlebih dahulu dan jalankan hanya migrasi yang memang belum diterapkan. Migrasi penggajian tidak perlu dijalankan ulang jika tabel `penggajian_harian` sudah tersedia dengan struktur yang sesuai.

### 5. Buat akun awal

Akun awal dapat dibuat melalui script `sql/seed.php`. Jalankan perintah berikut dari folder utama project:

```bash
php sql/seed.php
```

Script ini hanya dapat dijalankan melalui terminal (CLI). Akun yang belum ada akan dibuat untuk role Admin, Kasir, Petugas, dan Owner. Jika username aktif sudah tersedia, script akan melewatinya dan tidak mengatur ulang password akun tersebut.

Password awal ditentukan di dalam `sql/seed.php`. Setelah berhasil login, segera ubah password akun awal. Jangan membuka script seed melalui browser atau menyertakannya ke server produksi.

### 6. Atur penyimpanan file

WASHUP mendukung dua pilihan penyimpanan file:

- **Neon Object Storage (S3)** — pilihan untuk deployment. File disimpan di bucket, sedangkan database hanya menyimpan object key.
- **Penyimpanan lokal** — dapat digunakan saat pengembangan di komputer sendiri.

Untuk menggunakan penyimpanan lokal, tambahkan key berikut ke dalam array konfigurasi di `config/config.local.php`:

```php
'STORAGE_DRIVER' => 'local',
```

File yang disimpan secara lokal ditempatkan di folder `uploads/` dan diakses melalui endpoint aplikasi setelah pengguna login.

Jika menggunakan Neon Object Storage, tambahkan key berikut ke dalam array konfigurasi yang sama:

```php
'AWS_ENDPOINT_URL_S3' => 'ENDPOINT_NEON_STORAGE',
'AWS_REGION' => 'ap-southeast-1',
'AWS_ACCESS_KEY_ID' => 'ACCESS_KEY_ID',
'AWS_SECRET_ACCESS_KEY' => 'SECRET_ACCESS_KEY',
'NEON_STORAGE_BUCKET' => 'uploads',
```

Bucket yang digunakan harus tersedia di Neon dan credential-nya memiliki izin yang diperlukan untuk membaca serta mengunggah file. Aplikasi membuat URL sementara untuk menampilkan file dari bucket private; URL tersebut berlaku sekitar 30 menit. Karena itu, database menyimpan object key, bukan URL sementara.

### 7. Jalankan aplikasi

1. Jalankan Apache melalui Laragon.
2. Pastikan `vendor/` sudah terbentuk dan konfigurasi database sudah benar.
3. Buka alamat project melalui browser, misalnya `http://localhost/nama-folder-project/`.
4. Login menggunakan akun yang sudah tersedia.
5. Coba fitur sesuai role, seperti membuat transaksi, memperbarui antrean, melakukan absensi, dan melihat laporan.

## Konfigurasi email (opsional)

WASHUP menggunakan PHPMailer untuk mengirim email tertentu, seperti notifikasi kepada pelanggan. Pengiriman email membutuhkan akun SMTP.

Tambahkan key berikut ke dalam array pada `config/config.local.php`. Saat deployment, nilai yang sama dapat diatur melalui environment variable:

```php
'SMTP_HOST' => 'HOST_SMTP',
'SMTP_PORT' => '587',
'SMTP_USER' => 'USERNAME_SMTP',
'SMTP_PASS' => 'PASSWORD_SMTP',
'MAIL_FROM_EMAIL' => 'EMAIL_PENGIRIM',
'MAIL_FROM_NAME' => 'WASHUP',
```

Jika SMTP belum dikonfigurasi, fungsi pengiriman email akan dilewati oleh aplikasi.

## Menjalankan dengan Docker

Project menyediakan `Dockerfile` berbasis `php:8.3-apache`. Image memasang ekstensi `pdo_pgsql` dan `zip`, mengaktifkan modul Apache `rewrite` dan `headers`, kemudian memasang dependensi PHP dari `composer.lock`. Apache di dalam container berjalan pada port `80`.

Untuk membuat image secara lokal dari folder utama project:

```bash
docker build -t washup .
```

Untuk menjalankan image secara lokal dengan file environment:

```bash
docker run --rm -p 8080:80 --env-file .env washup
```

Pastikan file `.env` sudah berisi konfigurasi database dan layanan yang diperlukan. Perintah di atas membuat aplikasi dapat diuji melalui `http://localhost:8080`.

## Deployment ke VPS

Deployment produksi WASHUP menggunakan VPS, Docker, Nginx, dan domain **[https://washup-app.my.id](https://washup-app.my.id)**. Database tetap menggunakan Neon PostgreSQL dan file foto/bukti nota tetap disimpan di Neon Object Storage. Database dan storage tidak dijalankan di dalam container aplikasi.

### Arsitektur deployment

```text
Pengunjung
    |
    | HTTPS - washup-app.my.id
    v
Nginx pada VPS (port 80/443)
    |
    | Reverse proxy ke 127.0.0.1:8080
    v
Docker container WASHUP
PHP 8.3 + Apache (port 80 di dalam container)
    |
    +------> Neon PostgreSQL
    |
    +------> Neon Object Storage
```

### Persyaratan

- VPS dengan Ubuntu 22.04 LTS atau 24.04 LTS dan akses `root` atau pengguna dengan hak `sudo`.
- Domain `washup-app.my.id` yang dapat dikelola DNS-nya.
- Akses SSH ke VPS.
- Port TCP `22`, `80`, dan `443` diizinkan pada firewall VPS maupun firewall penyedia VPS.
- Kredensial Neon PostgreSQL dan Neon Object Storage.

### 1. Arahkan domain ke IP VPS

Pada pengelolaan DNS domain, buat atau sesuaikan record berikut:

| Type | Host / Name | Value |
|---|---|---|
| `A` | `@` | IP publik VPS |

Record `AAAA` hanya perlu digunakan apabila VPS memang dikonfigurasi untuk IPv6. Jika tidak menggunakan IPv6, hapus record `AAAA` yang mengarah ke server lain agar pengunjung tidak diarahkan ke alamat yang salah.

Setelah menyimpan DNS, periksa hasilnya dari komputer atau VPS:

```bash
dig +short A washup-app.my.id
```

Alamat yang muncul harus sama dengan IP publik VPS.

### 2. Masuk ke VPS dan perbarui paket

Hubungkan komputer ke VPS melalui SSH:

```bash
ssh USER_VPS@IP_PUBLIK_VPS
```

Ganti `USER_VPS` dan `IP_PUBLIK_VPS` sesuai akun dan informasi VPS. Setelah berhasil masuk, jalankan:

```bash
sudo apt update
sudo apt upgrade -y
sudo apt install -y ca-certificates curl git nginx ufw snapd
```

### 3. Install Docker Engine dan Docker Compose

Tambahkan repository resmi Docker untuk Ubuntu:

```bash
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg \
  -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
```

```bash
sudo tee /etc/apt/sources.list.d/docker.sources <<DOCKER_REPO
Types: deb
URIs: https://download.docker.com/linux/ubuntu
Suites: $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}")
Components: stable
Architectures: $(dpkg --print-architecture)
Signed-By: /etc/apt/keyrings/docker.asc
DOCKER_REPO
```

Install Docker Engine beserta plugin Compose:

```bash
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io \
  docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
```

Periksa instalasi:

```bash
sudo docker run hello-world
sudo docker compose version
```

### 4. Ambil source code dari GitHub

Buat direktori aplikasi dan clone repository:

```bash
sudo mkdir -p /opt/washup
sudo chown "$USER":"$USER" /opt/washup
git clone https://github.com/MamankSYQ/PBL_Semester3.git /opt/washup
cd /opt/washup
```

Pastikan branch yang digunakan adalah `main`:

```bash
git branch --show-current
```

Periksa file utama project, terutama `Dockerfile`, `composer.json`, dan `composer.lock`.

### 5. Siapkan environment variable

Buat file `.env` di direktori `/opt/washup`:

```bash
nano .env
```

Isi dengan konfigurasi berikut. Ganti seluruh nilai contoh dengan data koneksi dari Neon dan penyedia SMTP yang digunakan:

```env
# Neon PostgreSQL
DB_HOST=HOST_NEON
DB_PORT=5432
DB_NAME=NAMA_DATABASE
DB_USER=USERNAME_DATABASE
DB_PASSWORD='PASSWORD_DATABASE'
DB_SSLMODE=require

# Neon Object Storage
AWS_ENDPOINT_URL_S3=ENDPOINT_NEON_STORAGE
AWS_REGION=ap-southeast-1
AWS_ACCESS_KEY_ID=ACCESS_KEY_ID
AWS_SECRET_ACCESS_KEY='SECRET_ACCESS_KEY'
NEON_STORAGE_BUCKET=uploads

# SMTP (opsional)
SMTP_HOST=
SMTP_PORT=587
SMTP_USER=
SMTP_PASS=
MAIL_FROM_EMAIL=
MAIL_FROM_NAME=WASHUP
```

Keterangan:

- `DB_HOST` diisi hostname PostgreSQL dari halaman koneksi Neon, bukan URL JDBC lengkap.
- `DB_PASSWORD` diisi password database Neon. Nilai password dan secret key ditulis dengan tanda petik tunggal jika mengandung karakter khusus seperti `$`, `#`, atau spasi.
- `DB_SSLMODE=require` digunakan agar koneksi ke Neon menggunakan SSL.
- `AWS_ENDPOINT_URL_S3`, `AWS_REGION`, `AWS_ACCESS_KEY_ID`, dan `AWS_SECRET_ACCESS_KEY` diisi sesuai detail Neon Object Storage.
- `NEON_STORAGE_BUCKET` diisi dengan nama bucket yang sudah dibuat di Neon.
- Variabel SMTP boleh dikosongkan jika fitur email belum digunakan.

Batasi hak baca file agar kredensial tidak dapat dibaca oleh pengguna lain di server:

```bash
chmod 600 .env
```

File `.env` tidak boleh di-commit ke GitHub. File tersebut juga dikecualikan dari Docker build melalui `.dockerignore`.

### 6. Buat konfigurasi Docker Compose

Buat file `compose.yaml` di direktori utama project:

```bash
nano compose.yaml
```

Isi file:

```yaml
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: washup-app
    restart: unless-stopped
    env_file:
      - .env
    ports:
      - "127.0.0.1:8080:80"
    logging:
      driver: json-file
      options:
        max-size: "10m"
        max-file: "3"
```

Port aplikasi diikat ke `127.0.0.1:8080`, sehingga hanya dapat diakses dari VPS itu sendiri. Pengunjung tidak mengakses port ini secara langsung; Nginx yang menerima koneksi publik pada port `80` dan `443` lalu meneruskannya ke container.

### 7. Build dan jalankan container WASHUP

Pastikan berada di direktori project:

```bash
cd /opt/washup
```

Validasi file Compose dan build aplikasi:

```bash
sudo docker compose config --quiet
sudo docker compose up -d --build
```

Periksa status container dan log aplikasi:

```bash
sudo docker compose ps
sudo docker compose logs --tail=100 app
```

Tes apakah Apache di dalam container dapat dijangkau dari VPS:

```bash
curl -I http://127.0.0.1:8080
```

Lanjutkan ke konfigurasi Nginx setelah container berjalan dan memberikan respons HTTP.

### 8. Konfigurasi Nginx sebagai reverse proxy

Buat file konfigurasi website:

```bash
sudo nano /etc/nginx/sites-available/washup
```

Isi dengan konfigurasi berikut:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name washup-app.my.id;

    client_max_body_size 5m;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;

        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;

        proxy_read_timeout 90s;
    }
}
```

Header `X-Forwarded-Proto` perlu diteruskan karena aplikasi memakainya untuk mendeteksi koneksi HTTPS ketika TLS dihentikan di Nginx.

Aktifkan konfigurasi dan periksa sintaks Nginx:

```bash
sudo ln -s /etc/nginx/sites-available/washup /etc/nginx/sites-enabled/washup
sudo nginx -t
sudo systemctl reload nginx
```

Jika konfigurasi default Nginx masih aktif dan tidak digunakan oleh website lain di VPS, nonaktifkan konfigurasi tersebut:

```bash
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

### 9. Atur firewall

Izinkan SSH, HTTP, dan HTTPS sebelum mengaktifkan UFW agar koneksi SSH tidak terputus:

```bash
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw status
sudo ufw enable
```

Jika penyedia VPS memiliki firewall terpisah pada panel kontrol, izinkan port TCP `22`, `80`, dan `443` juga di sana. Jangan membuka port `8080` atau `5432` ke internet. Port `8080` hanya digunakan secara lokal oleh Nginx untuk meneruskan permintaan ke container.

### 10. Aktifkan HTTPS dengan Let's Encrypt

Pastikan DNS sudah mengarah ke VPS dan website dapat dijangkau melalui HTTP port `80`. Install Certbot melalui Snap:

```bash
sudo snap install core
sudo snap refresh core
sudo snap install --classic certbot
sudo ln -s /snap/bin/certbot /usr/local/bin/certbot
```

Minta Certbot memasang sertifikat sekaligus menyesuaikan konfigurasi Nginx:

```bash
sudo certbot --nginx -d washup-app.my.id
```

Ikuti instruksi pada terminal. Setelah selesai, buka [https://washup-app.my.id](https://washup-app.my.id) dan pastikan browser menampilkan koneksi aman.

Uji proses pembaruan sertifikat otomatis:

```bash
sudo certbot renew --dry-run
```

### 11. Pengujian setelah deployment

Setelah website dapat dibuka, lakukan pengujian pada aplikasi:

- Login dan logout untuk setiap role: Admin, Kasir, Petugas, dan Owner.
- Pastikan dashboard dan hak akses setiap role sesuai.
- Buat transaksi uji dan pastikan data tersimpan di Neon PostgreSQL.
- Periksa riwayat transaksi setelah halaman dimuat ulang.
- Uji absensi masuk dan keluar.
- Uji upload serta pembacaan foto absensi dan bukti nota dari Neon Object Storage.
- Periksa console browser dan log container untuk mengetahui error JavaScript atau PHP.

Perintah untuk memeriksa log:

```bash
sudo docker compose logs -f --tail=100 app
```

Tekan `Ctrl + C` untuk keluar dari tampilan log. Container akan tetap berjalan.

### 12. Cara memperbarui aplikasi di VPS

Setelah perubahan source code sudah di-commit dan di-push ke branch `main`, jalankan di VPS:

```bash
cd /opt/washup
git pull --ff-only origin main
sudo docker compose up -d --build
```

Periksa hasil pembaruan:

```bash
sudo docker compose ps
sudo docker compose logs --tail=100 app
```

Jika hanya nilai environment variable yang berubah, buat ulang container agar nilai baru diterapkan:

```bash
sudo docker compose up -d --force-recreate
```

Perubahan pada source code PHP umumnya cukup diterapkan dengan build ulang container. Nginx dan sertifikat SSL tidak perlu dikonfigurasi ulang setiap kali aplikasi diperbarui.

### Catatan untuk database dan file produksi

- Database produksi tetap menggunakan Neon PostgreSQL. Jangan menjalankan ulang seluruh `sql/washup.sql` pada database yang sudah berisi data.
- Jangan menjalankan `sql/seed.php` kecuali memang sedang menyiapkan akun awal pada instalasi baru dan sudah memahami dampaknya.
- Neon Object Storage tetap menyimpan file foto dan bukti nota. Pastikan bucket dan access key yang digunakan masih aktif.
- Jangan mengubah `STORAGE_DRIVER` menjadi `local` untuk deployment ini. File lokal berada di filesystem container dan tidak digunakan sebagai penyimpanan permanen.
- Jangan menghapus `.env`, bucket Neon, atau database saat memperbarui aplikasi.
- Jangan membuka port container `8080` ke publik. Akses eksternal harus melalui Nginx.

### Environment variable aplikasi

| Nama | Kegunaan |
|---|---|
| `DB_HOST` | Host PostgreSQL Neon |
| `DB_PORT` | Port PostgreSQL, biasanya `5432` |
| `DB_NAME` | Nama database |
| `DB_USER` | Username database |
| `DB_PASSWORD` | Password database |
| `DB_SSLMODE` | Mode SSL koneksi database; gunakan `require` untuk Neon |
| `AWS_ENDPOINT_URL_S3` | Endpoint Neon Object Storage |
| `AWS_REGION` | Region Object Storage |
| `AWS_ACCESS_KEY_ID` | Access key Object Storage |
| `AWS_SECRET_ACCESS_KEY` | Secret key Object Storage |
| `NEON_STORAGE_BUCKET` | Nama bucket, misalnya `uploads` |
| `SMTP_HOST` | Host SMTP (opsional) |
| `SMTP_PORT` | Port SMTP (opsional) |
| `SMTP_USER` | Username SMTP (opsional) |
| `SMTP_PASS` | Password SMTP (opsional) |
| `MAIL_FROM_EMAIL` | Alamat email pengirim (opsional) |
| `MAIL_FROM_NAME` | Nama pengirim email (opsional) |

Jangan menuliskan password database, access key, secret key, atau password SMTP ke Dockerfile maupun source code. Simpan semua nilai rahasia di file `.env` pada VPS.

### Dokumentasi deployment

- [Docker Engine di Ubuntu](https://docs.docker.com/engine/install/ubuntu/)
- [Docker Compose](https://docs.docker.com/compose/)
- [Nginx Documentation](https://nginx.org/en/docs/)
- [Certbot untuk Nginx](https://certbot.eff.org/instructions?os=snap&ws=nginx)
- [Neon Documentation](https://neon.com/docs)

## Alur kerja singkat aplikasi

1. Pengguna login dan sistem memeriksa role serta hak aksesnya.
2. Halaman mengambil data awal melalui proses di `includes/hydrate.php`.
3. Interaksi dan perubahan data dari browser dikelola oleh file JavaScript di folder `js/`.
4. Perubahan data dikirim ke endpoint di folder `api/`, kemudian diproses dan disimpan ke PostgreSQL.
5. File foto atau dokumen diunggah melalui `includes/files.php`. Database menyimpan object key agar file dapat dimuat kembali saat diperlukan.

Pemeriksaan login, role, dan token untuk permintaan yang mengubah data dilakukan di sisi server. Penghapusan beberapa jenis data menggunakan mekanisme soft delete, sehingga record tidak langsung dihapus secara fisik dari database.