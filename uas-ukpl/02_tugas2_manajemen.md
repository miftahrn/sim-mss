# TUGAS 2: DOKUMEN MANAJEMEN AKTIVITAS PENGUJIAN
## Penerapan ISTQB CTFL v4.0.1 (Bab 5) pada Aplikasi SIM-MSS

| Atribut | Informasi |
|---|---|
| Mata Kuliah | Pengujian Perangkat Lunak (S1 Informatika — UPN "Veteran" Yogyakarta) |
| Acuan | ISTQB CTFL v4.0.1 — Chapter 5 (*Managing the Test Activities*) |
| Aplikasi | **SIM-MSS** (*Muslimah Swimming Squad*) |
| Kelompok | `[Isi Nama Kelompok]` |
| Anggota | `[Nama 1 / NIM]`, `[Nama 2 / NIM]`, `[Nama 3 / NIM]` |
| Dosen Pengampu | `[Isi Nama Dosen]` |
| Periode Estimasi | 3 Minggu (estimasi perencanaan akademik UAS) |

> **Target Panjang PDF:** 6–10 halaman.
> **Transparansi Data:** Sesuai ketentuan Slide 7 PPT, angka **estimasi effort, jadwal, dan metrik pada Test Progress Report** diberi label **Simulasi / Estimasi**, sedangkan temuan defect (`DEF-01` s.d. `DEF-13`) dan hasil eksekusi CLI merupakan **temuan aktual terverifikasi** pada `sim_mss` tanggal 22 Desember 2026.

---

## 1. Ringkasan Proyek & Tujuan Pengujian

**SIM-MSS** adalah sistem informasi operasional klub renang Muslimah yang dibangun menggunakan PHP `8.2.4` dan MariaDB `10.4.28-MariaDB` dengan 3 peran pengguna (`Admin`, `Pelatih`, `Member`). Pengujian dilakukan terhadap *baseline* lokal tanpa melakukan perubahan kode sumber agar kualitas produk apa adanya dapat diukur secara objektif.

**Tujuan Pengujian (Test Objectives):**
1. Memverifikasi fungsionalitas inti dan validasi input pada fitur **Manajemen Jadwal (`jadwal.php`)** dan **Manajemen Member (`member.php`)** dengan target **100% Statement & Branch Coverage** pada fungsi `getStatus()`.
2. Menemukan defect kritis terkait inkonsistensi skema database, validasi bisnis, dan keamanan dasar (`SQLi`, `Broken Access Control`, `XSS`) sebelum rekomendasi rilis dibuat.
3. Menghasilkan rekomendasi keputusan rilis berbasis bukti (*exit criteria*, jumlah defect terbuka, dan skor risiko produk).

---

## 2. Test Plan Ringkas

### 2.1 Scope Pengujian
- **In-Scope:**
  - `pages/jadwal.php` (tampil, filter, tambah, edit, hapus, transisi status `getStatus()`, hak akses role).
  - `pages/member.php` (akses Admin, tampil, tambah, edit, hapus, validasi tanggal lahir/no HP/status, sinkronisasi angka ke `dashboard.php`).
  - Pemeriksaan integrasi minimal pada `pages/login.php`, `pages/dashboard.php`, dan navigasi sidebar (`presensi.php` & `cetak_laporan.php` hanya dicatat sebagai blocker/observasi integrasi).
- **Out-of-Scope:**
  - Penyelesaian/implementasi fitur baru (pembuatan PDF laporan & checkout transaksi).
  - Pengujian performa/beban tinggi (*load & stress testing*).
  - Perbaikan source code aplikasi (di luar siklus pengujian UAS).

### 2.2 Test Approach (Strategi Pengujian)
- **Level pengujian:** Component/Unit (fungsi `getStatus()` via CLI PHP), Integration (PHP ↔ MariaDB `sim_mss`), dan System Testing (Black-box melalui browser).
- **Teknik:** Equivalence Partitioning (EP), 3-value Boundary Value Analysis (BVA), State Transition, White-box (CFG, Statement & Branch Coverage), dan Experience-based (*Error Guessing*).
- **Pendekatan:** *Risk-based testing* — fitur dengan risiko kerusakan data & keamanan tertinggi diuji lebih awal dan lebih dalam.

