# TUGAS 1: DOKUMEN ANALISIS PRAKTIK TEKNIK PENGUJIAN
## Penerapan Teknik Pengujian ISTQB CTFL v4.0.1 (Bab 4) pada Aplikasi SIM-MSS

| Atribut | Informasi |
|---|---|
| Mata Kuliah | Pengujian Perangkat Lunak (S1 Informatika — UPN "Veteran" Yogyakarta) |
| Acuan | ISTQB CTFL v4.0.1 — Chapter 4 (*Test Analysis and Design*) |
| Aplikasi | **SIM-MSS** (*Muslimah Swimming Squad*) |
| Kelompok | `[Isi Nama Kelompok]` |
| Anggota | `[Nama 1 / NIM]`, `[Nama 2 / NIM]`, `[Nama 3 / NIM]` |
| Dosen Pengampu | `[Isi Nama Dosen]` |
| Baseline / Env | Repository lokal (`PHP 8.2.4`, `MariaDB 10.4.28-MariaDB`, database `sim_mss`, tanggal uji: **22 Desember 2026**) |

> **Target Panjang PDF:** 8–15 halaman. Dokumen ini disusun dengan struktur resmi 8 bagian sesuai Slide 4 PPT Tugas UAS. Bagian berstatus `Not Run` wajib kamu lengkapi hasil eksekusi aktual & screenshot-nya setelah menjalankan skenario di browser lokal.

---

## 1. Deskripsi Aplikasi & Fitur Terpilih

### 1.1 Gambaran Singkat SIM-MSS
**SIM-MSS** (*Muslimah Swimming Squad*) adalah aplikasi web berbasis **PHP native + MariaDB (`mysqli`)** yang digunakan untuk mengelola operasional klub/chapter renang Muslimah. Aplikasi mendukung tiga peran pengguna (*role*): **Admin**, **Pelatih**, dan **Member**. Basis data aktif (`sim_mss`) memiliki enam tabel: `users`, `members`, `jadwal`, `presensi`, `transaksi`, dan `pengumuman`.

### 1.2 Fitur Terpilih untuk Pengujian
Dari hasil *reconnaissance* (lihat Lampiran Lembar Kerja A), dua fitur utama yang paling memenuhi kriteria tugas (melibatkan input/validasi data, bukan halaman statis) adalah:

1. **Manajemen Jadwal Kelas (`pages/jadwal.php`)**
   - Mengelola daftar jadwal kelas renang (`level`, `nama_kelas`, `tanggal`, `jam_mulai`, `jam_selesai`).
   - Memiliki fungsi penentuan status sesi otomatis `getStatus($tanggal, $mulai, $selesai)` dengan tiga status nyata: `akan`, `berlangsung`, `selesai`.
   - Memiliki filter client-side (`Semua Jadwal`, `Jadwal Hari Ini`, `Jadwal Mendatang`) dan tampilan responsif (tabel desktop & kartu mobile).
   - **Alasan pemilihan:** Memiliki input numerik (`level`), tanggal (`tanggal`), dan waktu (`jam_mulai`, `jam_selesai`) untuk **EP & BVA**, memiliki 3 state nyata untuk **State Transition**, serta memiliki fungsi bersyarat `getStatus()` yang ideal untuk **White-box Testing (100% Statement & Branch Coverage)**.

2. **Manajemen Data Member (`pages/member.php`)**
   - Fitur khusus role `Admin` untuk mengelola data member (`nama_lengkap`, `tanggal_lahir`, `alamat`, `no_hp`, `tanggal_daftar`, `status`).
   - **Alasan pemilihan:** Melibatkan banyak field input dengan potensi validasi usia/tanggal dan nomor HP untuk **EP & BVA**, serta terhubung langsung ke tabel `members` dan `dashboard.php` sehingga kaya temuan untuk **Error Guessing**.

> **Alasan tidak memilih `presensi.php` atau `transaksi.php` sebagai fitur utama:**
> `presensi.php` tidak memiliki input numerik/tanggal (hanya tautan GET `Hadir`/`Absen` dan gagal secara skema karena kolom `tanggal_presensi` tidak ada), sedangkan tombol *Pesan Sekarang* pada `transaksi.php` masih berupa `alert()` statis tanpa penyimpanan database.

---

## 2. Requirement / User Story Acuan

