# PANDUAN & NASKAH VIDEO DEMO (TUGAS 3)
## UAS Pengujian Perangkat Lunak — SIM-MSS (Target Durasi: 6–7 Menit)

> **Acuan Slide 8–9 PPT:**
> - Durasi wajib: **5–8 menit** (screen recording + suara narasi; wajah opsional).
> - Aplikasi **wajib berjalan nyata** (bukan slide/mockup).
> - Data uji **harus sama** dengan tabel Test Case di Dokumen Tugas 1.
> - **Menunjukkan bug/defect asli bernilai lebih tinggi** daripada semua *Pass*.
> - Format upload: MP4 / link YouTube *Unlisted* / Google Drive (*"siapa saja yang punya link"*).

---

## 1. Checklist Persiapan Sebelum Tekan Tombol *Record*

- [ ] **XAMPP:** Apache & MySQL menyala hijau (`http://localhost/sim-mss/sim-mss/` bisa dibuka).
- [ ] **Backup database `sim_mss`:** sudah aman (file ZIP/SQL ada).
- [ ] **Siapkan tab browser:**
  1. Tab 1: `http://localhost/sim-mss/sim-mss/pages/login.php` (mulai dari halaman login atau sudah login sebagai `admin`).
  2. Tab 2: `http://localhost/phpmyadmin` → database `sim_mss` → tabel `members` (untuk verifikasi cepat data & tunjukkan baris `id=5` bayi 13 hari!).
- [ ] **Siapkan VS Code / Terminal (opsional tapi keren):**
  - Terminal siap di folder `c:\xampp\htdocs\sim-mss\sim-mss` untuk 1 perintah demo CLI:
    ```powershell
    C:\xampp\php\php.exe uas-ukpl\test_getstatus.php
    ```
  - VS Code membuka `pages/member.php` di baris `26–35` (menunjukkan penyebab `user_id=NULLB`).
- [ ] **Jangan tampilkan password di layar / suara.** (Ketik cepat atau login terlebih dulu lalu jelaskan kamu login sebagai `Admin`.)
- [ ] **Matikan notifikasi Windows** (*Do Not Disturb* / *Focus Assist*) dan perbesar zoom browser ke **110–125%** agar teks jelas terbaca.
- [ ] **Cek audio mic** di OBS (rekam uji 5 detik dulu).

---

## 2. Naskah & Langkah Layar Per Segmen (~6:45 Menit)

### `[00:00 – 00:45]` Segmen 1 — Perkenalan
**Layar:** Tampilkan halaman **Dashboard** SIM-MSS (`http://localhost/sim-mss/sim-mss/pages/dashboard.php`) yang sudah login sebagai `admin`.

**Naskah lisan (contoh natural):**
> "Assalamu'alaikum / halo, perkenalkan kami dari kelompok `[nama kelompok]`, mata kuliah Pengujian Perangkat Lunak. Pada video ini saya `[nama kamu]` akan mendemokan penerapan teknik pengujian ISTQB pada aplikasi proyek RBPL kami, yaitu **SIM-MSS (Muslimah Swimming Squad)**.
> Fitur yang saya uji adalah **Manajemen Data Member (`member.php`)** dan sedikit integrasinya dengan **Dashboard** serta **Manajemen Jadwal (`jadwal.php`)**."

---

### `[00:45 – 01:30]` Segmen 2 — Teknik & Alasan Pemilihan
**Layar:** Tetap di Dashboard atau klik menu sidebar `☰` → arahkan kursor ke menu **Member** (`pages/member.php`).

**Naskah lisan:**
> "Teknik yang saya demokan adalah **Equivalence Partitioning (EP), Boundary Value Analysis (BVA)**, dan **Error Guessing**. Kenapa teknik ini dipilih? Karena halaman **Data Member** memiliki beberapa field input seperti tanggal lahir, tanggal daftar, dan nomor HP yang seharusnya punya batas validasi, sekaligus kami menemukan potensi defect nyata di kode pengelolaan member dan jadwal. Di akhir nanti saya juga tunjukkan secara singkat hasil eksekusi **White-Box CLI** pada fungsi `getStatus()`."

