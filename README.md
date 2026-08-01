# Sistem Informasi Persetujuan Dokumen

Aplikasi pengelolaan pengajuan permohonan dokumen kelayakan pada instansi pemerintah, mulai dari pengajuan oleh pemohon, verifikasi dan penilaian oleh penilai, hingga keputusan akhir berupa **Disetujui**, **Revisi**, atau **Ditolak**.

Dibangun sebagai technical test untuk posisi Full Stack Programmer.

---

## Daftar Isi

- [Teknologi](#teknologi)
- [Struktur Repositori](#struktur-repositori)
- [Peran Pengguna](#peran-pengguna)
- [Alur Status Permohonan](#alur-status-permohonan)
- [Keputusan Desain](#keputusan-desain)
- [Prasyarat](#prasyarat)
- [Cara Menjalankan](#cara-menjalankan)
- [Performa dan Data Uji](#performa-dan-data-uji)
- [Pengujian](#pengujian)
- [Antarmuka API](#antarmuka-api)
- [Konvensi Git](#konvensi-git)
- [Status Pengerjaan](#status-pengerjaan)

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

## Struktur Repositori

```
technical-test-iqbal/
├── backend/          Laravel 12 — REST API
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
└── frontend/         Vue 3 — antarmuka pengguna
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

Ikon memakai paket `@lucide/vue`. Nama `lucide-vue-next` sudah ditandai usang oleh pemeliharanya dan dialihkan ke paket tersebut; keduanya menyediakan ikon dan antarmuka yang sama.

### Susunan Antarmuka

Aplikasi memakai kerangka **sidebar tetap** di kiri dan **bilah atas** yang menempel saat digulir. Sidebar memuat navigasi yang dikelompokkan per urusan — Utama, Permohonan, Penilaian, Master Data — sehingga menu tidak menumpuk dalam satu baris ketika bertambah banyak. Pada layar sempit sidebar ditarik keluar lewat tombol menu.

Isi menunya **disusun dari hak akses yang dikirim server**, bukan dari nama peran. Kelompok yang seluruh isinya tidak terlihat ikut disembunyikan, sehingga tiap peran hanya melihat menu yang benar-benar dapat dibukanya. Aturan yang sama berlaku pada tombol aksi di setiap halaman: keduanya membaca `abilities` yang dihitung `ApplicationPolicy`, sehingga tidak ada aturan otorisasi yang ditulis ulang di sisi klien.

Bilah atas memuat breadcrumb, judul halaman, aksi utamanya, **lonceng pemberitahuan** dengan penanda jumlah yang belum dibaca, dan tombol keluar.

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

Pemisahan ini disengaja: **controller tidak memuat logika bisnis, model tidak memuat aturan otorisasi.** Seluruh perubahan status permohonan hanya boleh melewati satu service terpusat, sehingga pencatatan riwayat dan pengiriman notifikasi tidak mungkin terlewat pada salah satu jalur.

## Peran Pengguna

Aplikasi ini memiliki **tiga peran**: dua sesuai spesifikasi, ditambah satu peran administrator.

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

### Administrator — peran tambahan di luar spesifikasi

| Hak Akses |
| --- |
| Login |
| Mengelola data pengguna |
| Mengelola master data jenis dokumen |
| Melihat ringkasan seluruh sistem |
| Melepas kunci permohonan yang tertahan pada penilai tidak aktif |

**Mengapa peran ini ditambahkan.** Spesifikasi mewajibkan adanya fitur *Master data (Data Project, User, DLL)*, tetapi tidak satu pun dari dua peran yang disebutkan diberi hak untuk mengelolanya. Ada tiga kemungkinan penyelesaian, dan dua di antaranya bermasalah:

1. **Memberikan hak kelola data pengguna kepada Pemohon** — jelas berbahaya. Pemohon adalah pihak eksternal instansi.
2. **Menempelkannya pada Penilai** — membuat peran tersebut melampaui daftar hak aksesnya sendiri, sekaligus mencampur kewenangan penilaian teknis dengan kewenangan administrasi sistem. Pada instansi pemerintah, keduanya lazimnya dipegang unit yang berbeda.
3. **Menambahkan peran administrator** — menjaga prinsip *least privilege*: setiap peran hanya memegang kewenangan yang benar-benar dibutuhkan.

Opsi ketiga yang dipilih. Penambahan ini tidak mengurangi satu pun hak akses yang diminta spesifikasi; kedua peran asli tetap utuh persis seperti yang tertulis.

**Registrasi publik hanya menerbitkan akun Pemohon.** Pemohon adalah pihak eksternal yang mendaftar sendiri, sedangkan Penilai dan Administrator adalah pihak internal instansi yang akunnya diterbitkan Administrator melalui menu master data. Kolom `role` yang dikirim dari sisi klien pada saat registrasi selalu diabaikan, sehingga formulir pendaftaran tidak dapat dijadikan jalan pintas memperoleh kewenangan internal. Perilaku ini diverifikasi oleh pengujian otomatis.

## Alur Status Permohonan

```
                                     ┌─────────────► approved ── pengesahan ──► dokumen terbit
                                     │              (final)
draft ──► submitted ──► under_review ─┼─────────────► rejected
  ▲       (antrean)     (dikunci      │              (final)
  │                      satu penilai)│
  │                                   └─────────────► revision_requested
  │                                                            │
  └──────────── pemohon perbaiki lalu kirim ulang ─────────────┘
```

| Status | Arti |
| --- | --- |
| `draft` | Masih disusun pemohon, boleh diubah dan dihapus |
| `submitted` | Berada di antrean bersama, belum dipegang penilai mana pun |
| `under_review` | Sudah diambil seorang penilai dan terkunci bagi penilai lain |
| `revision_requested` | Dikembalikan ke pemohon untuk diperbaiki, nomor revisi bertambah |
| `approved` | Disetujui, dokumen diterbitkan — status final |
| `rejected` | Ditolak — status final, pemohon perlu membuat pengajuan baru |

## Keputusan Desain

**Transisi status dipusatkan pada satu service.** Tidak ada satu pun controller yang mengubah kolom status secara langsung. Konsekuensinya, setiap perubahan status dijamin selalu tercatat pada log audit dan selalu memicu notifikasi — tanpa bergantung pada kedisiplinan pemanggilnya.

**Permohonan diambil dan dikunci, bukan ditugaskan.** Seluruh penilai melihat antrean yang sama, tetapi begitu seorang penilai mengambil sebuah permohonan, permohonan itu terkunci bagi penilai lain. Pengambilan dilakukan di dalam transaksi dengan pembaruan bersyarat pada level SQL, sehingga dua penilai yang menekan tombol pada saat bersamaan tidak akan sama-sama merasa memegang berkas yang sama.

**Permohonan yang direvisi kembali ke penilai yang sama.** Penilai tersebutlah yang menulis catatan revisinya dan paling memahami konteksnya. Melemparnya kembali ke antrean umum berarti penilai lain harus membaca ulang seluruh berkas dari awal.

**Dokumen disimpan pada disk privat.** Berkas permohonan tidak dapat diakses melalui URL publik. Pengunduhan hanya dilayani lewat endpoint yang lebih dahulu memeriksa hak akses pengguna. Nama berkas di server dibuat acak, sedangkan nama asli hanya dicatat di basis data, sehingga nama kiriman pengguna tidak pernah ikut menentukan lokasi penyimpanan.

**Aturan unggahan hanya ditulis di satu tempat.** Frontend memeriksa format dan ukuran berkas sebelum mengirimnya agar pengguna tidak perlu menunggu unggahan besar hanya untuk ditolak. Aturannya diambil dari endpoint `/references/upload-rules`, bukan disalin ke sisi klien, sehingga keduanya mustahil berbeda. Pemeriksaan di server tetap menjadi penentu.

**Berkas dinilai dari isinya, bukan dari namanya.** Aturan validasi memeriksa jenis berkas yang sesungguhnya, sehingga mengganti ekstensi pada nama tidak dapat dipakai untuk menyelundupkan jenis berkas yang tidak diizinkan. Sebagai pelengkap, nama tampilan berkas diselaraskan dengan jenis isinya agar dokumen tidak pernah terunduh memakai ekstensi yang menyesatkan.

**Pemberitahuan hanya dikirim kepada pihak yang perlu bertindak.** Keputusan penilaian ditujukan kepada pemohon, sedangkan perbaikan yang dikirim ulang ditujukan kepada penilai yang menangani berkas itu saja — bukan disiarkan ke seluruh penilai. Pengiriman pertama ke antrean bersama sengaja tidak menghasilkan pemberitahuan, sebab berkasnya sudah terlihat pada antrean. Pelaku perubahan tidak pernah diberi tahu atas tindakannya sendiri. Pengiriman dilakukan setelah transaksi basis data berhasil disimpan, agar tidak ada pesan yang terlanjur terkirim untuk perubahan yang ternyata dibatalkan.

**Ekspor daftar dikerjakan di latar belakang, cetak satu berkas tidak.** Daftar permohonan dapat mencapai puluhan ribu baris, sehingga pembuatannya dititipkan ke antrean dan permintaannya cukup dijawab dengan tanda terima; pemintanya menanyakan kemajuannya belakangan. Sebaliknya, mencetak rincian satu permohonan ke PDF hanya menyentuh satu baris sehingga langsung dikirim sebagai balasan. Pembacaan barisnya memakai `FromQuery`, bukan memuat seluruh data ke memori lebih dahulu.

**Penyaringan daftar permohonan hidup di satu tempat.** Endpoint daftar dan proses ekspor sama-sama memakai `ApplicationQuery`. Kalau aturan penyaringan dan batas keterlihatan ditulis dua kali, cepat atau lambat berkas ekspor akan memuat baris yang tidak boleh dilihat pemintanya. Ada pengujian yang memastikan ekspor milik pemohon hanya memuat permohonannya sendiri.

**Data yang sudah dirujuk tidak dihapus, melainkan dinonaktifkan.** Jenis dokumen yang pernah dipakai permohonan, dan pengguna yang masih memiliki permohonan, ditolak penghapusannya beserta penjelasan mengapa — bukan dibiarkan gagal dengan galat batasan basis data. Riwayat permohonan adalah dokumen resmi yang harus tetap dapat ditelusuri.

**Log audit bersifat hanya-tambah.** Baris pada tabel log tidak pernah diperbarui maupun dihapus. Tabel inilah yang tumbuh paling cepat, sehingga desain indeksnya diperhatikan sejak awal.

**Riwayat dibaca dengan jumlah kueri tetap.** Pengelompokan dokumen dan catatan per revisi dikerjakan di memori setelah dua kueri, bukan dengan mengueri ulang untuk tiap revisi. Ada pengujian yang menghitung jumlah kueri pada permohonan dengan tujuh revisi untuk memastikan angkanya tidak ikut bertambah.

**Grafik memakai satu warna, bukan satu warna per kategori.** Tugas warna pada grafik dashboard adalah menyampaikan besaran, bukan identitas — pembeda antar status sudah dipikul label yang selalu terlihat pada sumbu. Dengan satu warna, tidak ada pasangan warna yang bisa tertukar bagi pembaca dengan buta warna, dan pembacaannya tidak bergantung pada kemampuan membedakan enam rona sekaligus. Setiap grafik juga menyediakan padanan berupa tabel yang dapat dibuka, sehingga angkanya tetap terbaca tanpa melihat grafiknya. Sebaran status yang bernama panjang memakai batang mendatar agar labelnya utuh tanpa perlu dimiringkan.

**Ringkasan dashboard dihitung di basis data, lalu disimpan sementara.** Seluruh angka diperoleh lewat kueri agregasi, bukan dengan menarik baris lalu menjumlahkannya di PHP — inilah yang menjaga halaman pertama tetap ringan pada data ratusan ribu baris. Hasilnya kemudian di-cache selama lima menit.

**Cache disegarkan dengan menaikkan nomor versi.** Ringkasan disimpan per pengguna, sehingga jumlah kuncinya sebanyak pengguna aktif, dan driver cache berbasis basis data tidak mendukung penandaan kelompok. Alih-alih menghapus kunci satu per satu, kunci disusun sebagai `dashboard:v{versi}:{peran}:{id}` dan penyegaran cukup menaikkan nomor versinya; entri lama tidak pernah dibaca lagi dan gugur sendiri. Penyegaran itu dipicu dari **titik pencatatan audit** — satu-satunya jalur yang pasti dilewati setiap perubahan permohonan — sehingga tidak ada perubahan yang bisa meninggalkan ringkasan dalam keadaan usang.

**Driver antrean dan cache memakai basis data.** Dipilih agar proyek dapat langsung dijalankan tanpa memasang Redis terlebih dahulu. Konfigurasi Docker yang disertakan menyediakan Redis, dan pemindahannya cukup dengan mengubah dua baris pada `.env`.

## Prasyarat

| Kebutuhan | Versi minimum | Catatan |
| --- | --- | --- |
| PHP | 8.2 | Ekstensi wajib: `pdo_pgsql`, `mbstring`, `openssl`, `zip`, `gd`, `bcmath` |
| Composer | 2.x | |
| PostgreSQL | 14+ | Diuji pada PostgreSQL 18 |
| Node.js | 22.18+ atau 24.12+ | |
| pnpm | 10.x | Boleh diganti npm dengan menyesuaikan perintahnya |

Periksa ekstensi PHP yang aktif dengan `php -m`.

## Cara Menjalankan

### 1. Backend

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

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` pada berkas `.env` dengan kredensial PostgreSQL Anda, lalu jalankan migrasi beserta data awalnya:

```bash
php artisan migrate --seed
```

Jalankan server pengembangan:

```bash
php artisan serve
```

API tersedia pada `http://localhost:8000`.

### Menjalankan Antrean

Pemberitahuan diproses melalui antrean, sehingga perlu satu proses pekerja pada terminal terpisah:

```bash
php artisan queue:work
```

Tanpa proses ini aplikasi tetap berjalan normal, hanya saja pemberitahuan menumpuk di tabel `jobs` dan tidak pernah sampai ke penerimanya.

### Akun Bawaan

Seeder menyiapkan satu akun untuk tiap peran. Seluruhnya memakai kata sandi `password123`.

| Peran | Surel |
| --- | --- |
| Administrator | `admin@persetujuan-dokumen.test` |
| Penilai Dokumen | `penilai@persetujuan-dokumen.test` |
| Pemohon Dokumen | `pemohon@persetujuan-dokumen.test` |

### 2. Frontend

Pada terminal terpisah:

```bash
cd frontend
pnpm install
cp .env.example .env
pnpm dev
```

Antarmuka tersedia pada `http://localhost:5173`. Berkas `.env` hanya memuat alamat API; bila tidak dibuat, aplikasi memakai `http://localhost:8000/api` sebagai nilai bawaan.

Masuklah memakai salah satu akun bawaan di atas. Tampilan akan menyesuaikan peran akun yang dipakai.

## Performa dan Data Uji

Soal menetapkan jumlah data 10.000 permohonan, 1.000 pemohon, dan 1.000 penilai. Seeder terpisah disediakan untuk menanamnya:

```bash
php artisan db:seed --class=PerformanceDatasetSeeder
```

Seeder ini sengaja **tidak** ikut dipanggil `db:seed` biasa agar penyiapan awal tetap cepat. Sebagian data dilekatkan pada akun bawaan, sehingga masuk sebagai `pemohon@` atau `penilai@` langsung memperlihatkan halaman yang berisi. Waktu tanamnya sekitar **21 detik**, menghasilkan:

| Tabel | Baris |
| --- | --- |
| `users` | 2.003 |
| `applications` | 10.000 |
| `application_documents` | 22.959 |
| `application_logs` | 32.683 |
| `application_reviews` | 6.463 |

Seluruh baris ditulis dengan penyisipan massal bertahap. Membuat 10.000 model Eloquent satu per satu berarti 10.000 perjalanan ke basis data; cara ini cukup beberapa puluh perintah `INSERT`. Kata sandi juga di-hash sekali lalu dipakai ulang — meng-hash 2.000 kata sandi dengan bcrypt justru menghabiskan waktu terlama dari seluruh proses.

### Indeks yang Ditambahkan

Dipilih berdasarkan pengukuran, bukan dugaan. Angka di bawah diambil pada 10.000 permohonan.

| Perbaikan | Sebelum | Sesudah |
| --- | --- | --- |
| Pencarian nomor permohonan (`ILIKE '%…%'`) | 10,4 ms — pemindaian seluruh tabel | **0,15 ms** — penelusuran indeks trigram |
| Antrean penilai | biaya rencana 606 | **biaya rencana 27** — indeks parsial 48 kB |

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
| Dashboard | 143–148 ms |
| Detail permohonan | 197 ms |

Dua catatan penting tentang angka-angka ini:

**Xdebug melipatgandakan seluruh pengukuran sekitar enam kali.** Pada mesin pengembangan dengan Xdebug aktif, daftar 100 baris terukur 2.405 ms; dengan Xdebug dimatikan dan OPcache aktif, angkanya 565 ms. Bila Anda mengukur sendiri, pastikan memeriksa `php -m | grep xdebug` lebih dahulu.

**Otorisasi per baris dipanggil langsung ke policy, bukan lewat `$user->can()`.** Daftar memeriksa empat kewenangan untuk setiap barisnya. Pengukuran 400 pemeriksaan menunjukkan jalur `Gate` memakan 101 ms sedangkan pemanggilan policy langsung hanya 5 ms, sebab `Gate` membangun ulang policy dan menelusuri kait `before`/`after` pada setiap pemanggilan. Aturannya tetap hanya ditulis di satu tempat; yang dilewati hanyalah lapisan penyelesaiannya.

Sekitar 150 ms dari setiap angka di atas adalah biaya tetap server pengembangan bawaan PHP yang melayani satu permintaan pada satu waktu. Di belakang PHP-FPM dengan OPcache, biaya itu jauh lebih kecil.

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

### Keputusan Penilaian

Endpoint `/applications/{id}/decision` menerima tiga nilai pada kolom `decision`:

| Nilai | Status berikutnya | Catatan |
| --- | --- | --- |
| `approved` | `approved` | Opsional |
| `revision_requested` | `revision_requested` | **Wajib** — pemohon perlu tahu apa yang harus diperbaiki |
| `rejected` | `rejected` | **Wajib** — penolakan harus disertai alasan tertulis |

Ketiganya memiliki hak akses terpisah (`reviews.approve`, `reviews.request-revision`, `reviews.reject`), sehingga kewenangan menyetujui dapat dipisahkan dari kewenangan menolak bila kelak dibutuhkan.

## Konvensi Git

Riwayat proyek disusun bertahap agar mudah ditelusuri.

**Branch**

| Branch | Peruntukan |
| --- | --- |
| `main` | Hanya menerima gabungan pada tahap yang telah stabil |
| `development` | Branch integrasi seluruh pekerjaan |
| `feature/*`, `chore/*`, `perf/*` | Satu branch untuk satu tahap pengerjaan |

Penggabungan ke `development` selalu memakai `--no-ff` agar struktur percabangan tetap terekam pada riwayat.

**Pesan commit**

Memakai awalan konvensional dengan deskripsi Bahasa Indonesia:

```
feat: tambah endpoint pengiriman permohonan untuk penilaian
fix: perbaiki validasi ukuran berkas unggahan
perf: tambah indeks gabungan pada tabel permohonan
test: tambah pengujian transisi status permohonan
docs: lengkapi panduan instalasi
chore: pasang paket spatie laravel permission
```

## Status Pengerjaan

Berkas ini diperbarui seiring bertambahnya tahap yang selesai.

- [x] **Tahap 0** — Fondasi proyek: pemasangan paket, struktur direktori, konfigurasi lingkungan
- [x] **Tahap 1** — Autentikasi Sanctum dan hak akses tiga peran
- [x] **Tahap 2** — Master data jenis dokumen dan pengguna
- [x] **Tahap 3** — Pengajuan permohonan dan unggah dokumen
- [x] **Tahap 4** — Penilaian permohonan beserta pengambilan dan penguncian
- [x] **Tahap 5** — Log audit, riwayat penilaian, dan riwayat revisi
- [x] **Tahap 6** — Dashboard beserta cache agregasi
- [x] **Tahap 7** — Pemberitahuan berantrean, ekspor Excel, dan cetak PDF
- [x] **Tahap 8** — Optimasi kueri dan data uji 10.000 permohonan
- [x] **Tahap 9** — Fondasi frontend dan autentikasi
- [x] **Tahap 10** — Antarmuka modul pemohon
- [x] **Tahap 11** — Antarmuka modul penilai dan dashboard grafik
- [x] **Tahap 12** — Antarmuka modul administrator
- [ ] **Tahap 13** — Pengujian, Docker, CI/CD, dan dokumentasi akhir