| ID | Fitur | Deskripsi Requirement (Test Basis) | Sumber | Kejelasan |
|---|---|---|---|---|
| `REQ-01` | Jadwal | Field `level` harus berupa bilangan bulat pada rentang **1 s.d. 5**; nilai `<= 0`, `> 5`, desimal, atau kosong ditolak. | `jadwal.php:470` + asumsi domain | *Ambiguity* (batas belum tertulis) |
| `REQ-02` | Jadwal | `tanggal` wajib berformat tanggal valid (`YYYY-MM-DD`) dan `jam_mulai` harus lebih awal dari `jam_selesai`. | `jadwal.php:472-474` | *Ambiguity* (DB `varchar(20)`) |
| `REQ-03` | Jadwal | Fungsi `getStatus()` harus menghasilkan status akurat terhadap waktu lokal WIB (`Asia/Jakarta`): `akan`, `berlangsung`, atau `selesai`. | `jadwal.php:50-62` | Eksplisit (env masih `Europe/Berlin`) |
| `REQ-04` | Jadwal | Hanya role `Admin` dan `Pelatih` yang boleh menambah, mengubah, dan menghapus jadwal; `Member` hanya boleh melihat. | `jadwal.php:6,331,349,385` | Eksplisit di UI (belum di server) |
| `REQ-05` | Jadwal | Operasi Edit dan Hapus jadwal harus menggunakan primary key `jadwal_id` sesuai skema tabel `jadwal`. | `jadwal.php:26-43`, tabel `jadwal` | Konflik (`WHERE id=...`) |
| `REQ-06` | Member | Hanya role `Admin` yang dapat mengakses halaman dan menjalankan CRUD `member.php`. | `member.php:5-8` | Eksplisit |
| `REQ-07` | Member | `tanggal_lahir` harus lebih awal dari `tanggal_daftar` dan usia member berada pada rentang **5 s.d. 65 tahun** saat mendaftar. | `member.php:468,478` + asumsi domain | *Ambiguity* (belum ada validasi) |
| `REQ-08` | Member | `no_hp` hanya boleh berisi digit angka sepanjang **10 s.d. 13 digit**. | `member.php:474`, DB `varchar(20)` + asumsi | *Ambiguity* (belum ada validasi) |
| `REQ-09` | Member | Operasi Tambah, Edit, dan Hapus member harus berjalan tanpa error SQL serta jumlah member konsisten dengan kartu *Total Member* di `dashboard.php`. | `member.php:15-46`, `dashboard.php:83` | Eksplisit |
| `REQ-10` | Jadwal & Member | Input teks yang memuat karakter khusus (`'`, `<script>`) harus ditangani aman tanpa merusak query SQL, JS modal, maupun memicu XSS. | Standar keamanan web | Eksplisit (non-fungsional) |

---

## 3. Analisis Equivalence Partitioning (EP) & Boundary Value Analysis (BVA)

> **Catatan Metodologi:** Nilai batas `level` (1–5), usia member (5–65 tahun), dan panjang `no_hp` (10–13 digit) merupakan **asumsi domain** yang telah dicatat sebagai ambiguitas requirement (`REQ-01`, `REQ-07`, `REQ-08`). Pada field paling kritis digunakan **3-value BVA** (*below boundary*, *on boundary*, *above boundary*).

### 3.1 Partisi & Batas — Fitur Manajemen Jadwal (`pages/jadwal.php`)

**Field 1: `level` (`REQ-01`, bilangan bulat 1–5 — 3-Value BVA)**

| Partisi | Jenis | Rentang / Nilai | Batas Kritis (3-Value BVA) |
|---|---|---|---|
| `EP-JDW-L1` | Invalid | `< 1` (nol / negatif) | `0`, `1`, `2` (batas bawah) |
| `EP-JDW-L2` | Valid | `1 <= level <= 5` (bilangan bulat) | `4`, `5`, `6` (batas atas) |
| `EP-JDW-L3` | Invalid | `> 5` | — |
| `EP-JDW-L4` | Invalid | Desimal / non-numerik / kosong | `1.5`, `abc`, `""` |

**Field 2: Relasi `jam_mulai` & `jam_selesai` (`REQ-02`)**

| Partisi | Jenis | Kondisi | Contoh Nilai |
|---|---|---|---|
| `EP-JDW-J1` | Valid | `jam_mulai < jam_selesai` | `15:00` – `16:00` |
| `EP-JDW-J2` | Invalid (Batas) | `jam_mulai == jam_selesai` | `15:00` – `15:00` |
| `EP-JDW-J3` | Invalid | `jam_mulai > jam_selesai` | `17:00` – `16:00` |

### 3.2 Partisi & Batas — Fitur Manajemen Member (`pages/member.php`)

