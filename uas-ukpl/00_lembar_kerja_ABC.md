# LEMBAR KERJA A, B, C & HASIL RECONNAISSANCE
## UAS Pengujian Perangkat Lunak — Penerapan Teknik ISTQB pada SIM-MSS

| Atribut | Nilai |
|---|---|
| Mata Kuliah | Pengujian Perangkat Lunak (S1 Informatika — UPN "Veteran" Yogyakarta) |
| Acuan | ISTQB CTFL v4.0.1 — Ch.4 (*Test Analysis & Design*) & Ch.5 (*Managing the Test Activities*) |
| Aplikasi | **SIM-MSS** (*Muslimah Swimming Squad*) |
| Kelompok | `[Isi Nama Kelompok]` |
| Anggota | `[Nama 1 / NIM]`, `[Nama 2 / NIM]`, `[Nama 3 / NIM]` |
| Dosen Pengampu | `[Isi Nama Dosen]` |
| Baseline / Versi | Repository lokal `c:\xampp\htdocs\sim-mss\sim-mss` (tanpa `.git`, tanggal verifikasi: **22 Desember 2026**) |
| Environment Uji | PHP `8.2.4` · MariaDB `10.4.28-MariaDB` (XAMPP lokal, port `3306`) · Database aktif: `sim_mss` |

> **Catatan Baseline Keamanan:** Tidak ada password/kredensial sensitif yang dicantumkan dalam dokumen ini. Pengujian dilakukan pada environment lokal `localhost` (bukan server produksi).

---

## Ringkasan Baseline & Hasil Reconnaissance Terverifikasi

Seluruh temuan berikut telah diverifikasi langsung dari source code (`php -l`: seluruh 10 file PHP lolos tanpa syntax error) dan skema database `sim_mss` aktif (read-only).

