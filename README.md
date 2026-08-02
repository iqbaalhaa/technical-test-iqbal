# Sistem Informasi Persetujuan Dokumen

Aplikasi pengelolaan pengajuan permohonan dokumen kelayakan pada instansi pemerintah, mulai dari pengajuan oleh pemohon, verifikasi dan penilaian oleh penilai, hingga keputusan akhir berupa **Disetujui**, **Revisi**, atau **Ditolak**.

Backend berupa REST API Laravel 12 di atas PostgreSQL, dan antarmukanya aplikasi Vue 3 terpisah yang berkomunikasi lewat token.

---

## Daftar Isi

- [Tiga Peran Pengguna](#tiga-peran-pengguna)
- [Instalasi](#instalasi)
- [Menjalankan dengan Docker](#menjalankan-dengan-docker)
- [Teknologi](#teknologi)
- [Struktur Repositori](#struktur-repositori)
- [Performa dan Data Uji](#performa-dan-data-uji)
- [Pengujian](#pengujian)
- [Antarmuka API](#antarmuka-api)

---

## Tiga Peran Pengguna

Spesifikasi menyebutkan dua peran, yaitu **Pemohon Dokumen** dan **Penilai Dokumen**. Aplikasi ini menambahkan satu peran ketiga, **Administrator**, dan alasannya perlu dijelaskan lebih dulu karena menyangkut pembagian kewenangan.

Spesifikasi yang sama mewajibkan adanya fitur **master data**, tetapi tidak satu pun dari dua peran yang disebutkan diberi hak untuk mengelolanya. Ada tiga kemungkinan penyelesaian, dan dua di antaranya bermasalah:

1. **Memberikan hak kelola data pengguna kepada Pemohon.** Jelas berbahaya. Pemohon adalah pihak eksternal instansi.
2. **Menempelkannya pada Penilai.** Cara ini membuat peran tersebut melampaui daftar hak aksesnya sendiri, sekaligus mencampur kewenangan penilaian teknis dengan kewenangan administrasi sistem. Pada instansi pemerintah, keduanya lazimnya dipegang unit yang berbeda.
3. **Menambahkan peran Administrator.** Pilihan ini menjaga prinsip *least privilege*: setiap peran hanya memegang kewenangan yang benar-benar dibutuhkan.

Opsi ketiga yang dipilih. Penambahan ini **tidak mengurangi satu pun hak akses yang diminta spesifikasi**; kedua peran asli tetap utuh persis seperti yang tertulis.

### Pemohon Dokumen

| Hak Akses |
| --- |
| Login dan registrasi |
| Dashboard pemohon |
| Membuat permohonan dokumen |
| Mengunggah dokumen pada form permohonan |
| Mengubah permohonan selama masih berstatus draf |
| Mengirim permohonan untuk dinilai |
| Melihat status dan riwayat penilaian permohonan |
| Melihat riwayat revisi permohonan |

### Penilai Dokumen

| Hak Akses |
| --- |
| Login |
| Dashboard penilai |
| Melihat seluruh permohonan yang diajukan |
| Mengambil permohonan untuk dinilai |
| Memberikan catatan pada permohonan yang dinilai |
| Menyetujui permohonan |
| Meminta revisi permohonan kepada pemohon |
| Menolak permohonan |
| Melihat histori seluruh penilaian |

### Administrator

| Hak Akses |
| --- |
| Login |
| Mengelola data pengguna |
| Mengelola master data jenis dokumen |
| Melihat ringkasan seluruh sistem |
| Melepas kunci permohonan yang tertahan pada penilai tidak aktif |

**Registrasi publik hanya menerbitkan akun Pemohon.** Pemohon adalah pihak eksternal yang mendaftar sendiri, sedangkan Penilai dan Administrator adalah pihak internal instansi yang akunnya diterbitkan Administrator melalui menu master data. Kolom `role` yang dikirim dari sisi klien saat registrasi selalu diabaikan, sehingga formulir pendaftaran tidak dapat dijadikan jalan pintas memperoleh kewenangan internal. Perilaku ini diverifikasi oleh pengujian otomatis.

---

## Instalasi

Panduan ini dimulai dari nol: menggandakan repositori sampai berhasil masuk ke aplikasi lewat peramban. Seluruh langkah di bawah sudah diuji ulang dari hasil clone yang benar-benar bersih.

Bila lebih suka tidak memasang apa pun di komputer sendiri, lompat ke [Menjalankan dengan Docker](#menjalankan-dengan-docker); seluruh prasyarat di bawah tidak diperlukan.

### Prasyarat

| Kebutuhan | Versi minimum | Catatan |
| --- | --- | --- |
| PHP | 8.2 | Ekstensi wajib: `pdo_pgsql`, `mbstring`, `openssl`, `zip`, `gd`, `bcmath` |
| Composer | 2.x | |
| PostgreSQL | 14+ | Diuji pada PostgreSQL 18 |
| Node.js | 22.18+ atau 24.12+ | |
| pnpm | 10.x | Boleh diganti npm dengan menyesuaikan perintahnya |

Periksa ekstensi PHP yang aktif dengan `php -m`.

### 1. Menggandakan Repositori

```bash
git clone https://github.com/iqbaalhaa/technical-test-iqbal.git
cd technical-test-iqbal
```

Repositori yang sama tersedia pula di GitLab dengan isi yang identik, silakan pilih salah satu:

```bash
git clone https://gitlab.com/iqbalhaanafi/technical-test-iqbal.git
```

Isinya dua direktori utama: `backend/` untuk REST API dan `frontend/` untuk antarmuka. Keduanya dijalankan terpisah pada dua terminal.

### 2. Menyiapkan Backend

Masuk ke direktori backend lalu pasang dependensinya:

```bash
cd backend
composer install
```

Salin berkas konfigurasi lalu buat kunci aplikasi:

```bash
cp .env.example .env
php artisan key:generate
```

Buat basis data kosong pada PostgreSQL:

```sql
CREATE DATABASE technical_test_iqbal;
```

Buka berkas `.env`, lalu sesuaikan bagian basis data dengan kredensial PostgreSQL Anda:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=technical_test_iqbal
DB_USERNAME=postgres
DB_PASSWORD=
```

Jalankan migrasi beserta data awalnya. Perintah ini membuat seluruh tabel, menanam peran dan hak akses, tiga akun bawaan, serta daftar jenis dokumen:

```bash
php artisan migrate --seed
```

Nyalakan server:

```bash
php artisan serve
```

Biarkan terminal ini terbuka. API kini melayani pada `http://localhost:8000`, dan membukanya di peramban akan menampilkan penanda singkat bahwa layanannya berjalan.

### 3. Menyiapkan Frontend

**Buka terminal baru**, jangan tutup terminal backend. Dari direktori akar proyek:

```bash
cd frontend
pnpm install
cp .env.example .env
pnpm dev
```

Antarmuka kini melayani pada `http://localhost:5173`. Berkas `.env` hanya memuat alamat API; bila tidak dibuat, aplikasi memakai `http://localhost:8000/api` sebagai nilai bawaan.

### 4. Masuk ke Aplikasi

Buka `http://localhost:5173` di peramban. Halaman masuk akan tampil.

Seeder menyiapkan satu akun untuk tiap peran. **Seluruhnya memakai kata sandi `password123`.**

| Peran | Surel | Kata Sandi |
| --- | --- | --- |
| Administrator | `admin@gmail.com` | `password123` |
| Penilai Dokumen | `penilai@gmail.com` | `password123` |
| Pemohon Dokumen | `pemohon@gmail.com` | `password123` |

Tampilan menyesuaikan peran akun yang dipakai: menu, tombol aksi, dan isi dashboard berbeda untuk ketiganya. Untuk mencoba alur lengkap, masuk sebagai pemohon dan buat permohonan, lalu masuk sebagai penilai pada peramban lain atau jendela penyamaran untuk mengambil dan menilainya.

Selain itu, akun pemohon baru dapat dibuat sendiri lewat tautan **Daftar sebagai pemohon** pada halaman masuk.

### Menjalankan Antrean

Pemberitahuan dan ekspor Excel diproses melalui antrean, sehingga perlu satu proses pekerja pada terminal ketiga:

```bash
cd backend
php artisan queue:work
```

Tanpa proses ini aplikasi tetap berjalan normal, hanya saja pemberitahuan menumpuk di tabel `jobs` dan tidak pernah sampai ke penerimanya.

---

## Menjalankan dengan Docker

Cara ini menggantikan seluruh bagian Instalasi di atas. Tidak perlu memasang PHP, Composer, PostgreSQL, maupun Node pada mesin sendiri; yang dibutuhkan hanya Docker beserta plugin Compose.

```bash
git clone https://github.com/iqbaalhaa/technical-test-iqbal.git
cd technical-test-iqbal
```

Bangkitkan kunci enkripsi aplikasi satu kali. Kunci ini dipakai bersama oleh kontainer aplikasi dan pekerja antrean, sehingga harus ditentukan dari luar, bukan dibangkitkan sendiri-sendiri di dalam masing-masing kontainer:

```bash
cp .env.example .env
echo "APP_KEY=base64:$(openssl rand -base64 32)" >> .env
```

Pada Windows tanpa `openssl`, kuncinya dapat diambil dari backend dengan `cd backend && php artisan key:generate --show`, lalu disalin ke berkas `.env` di direktori akar. Bila baris ini kosong, `docker compose` berhenti dan menyebutkan cara mengisinya.

Setelah itu jalankan seluruh layanan:

```bash
docker compose up --build
```

Pembangunan pertama memakan beberapa menit karena ekstensi PHP dikompilasi dan dependensi diunduh. Setelah seluruh kontainer siap:

| Alamat | Isi |
| --- | --- |
| `http://localhost:5173` | Antarmuka Vue |
| `http://localhost:8000` | REST API Laravel |
| `localhost:5433` | PostgreSQL, bila ingin diperiksa langsung |

Migrasi dan data awal dijalankan sendiri oleh kontainer saat dinyalakan, sehingga akun bawaan pada tabel di atas langsung dapat dipakai. Untuk menghentikan seluruh layanan beserta datanya:

```bash
docker compose down -v
```

### Susunan Layanan

| Layanan | Citra | Tugas |
| --- | --- | --- |
| `db` | `postgres:18-alpine` | Basis data, disimpan pada volume `db-data` |
| `redis` | `redis:7-alpine` | Cache dan antrean |
| `app` | dibangun dari `backend/` | PHP-FPM, menjalankan migrasi dan seeder saat dinyalakan |
| `queue` | dibangun dari `backend/` | Pekerja antrean untuk pemberitahuan dan ekspor Excel |
| `web` | `nginx:1.27-alpine` | Meneruskan permintaan HTTP ke PHP-FPM |
| `frontend` | dibangun dari `frontend/` | Menyajikan hasil kompilasi Vue |

Beberapa keputusan yang perlu dijelaskan:

**Cache dan antrean memakai Redis, bukan basis data.** Pada penjalanan biasa keduanya memakai driver `database` supaya proyek dapat langsung dicoba tanpa memasang Redis lebih dulu. Di dalam Docker, Redis sudah tersedia sebagai layanan, sehingga tidak ada alasan membebani PostgreSQL dengan pekerjaan yang bukan bagiannya.

**Hanya kontainer `app` yang menjalankan migrasi.** Kontainer `app` dan `queue` berasal dari citra yang sama, dan tugasnya dibedakan lewat `CONTAINER_ROLE`. Bila keduanya bermigrasi bersamaan, keduanya berebut tabel yang sama dan salah satunya pasti gagal. Pekerja antrean menunggu sampai tabel terakhir terbentuk, baru mulai bekerja.

**Kontainer Nginx tidak memuat salinan kode.** Backend ini tidak melayani berkas statis satu pun: antarmuka berada di kontainer lain, dan dokumen permohonan selalu melewati controller yang memeriksa hak akses. Karena itu seluruh permintaan diteruskan langsung ke PHP-FPM, dan tidak ada dua salinan kode yang harus dijaga tetap sama.

**Alamat API ditanamkan saat citra dibangun.** Vite menuliskan nilai `VITE_API_BASE_URL` ke dalam berkas hasil kompilasi, bukan membacanya saat dijalankan. Nilainya menunjuk `http://localhost:8000` karena peramban berjalan di mesin penguji, bukan di dalam jaringan Docker.

> **Catatan.** Berkas Docker pada bagian ini disusun dan diperiksa secara statis, tetapi belum pernah dijalankan karena Docker tidak terpasang pada mesin tempat proyek ini dikerjakan. Struktur `docker-compose.yml` sudah divalidasi sebagai YAML beserta penggabungan jangkarnya, dan akhiran baris skrip kontainer dikunci ke LF lewat `.gitattributes` supaya tidak rusak saat digandakan di Windows. Cara instalasi tanpa Docker sudah diuji langsung dari clone bersih.

---

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Bahasa | PHP 8.2+ |
| Framework Backend | Laravel 12 |
| Basis Data | PostgreSQL 18 |
| Autentikasi | Laravel Sanctum (token) |
| Hak Akses | Spatie Laravel Permission |
| Frontend | Vue 3 + TypeScript + Vite |
| Antarmuka | Tailwind CSS |
| Grafik | Chart.js |
| Ekspor | Maatwebsite Excel, Laravel DomPDF |
| Antarmuka Data | REST API |

---

## Struktur Repositori

```
technical-test-iqbal/
├── .github/workflows/  Pemeriksaan otomatis pada setiap dorongan dan pull request
├── docker-compose.yml  Susunan enam layanan untuk menjalankan sistem sekaligus
├── backend/          Laravel 12, penyedia REST API
│   ├── Dockerfile          Citra PHP-FPM beserta ekstensi yang dibutuhkan
│   ├── docker/             Titik masuk kontainer, konfigurasi PHP dan Nginx
│   └── app/
│       ├── Enums/            Status permohonan, peran, keputusan penilaian
│       ├── Http/
│       │   ├── Controllers/  Tipis, hanya menerima request dan mengembalikan response
│       │   ├── Middleware/   Pembatas akses berdasarkan peran
│       │   ├── Requests/     Seluruh aturan validasi
│       │   └── Resources/    Bentuk keluaran JSON
│       ├── Models/           Model Eloquent beserta relasinya
│       ├── Policies/         Aturan otorisasi per aksi
│       └── Services/         Logika bisnis, termasuk transisi status permohonan
└── frontend/         Vue 3, antarmuka pengguna
    ├── Dockerfile          Kompilasi Vite lalu disajikan Nginx sebagai berkas statis
    ├── docker/             Konfigurasi Nginx untuk perutean sisi peramban
    └── src/
        ├── components/       Komponen kecil yang dipakai ulang
        │   └── charts/       Pembungkus Chart.js beserta padanan tabelnya
        ├── layouts/          Kerangka tampilan: sidebar dan bilah atas
        ├── router/           Definisi rute beserta penjaganya
        ├── services/         Satu-satunya lapisan yang memanggil API
        ├── stores/           Status aplikasi dengan Pinia
        ├── types/            Tipe data yang sejalan dengan balasan API
        ├── utils/            Pemformatan tanggal, angka, dan unduhan berkas
        └── views/            Halaman per rute, dikelompokkan per modul
```

Pemisahan ini disengaja: **controller tidak memuat logika bisnis, model tidak memuat aturan otorisasi.** Seluruh perubahan status permohonan hanya boleh melewati satu service terpusat, sehingga pencatatan riwayat dan pengiriman notifikasi tidak mungkin terlewat pada salah satu jalur.

**Pemberitahuan baru diserahkan ke antrean setelah transaksi paling luar tersimpan.** Notifikasi `ApplicationStatusChanged` memakai kontrak `ShouldQueueAfterCommit`, bukan `ShouldQueue` biasa. Tanpa itu, keputusan penilaian yang dibatalkan di tengah jalan tetap menitipkan pesan ke Redis, sebab antrean tidak ikut dibatalkan oleh rollback basis data, dan pemohon menerima kabar atas persetujuan yang tidak pernah tersimpan. Perilaku ini dijaga `NotificationAfterCommitTest`.

### Bahasa Rupa

Antarmuka disusun di atas sekumpulan token yang dituliskan sekali pada `src/assets/main.css`, lalu dipakai seluruh komponen. Warna, ukuran huruf, bayangan, dan cincin fokus tidak ditulis ulang per halaman.

| Aspek | Ketentuan |
| --- | --- |
| Warna utama | Hijau `#2E7D32` sebagai identitas kelembagaan, bukan warna dominan antarmuka |
| Permukaan | Putih di atas latar netral `#F8FAF8`; kedalaman disampaikan lewat bayangan tipis, bukan garis tebal |
| Tipografi | Enam tingkatan tetap, dari judul 32px sampai keterangan 12px |
| Spasi | Kelipatan 4 dengan tingkatan 8, 12, 16, 24, 32, 48 |
| Ikon | Seluruhnya dari Lucide; 20px pada sidebar, 16 sampai 18px pada tombol, 24px pada kartu statistik |
| Angka | Lebar digit tetap pada tabel dan kartu, sehingga kolom tidak bergeser saat nilainya berubah |

Warna status dipakai konsisten di lencana, grafik, dan lini masa: abu-abu untuk draf, kuning menunggu, biru sedang dinilai, jingga perlu revisi, hijau disetujui, merah ditolak. Setiap lencana membawa ikon dan tulisan, sehingga maknanya tidak bergantung pada warna saja.

**Pembagian peran warnanya disengaja, bukan tema bawaan.** Hijau tua kelembagaan memegang **struktur**: sidebar tampil sebagai satu bilah hijau pekat yang memberi halaman kerangka dan menegaskan identitas lingkungan hidup. Permukaan **konten** tetap netral, yaitu kartu putih di atas kanvas bernada hijau sangat tipis, supaya isi halamanlah yang dibaca lebih dulu, bukan warnanya. Warna **semantik** hanya muncul di tempat yang benar-benar bermakna: status permohonan, peringatan, dan penolakan.

Konsekuensinya, di seluruh aplikasi hanya ada **satu hijau**. Emerald bawaan Tailwind yang sebelumnya dipakai untuk status "disetujui" diganti dengan token `brand`, sehingga persetujuan, tombol utama, dan sidebar berbicara dalam warna yang sama. Seluruh nilainya diambil dari token `--color-brand-*`; tidak ada satu pun nilai heksadesimal hijau baru yang ditulis di dalam komponen.

### Susunan Antarmuka

Aplikasi memakai kerangka **sidebar tetap** di kiri dan **bilah atas** yang menempel saat digulir. Sidebar memuat navigasi yang dikelompokkan per urusan (Utama, Permohonan, Penilaian, Master Data), sehingga menu tidak menumpuk dalam satu baris ketika bertambah banyak. Pada layar sempit sidebar ditarik keluar lewat tombol menu.

Isi menunya **disusun dari hak akses yang dikirim server**, bukan dari nama peran. Kelompok yang seluruh isinya tidak terlihat ikut disembunyikan, sehingga tiap peran hanya melihat menu yang benar-benar dapat dibukanya. Aturan yang sama berlaku pada tombol aksi di setiap halaman: keduanya membaca `abilities` yang dihitung `ApplicationPolicy`, sehingga tidak ada aturan otorisasi yang ditulis ulang di sisi klien.

Komponen dasar dikumpulkan pada `src/components/ui/`: tombol, tombol ikon bertooltip, lencana status, kartu statistik, panel data, paginasi, kerangka pemuatan, dan keadaan kosong. Halaman menyusun tampilannya dari komponen tersebut, sehingga tabel di modul mana pun memiliki tinggi baris, gaya kepala lengket, dan perilaku sorot yang sama.

Tiga hal yang dijaga di setiap halaman: **pemuatan memakai kerangka**, bukan pemutar, agar tinggi halaman tidak melompat saat data datang; **keadaan kosong selalu dirancang** dengan ikon, penjelasan, dan satu tindakan lanjutan; serta **setiap tindakan merusak** memerlukan konfirmasi yang menyebutkan akibatnya.

### Isi Dashboard per Peran

Ketiga peran melihat susunan yang berbeda, bukan grafik yang sama diulang:

| Peran | Isi utama |
| --- | --- |
| Pemohon | Berkas yang menunggu tindakannya ditaruh paling atas, disusul tren dan sebaran status permohonannya sendiri |
| Penilai | Berkas di mejanya, rekapitulasi keputusan, penilaian terakhir, dan antrean terbaru |
| Administrator | Volume sistem, sebaran jenis dokumen, penilai paling aktif, dan sebaran pengguna per peran |

Penanda kecenderungan pada kartu utama membandingkan **rentang hari yang sama panjangnya**: tanggal 1 sampai hari ini terhadap tanggal 1 sampai tanggal yang sama bulan lalu. Membandingkan bulan berjalan yang baru beberapa hari dengan bulan lalu yang utuh akan selalu terlihat menurun tajam, dan itu menyesatkan. Penandanya disembunyikan bila periode pembandingnya kosong.

---

## Performa dan Data Uji

Soal menetapkan jumlah data 10.000 permohonan, 1.000 pemohon, dan 1.000 penilai. Seeder terpisah disediakan untuk menanamnya:

```bash
php artisan db:seed --class=PerformanceDatasetSeeder
```

Seeder ini sengaja **tidak** ikut dipanggil `db:seed` biasa agar penyiapan awal tetap cepat. Sebagian data dilekatkan pada akun bawaan, sehingga masuk sebagai `pemohon@gmail.com` atau `penilai@gmail.com` langsung memperlihatkan halaman yang berisi. Waktu tanamnya sekitar **21 detik**, menghasilkan:

| Tabel | Baris |
| --- | --- |
| `users` | 2.003 |
| `applications` | 10.000 |
| `application_documents` | 22.959 |
| `application_logs` | 32.683 |
| `application_reviews` | 6.463 |

Seluruh baris ditulis dengan penyisipan massal bertahap. Membuat 10.000 model Eloquent satu per satu berarti 10.000 perjalanan ke basis data; cara ini cukup beberapa puluh perintah `INSERT`. Kata sandi juga di-hash sekali lalu dipakai ulang. Meng-hash 2.000 kata sandi dengan bcrypt justru menghabiskan waktu terlama dari seluruh proses.

### Indeks yang Ditambahkan

Dipilih berdasarkan pengukuran, bukan dugaan. Angka di bawah diambil pada 10.000 permohonan.

| Perbaikan | Sebelum | Sesudah |
| --- | --- | --- |
| Pencarian nomor permohonan (`ILIKE '%kata%'`) | 10,4 ms, pemindaian seluruh tabel | **0,15 ms**, penelusuran indeks trigram |
| Antrean penilai | biaya rencana 606 | **biaya rencana 27**, indeks parsial 48 kB |

Indeks trigram memerlukan ekstensi `pg_trgm`. Bila pengguna basis data tidak berwenang mengaktifkannya, migrasi **tetap berhasil**: indeksnya dilewati dan aplikasi berjalan normal, hanya pencariannya lebih lambat pada data yang sangat besar.

### Penomoran Halaman

Daftar permohonan dan histori penilaian menerima parameter `mode=cursor`:

| | Halaman 1 | Halaman 200 | Halaman 660 |
| --- | --- | --- | --- |
| `OFFSET` (bawaan) | 0,78 ms | 0,95 ms | 3,53 ms |
| Keyset (`mode=cursor`) | 0,71 ms | 0,97 ms | **0,83 ms** |

Pada halaman 660, `OFFSET` membuat PostgreSQL membaca 9.915 baris hanya untuk mengembalikan 15, dan bebannya tumbuh sebanding kedalaman halaman. Keyset menyaring berdasarkan kunci baris terakhir sehingga waktunya tetap. Mode bawaan tetap `OFFSET` karena antarmuka membutuhkan nomor halaman dan jumlah total.

### Waktu Respons API

Diukur pada 10.000 permohonan, server pengembangan bawaan PHP.

| Endpoint | Waktu |
| --- | --- |
| `GET /up` (dasar kerangka) | 54 ms |
| Daftar permohonan, 15 baris | 255 ms |
| Daftar permohonan, 100 baris | 565 ms |
| Daftar halaman 300 | 249 ms |
| Pencarian nomor permohonan | 191 ms |
| Dashboard | 143 sampai 148 ms |
| Detail permohonan | 197 ms |

Dua catatan penting tentang angka-angka ini:

**Xdebug melipatgandakan seluruh pengukuran sekitar enam kali.** Pada mesin pengembangan dengan Xdebug aktif, daftar 100 baris terukur 2.405 ms; dengan Xdebug dimatikan dan OPcache aktif, angkanya 565 ms. Bila Anda mengukur sendiri, pastikan memeriksa `php -m | grep xdebug` lebih dahulu.

**Otorisasi per baris dipanggil langsung ke policy, bukan lewat `$user->can()`.** Daftar memeriksa empat kewenangan untuk setiap barisnya. Pengukuran 400 pemeriksaan menunjukkan jalur `Gate` memakan 101 ms sedangkan pemanggilan policy langsung hanya 5 ms, sebab `Gate` membangun ulang policy dan menelusuri kait `before`/`after` pada setiap pemanggilan. Aturannya tetap hanya ditulis di satu tempat; yang dilewati hanyalah lapisan penyelesaiannya.

Sekitar 150 ms dari setiap angka di atas adalah biaya tetap server pengembangan bawaan PHP yang melayani satu permintaan pada satu waktu. Di belakang PHP-FPM dengan OPcache, biaya itu jauh lebih kecil.

---

## Pengujian

Pengujian berjalan pada basis data PostgreSQL terpisah agar data pengembangan tidak ikut terhapus. Buat sekali saja:

```sql
CREATE DATABASE technical_test_iqbal_testing;
```

Lalu jalankan dari direktori `backend`:

```bash
php artisan test
```

Pemeriksaan gaya penulisan kode:

```bash
./vendor/bin/pint --test
```

Seluruhnya berjumlah **153 pengujian dengan 524 assertion**, terbagi menjadi:

| Jenis | Jumlah | Cakupan |
| --- | --- | --- |
| Feature | 127 | Alur dari permintaan HTTP sampai balasan JSON, termasuk pembatasan akses tiap peran |
| Unit | 26 | Enum peran, hak akses, mesin status, dan pemetaan keputusan penilai |

Beberapa pengujian menjaga hal yang tidak terlihat dari keluarannya:

- **Jumlah kueri dibatasi.** `ApplicationListQueryCountTest` menghitung kueri yang dijalankan, lalu memastikan angkanya tidak bertambah ketika jumlah barisnya bertambah. Ini yang menahan masalah N+1 kembali muncul diam-diam.
- **Perebutan berkas diuji langsung.** `test_only_one_of_two_simultaneous_claims_succeeds` menjalankan dua pengambilan berbarengan dan memastikan hanya satu yang berhasil.
- **Mesin status diuji sebagai tabel, bukan jalur.** `ApplicationStatusTest` memeriksa seluruh pasangan status, memastikan tidak ada status yang berpindah ke dirinya sendiri, dan menelusuri grafnya untuk membuktikan setiap status benar-benar dapat dicapai dari draf.

### Pemeriksaan Otomatis

Berkas `.github/workflows/ci.yml` menjalankan pemeriksaan pada setiap dorongan dan pull request ke `main` maupun `development`. Dua pekerjaan berjalan berdampingan karena backend dan frontend tidak saling bergantung saat diperiksa:

| Pekerjaan | Langkah |
| --- | --- |
| Backend | Pasang PHP 8.2 beserta ekstensinya, nyalakan layanan PostgreSQL 18, `pint --test`, lalu `php artisan test` |
| Frontend | Pasang Node 22 dan pnpm, `pnpm install --frozen-lockfile`, lalu `pnpm build` |

`pint --test` sengaja dipakai alih-alih `pint`, agar CI menolak kode yang belum dirapikan alih-alih diam-diam merapikannya sendiri. Pada frontend, skrip `build` sudah menjalankan `vue-tsc` bersamaan dengan kompilasi Vite, sehingga galat TypeScript ikut menggagalkan pemeriksaan.

---

## Antarmuka API

Seluruh endpoint diawali `/api`. Endpoint yang memerlukan token memakai header `Authorization: Bearer <token>`.

| Metode | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| `POST` | `/auth/register` | Publik | Mendaftarkan pemohon baru, mengembalikan token |
| `POST` | `/auth/login` | Publik | Memeriksa kredensial, mengembalikan token |
| `GET` | `/auth/me` | Token | Data pengguna aktif beserta peran dan hak aksesnya |
| `POST` | `/auth/logout` | Token | Mencabut token yang sedang dipakai |
| `GET` | `/references/document-types` | Token | Jenis dokumen aktif, untuk mengisi formulir permohonan |
| `GET` | `/references/upload-rules` | Token | Batas ukuran, jumlah, dan format berkas yang diterima |
| `GET` | `/dashboard` | Token | Ringkasan dashboard; bentuknya menyesuaikan peran pengguna |
| `GET` | `/navigation/counters` | Token | Angka penanda menu samping; hanya memuat menu yang relevan bagi perannya |
| `GET` | `/notifications` | Token | Kotak masuk pemberitahuan; filter `unread`, memuat `meta.unread_total` |
| `POST` | `/notifications/{id}/read` | Token | Menandai satu pemberitahuan telah dibaca |
| `POST` | `/notifications/read-all` | Token | Menandai seluruh pemberitahuan telah dibaca |
| `GET` | `/applications` | Token | Daftar permohonan; pemohon melihat miliknya, penilai melihat seluruhnya. Filter `status`, `document_type_id`, `q`, `from`, `to`, `queue`; `mode=cursor` untuk keyset |
| `POST` | `/applications` | Pemohon | Membuat permohonan baru berstatus draf |
| `GET` | `/applications/{id}` | Pemilik / Penilai | Detail permohonan beserta dokumennya |
| `PUT` | `/applications/{id}` | Pemilik | Mengubah permohonan, hanya saat draf atau perlu revisi |
| `DELETE` | `/applications/{id}` | Pemilik | Menghapus draf yang belum pernah dikirim |
| `POST` | `/applications/{id}/submit` | Pemilik | Mengirim permohonan untuk dinilai |
| `POST` | `/applications/{id}/documents` | Pemilik | Mengunggah dokumen pendukung |
| `DELETE` | `/applications/{id}/documents/{doc}` | Pemilik | Menghapus dokumen |
| `GET` | `/applications/{id}/documents/{doc}/download` | Pemilik / Penilai | Mengunduh dokumen dari disk privat |
| `POST` | `/applications/{id}/claim` | Penilai | Mengambil permohonan dari antrean dan menguncinya |
| `POST` | `/applications/{id}/release` | Pemegang berkas | Melepas permohonan kembali ke antrean |
| `POST` | `/applications/{id}/force-release` | Admin | Membebaskan berkas yang tertahan pada penilai tidak aktif |
| `POST` | `/applications/{id}/notes` | Pemegang berkas | Menambah catatan penilaian tanpa mengubah status |
| `POST` | `/applications/{id}/decision` | Pemegang berkas | Menyetujui, meminta revisi, atau menolak |
| `GET` | `/applications/{id}/timeline` | Pemilik / Penilai | Lini masa seluruh perubahan permohonan |
| `GET` | `/applications/{id}/reviews` | Pemilik / Penilai | Catatan dan keputusan penilaian |
| `GET` | `/applications/{id}/revisions` | Pemilik / Penilai | Dokumen dan catatan dikelompokkan per revisi |
| `GET` | `/reviews/history` | Penilai / Admin | Histori seluruh penilaian; filter `decision`, `reviewer_id`, `from`, `to`, `q` |
| `POST` | `/exports` | Token | Meminta ekspor daftar permohonan ke Excel; dijawab `202` |
| `GET` | `/exports` | Token | Daftar permintaan ekspor milik sendiri |
| `GET` | `/exports/{id}` | Pemilik | Kemajuan pembuatan berkas |
| `GET` | `/exports/{id}/download` | Pemilik | Mengunduh berkas Excel setelah selesai |
| `GET` | `/applications/{id}/pdf` | Pemilik / Penilai | Mencetak rincian permohonan ke PDF |
| `GET` | `/master/document-types` | Admin | Daftar jenis dokumen, mendukung `q`, `is_active`, `per_page` |
| `POST` | `/master/document-types` | Admin | Menambah jenis dokumen |
| `PUT` | `/master/document-types/{id}` | Admin | Mengubah jenis dokumen |
| `DELETE` | `/master/document-types/{id}` | Admin | Menghapus jenis dokumen |
| `GET` | `/master/users` | Admin | Daftar pengguna, mendukung `role`, `q`, `per_page` |
| `POST` | `/master/users` | Admin | Menerbitkan akun baru beserta perannya |
| `PUT` | `/master/users/{id}` | Admin | Mengubah data dan peran pengguna |
| `DELETE` | `/master/users/{id}` | Admin | Menghapus akun pengguna |

Kolom **Akses** bernilai Admin berarti dibatasi hak akses `users.manage` atau `document-types.manage`, bukan nama peran. Kewenangan dapat dipindahkan antar peran tanpa menyentuh berkas rute. Pembatasan pada endpoint permohonan ditentukan `ApplicationPolicy`, sebab aturannya bergantung pada kepemilikan berkas dan status permohonan, bukan sekadar peran pengguna.

### Aturan Unggahan Dokumen

Dapat disetel melalui `.env`:

| Setelan | Bawaan | Keterangan |
| --- | --- | --- |
| `DOCUMENT_MAX_SIZE_KB` | `5120` | Ukuran maksimum satu berkas |
| `DOCUMENT_MAX_PER_REVISION` | `10` | Jumlah berkas maksimum per revisi |
| `DOCUMENT_DISK` | `local` | Disk penyimpanan, bersifat privat |

Jenis berkas yang diterima: `pdf`, `doc`, `docx`, `jpg`, `jpeg`, `png`.

Dokumen disimpan pada disk privat dan tidak dapat diakses lewat URL publik. Pengunduhan hanya dilayani endpoint yang lebih dahulu memeriksa hak akses. Berkas juga dinilai dari isinya, bukan dari namanya, sehingga mengganti ekstensi pada nama tidak dapat dipakai menyelundupkan jenis berkas yang tidak diizinkan.

### Keputusan Penilaian

Endpoint `/applications/{id}/decision` menerima tiga nilai pada kolom `decision`:

| Nilai | Status berikutnya | Catatan |
| --- | --- | --- |
| `approved` | `approved` | Opsional |
| `revision_requested` | `revision_requested` | **Wajib**. Pemohon perlu tahu apa yang harus diperbaiki |
| `rejected` | `rejected` | **Wajib**. Penolakan harus disertai alasan tertulis |

Ketiganya memiliki hak akses terpisah (`reviews.approve`, `reviews.request-revision`, `reviews.reject`), sehingga kewenangan menyetujui dapat dipisahkan dari kewenangan menolak bila kelak dibutuhkan.