**Field 3: Usia dari `tanggal_lahir` relatif terhadap `tanggal_daftar = 2026-12-22` (`REQ-07`, rentang 5–65 tahun — 3-Value BVA)**

| Partisi | Jenis | Rentang Usia | Batas Kritis (3-Value BVA) |
|---|---|---|---|
| `EP-MEM-U1` | Invalid | `< 5` tahun atau lahir setelah `tanggal_daftar` | 4 th (`2022-12-23`), 5 th (`2021-12-22`), 6 th (`2020-12-22`) |
| `EP-MEM-U2` | Valid | `5 <= usia <= 65` tahun | 64 th (`1962-12-22`), 65 th (`1961-12-22`), 66 th (`1960-12-22`) |
| `EP-MEM-U3` | Invalid | `> 65` tahun | — |
| `EP-MEM-U4` | Invalid | `tanggal_lahir > tanggal_daftar` (masa depan) | `2026-12-25` |

**Field 4: Panjang `no_hp` (`REQ-08`, digit 10–13 — 3-Value BVA)**

| Partisi | Jenis | Kondisi | Batas Kritis (3-Value BVA) |
|---|---|---|---|
| `EP-MEM-H1` | Invalid | `< 10` digit | `9` digit, `10` digit, `11` digit |
| `EP-MEM-H2` | Valid | `10–13` digit angka | `12` digit, `13` digit, `14` digit |
| `EP-MEM-H3` | Invalid | `> 13` digit | — |
| `EP-MEM-H4` | Invalid | Mengandung huruf/simbol non-angka | `0812abc6789` |

### 3.3 Tabel Test Case EP & BVA