| Item | Temuan Terverifikasi | Bukti (File / Baris / Tabel) | Dampak pada Pengujian | Status |
|---|---|---|---|---|
| Runtime & Timezone | PHP `8.2.4` menggunakan timezone **`Europe/Berlin`** (`2026-12-22 05:27:20`), sedangkan MySQL/MariaDB menggunakan waktu lokal **`2026-12-22 11:27:20`** (selisih **6 jam**). | Output CLI `date_default_timezone_get()` & `SELECT NOW()` | Status jadwal di fungsi `getStatus()` bergeser 6 jam dari WIB. | `verified` |
| Tabel `jadwal` | Primary key adalah **`jadwal_id`** (`int(11) AUTO_INCREMENT`), bukan `id`. Kolom `tanggal` bertipe **`varchar(20)`**, bukan `date`. Saat ini berisi **5 baris**. | `SHOW CREATE TABLE jadwal` | Query `UPDATE`/`DELETE` di `jadwal.php` gagal (`Error 1054`). | `verified` |
| CRUD `jadwal.php` | `UPDATE` (baris 33) & `DELETE` (baris 40) memakai `WHERE id=...`, sementara tombol Edit/Hapus mengirim `$row['jadwal_id']` (baris 393, 396, 450, 453). Tidak ada pengecekan role server-side pada handler POST/GET (baris 18–43). | `pages/jadwal.php` baris 18–43, 393, 396, 450, 453 | Edit & Hapus jadwal gagal (`Unknown column 'id'`); Member berpotensi memanipulasi jadwal langsung via POST/GET. | `verified` |
| Fungsi White-box | `getStatus($tanggal, $mulai, $selesai)` berupa percabangan `if / elseif / else` yang mengembalikan `"akan"`, `"berlangsung"`, atau `"selesai"`. | `pages/jadwal.php` baris 50–62 (duplikat di `pages/presensi.php` baris 29–41) | Ideal untuk State Transition & White-box (CFG, Statement & Branch Coverage 100%). | `verified` |
| Tabel `members` | Primary key `id`, FK `user_id -> users.id` (`ON DELETE SET NULL`), `status enum('Aktif','Nonaktif')`. Berisi **4 baris**. Baris `id=5` (`Budi`) memiliki `tanggal_lahir='2026-05-06'` dan `tanggal_daftar='2026-05-19'` (selisih **13 hari**). | `SHOW CREATE TABLE members`, `SELECT ... FROM members WHERE id=5` | Bukti nyata tidak adanya validasi rentang usia/tanggal lahir. | `verified` |
| CRUD `member.php` | `INSERT` selalu mengisi `user_id = NULL` (baris 19). `UPDATE` mengandung typo **`user_id=NULLB,`** (baris 28). `PREPARE` menghasilkan **`ERROR [1054]: Unknown column 'NULLB' in 'field list'`**. | `pages/member.php` baris 19, 27–35 | Edit Member **pasti gagal** (pada PHP 8.2 melempar `mysqli_sql_exception` / HTTP 500). | `verified` |
| Sinkronisasi Total Member | `dashboard.php` (Admin, baris 83) menghitung `SELECT COUNT(*) FROM users WHERE role='Member'` → **2**, padahal tabel `members` berisi **4** baris. | `pages/dashboard.php` baris 83 vs tabel `members` | Metrik Dashboard tidak sesuai dengan data di halaman Member. | `verified` |
| Tabel `presensi` & `presensi.php` | Skema asli: `(id, member_id NOT NULL FK members.id, jadwal_id NOT NULL FK jadwal.jadwal_id, tanggal date NOT NULL, status enum('Hadir','Izin','Sakit','Alpa'))`. Kode `presensi.php` baris 47 & 57 meng-insert ke kolom `tanggal_presensi` (tidak ada), tanpa `member_id`, dan memakai nilai `'Absen'` (tidak ada di ENUM). | `SHOW CREATE TABLE presensi`, `pages/presensi.php` baris 44–62 | `PREPARE ERROR [1054]: Unknown column 'tanggal_presensi' in 'field list'`. Tidak cocok untuk fitur EP/BVA karena tidak memiliki input numerik/tanggal. | `verified` |
| Tabel `transaksi` & `transaksi.php` | Skema `(id, member_id, nama_barang, jumlah, status, tanggal)` berisi **0 baris**. Tombol "Pesan Sekarang" hanya memanggil `alert('Pesanan berhasil diproses')`. | `SHOW CREATE TABLE transaksi`, `pages/transaksi.php` baris 12, 269 | Belum ada proses transaksi nyata ke database. | `verified` |
| Halaman / Link Hilang | `proses_cetak_laporan.php` (form di `cetak_laporan.php:175`), `presensi_pribadi.php` (sidebar Member di 5 halaman), dan `laporan.php` (sidebar Admin di `jadwal.php:302`) tidak ada di repository. | Struktur folder `pages/` | Klik tautan menghasilkan `404 Not Found`. | `verified` |
| Tabel `pengumuman` | Tersedia di database (0 baris), tetapi tidak pernah di-query oleh `dashboard.php`. | `SHOW CREATE TABLE pengumuman`, `pages/dashboard.php` baris 234–238 | Pengumuman masih statis (hardcoded). | `verified` |
| Keamanan Login | Query login menggabungkan input langsung tanpa *prepared statement* dan membandingkan password plaintext. Uji read-only pola `' OR '1'='1` mengembalikan 1 baris (`role: Admin`). | `pages/login.php` baris 9 | Rentan SQL Injection (Authentication Bypass) & penyimpanan password tidak aman. | `verified` |
| Tampilan Mobile CSS | `.topbar` tidak disembunyikan pada `@media (max-width: 991px)` dan memiliki `z-index: 900`, sehingga menutupi `.mobile-header` (tanpa `z-index`). | `assets/css/dashboard.css` baris 81–94, 196–210 | Header mobile bertumpuk/tertutup di layar ≤ 991px. | `verified` |

---

## LEMBAR KERJA A — Pemetaan Fitur, Requirement & Teknik
*(Wajib diisi sebelum Tugas 1 — mengacu Slide 10 PPT)*