### 2.3 Environment, Data & Peran
- **Environment:** XAMPP lokal Windows (`localhost`), PHP `8.2.4` (timezone terdeteksi: `Europe/Berlin`), MariaDB `10.4.28-MariaDB`, browser Chrome/Edge + DevTools, VS Code, OBS Studio.
- **Data uji:** Menggunakan database `sim_mss` lokal (sudah di-backup dalam arsip ZIP) dengan penanda data uji berprefiks `UJI-`.
- **Peran tim:**
  - *Test Manager / Koordinator:* `[Nama 1]` — Test Plan, Risk Register, Monitoring & Completion Report.
  - *Test Analyst:* `[Nama 2]` — Requirement, EP/BVA, State Transition, White-box CFG, Traceability.
  - *Test Executor & Video Presenter:* `[Nama 3]` — Eksekusi browser/CLI, pengumpulan screenshot defect, rekam video demo.

### 2.4 Entry Criteria & Exit Criteria

| Kategori | Kriteria |
|---|---|
| **Entry Criteria** *(syarat mulai uji)* | 1. Source code aplikasi dan database `sim_mss` tersedia dan telah di-backup.<br>2. Service Apache & MySQL XAMPP berjalan normal (port `3306` aktif).<br>3. Akun uji `Admin`, `Pelatih`, dan `Member` tersedia.<br>4. Lembar Kerja A & B serta daftar test case (`TC-xx`) telah disetujui kelompok. |
| **Exit Criteria** *(syarat selesai/layak rilis)* | 1. Minimal **90%** test case terencana telah dieksekusi.<br>2. **100%** Statement & Branch Coverage tercapai pada fungsi `getStatus()`.<br>3. **0 defect *Critical/Blocker*** yang masih terbuka.<br>4. Pass rate test case prioritas tinggi (risiko *Critical*) mencapai **100%**.<br>5. Test Completion Report & bukti pengujian lengkap telah ditinjau kelompok. |

---

## 3. Estimasi Effort & Jadwal Pengujian

### 3.1 Three-Point Estimation (Data Estimasi — Satuan: Jam-Orang)
Rumus ISTQB:
$$E = \frac{O + 4M + P}{6}$$
dengan `O` = Optimistic, `M` = Most Likely, `P` = Pessimistic.

| Aktivitas / Fitur | O (jam) | M (jam) | P (jam) | E = (O+4M+P)/6 | Keterangan Asumsi |
|---|---:|---:|---:|---:|---|
| Reconnaissance, backup & setup environment | 2 | 3 | 5 | **3,17** | Tanpa file `.sql` resmi di repo |
| Analisis & desain test case `jadwal.php` (EP, BVA, ST, WB) | 3 | 5 | 8 | **5,17** | Termasuk CFG & script PHP CLI |
| Analisis & desain test case `member.php` (EP, BVA, EG) | 2 | 4 | 6 | **4,00** | Mengidentifikasi ambiguitas usia & no HP |
| Eksekusi pengujian (browser, SQL verify, screenshot) | 3 | 4 | 7 | **4,33** | Termasuk pencatatan defect aktual |
| Penyusunan Test Plan, Risk Register & Laporan (Tugas 2) | 3 | 4 | 6 | **4,17** | Termasuk perhitungan metrik & simulasi |
| Persiapan charter, rekam & edit Video Demo (Tugas 3) | 2 | 4 | 7 | **4,17** | Target durasi 5–8 menit + upload |
| Review silang & finalisasi PDF | 1 | 2 | 4 | **2,17** | Cek konsistensi & traceability |
| **Total Estimasi Effort** | **16** | **26** | **43** | **27,18 jam** | Dibulatkan **~27 jam-orang** |

### 3.2 Jadwal Pengujian (3 Minggu — Estimasi)

| Minggu | Fase Aktivitas ISTQB | Output Utama | PIC |
|---|---|---|---|
| **Minggu 1** | *Test Planning & Analysis* | Baseline env, Reconnaissance DB, Lembar Kerja A & B, daftar `REQ-01..REQ-10` | `[Nama 1, Nama 2]` |
| **Minggu 2** | *Test Design & Implementation* | Tabel EP/BVA, State Transition, CFG & script `test_getstatus.php`, Risk Register, Prioritisasi | `[Nama 2, Nama 3]` |
| **Minggu 3** | *Test Execution, Monitoring & Completion* | Eksekusi test case browser, Progress & Completion Report, Video Demo (Tugas 3), Final PDF | Seluruh anggota |