| TC ID | REQ | Fitur | Teknik | Preconditions | Test Data / Input | Langkah Uji | Expected Result | Actual Result | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|---|---|---|---|
| `TC-JDW-001` | `REQ-01` | Jadwal | EP Valid | Login `Admin`/`Pelatih` | `level=3`, `nama_kelas=UJI-Kelas3`, `tanggal=2026-12-25`, `15:00–16:00` | Buka `jadwal.php` → Tambah Jadwal → isi → Simpan | Data tersimpan & tampil di tabel | Tersimpan & tampil di tabel | **Pass** | — |
| `TC-JDW-002` | `REQ-01` | Jadwal | BVA (bawah-1) | Login `Admin` | `level=0`, data lain valid | Tambah Jadwal → Simpan | Sistem menolak & menampilkan pesan validasi `level >= 1` | Tersimpan tanpa validasi | **Fail** | `DEF-06` |
| `TC-JDW-003` | `REQ-01` | Jadwal | BVA (bawah) | Login `Admin` | `level=1`, data lain valid | Tambah Jadwal → Simpan | Data tersimpan (batas bawah valid) | Tersimpan | **Pass** | — |
| `TC-JDW-004` | `REQ-01` | Jadwal | BVA (bawah+1) | Login `Admin` | `level=2`, data lain valid | Tambah Jadwal → Simpan | Data tersimpan | Tersimpan | **Pass** | — |
| `TC-JDW-005` | `REQ-01` | Jadwal | BVA (atas-1) | Login `Admin` | `level=4`, data lain valid | Tambah Jadwal → Simpan | Data tersimpan | Tersimpan | **Pass** | — |
| `TC-JDW-006` | `REQ-01` | Jadwal | BVA (atas) | Login `Admin` | `level=5`, data lain valid | Tambah Jadwal → Simpan | Data tersimpan (batas atas valid) | Tersimpan | **Pass** | — |
| `TC-JDW-007` | `REQ-01` | Jadwal | BVA (atas+1) | Login `Admin` | `level=6`, data lain valid | Tambah Jadwal → Simpan | Sistem menolak & pesan validasi `level <= 5` | Tersimpan tanpa validasi | **Fail** | `DEF-06` |
| `TC-JDW-008` | `REQ-01` | Jadwal | EP Invalid | Login `Admin` | `level=1.5`, data lain valid | Tambah Jadwal → Simpan | Ditolak browser/server (`step` bilangan bulat) | Ditolak browser: *"Masukkan nilai yang valid. Dua nilai valid terdekat adalah 1 dan 2."* | **Pass** | Validasi HTML5 bawaan |
| `TC-JDW-009` | `REQ-02` | Jadwal | EP/BVA Invalid | Login `Admin` | `jam_mulai=15:00`, `jam_selesai=15:00` | Tambah Jadwal → Simpan | Sistem menolak karena durasi = 0 menit | Tersimpan tanpa validasi | **Fail** | `DEF-07` |
| `TC-JDW-010` | `REQ-02` | Jadwal | EP Invalid | Login `Admin` | `jam_mulai=17:00`, `jam_selesai=16:00` | Tambah Jadwal → Simpan | Sistem menolak karena `jam_mulai > jam_selesai` | Tersimpan tanpa validasi | **Fail** | `DEF-07` |
| `TC-MEM-001` | `REQ-07,08,09` | Member | EP Valid | Login `Admin` | Nama: `UJI-Siti Aisyah`, Tgl lahir: `2004-06-15` (22 th), Alamat: `Jl. Uji No. 1`, No HP: `081234567890` (12 digit), Tgl daftar: `2026-12-22`, Status: `Aktif` | Buka `member.php` → Tambah Member → Simpan | Data tersimpan & muncul di tabel | Tersimpan & muncul di tabel | **Pass** | Data utama video demo |
| `TC-MEM-002` | `REQ-07` | Member | BVA (usia 4 th) | Login `Admin` | Tgl lahir: `2022-12-23`, Tgl daftar: `2026-12-22` | Tambah Member → Simpan | Ditolak karena usia < 5 tahun | Tersimpan tanpa validasi | **Fail** | `DEF-08` |
| `TC-MEM-003` | `REQ-07` | Member | BVA (usia 5 th) | Login `Admin` | Tgl lahir: `2021-12-22`, Tgl daftar: `2026-12-22` | Tambah Member → Simpan | Data tersimpan (batas bawah valid) | Tersimpan | **Pass** | — |
| `TC-MEM-004` | `REQ-07` | Member | BVA (usia 65 th) | Login `Admin` | Tgl lahir: `1961-12-22`, Tgl daftar: `2026-12-22` | Tambah Member → Simpan | Data tersimpan (batas atas valid) | Tersimpan | **Pass** | — |
| `TC-MEM-005` | `REQ-07` | Member | EP Invalid | Data existing DB | `members.id=5` (`Budi`), `tanggal_lahir=2026-05-06`, `tanggal_daftar=2026-05-19` (**13 hari**) | Cek tabel `members` di phpMyAdmin / uji input `2026-12-10` | Ditolak karena usia < 5 tahun | **Data bayi usia 13 hari sudah lolos tersimpan di DB `sim_mss`** | **Fail** | `DEF-08` (Bukti DB `members.id=5`) |
| `TC-MEM-006` | `REQ-07` | Member | BVA (usia 66 th) | Login `Admin` | Tgl lahir: `1960-12-22`, Tgl daftar: `2026-12-22` | Tambah Member → Simpan | Ditolak karena usia > 65 tahun | Tersimpan tanpa validasi | **Fail** | `DEF-08` |
| `TC-MEM-007` | `REQ-07` | Member | EP Invalid | Login `Admin` | Tgl lahir: `2026-12-25`, Tgl daftar: `2026-12-22` | Tambah Member → Simpan | Ditolak karena `tanggal_lahir > tanggal_daftar` | Tersimpan tanpa validasi | **Fail** | `DEF-08` |
| `TC-MEM-008` | `REQ-08` | Member | BVA (9 digit) | Login `Admin` | `no_hp=081234567` (9 digit) | Tambah Member → Simpan | Ditolak karena `< 10` digit | Tersimpan tanpa validasi | **Fail** | `DEF-09` |
| `TC-MEM-009` | `REQ-08` | Member | EP Invalid | Login `Admin` | `no_hp=08123` (5 digit) | Tambah Member → Simpan | Ditolak karena `< 10` digit | Tersimpan tanpa validasi | **Fail** | `DEF-09` / Video demo |
| `TC-MEM-010` | `REQ-08` | Member | BVA (10 digit) | Login `Admin` | `no_hp=0812345678` (10 digit) | Tambah Member → Simpan | Data tersimpan | Tersimpan | **Pass** | — |
| `TC-MEM-011a` | `REQ-08` | Member | BVA (atas: 13 digit) | Login `Admin` | `no_hp=0812345678901` (13 digit) | Tambah Member → Simpan | Data tersimpan (batas atas valid) | Tersimpan | **Pass** | — |
| `TC-MEM-011b` | `REQ-08` | Member | BVA (atas+1: 14 digit) | Login `Admin` | `no_hp=08123456789012` (14 digit) | Tambah Member → Simpan | Ditolak karena `> 13` digit | Tersimpan tanpa validasi | **Fail** | `DEF-09` |
| `TC-MEM-012` | `REQ-08` | Member | EP Invalid | Login `Admin` | `no_hp=0812abc6789` | Tambah Member → Simpan | Ditolak karena mengandung huruf | Tersimpan tanpa validasi | **Fail** | `DEF-09` |