---

### `[01:30 – 02:45]` Segmen 3 — Test Case 1: Kondisi Valid (`TC-MEM-001`)
**Layar:** Klik menu **Member** → klik tombol **➕ Tambah Member**.

**Data uji yang diketik (persis seperti Tugas 1):**
- Nama Lengkap: `UJI-Siti Aisyah`
- Tanggal Lahir: `2004-06-15` *(usia 22 tahun — valid)*
- Alamat: `Jl. Uji No. 1`
- No HP: `081234567890` *(12 digit angka — valid)*
- Tanggal Daftar: `2026-12-22`
- Status Member: `Aktif`

Klik **Simpan**.

**Naskah lisan:**
> "Pertama saya jalankan **TC-MEM-001** untuk partisi valid. Di sini usianya 22 tahun dan nomor HP 12 digit angka. *Expected result*-nya data berhasil disimpan dan muncul di tabel member. Sekarang saya klik Simpan... nah, data `UJI-Siti Aisyah` berhasil masuk ke tabel. Artinya **TC-MEM-001 berstatus PASS**."

---

### `[02:45 – 04:00]` Segmen 4 — Test Case 2: Kondisi Invalid / Boundary (`TC-MEM-005` & `TC-MEM-009`)
**Layar:** Klik **➕ Tambah Member** lagi.

**Data uji yang diketik:**
- Nama Lengkap: `UJI-Bayi Test`
- Tanggal Lahir: `2026-12-10` *(usia 12 hari — invalid, di bawah batas asumsi 5 tahun)*
- Alamat: `Jl. Uji No. 2`
- No HP: `08123` *(5 digit — invalid, di bawah batas asumsi 10 digit)*
- Tanggal Daftar: `2026-12-22`
- Status Member: `Aktif`

Klik **Simpan**.

**Naskah lisan:**
> "Berikutnya saya uji skenario invalid & batas bawah, yaitu **usia di bawah 5 tahun** dan **nomor HP kurang dari 10 digit**. Berdasarkan *expected result* di dokumen Tugas 1, sistem seharusnya **menolak** dan menampilkan pesan validasi. Mari kita klik Simpan...
> Ternyata data **`UJI-Bayi Test` tetap tersimpan!** Tidak ada validasi tanggal lahir maupun panjang nomor HP, baik di sisi browser maupun server. Ini cocok dengan temuan di database asli sebelumnya, yaitu baris `Budi` yang berumur 13 hari. Jadi test case ini berstatus **FAIL**."

*(Opsional: tunjukkan sebentar tab phpMyAdmin tabel `members` baris `id=5` `Budi` kalau ingin bukti makin kuat.)*

---

### `[04:00 – 05:25]` Segmen 5 — Defect Kritis: Edit Member (`TC-EG-001` / `DEF-01`) & SQL Injection/Petik (`TC-EG-006` / `DEF-11`)
**Layar:**
1. Pada baris **`UJI-Siti Aisyah`**, klik tombol **Edit** → ubah Alamat menjadi `Jl. Uji Revisi No. 9` → klik **Update**.
   - **Hasil aktual:** Muncul fatal error PHP/MySQL `Unknown column 'NULLB' in 'field list'`.
2. *(Opsional 15–20 detik — sangat kuat!)* Kembali ke **Member** → klik **➕ Tambah Member** → masukkan nama `UJI-O'Brien` (data lain dummy: alamat `Jl. Uji No. 3`, no HP `081234567890`) → klik **Simpan**.
   - **Hasil aktual:** Muncul fatal error `You have an error in your SQL syntax ... near 'Brien'` pada `pages/member.php:16`!