### 1. Tabel Pemetaan Fitur

| Fitur | Requirement / Aturan | Jenis Data & Kondisi | Teknik yang Cocok | Alasan Pemilihan |
|---|---|---|---|---|
| **Manajemen Jadwal Kelas** (`pages/jadwal.php`) | 1. Field `level` berupa bilangan bulat positif (asumsi domain klub: 1–5; *ambiguity*: tidak dibatasi eksplisit di kode/DB).<br>2. Field `tanggal` wajib berformat tanggal valid (`YYYY-MM-DD`).<br>3. `jam_mulai` harus lebih awal dari `jam_selesai`.<br>4. Status jadwal otomatis berubah berdasarkan waktu: `akan` → `berlangsung` → `selesai`.<br>5. Hanya role `Admin` dan `Pelatih` yang boleh menambah, mengubah, atau menghapus jadwal. | Numerik (`level`), tanggal/waktu (`tanggal`, `jam_mulai`, `jam_selesai`), status/alur bertahap (`getStatus()`), serta aturan role pengguna. | **EP + 3-value BVA**, **State Transition**, **White-box (Statement & Branch Coverage)**, **Error Guessing** | Memiliki input numerik/waktu untuk EP & BVA, memiliki 3 state nyata di kode (`akan`/`berlangsung`/`selesai`), serta memiliki fungsi bersyarat `getStatus()` yang bersih untuk dihitung CFG & coverage 100%. |
| **Manajemen Data Member** (`pages/member.php`) | 1. Hanya `Admin` yang dapat mengakses halaman dan CRUD member.<br>2. `nama_lengkap`, `tanggal_lahir`, `alamat`, `no_hp`, `tanggal_daftar`, `status` wajib diisi.<br>3. `tanggal_lahir` harus lebih awal dari `tanggal_daftar` dan memenuhi batas usia wajar (asumsi: 5–65 tahun; *ambiguity*: tidak ada batas eksplisit di kode/DB).<br>4. `no_hp` berupa digit angka (asumsi: 10–13 digit sesuai nomor HP Indonesia; *ambiguity*: DB hanya `varchar(20)`).<br>5. `status` hanya bernilai `'Aktif'` atau `'Nonaktif'`. | Tanggal (`tanggal_lahir`, `tanggal_daftar`), string numerik (`no_hp`), enum (`status`), serta proses CRUD ke tabel `members`. | **EP + 3-value BVA**, **Error Guessing** | Melibatkan banyak field input & validasi, memiliki batasan tanggal/panjang digit untuk EP/BVA, serta mengandung defect nyata (`user_id=NULLB`, data usia 13 hari, SQL/XSS) untuk pengujian *error guessing*. |

> **Catatan Ambiguitas Requirement (Test Basis):**
> Batas numerik `level` (`1–5`), rentang usia member (`5–65` tahun), dan panjang digit `no_hp` (`10–13` digit) **tidak tertulis eksplisit** di source code maupun constraint database `sim_mss`. Seluruh batas tersebut ditandai secara transparan sebagai **asumsi uji** (*needs clarification* kepada pemilik produk/dosen) sekaligus menjadi temuan *test basis ambiguity* pada Tugas 1.

### 2. Daftar Requirement Acuan (`REQ-xx`)