---

## 4. State Transition Testing — Status Jadwal Kelas (`REQ-03`)

Fungsi `getStatus()` pada `pages/jadwal.php` (baris 50–62) menerapkan transisi status linier berdasarkan perbandingan waktu saat ini (`$now`) terhadap `jam_mulai` (`$start`) dan `jam_selesai` (`$end`).

### 4.1 Diagram Transisi State

```mermaid
stateDiagram-v2
    [*] --> Akan : Jadwal dibuat (now < start)
    Akan --> Berlangsung : Waktu mencapai jam_mulai (start <= now <= end)
    Berlangsung --> Selesai : Waktu melewati jam_selesai (now > end)
    Akan --> Selesai : Transisi anomali bila start > end (tanpa validasi)
    Selesai --> [*]
```

### 4.2 Tabel Transisi (Valid & Invalid)

| Current State | Event / Kondisi | Next State | Valid / Invalid | Catatan |
|---|---|---|---|---|
| `[New]` | Jadwal dibuat dengan `now < start` | `akan` | Valid | Badge oranye (`#f59e0b`) |
| `akan` | Waktu berjalan hingga `start <= now <= end` | `berlangsung` | Valid | Badge hijau (`#22c55e`) |
| `berlangsung` | Waktu berjalan hingga `now > end` | `selesai` | Valid | Badge abu-abu (`#9ca3af`) |
| `selesai` | Waktu berjalan maju terus | `selesai` | Valid (stay) | State terminal |
| `akan` | `start > end` (jadwal terbalik) | `selesai` *(bukan error)* | **Invalid** | Seharusnya ditolak saat input (`REQ-02`) |
| `selesai` | Kembali ke `akan` / `berlangsung` | — *(seharusnya dilarang)* | **Invalid** | Kecuali tanggal diedit ke masa depan |

### 4.3 Test Case State Transition

| TC ID | REQ | Tipe | State Awal | Input / Event | Expected Next State | Actual Result | Status |
|---|---|---|---|---|---|---|---|
| `TC-ST-001` | `REQ-03` | Valid | `[New]` | `start = now + 2 jam`, `end = now + 3 jam` | `akan` | `akan` (via `test_getstatus.php`, timezone PHP `Europe/Berlin`) | **Pass** *(catatan TZ `DEF-03`)* |
| `TC-ST-002` | `REQ-03` | Valid | `akan` | `start = 00:00:00`, `end = 23:59:59` (hari ini) | `berlangsung` | `berlangsung` (via `test_getstatus.php`) | **Pass** |
| `TC-ST-003` | `REQ-03` | Valid | `berlangsung` | `tanggal = kemarin`, `08:00–09:00` | `selesai` | `selesai` (via `test_getstatus.php`) | **Pass** |
| `TC-ST-004` | `REQ-03` | Invalid / Anomali | `[New]` | `tanggal = hari ini`, `mulai = 00:01:00`, `selesai = 00:00:00` (`start > end`) | Input ditolak (error validasi) | Mengembalikan `selesai` tanpa penolakan | **Fail** (`DEF-07`) |
| `TC-ST-005` | `REQ-03` | Validasi WIB | `[New]` | Jadwal hari ini jam `10:00–12:00` WIB, diuji pukul `11:27` WIB | `berlangsung` | PHP `date()` membaca `05:27` (`Europe/Berlin`) → tampil **`akan`** (meleset 6 jam) | **Fail** (`DEF-03`) |

---

## 5. White-Box Testing — Fungsi `getStatus()`

### 5.1 Lokasi & Potongan Kode Asli
- **File:** `pages/jadwal.php` (baris 50–62; kode identik juga terduplikasi di `pages/presensi.php` baris 29–41).

```php
function getStatus($tanggal, $mulai, $selesai){
    $now   = date('Y-m-d H:i:s');            // S1
    $start = $tanggal . ' ' . $mulai;        // S2
    $end   = $tanggal . ' ' . $selesai;      // S3

    if($now < $start){                       // S4 (Decision D1: B1=T, B2=F)
        return "akan";                       // S5
    }elseif($now >= $start && $now <= $end){ // S6 (Decision D2: B3=T, B4=F)
        return "berlangsung";                // S7
    }else{
        return "selesai";                    // S8
    }
}
```

### 5.2 Control Flow Graph (CFG)