**Naskah lisan:**
> "Sekarang saya masuk ke teknik **Error Guessing**. Pertama, saya uji fitur **Edit Member (`TC-EG-001`)**. Saya ubah alamat `UJI-Siti Aisyah` lalu klik Update... *expected result*-nya data terperbarui.
> Dan lihat hasilnya: muncul **fatal error `Unknown column 'NULLB' in 'field list'`**. Karena saya buka juga source code di `pages/member.php` baris 28..." *(pindah sebentar ke VS Code, sorot baris `user_id=NULLB,`)* "...terlihat ada typo penulisan `NULLB` yang seharusnya `NULL`. Ini defect **Critical (`DEF-01`)**.
> Selain itu, saat saya uji input dengan tanda petik tunggal seperti `UJI-O'Brien` (`TC-EG-006`), aplikasi langsung *crash* dengan error SQL syntax di `pages/member.php:16` karena query belum memakai *prepared statement* (`DEF-11`)."

---

### `[05:15 – 06:05]` Segmen 6 — Defect Tambahan: Dashboard & Jadwal (`DEF-04`, `DEF-02`, & Bonus CLI)
**Layar:**
1. Kembali ke browser → buka **Dashboard** → tunjukkan kartu **Total Member**.
   - **Narasi:** "Di halaman Member tadi sudah bertambah datanya, tapi di Dashboard Admin angka **Total Member** masih menampilkan **2 Member**, karena query di `dashboard.php` baris 83 menghitung tabel `users`, bukan tabel `members` (`DEF-04`)."
2. *(Cepat, 15–20 detik)* Buka menu **Jadwal** → coba klik **Hapus** pada salah satu data uji *(**PERINGATAN:** klik Hapus aman karena query memakai `WHERE id=` sehingga gagal `Unknown column 'id'` — tidak menghapus data asli! Atau cukup tunjukkan pesan error-nya).*
   - **Narasi:** "Hal serupa terjadi di `jadwal.php`: saat tombol Hapus ditekan, muncul error `Unknown column 'id' in 'where clause'` karena primary key tabel `jadwal` aslinya adalah `jadwal_id` (`DEF-02`)."
3. *(Opsional 20 detik — nilai tambah!)* Buka Terminal VS Code, jalankan:
   ```powershell
   C:\xampp\php\php.exe uas-ukpl\test_getstatus.php
   ```
   - **Narasi:** "Sebagai bukti tambahan White-box pada fungsi `getStatus()`, script CLI ini menjalankan 4 skenario dan membuktikan **Statement Coverage 100% (8/8)** dan **Branch Coverage 100% (4/4)**. Terlihat juga timezone PHP masih `Europe/Berlin`, selisih 6 jam dari WIB (`DEF-03`)."

---

### `[06:05 – 06:45]` Segmen 7 — Perbandingan Expected vs Actual & Kesimpulan
**Layar:** Kembali ke tabel Ringkasan / Dashboard.

**Naskah lisan:**
> "Sebagai kesimpulan: dari demonstrasi tadi, skenario valid tambah member **PASS**, sedangkan skenario validasi usia/nomor HP **FAIL**, Edit Member **FAIL** (`DEF-01: NULLB`), input tanda petik `UJI-O'Brien` **FAIL** (`DEF-11: SQL syntax error`), sinkronisasi Total Member di Dashboard **FAIL** (`DEF-04`), serta Edit/Hapus Jadwal **FAIL** (`DEF-02: id vs jadwal_id`).
> Oleh karena masih terdapat beberapa defect **Critical** yang terbuka, rekomendasi kami pada Tugas 2 adalah **Tunda Rilis (*Delay Release*)** sampai perbaikan selesai dan dilakukan *regression testing*.
> Terima kasih atas perhatiannya, wassalamu'alaikum."

---

## 3. Bersihkan Data Uji Setelah Selesai Rekam
Supaya database `sim_mss` kembali bersih seperti semula, hapus dua baris uji tadi lewat phpMyAdmin (atau query berikut):
```sql
DELETE FROM members WHERE nama_lengkap LIKE 'UJI-%';
```

## 4. Checklist Sebelum Upload & Submit
- [ ] Durasi video final berada di rentang **5–8 menit**.
- [ ] Suara jelas dan data uji sama persis dengan `01_tugas1_analisis.md`.
- [ ] Tidak ada password / kredensial sensitif yang tampil di layar.
- [ ] Link YouTube *Unlisted* / Google Drive sudah diset **"Siapa saja yang memiliki link dapat melihat"** dan dites dari tab *incognito*/akun lain.