| ID | Fitur | Deskripsi Requirement (Dapat Diuji) | Sumber | Status Kejelasan |
|---|---|---|---|---|
| `REQ-01` | Jadwal | Sistem harus menerima nilai `level` bilangan bulat pada rentang **1 s.d. 5** dan menolak nilai `<= 0`, `> 5`, desimal, atau kosong. | UI `jadwal.php:470` (`type="number"`) + asumsi domain | *Ambiguity* (batas atas/bawah belum didefinisikan di kode) |
| `REQ-02` | Jadwal | Sistem harus menerima `tanggal` valid dan memastikan `jam_mulai < jam_selesai` pada sesi yang sama. | UI `jadwal.php:472-474` + logika `getStatus()` | *Ambiguity* (`tanggal` di DB bertipe `varchar(20)`) |
| `REQ-03` | Jadwal | Fungsi `getStatus()` harus menentukan status jadwal secara akurat terhadap waktu lokal WIB (`Asia/Jakarta`): `akan` jika `now < start`, `berlangsung` jika `start <= now <= end`, dan `selesai` jika `now > end`. | `jadwal.php:50-62` + kebutuhan lokal Indonesia | Eksplisit di kode (namun timezone server masih `Europe/Berlin`) |
| `REQ-04` | Jadwal | Hanya pengguna dengan role `Admin` atau `Pelatih` yang diizinkan melakukan tambah, edit, dan hapus jadwal; `Member` hanya boleh melihat jadwal. | `jadwal.php:6,331,349,385` | Eksplisit di UI (belum diterapkan di server-side handler) |
| `REQ-05` | Jadwal | Fitur Edit dan Hapus jadwal harus memperbarui/menghapus baris yang sesuai dengan primary key `jadwal_id` di tabel `jadwal`. | `jadwal.php:26-43`, tabel `jadwal` | Eksplisit (kontradiksi dengan query `WHERE id=...`) |
| `REQ-06` | Member | Hanya pengguna dengan role `Admin` yang dapat mengakses halaman dan operasi CRUD `member.php`. | `member.php:5-8` | Eksplisit di kode |
| `REQ-07` | Member | Sistem harus memvalidasi `tanggal_lahir` agar tidak melebihi `tanggal_daftar` dan usia member berada pada rentang wajar **5 s.d. 65 tahun** pada saat pendaftaran. | UI `member.php:468,478` + asumsi domain klub renang | *Ambiguity* (belum ada validasi usia di kode/DB) |
| `REQ-08` | Member | Sistem harus memvalidasi `no_hp` hanya berisi angka dengan panjang **10 s.d. 13 digit** (asumsi format nomor telepon Indonesia). | UI `member.php:474`, DB `varchar(20)` + asumsi domain | *Ambiguity* (belum ada pattern/panjang min-max) |
| `REQ-09` | Member | Sistem harus dapat menambah, mengubah (Edit), dan menghapus data member tanpa error SQL serta menjaga konsistensi jumlah member antara halaman `member.php` dan `dashboard.php`. | `member.php:15-46`, `dashboard.php:83` | Eksplisit (terdapat bug `NULLB` dan beda tabel `users` vs `members`) |
| `REQ-10` | Member & Jadwal | Input teks yang mengandung karakter khusus (mis. tanda petik `'` atau tag HTML `<script>`) harus ditangani dengan aman agar tidak merusak SQL, JavaScript, maupun menimbulkan XSS. | Standar kualitas keamanan web / OWASP dasar | Eksplisit (non-fungsional / *security*) |

---

## LEMBAR KERJA B — Scope & Risk Planning
*(Wajib diisi sebelum Tugas 2 — mengacu Slide 11 PPT)*

### 1. Scope Pengujian

- **In-scope:**
  1. **Manajemen Jadwal Kelas** (`pages/jadwal.php`) — CRUD jadwal, filter tanggal (client-side), transisi status `getStatus()`, serta kontrol akses role (`Admin`, `Pelatih`, `Member`).
  2. **Manajemen Data Member** (`pages/member.php`) — CRUD data member, validasi input tanggal/no HP/status, serta konsistensi tampilan jumlah member dengan `dashboard.php`.
  3. **Integrasi Autentikasi & Navigasi Terkait** (`pages/login.php`, `pages/dashboard.php`, sidebar menu) sejauh memengaruhi akses dan alur dua fitur utama di atas.