```mermaid
flowchart TD
    START([Mulai]) --> S1["S1: $now = date('Y-m-d H:i:s')"]
    S1 --> S2["S2: $start = $tanggal . ' ' . $mulai"]
    S2 --> S3["S3: $end = $tanggal . ' ' . $selesai"]
    S3 --> S4{"S4 (D1): $now < $start ?"}
    S4 -- "B1: True" --> S5["S5: return 'akan'"]
    S4 -- "B2: False" --> S6{"S6 (D2): $now >= $start && $now <= $end ?"}
    S6 -- "B3: True" --> S7["S7: return 'berlangsung'"]
    S6 -- "B4: False" --> S8["S8: return 'selesai'"]
    S5 --> END([Selesai])
    S7 --> END
    S8 --> END
```

**Kompleksitas Siklomatis (`Cyclomatic Complexity`):**
$$V(G) = P + 1 = 2 + 1 = 3$$
*(Terdapat 2 titik keputusan: `D1` dan `D2`, sehingga minimum **3 jalur independen** diperlukan untuk mencakup seluruh cabang.)*

### 5.3 Pemetaan Jalur & Data Uji (Dijalankan via CLI `uas-ukpl/test_getstatus.php`)

- **Runtime terverifikasi:** `PHP 8.2.4`, timezone `Europe/Berlin`, waktu acuan `2026-12-22 06:43:24` *(hasil eksekusi aktual `test_getstatus.php` oleh penguji)*.
- **Daftar Statement (`8`):** `S1, S2, S3, S4, S5, S6, S7, S8`.
- **Daftar Branch (`4`):** `B1 (D1=T)`, `B2 (D1=F)`, `B3 (D2=T)`, `B4 (D2=F)`.

| TC ID | Deskripsi Jalur | Input (`tanggal`, `mulai`, `selesai`) | Expected | Actual (CLI) | Statement Dieksekusi | Branch Dieksekusi | Status |
|---|---|---|---|---|---|---|---|
| `TC-WB-001` | Path 1 (`D1 = T`) | `now + 2 jam`, `now + 3 jam` | `akan` | `akan` | `S1, S2, S3, S4, S5` | `B1` | **Pass** |
| `TC-WB-002` | Path 2 (`D1 = F, D2 = T`) | hari ini, `00:00:00`, `23:59:59` | `berlangsung` | `berlangsung` | `S1, S2, S3, S4, S6, S7` | `B2, B3` | **Pass** |
| `TC-WB-003` | Path 3 (`D1 = F, D2 = F`) | kemarin, `08:00:00`, `09:00:00` | `selesai` | `selesai` | `S1, S2, S3, S4, S6, S8` | `B2, B4` | **Pass** |
| `TC-WB-004` | Edge case (`start > end`) | hari ini, `00:01:00`, `00:00:00` | `selesai` *(sesuai kode saat ini)* | `selesai` | `S1, S2, S3, S4, S6, S8` | `B2, B4` | **Pass** *(temuan validasi `DEF-07`)* |

### 5.4 Perhitungan Coverage
$$\text{Statement Coverage} = \frac{8}{8} \times 100\% = \mathbf{100\%}$$
$$\text{Branch Coverage} = \frac{4}{4} \times 100\% = \mathbf{100\%}$$

> **Catatan Kritis (Condition Coverage):**
> Pada ekspresi majemuk `$now >= $start && $now <= $end`, bila `$now < $start` bernilai `FALSE`, maka secara matematis `$now >= $start` **selalu `TRUE`** (redundant check). Jadi meski *Statement & Branch Coverage* mencapai **100%**, sub-kondisi `$now >= $start` bernilai `FALSE` di dalam `elseif` tidak mungkin tercapai (*infeasible*). Hal ini merupakan observasi kualitas kode yang baik untuk didiskusikan.

---

## 6. Experience-Based Testing (Error Guessing)

Tabel berikut memuat **8 skenario Error Guessing** yang mencakup defect fungsional, skema database, integrasi, keamanan, dan UI.

