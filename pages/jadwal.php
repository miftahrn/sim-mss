<?php
session_start();
include '../config/config.php';

$role = $_SESSION['role'] ?? '';
$isAdminPelatih = ($role == 'Admin' || $role == 'Pelatih');

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

/* ================= CRUD ================= */

// TAMBAH
if(isset($_POST['tambah'])){
    mysqli_query($conn, "INSERT INTO jadwal (level,nama_kelas,tanggal,jam_mulai,jam_selesai)
    VALUES ('$_POST[level]','$_POST[nama_kelas]','$_POST[tanggal]','$_POST[jam_mulai]','$_POST[jam_selesai]')");
    header("Location: jadwal.php");
    exit;
}

// EDIT
if(isset($_POST['edit'])){
    mysqli_query($conn, "UPDATE jadwal SET
        level='$_POST[level]',
        nama_kelas='$_POST[nama_kelas]',
        tanggal='$_POST[tanggal]',
        jam_mulai='$_POST[jam_mulai]',
        jam_selesai='$_POST[jam_selesai]'
        WHERE id='$_POST[id]'");
    header("Location: jadwal.php");
    exit;
}

// HAPUS
if(isset($_GET['hapus'])){
    mysqli_query($conn, "DELETE FROM jadwal WHERE id='$_GET[hapus]'");
    header("Location: jadwal.php");
    exit;
}

// DATA
$query = mysqli_query($conn, "SELECT * FROM jadwal ORDER BY tanggal ASC");
?>

<?php
function getStatus($tanggal, $mulai, $selesai){
    $now = date('Y-m-d H:i:s');
    $start = $tanggal . ' ' . $mulai;
    $end = $tanggal . ' ' . $selesai;

    if($now < $start){
        return "akan";
    }elseif($now >= $start && $now <= $end){
        return "berlangsung";
    }else{
        return "selesai";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Jadwal</title>
<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
/* TAMBAHAN MINIMAL (AMAN) */
.table-jadwal {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin-top: 15px;
    overflow: hidden;
    border-radius: 8px;
}

.table-jadwal th,
.table-jadwal td {
    padding: 10px;
    text-align: center;
    border: none;
    color: white;
}

.table-jadwal th {
    background: #24a6d8;
    font-weight: 600;
}

.table-jadwal tbody tr:nth-child(odd) td {
    background: #1688c8;
}

.table-jadwal tbody tr:nth-child(even) td {
    background: #2aa6d6;
}

.table-jadwal th:nth-child(1),
.table-jadwal td:nth-child(1) { width: 10%; }

.table-jadwal th:nth-child(2),
.table-jadwal td:nth-child(2) { width: 25%; }

.table-jadwal th:nth-child(3),
.table-jadwal td:nth-child(3) { width: 35%; }

.table-jadwal th:nth-child(4),
.table-jadwal td:nth-child(4) { width: 30%; }

.aksi-btn {
    display: flex;
    justify-content: center;
    gap: 6px;
    margin-top: 5px;
}

.btn {
    padding: 6px 10px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.2s;
}

.btn:hover {
    transform: scale(1.05);
}

.btn-tambah{
    background: linear-gradient(135deg, #2f80ed, #1c5db6);
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 10px rgba(47,128,237,0.25);
    transition: all .2s ease;
}

.btn-tambah:hover{
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(47,128,237,0.35);
    background: linear-gradient(135deg, #3b8cff, #2563eb);
}
.btn-edit { background: #1f78a8; color: white; }
.btn-hapus { background: #ef4444; color: white; }

.filter-kelas {
    width: 100%;
    margin-top: 15px;
    margin-bottom: 15px;
    background: #1f69b3;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 14px;
    outline: none;
}

.subtitle {
    color: #2563eb;
    font-size: 15px;
    font-weight: bold;
    margin-top: 10px;
    margin-bottom: 15px;
}

.badge {
    font-weight: bold;
    letter-spacing: 0.5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    color: white;
    display: inline-block;
    margin-bottom: 5px;
}

.badge.akan { background: #f59e0b; }
.badge.berlangsung { background: #22c55e; }
.badge.selesai { background: #9ca3af; }

.today {
    background: #e0f2fe !important;
}

.today-card {
    border: 2px solid #3b82f6;
}

.jadwal-card {
    transition: 0.2s;
}

.jadwal-card:hover {
    transform: scale(1.02);
}

.modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.4);
    justify-content: center;
    align-items: center;
}

.modal-content {
    background: white;
    padding: 20px;
    border-radius: 12px;
    width: 300px;
}

.modal-content input {
    width: 100%;
    margin-bottom: 10px;
    padding: 8px;
}

.jadwal-mobile {
    display: none;
}

@media (max-width:768px) {
    .table-jadwal {
        display: none;
    }

    .jadwal-mobile {
        display: block;
    }

    .jadwal-card {
        background: white;
        padding: 15px;
        margin-top: 10px;
        border-radius: 12px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .jadwal-card div {
        margin-bottom: 6px;
        font-size: 14px;
    }

    .jadwal-actions {
        margin-top: 10px;
        display: flex;
        gap: 10px;
    }
}
</style>
</head>

<body>

<div class="mobile-header">
    <div class="mobile-left">
        <div class="hamburger" onclick="toggleSidebar()">☰</div>
        <div class="welcome-text">
            <h3>SIM MSS</h3>
        </div>
    </div>

    <div class="role-badge">
        👤 <?= $_SESSION['role']; ?>
    </div>
</div>

<div class="sidebar" id="sidebar">
    <div class="mobile-nav-title">Navigasi</div>
    <div class="menu">

        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="jadwal.php"><span>📅</span> Jadwal</a>

        <?php if ($role != 'Member'): ?>
            <a href="presensi.php"><span>📝</span> Presensi</a>
        <?php endif; ?>

        <?php if ($role == 'Member'): ?>
            <a href="presensi_pribadi.php"><span>📝</span> Presensi Pribadi</a>
        <?php endif; ?>

        <a href="transaksi.php"><span>💳</span> Transaksi</a>

        <?php if ($role == 'Admin'): ?>
            <a href="laporan.php"><span>📑</span> Cetak Laporan</a>
            <a href="member.php"><span>👥</span> Member</a>
        <?php endif; ?>

        <a href="logout.php"><span>🚪</span> Logout</a>
    </div>
</div>

<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<div class="topbar">
    <div class="topbar-left">
        <div class="hamburger-desktop" onclick="toggleSidebar()">☰</div>
        <div class="user-info">
            <h3>SIM MSS</h3>
        </div>
    </div>
    <div class="topbar-right">
        <div class="role-badge">
            👤 <?= $_SESSION['role']; ?>
        </div>
    </div>
</div>

<div class="content">
<div class="main-card">

<h2 class="title">Jadwal Renang</h2>
<p class="subtitle">Lihat jadwal lengkap kelas anda</p>
<?php if ($isAdminPelatih): ?>
<button class="btn btn-tambah" onclick="openTambah()">
    ➕ Tambah Jadwal
</button>
<?php endif; ?>

<select class="filter-kelas" id="filterJadwal" onchange="filterJadwal()">
    <option value="semua">Semua Jadwal</option>
    <option value="hari_ini">Jadwal Hari Ini</option>
    <option value="mendatang">Jadwal Mendatang</option>
</select>

<table class="table-jadwal">
<thead>
<tr>
  <th>Level</th>
  <th>Nama Kelas</th>
  <th>Jadwal</th>
  <?php if ($isAdminPelatih): ?>
    <th>Aksi</th>
  <?php endif; ?>
</tr>
</thead>

<tbody>
<?php while($row=mysqli_fetch_assoc($query)) : 
$status = getStatus($row['tanggal'],$row['jam_mulai'],$row['jam_selesai']);
$isToday = ($row['tanggal'] == date('Y-m-d'));
?>

<tr class="<?= $isToday ? 'today' : '' ?>" data-tanggal="<?= $row['tanggal'] ?>">
<td><?= $row['level'] ?></td>
<td><?= $row['nama_kelas'] ?></td>
<td>
<?php
$hari = [
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu'
];

$namaHari = $hari[date('l', strtotime($row['tanggal']))];

echo $namaHari . ' ' .
date('H:i', strtotime($row['jam_mulai'])) .
' - ' .
date('H:i', strtotime($row['jam_selesai']));
?>
</td>

<?php if ($isAdminPelatih): ?>
<td>
    <span class="badge <?= $status ?>">
        <?= strtoupper($status) ?>
    </span>

    <div class="aksi-btn">
        <button class="btn btn-edit"
        onclick="editData('<?= $row['jadwal_id'] ?>','<?= $row['level'] ?>','<?= $row['nama_kelas'] ?>','<?= $row['tanggal'] ?>','<?= $row['jam_mulai'] ?>','<?= $row['jam_selesai'] ?>')">
        Edit</button>

        <a href="?hapus=<?= $row['jadwal_id'] ?>" onclick="return confirm('Yakin hapus?')">
            <button class="btn btn-hapus">Hapus</button>
        </a>
    </div>
</td>
<?php endif; ?>
</tr>

<?php endwhile; ?>
</tbody>
</table>

<div class="jadwal-mobile">

<?php 
mysqli_data_seek($query, 0);
while($row=mysqli_fetch_assoc($query)) :

$status = getStatus($row['tanggal'],$row['jam_mulai'],$row['jam_selesai']);
$isToday = ($row['tanggal'] == date('Y-m-d'));
?>

<div class="jadwal-card <?= $isToday ? 'today-card' : '' ?>" data-tanggal="<?= $row['tanggal'] ?>">

    <div class="badge <?= $status ?>">
        <?= strtoupper($status) ?>
    </div>

    <div><b>Level:</b> <?= $row['level'] ?></div>
    <div><b>Nama Kelas:</b> <?= $row['nama_kelas'] ?></div>
    <div><b>Jadwal:</b> 
        <?php
        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu'
        ];

        $namaHari = $hari[date('l', strtotime($row['tanggal']))];

        echo $namaHari . ' ' .
        date('H:i', strtotime($row['jam_mulai'])) .
        ' - ' .
        date('H:i', strtotime($row['jam_selesai']));
        ?>
    </div>

    <?php if ($isAdminPelatih): ?>
    <div class="jadwal-actions">
        <button class="btn btn-edit"
        onclick="editData('<?= $row['jadwal_id'] ?>','<?= $row['level'] ?>','<?= $row['nama_kelas'] ?>','<?= $row['tanggal'] ?>','<?= $row['jam_mulai'] ?>','<?= $row['jam_selesai'] ?>')">
        Edit</button>

        <a href="?hapus=<?= $row['jadwal_id'] ?>" onclick="return confirm('Yakin hapus?')">
            <button class="btn btn-hapus">Hapus</button>
        </a>
    </div>
    <?php endif; ?>
</div>

<?php endwhile; ?>

</div>

</div>
</div>

<div class="modal" id="modalTambah">
<div class="modal-content">
<form method="POST">
<input type="number" name="level" placeholder="Level" required>
<input type="text" name="nama_kelas" placeholder="Nama Kelas" required>
<input type="date" name="tanggal" required>
<input type="time" name="jam_mulai" required>
<input type="time" name="jam_selesai" required>

<button name="tambah" class="btn btn-tambah">Simpan</button>
<button type="button" onclick="closeModal()">Batal</button>
</form>
</div>
</div>

<div class="modal" id="modalEdit">
<div class="modal-content">
<form method="POST">
<input type="hidden" name="id" id="edit_id">
<input type="number" name="level" id="edit_level" placeholder="Level" required>
<input type="text" name="nama_kelas" id="edit_nama_kelas" placeholder="Nama Kelas" required>
<input type="date" name="tanggal" id="edit_tanggal" required>
<input type="time" name="jam_mulai" id="edit_mulai" required>
<input type="time" name="jam_selesai" id="edit_selesai" required>

<button name="edit" class="btn btn-edit">Update</button>
<button type="button" onclick="closeModal()">Batal</button>
</form>
</div>
</div>

<script>
function openTambah(){
    document.getElementById('modalTambah').style.display='flex';
}

function editData(id, level, nama_kelas, tanggal, mulai, selesai){
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_level').value = level;
    document.getElementById('edit_nama_kelas').value = nama_kelas;
    document.getElementById('edit_tanggal').value = tanggal;
    document.getElementById('edit_mulai').value = mulai;
    document.getElementById('edit_selesai').value = selesai;

    document.getElementById('modalEdit').style.display='flex';
}

function closeModal(){
    document.getElementById('modalTambah').style.display='none';
    document.getElementById('modalEdit').style.display='none';
}

function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("overlay");

    sidebar.classList.toggle("active");

    if (window.innerWidth >= 992) {
        document.body.classList.toggle("desktop-sidebar-open");
    } else {
        overlay.classList.toggle("active");
    }
}

function closeSidebar() {
    document.getElementById("sidebar").classList.remove("active");
    document.getElementById("overlay").classList.remove("active");
    document.body.classList.remove("desktop-sidebar-open");
}

function getTodayLocal() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function filterJadwal() {
    const filter = document.getElementById("filterJadwal").value;
    const rows = document.querySelectorAll(".table-jadwal tbody tr");
    const cards = document.querySelectorAll(".jadwal-card");

    const today = getTodayLocal();

    rows.forEach(row => {
        const tanggal = row.getAttribute("data-tanggal");

        if (filter === "semua") {
            row.style.display = "";
        } else if (filter === "hari_ini") {
            row.style.display = tanggal === today ? "" : "none";
        } else if (filter === "mendatang") {
            row.style.display = tanggal > today ? "" : "none";
        }
    });

    cards.forEach(card => {
        const tanggal = card.getAttribute("data-tanggal");

        if (filter === "semua") {
            card.style.display = "";
        } else if (filter === "hari_ini") {
            card.style.display = tanggal === today ? "" : "none";
        } else if (filter === "mendatang") {
            card.style.display = tanggal > today ? "" : "none";
        }
    });
}
</script>

</body>
</html>