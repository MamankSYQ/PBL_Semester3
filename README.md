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
| **Owner** | Melihat dashboard, mengatur jadwal shift, memantau laporan karyawan dan keuangan, melihat laporan transaksi, serta statistik layanan. |

Selain fitur berdasarkan role, aplikasi juga menyediakan pencarian data pelanggan, pengelolaan status antrean, dan penyimpanan file pendukung seperti foto absensi serta bukti nota.

## Teknologi yang digunakan

- **PHP 8.3** untuk sisi server.
- **HTML, CSS, dan JavaScript** untuk tampilan dan interaksi halaman.
- **PostgreSQL** sebagai database, dengan koneksi melalui PDO.
- **Neon** untuk layanan PostgreSQL dan Object Storage.
- **Composer** untuk mengelola library PHP, termasuk AWS SDK for PHP dan PHPMailer.
- **Apache** sebagai web server.
- **Docker** untuk menyiapkan aplikasi pada lingkungan deployment.

## Struktur database (PDM)

Database WASHUP menggunakan PostgreSQL dan terdiri dari **14 tabel**. Diagram berikut ditulis langsung menggunakan Mermaid di file README ini. GitHub akan merender kode Mermaid menjadi diagram tabel dan garis relasi saat README dibuka, sehingga tidak membutuhkan gambar PNG, SVG, atau file diagram terpisah.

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
| `karyawan` → `pengeluaran` | Mencatat karyawan yang memasukkan data pengeluaran. |

Tabel `jadwal_terbit_minggu` ditampilkan tanpa garis relasi karena pada `sql/washup.sql` tabel tersebut hanya memiliki primary key `minggu_mulai` dan belum memiliki foreign key ke tabel lain. Diagram mengikuti constraint yang benar-benar didefinisikan pada file SQL, bukan menambahkan relasi berdasarkan perkiraan.

Beberapa unique index tambahan yang diterapkan pada skema adalah:

- `karyawan.username` untuk username aktif.
- `antrean(tanggal_antrean, nomor_antrean)` untuk mencegah nomor antrean ganda pada tanggal yang sama.
- `transaksi.no_transaksi` untuk nomor transaksi aktif.
- `jadwal_shift(id_karyawan, tanggal)` dan `jadwal_shift_terbit(id_karyawan, tanggal)` agar satu karyawan hanya memiliki satu data jadwal per tanggal pada masing-masing tabel.
- `absensi(id_karyawan, tanggal_absensi)` agar satu karyawan hanya memiliki satu data absensi per hari.

Semua unique index tersebut menggunakan kondisi `WHERE deleted_at IS NULL`, kecuali primary key gabungan pada `antrean_karyawan` dan primary key `minggu_mulai` pada `jadwal_terbit_minggu`.

## Struktur folder

Berikut bagian utama dari source code WASHUP.

```text
PBL_Semester3/
├── api/                         # Endpoint untuk antrean, transaksi, file, dan sinkronisasi
├── assets/                      # Logo dan favicon aplikasi
├── config/
│   └── config.php               # Konfigurasi dasar dan pembacaan environment variable
├── css/                         # File stylesheet untuk setiap bagian aplikasi
├── includes/
│   ├── auth.php                 # Sesi login, role, dan pemeriksaan hak akses
│   ├── db.php                   # Koneksi PostgreSQL dan pemuatan konfigurasi
│   ├── files.php                # Upload file dan pembuatan URL file
│   ├── hydrate.php              # Mengambil data awal untuk ditampilkan pada halaman
│   ├── mailer.php               # Pengiriman email menggunakan PHPMailer
│   └── security.php             # Header dan pengaturan keamanan aplikasi
├── js/
│   ├── app.js                   # Inisialisasi dan interaksi aplikasi
│   ├── components.js            # Komponen antarmuka
│   └── store.js                 # Pengelolaan data pada sisi browser dan sinkronisasi
├── pages/
│   ├── admin/                   # Halaman Admin
│   ├── kasir/                   # Halaman Kasir
│   ├── petugas/                 # Halaman Petugas
│   └── owner/                   # Halaman Owner
├── sql/
│   ├── demo/                    # Data contoh
│   ├── migrasi-email-pelanggan.sql # Migrasi untuk perubahan data email pelanggan
│   ├── seed.php                 # Membuat akun awal melalui terminal
│   └── washup.sql               # Struktur database untuk instalasi baru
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
3. Jalankan isi file `sql/washup.sql`.
4. Pastikan konfigurasi aplikasi mengarah ke database yang sama.

File `sql/washup.sql` berisi struktur tabel utama seperti karyawan, pelanggan, kendaraan, antrean, layanan, transaksi, shift, absensi, dan pengeluaran.

**Catatan:** jangan menjalankan ulang seluruh `sql/washup.sql` pada database yang sudah digunakan dan berisi data. Untuk database yang sudah berjalan, periksa kebutuhan perubahan skema terlebih dahulu dan gunakan migrasi yang sesuai.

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

Project sudah menyediakan `Dockerfile` berbasis `php:8.3-apache`. Saat image dibuat, Docker memasang ekstensi `pdo_pgsql` dan `zip`, mengaktifkan modul Apache `rewrite` dan `headers`, lalu memasang dependensi Composer.

Untuk membuat image dari folder utama project, jalankan:

```bash
docker build -t washup .
```

Untuk menjalankan container secara lokal, variabel konfigurasi database dan layanan lain perlu diberikan ke container. Image menggunakan Apache pada port 80.

### Deployment ke Render

WASHUP dapat dijalankan sebagai **Web Service** dengan lingkungan Docker. Secara umum, langkahnya:

1. Push source code ke repository GitHub.
2. Buat Web Service baru di Render dan hubungkan repository tersebut.
3. Pilih lingkungan Docker dan arahkan Dockerfile Path ke `./Dockerfile` jika Dockerfile berada di root repository.
4. Masukkan environment variable yang dibutuhkan.
5. Jalankan deployment, lalu periksa log build dan log aplikasi.

Environment variable yang dibaca aplikasi:

| Nama | Kegunaan |
|---|---|
| `DB_HOST` | Host PostgreSQL |
| `DB_PORT` | Port PostgreSQL, biasanya `5432` |
| `DB_NAME` | Nama database |
| `DB_USER` | Username database |
| `DB_PASSWORD` | Password database |
| `DB_SSLMODE` | Mode SSL koneksi database, gunakan `require` untuk Neon |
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

Nilai database dibaca melalui `config/config.php`, sedangkan konfigurasi Object Storage juga dapat dibaca langsung dari environment variable. Jangan menuliskan password atau access key di Dockerfile maupun di source code.

Dockerfile saat ini menggunakan Apache dari image `php:8.3-apache` dan mengekspos port 80. Pastikan pengaturan port pada layanan hosting sesuai dengan port yang digunakan container.

## Alur kerja singkat aplikasi

1. Pengguna login dan sistem memeriksa role serta hak aksesnya.
2. Halaman mengambil data awal melalui proses di `includes/hydrate.php`.
3. Interaksi dan perubahan data dari browser dikelola oleh file JavaScript di folder `js/`.
4. Perubahan data dikirim ke endpoint di folder `api/`, kemudian diproses dan disimpan ke PostgreSQL.
5. File foto atau dokumen diunggah melalui `includes/files.php`. Database menyimpan object key agar file dapat dimuat kembali saat diperlukan.

Pemeriksaan login, role, dan token untuk permintaan yang mengubah data dilakukan di sisi server. Penghapusan beberapa jenis data menggunakan mekanisme soft delete, sehingga record tidak langsung dihapus secara fisik dari database.