| TC ID | REQ | Dugaan Kesalahan (*Error Guessing*) | Input / Cara Uji | Expected Result | Actual Result (Verifikasi Nyata) | Status | ID Defect |
|---|---|---|---|---|---|---|---|
| `TC-EG-001` | `REQ-09` | Query `UPDATE` pada Edit Member memiliki kesalahan sintaks/kolom SQL | `member.php:27-35` — klik Edit → Update di browser (dan terverifikasi `mysqli::prepare`) | Data member berhasil diperbarui | **Fatal error di browser:** `Unknown column 'NULLB' in 'field list'` (typo `user_id=NULLB,`) | **Fail** | `DEF-01` |
| `TC-EG-002` | `REQ-05` | Nama kolom primary key di query `UPDATE`/`DELETE` `jadwal.php` tidak sesuai tabel `jadwal` | `jadwal.php:33,40` — verifikasi `mysqli::prepare` terhadap tabel `jadwal` | Baris berdasarkan `jadwal_id` berhasil diperbarui/dihapus | **`PREPARE ERROR [1054]: Unknown column 'id' in 'where clause'`** (PK asli: `jadwal_id`) | **Fail** | `DEF-02` |
| `TC-EG-003` | `REQ-09` | Hitungan *Total Member* di `dashboard.php` tidak sinkron dengan tabel `members` | Bandingkan `SELECT COUNT(*) FROM users WHERE role='Member'` vs `SELECT COUNT(*) FROM members` | Jumlah sama (4 member) | Dashboard Admin menampilkan **2 Member** (`users`), padahal tabel `members` berisi **4** baris | **Fail** | `DEF-04` |
| `TC-EG-004` | `REQ-04` | Handler CRUD `jadwal.php` tidak mengecek role di sisi server | Inspeksi `jadwal.php:18-43` (uji POST/GET sebagai role `Member`) | Server menolak (HTTP 403 / redirect) | Tidak ada pengecekan `$isAdminPelatih` di server; hanya tombol UI yang disembunyikan | **Fail** *(risiko dikonfirmasi statis; uji curl di browser opsional)* | `DEF-05` |
| `TC-EG-005` | `REQ-10` | Input login rentan SQL Injection (*auth bypass*) | Cek read-only query pola `login.php:9` dengan `username = "' OR '1'='1"` | Login ditolak | Query `' OR '1'='1` mengembalikan **1 baris (`role: Admin`)** — autentikasi dapat dilewati | **Fail** | `DEF-10` |
| `TC-EG-006` | `REQ-10` | Input dengan tanda petik tunggal (`'`) merusak query SQL & atribut JS `editData(...)` / risiko XSS | Masukkan `nama_lengkap = "UJI-O'Brien"` pada form Tambah Member di `member.php` | Data tersimpan aman & tampil sebagai teks biasa | **Fatal error saat INSERT (`member.php:16`):** `Uncaught mysqli_sql_exception: You have an error in your SQL syntax ... near 'Brien'` (terkonfirmasi langsung di browser!) | **Fail** | `DEF-11` |
| `TC-EG-007` | *(Integrasi)* | Query `presensi.php` gagal karena nama kolom/ENUM tidak sesuai tabel `presensi` | `presensi.php:47,57` — verifikasi `mysqli::prepare` | Data presensi tersimpan | **`PREPARE ERROR [1054]: Unknown column 'tanggal_presensi' in 'field list'`** + tidak ada `member_id` (NOT NULL) + `'Absen'` tidak ada di ENUM | **Fail** | `DEF-12` |
| `TC-EG-008` | *(Navigasi/UI)* | Tautan sidebar hilang (404) & header mobile tumpang tindih | Klik `Presensi Pribadi` (Member), `Cetak Laporan` (di `jadwal.php`), `Unduh PDF`, & resize viewport ≤ 991px | Semua tautan terbuka & header mobile rapi | File `presensi_pribadi.php`, `laporan.php`, `proses_cetak_laporan.php` tidak ada; `.topbar` (`z-index: 900`) menutupi `.mobile-header` | **Fail** | `DEF-13` |

---

## 7. Ringkasan Coverage & Traceability Matrix

### 7.1 Traceability Matrix (`REQ-xx` → `TC-xx`)