---

## 4. Risk Register (Project Risk & Product Risk)

Skala (Slide 11 PPT): `P = Probability (1–5)`, `I = Impact (1–5)`, `Skor = P × I` → **1–6 Low · 8–12 Medium · 15–25 Critical**.

### 4.1 Project Risks (4 Risiko)

| ID | Deskripsi Risiko | P | I | Skor | Kategori | Strategi Mitigasi |
|---|---|---:|---:|---:|---|---|
| `R-PRJ-01` | Tidak adanya dokumen SRS/requirement tertulis & file `.sql` resmi menyulitkan penentuan *test oracle* | 4 | 4 | **16** | Critical | Melakukan *reconnaissance* source code + `SHOW CREATE TABLE`, mencatat semua asumsi batas sebagai *ambiguity* |
| `R-PRJ-02` | Keterbatasan waktu UAS & koordinasi jadwal anggota kelompok | 3 | 4 | **12** | Medium | Membagi peran jelas dan memfokuskan cakupan uji pada 2 fitur bernilai tertinggi (`jadwal.php` & `member.php`) |
| `R-PRJ-03` | Data pada database lokal berubah/rusak saat menjalankan skenario Edit/Hapus | 3 | 4 | **12** | Medium | Mengandalkan backup ZIP sebelum uji, memakai prefiks `UJI-` untuk seluruh data uji baru |
| `R-PRJ-04` | Perbedaan konfigurasi lokal (timezone PHP `Europe/Berlin` vs MySQL WIB, versi PHP) | 4 | 2 | **8** | Medium | Mendokumentasikan baseline versi & menjalankan eksekusi/demo final di 1 perangkat utama |

### 4.2 Product Risks (4 Risiko)

| ID | Deskripsi Risiko | P | I | Skor | Kategori | Strategi Mitigasi |
|---|---|---:|---:|---:|---|---|
| `R-PRD-01` | Kegagalan fatal CRUD akibat inkonsistensi kode & skema DB (`NULLB` di `member.php`, `id` vs `jadwal_id` di `jadwal.php`, `tanggal_presensi` di `presensi.php`) | 5 | 5 | **25** | Critical | Uji CRUD paling awal (Prioritas 1), konfirmasi dengan `mysqli::prepare`, laporkan sebagai *Blocker* |
| `R-PRD-02` | Celah keamanan kritis: SQL Injection login/CRUD, password plaintext, Broken Access Control, XSS | 5 | 5 | **25** | Critical | Uji skenario keamanan aman di lokal (`error guessing`), jadikan syarat mutlak *release gate* |
| `R-PRD-03` | Status jadwal `getStatus()` meleset 6 jam akibat timezone `Europe/Berlin` & tidak ada validasi `jam_mulai < jam_selesai` | 4 | 4 | **16** | Critical | Terapkan White-box & State Transition terhadap waktu aktual WIB; rekomendasikan konfigurasi `Asia/Jakarta` |
| `R-PRD-04` | Kualitas data rendah & ketidaksinkronan informasi (usia bayi 13 hari diterima; *Total Member* dashboard `2` vs tabel `members` `4`) | 4 | 3 | **12** | Medium | Uji EP/BVA pada tanggal lahir/no HP serta rekonsiliasi jumlah antar halaman |

---

## 5. Prioritisasi Test Case

Prioritas ditentukan berdasarkan **Risk Score** (`P × I`) dan **Business Impact**:

| Prioritas | Kelompok Test Case | Risiko Terkait | Alasan Urutan |
|---|---|---|---|
| **P1 — Critical (Uji Pertama)** | `TC-EG-001` (Edit Member `NULLB`), `TC-EG-002` (Update/Delete Jadwal `id` vs `jadwal_id`), `TC-EG-005` (SQLi Login), `TC-EG-004` (Broken Access Control Jadwal), `TC-EG-007` (Presensi schema error) | `R-PRD-01` (25), `R-PRD-02` (25) | Menghentikan alur bisnis utama (*showstopper*) & membuka risiko pengambilalihan akun `Admin`. |
| **P2 — High** | `TC-WB-001..004`, `TC-ST-001..005` (`getStatus()` & timezone WIB), `TC-JDW-009..010` (`jam_mulai >= jam_selesai`) | `R-PRD-03` (16) | Menentukan kebenaran informasi jadwal yang dilihat seluruh pengguna setiap hari. |
| **P3 — Medium** | `TC-MEM-001..012`, `TC-JDW-001..008`, `TC-EG-003` (Total Member), `TC-EG-006` (XSS/petik) | `R-PRD-04` (12) | Menjaga integritas data member/jadwal dan pengalaman pengguna saat input tidak wajar. |
| **P4 — Low / Observasi** | `TC-EG-008` (link sidebar 404 & tampilan header mobile bertumpuk) | Integrasi / Usability | Memengaruhi navigasi sekunder dan kenyamanan tampilan layar kecil; didokumentasikan sebagai perbaikan iterasi berikutnya. |

---

## 6. Test Progress Report (Rekap Eksekusi Aktual — 22 Desember 2026)

> **Catatan Sumber Data:** Angka di bawah ini adalah **rekap eksekusi nyata** dari Tugas 1 (`browser` + `PHP CLI` + `mysqli::prepare`/inspeksi statis untuk item integrasi).

- **Lingkup:** **40 Test Case Terencana** (`10` Jadwal EP/BVA + `13` Member EP/BVA [`011` dipecah `011a`/`011b`] + `5` State Transition + `4` White-box + `8` Error Guessing).

| Metrik | Nilai (Aktual) | Rumus / Keterangan |
|---|---:|---|
| Total Test Case Terencana | **40** | Seluruh `TC-JDW`, `TC-MEM`, `TC-ST`, `TC-WB`, `TC-EG` |
| Executed (Sudah Dieksekusi / Diverifikasi) | **40** | Seluruh TC memiliki hasil verifikasi |
| Not Executed (`Not Run`) | **0** | — |
| Pass | **18** | `TC-JDW`: 6 (`001,003–006,008`), `TC-MEM`: 5 (`001,003,004,010,011a`), `TC-ST`: 3 (`001–003`), `TC-WB`: 4 (`001–004`) |
| Fail | **22** | `TC-JDW`: 4 (`002,007,009,010`), `TC-MEM`: 8 (`002,005–009,011b,012`), `TC-ST`: 2 (`004,005`), `TC-EG`: 8 (`001–008`) |
| Blocked | **0** | — |
| **Execution Progress** | **100,00%** | `40 / 40 × 100%` |
| **Pass Rate (terhadap Executed)** | **45,00%** | `18 / 40 × 100%` |
| **White-box Coverage (`getStatus()`)** | **100%** | Aktual terverifikasi via CLI (`8/8` stmt, `4/4` branch) |

**Status terhadap Exit Criteria:**
- Execution Progress `100,00%` → **Tercapai** (target ≥ 90%).
- White-box Coverage `100%` → **Tercapai** (aktual).
- Pass Rate Prioritas Tinggi (P1) = `0%` → **BELUM tercapai** (target = 100%).
- Defect *Critical* terbuka → **BELUM tercapai** (target = 0).

---

## 7. Test Completion Report & Rekomendasi Rilis

### 7.1 Ringkasan Eksekusi & Hasil
Pengujian berbasis risiko pada aplikasi **SIM-MSS** berhasil memetakan alur kerja, mengonfirmasi cakupan kode **100% Statement & Branch** pada fungsi `getStatus()` (melalui eksekusi CLI nyata `uas-ukpl/test_getstatus.php`), serta membuktikan keberadaan **defect kritis** yang menghalangi operasional dasar aplikasi melalui verifikasi skema MariaDB `10.4.28` dan perintah `mysqli::prepare` (tanpa mengubah kode asli).

### 7.2 Daftar Defect Terbuka (Terverifikasi Aktual)

