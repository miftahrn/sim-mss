<?php
session_start();
include '../config/config.php';

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

if ($role != 'Admin') {
    echo "<script>alert('Akses ditolak! Halaman ini hanya untuk Admin.'); window.location='dashboard.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cetak Laporan</title>

<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
.subtitle {
    color: #2563eb;
    font-size: 15px;
    font-weight: bold;
    margin-top: -5px;
    margin-bottom: 20px;
}

.laporan-box {
    margin-top: 20px;
}

.laporan-filter {
    display: flex;
    gap: 12px;
    margin-bottom: 18px;
}

.laporan-select {
    flex: 1;
    background: #24a6d8;
    color: white;
    border: none;
    border-radius: 10px;
    padding: 12px;
    font-size: 15px;
    outline: none;
}

.laporan-select option {
    color: black;
    background: white;
}

.btn-unduh {
    background: linear-gradient(135deg, #2f80ed, #1c5db6);
    color: white;
    border: none;
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
}

.btn-unduh:hover {
    transform: translateY(-2px);
}

.preview-box {
    min-height: 230px;
    border: 4px solid #1f69b3;
    border-radius: 12px;
    background: white;
    padding: 20px;
    color: #1e3a8a;
}

.preview-box h3 {
    margin-top: 0;
    margin-bottom: 10px;
}

.preview-box p {
    margin: 6px 0;
}

@media(max-width:768px){
    .laporan-filter {
        flex-direction: column;
    }

    .btn-unduh {
        width: 100%;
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
            <a href="cetak_laporan.php"><span>📑</span> Cetak Laporan</a>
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

<h2 class="title">Cetak Laporan</h2>
<p class="subtitle">Cetak dokumen PDF anda</p>

<div class="laporan-box">

    <form action="proses_cetak_laporan.php" method="GET" target="_blank">
        <div class="laporan-filter">
            <select name="jenis" class="laporan-select" required>
                <option value="">Jenis Dokumen</option>
                <option value="jadwal">Laporan Jadwal</option>
                <option value="presensi">Laporan Presensi</option>
                <option value="transaksi">Laporan Transaksi</option>
                <option value="member">Laporan Member</option>
            </select>

            <button type="submit" class="btn-unduh">Unduh PDF</button>
        </div>
    </form>

    <div class="preview-box">
        <h3>Preview Laporan</h3>
        <p>Pilih jenis dokumen terlebih dahulu, lalu klik tombol <b>Unduh PDF</b>.</p>
        <p>Area ini digunakan sebagai tempat pratinjau informasi laporan.</p>
    </div>

</div>

</div>
</div>

<script>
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
</script>

</body>
</html>