- **Out-of-scope:**
  1. Pengembangan/implementasi fitur **Cetak Laporan PDF** (`proses_cetak_laporan.php` belum tersedia).
  2. Proses checkout/pembayaran **Transaksi** (`transaksi.php` masih dummy `alert()`).
  3. Perbaikan *source code* aplikasi (sesuai aturan tugas, pengujian dilakukan pada baseline asli tanpa mengubah kode).
  4. Pengujian beban (*load/stress testing*) dan pengujian kompatibilitas lintas-jaringan/produksi.
- **Test Objectives:**
  1. Memvalidasi input, batas nilai, dan logika transisi status pada fitur **Jadwal** dan **Member** menggunakan teknik ISTQB (EP, 3-value BVA, State Transition, White-box) dengan cakupan minimal **100% Statement & Branch Coverage** pada fungsi `getStatus()`.
  2. Mengidentifikasi *defect* fungsional, ketidaksesuaian skema database, ambiguitas requirement, serta kelemahan keamanan/otorisasi kritis menggunakan *error guessing*.
  3. Menyediakan dasar keputusan rilis yang objektif berdasarkan *exit criteria*, daftar defect terbuka, dan tingkat risiko produk.

### 2. Risk Register Ringkas (Project & Product Risk)

| ID | Risiko | Jenis | P (1–5) | I (1–5) | Skor (`P×I`) | Kategori | Mitigasi |
|---|---|---|---|---|---|---|---|
| `R-PRJ-01` | Tidak adanya dokumentasi requirement tertulis & file `.sql` di repository menyulitkan penentuan batas uji (*oracle*) | Project | 4 | 4 | **16** | Critical | Melakukan reconnaissance kode + inspeksi DB aktif `sim_mss`, mencatat asumsi secara eksplisit sebagai *ambiguity* |
| `R-PRJ-02` | Keterbatasan waktu pengerjaan UAS & ketersediaan anggota kelompok untuk rekam video + penyusunan dokumen | Project | 3 | 4 | **12** | Medium | Membagi peran jelas (analisis, eksekusi/bukti, video), memfokuskan pengujian pada 2 fitur prioritas |
| `R-PRJ-03` | Risiko data asli berubah/rusak saat menjalankan test case CRUD (Edit/Hapus) | Project | 3 | 4 | **12** | Medium | Mengandalkan backup ZIP/SQL sebelum eksekusi, menggunakan data uji baru berprefiks `UJI-` yang mudah dibersihkan |
| `R-PRJ-04` | Ketidaksesuaian environment lokal antaranggota (versi PHP, timezone `Europe/Berlin` vs `Asia/Jakarta`) | Project | 4 | 2 | **8** | Medium | Mendokumentasikan baseline runtime (`PHP 8.2.4`, `MariaDB 10.4.28`, timezone aktif) dan memakai 1 mesin utama untuk demo |
| `R-PRD-01` | Kegagalan fatal CRUD akibat inkonsistensi skema DB (`NULLB` di `member.php`, `id` vs `jadwal_id` di `jadwal.php`, `tanggal_presensi` di `presensi.php`) | Product | 5 | 5 | **25** | Critical | Uji CRUD paling awal (prioritas 1), verifikasi langsung dengan `PREPARE` SQL & eksekusi browser, catat sebagai defect Critical |
| `R-PRD-02` | Celah keamanan kritis (SQL Injection login/CRUD, password plaintext, Broken Access Control, XSS) | Product | 5 | 5 | **25** | Critical | Masukkan dalam test case prioritas tinggi (`error guessing` / security check lokal), tandai sebagai *release blocker* |
| `R-PRD-03` | Kesalahan logika status jadwal (`getStatus()`) akibat timezone server `Europe/Berlin` (selisih 6 jam dari WIB) dan ketiadaan validasi `jam_mulai < jam_selesai` | Product | 4 | 4 | **16** | Critical | Uji white-box & state transition mendalam menggunakan waktu aktual WIB vs server, rekomendasikan `date_default_timezone_set('Asia/Jakarta')` |
| `R-PRD-04` | Kualitas data buruk & ketidaksinkronan informasi (`tanggal_lahir` bayi 13 hari diterima, `Total Member` di dashboard tampil `2` padahal tabel `members` berisi `4`) | Product | 4 | 3 | **12** | Medium | Terapkan EP/BVA pada `tanggal_lahir`, `no_hp`, `level` dan uji rekonsiliasi angka antar halaman |