| Defect ID | Ringkasan | Modul | Severity | Status |
|---|---|---|---|---|
| `DEF-01` | Typo `user_id=NULLB,` menyebabkan Edit Member gagal (`Error 1054`) | `member.php:28` | **Critical** | Open |
| `DEF-02` | Query `UPDATE`/`DELETE` memakai `WHERE id=` padahal PK tabel adalah `jadwal_id` (`Error 1054`) | `jadwal.php:33,40` | **Critical** | Open |
| `DEF-03` | Timezone PHP `Europe/Berlin` menyebabkan `getStatus()` meleset 6 jam dari WIB | Env / `jadwal.php:51` | **High** | Open |
| `DEF-04` | Dashboard Admin menampilkan *Total Member* = `2` (tabel `users`), bukan `4` (tabel `members`) | `dashboard.php:83` | **Medium** | Open |
| `DEF-05` | Tidak ada pengecekan role server-side pada handler tambah/edit/hapus jadwal | `jadwal.php:18-43` | **Critical** | Open |
| `DEF-06..09` | Tidak ada validasi server/client untuk `level`, `jam_mulai < jam_selesai`, usia member (bukti data 13 hari di `members.id=5`), dan `no_hp` | `jadwal.php`, `member.php` | **Medium** | Open |
| `DEF-10` | SQL Injection (`' OR '1'='1` → `Admin`) & password plaintext pada login | `login.php:9` | **Critical** | Open |
| `DEF-11` | Input petik tunggal (`UJI-O'Brien`) memicu *fatal error* SQL syntax (`member.php:16`) & risiko XSS | `member.php`, `jadwal.php` | **High** | Open |
| `DEF-12` | `presensi.php` gagal insert (`tanggal_presensi` tidak ada, kurang `member_id`, `'Absen'` tidak ada di ENUM) | `presensi.php:47,57` | **Critical** | Open |
| `DEF-13` | File `presensi_pribadi.php`, `laporan.php`, `proses_cetak_laporan.php` hilang (404) & `.topbar` menutupi `.mobile-header` | Sidebar / `dashboard.css` | **High / Medium** | Open |

### 7.3 Keterbatasan Pengujian
1. Pengujian dilakukan tanpa dokumen spesifikasi kebutuhan formal (SRS), sehingga batas BVA (`level`, usia, `no_hp`) memakai asumsi domain yang harus dikonfirmasi ke *stakeholder*.
2. Beberapa skenario `TC-JDW` / `TC-MEM` pada laporan ini perlu dilengkapi screenshot eksekusi browser saat pengumpulan PDF final.
3. Fitur `transaksi.php` dan `cetak_laporan.php` belum selesai secara backend sehingga tidak dapat diuji *end-to-end*.

### 7.4 Rekomendasi Keputusan Rilis

> **KEPUTUSAN: TUNDA RILIS (*DELAY RELEASE*)**

**Alasan berdasarkan Exit Criteria:**
1. **Defect Critical belum = 0:** Fitur inti **Edit Member**, **Edit/Hapus Jadwal**, dan **Presensi** langsung gagal (`MySQL Error 1054`), sementara celah **SQL Injection** di `login.php` dan **Broken Access Control** di `jadwal.php` memungkinkan penyalahgunaan hak akses `Admin`/`Pelatih`.
2. **Pass Rate Prioritas Tinggi (P1) belum memenuhi 100%:** Hampir seluruh skenario P1 mengalami kegagalan fatal.
3. **Integritas data & informasi belum akurat:** Timezone status jadwal meleset 6 jam dan angka *Total Member* di Dashboard tidak cocok dengan data tabel `members`.

**Rencana Tindak Lanjut Sebelum Rilis Ulang (*Re-testing*):**
1. Perbaiki `DEF-01` (`NULLB` → `NULL` / pertahankan `user_id`), `DEF-02` (`id` → `jadwal_id`), dan `DEF-12` (sesuaikan kolom `presensi` + ENUM).
2. Terapkan *prepared statements*, `password_hash()`/`password_verify()`, `htmlspecialchars()`, dan validasi role server-side (`DEF-05`, `DEF-10`, `DEF-11`).
3. Set `date_default_timezone_set('Asia/Jakarta')` dan sinkronkan query *Total Member* di `dashboard.php` (`DEF-03`, `DEF-04`).
4. Lakukan *regression testing* terhadap seluruh test case `P1` dan `P2` hingga **0 defect Critical terbuka**.