| Requirement | Fitur | Test Case Terkait | Jumlah TC | Status Terverifikasi |
|---|---|---|---|---|
| `REQ-01` | Jadwal | `TC-JDW-001` s.d. `TC-JDW-008` | 8 | 6 Pass (`001,003–006,008`), 2 Fail (`002,007` — `DEF-06`) |
| `REQ-02` | Jadwal | `TC-JDW-009`, `TC-JDW-010`, `TC-ST-004`, `TC-WB-004` | 4 | 3 Fail (`DEF-07`), 1 Pass (edge perilaku asli `TC-WB-004`) |
| `REQ-03` | Jadwal | `TC-ST-001` s.d. `TC-ST-005`, `TC-WB-001` s.d. `TC-WB-004` | 9 | 7 Pass (CLI), 1 Fail (`DEF-03`), 1 Fail (`DEF-07`) |
| `REQ-04` | Jadwal | `TC-EG-004` | 1 | Fail (server-side role check kosong) |
| `REQ-05` | Jadwal | `TC-EG-002` | 1 | Fail (`DEF-02`, Error `1054`) |
| `REQ-06` | Member | *(cek akses halaman sebagai Member/Pelatih — lihat `member.php:5-8`)* | — | Diterapkan di kode (perlu verifikasi browser) |
| `REQ-07` | Member | `TC-MEM-001` s.d. `TC-MEM-007` | 7 | 3 Pass (`001,003,004`), 4 Fail (`002,005,006,007` — `DEF-08`) |
| `REQ-08` | Member | `TC-MEM-001`, `TC-MEM-008` s.d. `TC-MEM-010`, `TC-MEM-011a`, `TC-MEM-011b`, `TC-MEM-012` | 7 | 3 Pass (`001,010,011a`), 4 Fail (`008,009,011b,012` — `DEF-09`) |
| `REQ-09` | Member | `TC-MEM-001`, `TC-EG-001`, `TC-EG-003` | 3 | 1 Pass (`001`), 2 Fail (`DEF-01`, `DEF-04`) |
| `REQ-10` | Keamanan | `TC-EG-005`, `TC-EG-006` | 2 | 2 Fail (`DEF-10`, `DEF-11`) |

### 7.2 Ringkasan Coverage Analisis
- **EP Coverage (terdesain):** 14 partisi (7 pada Jadwal, 7 pada Member) — 100% partisi memiliki minimal 1 test case.
- **BVA Coverage (terdesain):** 3-value BVA diterapkan pada `level` (`0,1,2` dan `4,5,6`), usia member (`4,5,6` dan `64,65,66` — catatan: tambah nilai 6 dan 64 bila ingin lengkap semua titik), serta `no_hp` (`9,10,11` dan `13,14`).
- **State Transition Coverage:** 3 dari 3 state (`akan`, `berlangsung`, `selesai`) & 3 transisi valid + 1 transisi invalid telah dipetakan dan diuji via CLI.
- **White-Box Coverage (`getStatus()`):** **Statement Coverage = 100% (8/8)** dan **Branch Coverage = 100% (4/4)**.

---

## 8. Refleksi: Defect & Ambiguitas yang Ditemukan

1. **Defect Kritis (Blocker/High):**
   - `DEF-01`: Typo `user_id=NULLB,` di `member.php:28` melumpuhkan fitur Edit Member (`Error 1054`).
   - `DEF-02`: Mismatch `WHERE id=` vs PK `jadwal_id` di `jadwal.php:33,40` melumpuhkan Edit & Hapus Jadwal (`Error 1054`).
   - `DEF-03`: Timezone PHP `Europe/Berlin` vs MySQL WIB menyebabkan status jadwal `getStatus()` meleset 6 jam.
   - `DEF-04`: `dashboard.php:83` menghitung `users` (2) alih-alih `members` (4).
   - `DEF-05`: Tidak ada validasi otorisasi server-side pada CRUD `jadwal.php`.
   - `DEF-10`: SQL Injection di `login.php:9` (plus password plaintext) memungkinkan *authentication bypass* menjadi `Admin`.
   - `DEF-12`: Triple mismatch pada `presensi.php` (`tanggal_presensi`, missing `member_id`, `'Absen'` tidak ada di ENUM).
   - `DEF-13`: Halaman `presensi_pribadi.php`, `laporan.php`, `proses_cetak_laporan.php` hilang (404) dan header mobile tertutup `.topbar`.
2. **Defect Validasi Data (Medium):**
   - `DEF-06`, `DEF-07`, `DEF-08`, `DEF-09`: Tidak adanya validasi `level`, `jam_mulai < jam_selesai`, usia member (terbukti ada data bayi 13 hari di `members.id=5`), dan panjang/format `no_hp`.
   - `DEF-11`: Terbukti langsung di browser — input `UJI-O'Brien` menyebabkan *fatal error* SQL syntax (`member.php:16`) karena tidak memakai prepared statement, serta risiko error JS & XSS karena output tanpa escaping (`htmlspecialchars` / `json_encode`).
3. **Ambiguitas Test Basis (Pelajaran dari ISTQB):**
   - Ketiadaan dokumen SRS/requirement tertulis dan file `.sql` di repositori membuat penguji harus mengekstrak aturan dari kode & database. Batas angka `level`, usia member, dan panjang `no_hp` seharusnya dikonfirmasi dengan pemilik produk (*stakeholder*) sejak tahap *Test Analysis* sebelum implementasi selesai.