*Keterangan skala (sesuai Slide 11 PPT):* `P = Probability (1–5)`, `I = Impact (1–5)`, `Skor = P × I` → **1–6 Low · 8–12 Medium · 15–25 Critical**.

---

## LEMBAR KERJA C — Test Charter untuk Video Demo
*(Wajib diisi sebelum Tugas 3 — mengacu Slide 12 PPT)*

```text
TEST CHARTER · VIDEO-01
Explore Manajemen Data Member (pages/member.php) & Manajemen Jadwal (pages/jadwal.php)
with EP/BVA & Error Guessing (ditambah bukti cepat CLI white-box getStatus())
to discover defect fungsional kritis (typo SQL NULLB, tidak adanya validasi usia/no_hp,
ketidaksinkronan Total Member di Dashboard, dan mismatch kolom id vs jadwal_id).
```

| Atribut Charter | Isi |
|---|---|
| Kelompok | `[Isi Nama Kelompok]` |
| Time-box Video | **6–7 menit** (target ketentuan: **5–8 menit**) |
| Build / Versi Aplikasi | SIM-MSS lokal (`http://localhost/sim-mss/sim-mss/`), PHP `8.2.4`, MariaDB `10.4.28` |
| Akun Uji | `admin` (role: `Admin`) — password `[dirahasiakan saat rekam]` |

### Storyboard Skenario Video

| Urutan | Skenario yang Didemokan | ID Test Case (Tugas 1) | Data Uji | Expected Result | Durasi |
|---|---|---|---|---|---|
| 0 | Perkenalan kelompok, aplikasi SIM-MSS, fitur & teknik yang dipilih | — | — | Konteks jelas | 0:45 |
| 1 | Penjelasan singkat teknik EP/BVA & Error Guessing serta alasan memilih `member.php` + `jadwal.php` | — | — | Alasan logis sesuai kode | 0:45 |
| 2 | **Input valid**: Tambah member baru dengan data valid | `TC-MEM-001` | Nama: `UJI-Siti Aisyah`, Tgl lahir: `2004-06-15`, Alamat: `Jl. Uji No. 1`, No HP: `081234567890`, Tgl daftar: `2026-12-22`, Status: `Aktif` | Data tersimpan & tampil di tabel | 1:15 |
| 3 | **Input invalid / boundary**: Tambah member dengan usia bayi (atau `no_hp` huruf/terlalu pendek) | `TC-MEM-005` / `TC-MEM-009` | Nama: `UJI-Bayi Test`, Tgl lahir: `2026-12-10` (12 hari), No HP: `08123` (5 digit) | Ditolak validasi *(prediksi: Fail karena tidak ada validasi)* | 1:15 |
| 4 | **Defect nyata (Error Guessing)**: Klik **Edit → Update** pada data `UJI-Siti Aisyah` | `TC-MEM-013` | Ubah status/alamat lalu klik Update | Data terupdate *(prediksi: Fail — error `Unknown column 'NULLB'`)* | 1:00 |
| 5 | **Defect tambahan (cepat)**: Cek **Dashboard** (`Total Member` tidak cocok) &/atau **Edit/Hapus Jadwal** (`Unknown column 'id'`) | `TC-MEM-015` / `TC-JDW-012` | Bandingkan angka Dashboard vs tabel Member; coba Hapus jadwal uji | Angka konsisten & hapus berhasil *(prediksi: Fail)* | 1:00 |
| 6 | Perbandingan expected vs actual, ringkasan defect, dan kesimpulan | — | — | Temuan defect jelas + bukti CLI opsional | 1:00 |
| **Total** | | | | | **~7:00** |
